<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\RestaurantTable;
use App\Models\Role;
use App\Models\Shop;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\SignatureByPizzaShopSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class HotelQrOrderBillingSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_tamper_proof_qr_route_rejects_unsigned_requests_and_allows_signed_url(): void
    {
        $table = RestaurantTable::firstOrFail();

        $this->get("/table/{$table->qr_token}")
            ->assertForbidden();

        $signedUrl = URL::signedRoute('table.entry', ['qr_token' => $table->qr_token]);

        $this->get($signedUrl)
            ->assertOk()
            ->assertSee($table->table_number);
    }

    public function test_guest_order_submission_validates_phone_sanitizes_input_locks_stock_and_appends_batches(): void
    {
        $table = RestaurantTable::where('status', 'vacant')->firstOrFail();
        $taxableItem = MenuItem::where('is_vat_exempt', false)->where('current_stock', '>', 5)->firstOrFail();
        $exemptItem = MenuItem::where('is_vat_exempt', true)->firstOrFail();

        $initialStock = $taxableItem->current_stock;

        // Invalid Sri Lankan phone number should fail validation
        $this->postJson(route('order.place'), [
            'restaurant_table_id' => $table->id,
            'customer_name' => '<b>Kasun Perera</b>',
            'customer_phone' => '0112345678',
            'items' => [
                ['menu_item_id' => $taxableItem->id, 'quantity' => 2],
            ],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['customer_phone']);

        // Valid order placement
        $response = $this->postJson(route('order.place'), [
            'restaurant_table_id' => $table->id,
            'customer_name' => '<script>alert(1)</script>Kasun Perera',
            'customer_phone' => '+94771234567',
            'items' => [
                [
                    'menu_item_id' => $taxableItem->id,
                    'quantity' => 2,
                    'notes' => '<b>Less spicy please</b>',
                ],
            ],
        ]);

        $response->assertCreated();

        $order = Order::firstOrFail();
        $this->assertSame('alert(1)Kasun Perera', $order->customer_name);
        $this->assertSame('pending_confirmation', $order->order_status);
        $this->assertSame('occupied', $table->fresh()?->status);
        $this->assertSame($initialStock - 2, $taxableItem->fresh()?->current_stock);

        $this->assertDatabaseHas('inventory_logs', [
            'menu_item_id' => $taxableItem->id,
            'order_id' => $order->id,
            'quantity_change' => -2,
            'reason' => 'sale',
        ]);

        // Append Batch #2 using session token header
        $appendResponse = $this->withHeaders([
            'X-Table-Session-Token' => $order->session_token,
        ])->postJson(route('order.append', ['order' => $order->id]), [
            'items' => [
                [
                    'menu_item_id' => $exemptItem->id,
                    'quantity' => 1,
                    'notes' => 'Chilled',
                ],
            ],
        ]);

        $appendResponse->assertOk();
        $this->assertSame(2, $order->batches()->count());

        $expectedSubtotal = round(($taxableItem->price * 2) + $exemptItem->price, 2);
        $this->assertEquals($expectedSubtotal, (float) $order->fresh()?->gross_subtotal);
    }

    public function test_staff_confirmation_kitchen_kds_preparation_and_batch_delivery_workflow(): void
    {
        $table = RestaurantTable::firstOrFail();
        $menuItem = MenuItem::where('is_vat_exempt', false)->firstOrFail();

        $this->postJson(route('order.place'), [
            'restaurant_table_id' => $table->id,
            'customer_name' => 'Amaya Senanayake',
            'customer_phone' => '0719876543',
            'items' => [
                ['menu_item_id' => $menuItem->id, 'quantity' => 1, 'notes' => 'No onions'],
            ],
        ])->assertCreated();

        $order = Order::with('batches.items')->firstOrFail();
        $batch = $order->batches->firstOrFail();

        $staffUser = User::whereHas('role', fn ($q) => $q->where('name', Role::STAFF))->firstOrFail();
        $kitchenUser = User::whereHas('role', fn ($q) => $q->where('name', Role::KITCHEN))->firstOrFail();

        // Kitchen cannot access Cashier Billing
        $this->actingAs($kitchenUser)
            ->get(route('cashier.billing'))
            ->assertForbidden();

        // 1. Staff confirms pending order
        $this->actingAs($staffUser)
            ->postJson(route('staff.orders.confirm', ['order' => $order->id]))
            ->assertOk();

        $this->assertSame('confirmed', $order->fresh()?->order_status);
        $this->assertSame('confirmed', $batch->fresh()?->status);

        // 2. Kitchen KDS polls active cards (strictly no financial figures) and transitions Cooking -> Ready
        $kdsJson = $this->actingAs($kitchenUser)
            ->getJson(route('kitchen.display', ['poll' => 1]))
            ->assertOk()
            ->json();

        $this->assertNotEmpty($kdsJson['cards']);
        $this->assertArrayNotHasKey('unit_price', $kdsJson['cards'][0]['items'][0]);
        $this->assertArrayNotHasKey('grand_total', $kdsJson['cards'][0]);

        $this->actingAs($kitchenUser)
            ->postJson(route('kitchen.batches.status', ['batch' => $batch->id]), ['status' => 'preparing'])
            ->assertOk();

        $this->assertSame('preparing', $order->fresh()?->order_status);

        $this->actingAs($kitchenUser)
            ->postJson(route('kitchen.batches.status', ['batch' => $batch->id]), ['status' => 'ready'])
            ->assertOk();

        $this->assertSame('ready', $batch->fresh()?->status);

        // 3. Staff picks up ready batch and marks delivered -> Order becomes served
        $this->actingAs($staffUser)
            ->postJson(route('staff.batches.deliver', ['batch' => $batch->id]))
            ->assertOk();

        $this->assertSame('delivered', $batch->fresh()?->status);
        $this->assertSame('served', $order->fresh()?->order_status);
    }

    public function test_cashier_discount_override_pin_gate_strict_billing_settlement_and_audit_trail(): void
    {
        $table = RestaurantTable::firstOrFail();
        $category = Category::firstOrFail();

        $item = MenuItem::create([
            'category_id' => $category->id,
            'name' => 'Test Banquet Platter',
            'price' => 1000.00,
            'cost_price' => 400.00,
            'is_available' => true,
            'is_vat_exempt' => false,
            'current_stock' => 10,
        ]);

        $this->postJson(route('order.place'), [
            'restaurant_table_id' => $table->id,
            'customer_name' => 'Nimal Rajapakse',
            'customer_phone' => '0772223344',
            'items' => [
                ['menu_item_id' => $item->id, 'quantity' => 2],
            ],
        ])->assertCreated();

        $order = Order::firstOrFail();
        $cashier = User::whereHas('role', fn ($q) => $q->where('name', Role::CASHIER))->firstOrFail();
        $manager = User::whereHas('role', fn ($q) => $q->where('name', Role::MANAGER))->firstOrFail();
        $admin = User::whereHas('role', fn ($q) => $q->where('name', Role::ADMIN))->firstOrFail();

        // Non-admin phone masking check (077****344)
        $this->assertSame('077****344', $order->displayPhoneFor($cashier));
        $this->assertSame('077****344', $order->displayPhoneFor($manager));
        $this->assertSame('0772223344', $order->displayPhoneFor($admin));

        // 1. Discount > 10% without Manager PIN must fail validation
        $this->actingAs($cashier)
            ->postJson(route('cashier.orders.discount', ['order' => $order->id]), [
                'discount_percentage' => 20,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['manager_pin']);

        // 2. Discount > 10% with wrong Manager PIN must fail validation
        $this->actingAs($cashier)
            ->postJson(route('cashier.orders.discount', ['order' => $order->id]), [
                'discount_percentage' => 20,
                'manager_pin' => '0000',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['manager_pin']);

        // 3. Discount 20% with valid Manager PIN ('1234') succeeds and logs discount_override in audit_logs
        $this->actingAs($cashier)
            ->postJson(route('cashier.orders.discount', ['order' => $order->id]), [
                'discount_percentage' => 20,
                'manager_pin' => '1234',
            ])
            ->assertOk();

        $order->refresh();

        // Strict calculation verification:
        // Gross Subtotal = 2000.00
        // Discount (20%) = 400.00
        // Net Taxable = 1600.00
        // VAT (18%) = round(1600 * 0.18, 2) = 288.00
        // Service Charge (10%) = round(1600 * 0.10, 2) = 160.00
        // Grand Total = 1600 + 288 + 160 = 2048.00
        $this->assertEquals(2000.00, (float) $order->gross_subtotal);
        $this->assertEquals(400.00, (float) $order->discount_amount);
        $this->assertEquals(288.00, (float) $order->vat_amount);
        $this->assertEquals(160.00, (float) $order->service_charge_amount);
        $this->assertEquals(2048.00, (float) $order->grand_total);
        $this->assertSame($manager->id, $order->discount_approved_by);

        $this->assertDatabaseHas('audit_logs', [
            'event_type' => 'discount_override',
            'auditable_type' => Order::class,
            'auditable_id' => $order->id,
        ]);

        // 4. Settle order and verify table resets to vacant and SMS receipt is dispatched
        $settleRes = $this->actingAs($cashier)
            ->postJson(route('cashier.orders.settle', ['order' => $order->id]), [
                'payment_method' => 'card',
            ])
            ->assertOk()
            ->json();

        $order->refresh();
        $this->assertSame('settled', $order->order_status);
        $this->assertSame('card', $order->payment_method);
        $this->assertNotNull($order->settled_at);
        $this->assertSame('vacant', $table->fresh()?->status);
        $this->assertTrue($settleRes['sms_receipt']['sent']);
        $this->assertStringContainsString('signature=', $settleRes['sms_receipt']['payload']['receipt_url']);

        // 5. Admin price update triggers price_update audit log
        $this->actingAs($admin)
            ->putJson(route('admin.menu-items.update', ['menuItem' => $item->id]), [
                'category_id' => $item->category_id,
                'name' => $item->name,
                'description' => $item->description,
                'price' => 1250.00,
                'cost_price' => 450.00,
                'is_available' => true,
                'is_vat_exempt' => false,
                'current_stock' => 10,
            ])
            ->assertOk();

        $this->assertTrue(
            AuditLog::where('event_type', 'price_update')
                ->where('auditable_id', $item->id)
                ->exists()
        );
    }

    public function test_sales_assistant_walk_in_order_creation_send_to_cashier_and_extra_charges_billing(): void
    {
        $table = RestaurantTable::where('status', 'vacant')->firstOrFail();
        $menuItem = MenuItem::where('is_vat_exempt', false)->where('current_stock', '>', 5)->firstOrFail();
        $staffUser = User::whereHas('role', fn ($q) => $q->where('name', Role::STAFF))->firstOrFail();
        $cashier = User::whereHas('role', fn ($q) => $q->where('name', Role::CASHIER))->firstOrFail();

        // 1. Sales Assistant creates an assisted walk-in order for a customer without a smartphone QR scanner
        $this->actingAs($staffUser)
            ->post(route('staff.orders.create'), [
                'restaurant_table_id' => $table->id,
                'customer_name' => 'Walk-in Guest Perera',
                'customer_phone' => '0770000000',
                'items' => [
                    [
                        'menu_item_id' => $menuItem->id,
                        'quantity' => 2,
                        'notes' => 'Verbal order via Sales Assistant',
                    ],
                ],
            ])
            ->assertRedirect();

        $order = Order::where('customer_name', 'Walk-in Guest Perera')->firstOrFail();
        $this->assertSame('confirmed', $order->order_status);
        $this->assertSame('occupied', $table->fresh()?->status);

        // 2. Sales Assistant appends verbal add-on items when customer asks
        $this->actingAs($staffUser)
            ->post(route('staff.orders.append', ['order' => $order->id]), [
                'items' => [
                    [
                        'menu_item_id' => $menuItem->id,
                        'quantity' => 1,
                        'notes' => 'Extra portion requested verbally',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertSame(2, $order->batches()->count());

        // 3. Sales Assistant confirms all order items are completed and sends bill to Cashier
        $this->actingAs($staffUser)
            ->postJson(route('staff.orders.send-to-cashier', ['order' => $order->id]))
            ->assertOk();

        $order->refresh();
        $this->assertSame('served', $order->order_status);
        $this->assertNotNull($order->bill_requested_at);

        // 4. Cashier configures Service Charge %, Tax/VAT %, and Extra Charges (e.g. Corkage / Packaging)
        $grossSubtotal = round((float) $menuItem->price * 3, 2);
        $this->actingAs($cashier)
            ->postJson(route('cashier.orders.discount', ['order' => $order->id]), [
                'discount_percentage' => 0,
                'service_charge_rate' => 12,
                'vat_rate' => 15,
                'extra_charge_label' => 'Corkage & Packaging Fee',
                'extra_charge_amount' => 500.00,
            ])
            ->assertOk();

        $order->refresh();
        $expectedServiceCharge = round($grossSubtotal * 0.12, 2);
        $expectedVat = round($grossSubtotal * 0.15, 2);
        $expectedGrandTotal = round($grossSubtotal + $expectedServiceCharge + $expectedVat + 500.00, 2);

        $this->assertEquals(12.00, (float) $order->service_charge_rate);
        $this->assertEquals(15.00, (float) $order->vat_rate);
        $this->assertSame('Corkage & Packaging Fee', $order->extra_charge_label);
        $this->assertEquals(500.00, (float) $order->extra_charge_amount);
        $this->assertEquals($expectedGrandTotal, (float) $order->grand_total);

        // 5. Cashier settles bill
        $this->actingAs($cashier)
            ->postJson(route('cashier.orders.settle', ['order' => $order->id]), [
                'payment_method' => 'cash',
                'service_charge_rate' => 12,
                'vat_rate' => 15,
                'extra_charge_label' => 'Corkage & Packaging Fee',
                'extra_charge_amount' => 500.00,
            ])
            ->assertOk();

        $this->assertSame('settled', $order->fresh()?->order_status);
        $this->assertSame('vacant', $table->fresh()?->status);
    }

    public function test_ampara_food_portal_shop_registration_team_creation_and_end_to_end_online_takeaway_lifecycle(): void
    {
        // 1. Food Shop Owner registers a new shop on Ampara Food Portal
        $this->post(route('shops.register.submit'), [
            'shop_name' => 'Ampara Royal Mix Rice Palace',
            'address' => 'No. 15, Main Street, Ampara',
            'phone' => '0778889900',
            'description' => 'Specializing in Ampara Mixed Rice and Kottu',
            'vat_rate' => 0,
            'service_charge_rate' => 5,
            'owner_name' => 'Roshan Jayawardena',
            'email' => 'roshan@ampararice.lk',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'pin_code' => '4321',
        ])->assertRedirect();

        $owner = User::where('email', 'roshan@ampararice.lk')->firstOrFail();
        $shop = $owner->shop;
        $this->assertNotNull($shop);
        $this->assertSame('Ampara Royal Mix Rice Palace', $shop->name);
        $this->assertSame(Shop::STATUS_PENDING, $shop->status);
        $this->assertFalse($shop->is_active);

        // Newly registered shop is hidden from public storefront until Super Admin approves
        $this->get(route('shops.menu', ['shop' => $shop->slug]))
            ->assertNotFound();

        // 1B. Super Admin approves and activates the shop
        $superAdmin = User::where('email', 'superadmin@rasaampara.local')->firstOrFail();
        $this->actingAs($superAdmin)
            ->post(route('superadmin.shops.status', $shop), [
                'status' => Shop::STATUS_ACTIVE,
            ])
            ->assertRedirect();

        $shop->refresh();
        $this->assertSame(Shop::STATUS_ACTIVE, $shop->status);
        $this->assertTrue($shop->is_active);

        // 2. Shop Owner creates a master food item (Mix Rice) with a 10% item discount
        $riceCategory = Category::where('shop_id', $shop->id)->firstOrFail();
        $this->actingAs($owner)
            ->post(route('admin.menu-items.store'), [
                'category_id' => $riceCategory->id,
                'name' => 'Special Seafood & Chicken Mix Rice',
                'description' => 'Large portion with chili paste and gravy',
                'price' => 2000.00,
                'discount_percentage' => 10.00,
                'cost_price' => 900.00,
                'is_available' => true,
                'is_vat_exempt' => true,
                'current_stock' => 50,
            ])
            ->assertRedirect();

        $mixRice = MenuItem::where('shop_id', $shop->id)
            ->where('name', 'Special Seafood & Chicken Mix Rice')
            ->firstOrFail();
        $this->assertEquals(1800.00, $mixRice->effectivePrice());

        // 3. Shop Owner creates Kitchen Chef and Cashier accounts for their shop
        $this->actingAs($owner)
            ->post(route('admin.staff.store'), [
                'name' => 'Ampara Chef Sunil',
                'email' => 'chef@ampararice.lk',
                'role_name' => 'kitchen',
                'password' => 'secret123',
            ])
            ->assertRedirect();

        $this->actingAs($owner)
            ->post(route('admin.staff.store'), [
                'name' => 'Ampara CashierMalini',
                'email' => 'cashier@ampararice.lk',
                'role_name' => 'cashier',
                'password' => 'secret123',
            ])
            ->assertRedirect();

        $shopChef = User::where('email', 'chef@ampararice.lk')->firstOrFail();
        $shopCashier = User::where('email', 'cashier@ampararice.lk')->firstOrFail();

        // 4. Customer selects the shop on the portal and places an Online / Takeaway order
        $this->get(route('shops.menu', ['shop' => $shop->slug]))
            ->assertOk()
            ->assertSee('Ampara Royal Mix Rice Palace')
            ->assertSee('Special Seafood & Chicken Mix Rice');

        $takeawayTable = RestaurantTable::where('shop_id', $shop->id)
            ->where('table_number', 'ONLINE-TAKEAWAY')
            ->firstOrFail();

        $this->postJson(route('order.place'), [
            'shop_id' => $shop->id,
            'restaurant_table_id' => $takeawayTable->id,
            'order_type' => 'takeaway',
            'customer_name' => 'Tharindu Customer',
            'customer_phone' => '0775556677',
            'delivery_notes' => 'Picking up in 15 mins',
            'items' => [
                ['menu_item_id' => $mixRice->id, 'quantity' => 2],
            ],
        ])->assertCreated();

        $order = Order::where('shop_id', $shop->id)->firstOrFail();
        $this->assertSame('pending_confirmation', $order->order_status);
        $this->assertSame('takeaway', $order->order_type);
        // 2 * 1800 (after 10% item discount) = 3600.00 (0% service charge on takeaway, VAT exempt)
        $this->assertEquals(3600.00, (float) $order->grand_total);

        // 5. Shop Owner receives notification and accepts/proceeds the pending order
        $this->actingAs($owner)
            ->postJson(route('staff.orders.confirm', ['order' => $order->id]))
            ->assertOk();

        $this->assertSame('confirmed', $order->fresh()?->order_status);

        // 6. Kitchen Chef processes the order (preparing -> ready/completed)
        $batch = $order->batches()->firstOrFail();
        $this->actingAs($shopChef)
            ->postJson(route('kitchen.batches.status', ['batch' => $batch->id]), ['status' => 'preparing'])
            ->assertOk();
        $this->assertSame('preparing', $order->fresh()?->order_status);

        $this->actingAs($shopChef)
            ->postJson(route('kitchen.batches.status', ['batch' => $batch->id]), ['status' => 'ready'])
            ->assertOk();
        $this->assertSame('ready', $batch->fresh()?->status);
        $this->assertNotNull($order->fresh()?->bill_requested_at);

        // 7. Cashier adds takeaway packaging charge and completes/settles the takeaway order
        $this->actingAs($shopCashier)
            ->postJson(route('cashier.orders.settle', ['order' => $order->id]), [
                'payment_method' => 'cash',
                'extra_charge_label' => 'Takeaway Box Packaging',
                'extra_charge_amount' => 150.00,
            ])
            ->assertOk();

        $order->refresh();
        $this->assertSame('settled', $order->order_status);
        $this->assertEquals(3750.00, (float) $order->grand_total);
    }

    public function test_super_admin_can_deactivate_temporarily_block_and_reactivate_shops(): void
    {
        $superAdmin = User::where('email', 'superadmin@rasaampara.local')->firstOrFail();
        $regularOwner = User::where('email', 'admin@hotel.local')->firstOrFail();
        $shop = Shop::where('slug', 'ampara-rice-mix-rice-hub')->firstOrFail();

        // Non-Super-Admin cannot access Super Admin console
        $this->actingAs($regularOwner)
            ->get(route('superadmin.shops.index'))
            ->assertForbidden();

        // Super Admin can view governance console
        $this->actingAs($superAdmin)
            ->get(route('superadmin.shops.index'))
            ->assertOk()
            ->assertSee($shop->name);

        // Super Admin sets shop to Inactive -> storefront returns 404
        $this->actingAs($superAdmin)
            ->post(route('superadmin.shops.status', $shop), [
                'status' => Shop::STATUS_INACTIVE,
                'status_reason' => 'Shop owner requested temporary holiday pause.',
            ])
            ->assertRedirect();

        $shop->refresh();
        $this->assertSame(Shop::STATUS_INACTIVE, $shop->status);
        $this->assertFalse($shop->is_active);
        $this->get(route('shops.menu', ['shop' => $shop->slug]))->assertNotFound();

        // Super Admin temporarily blocks shop -> storefront stays 404 and AuditLog recorded
        $this->actingAs($superAdmin)
            ->post(route('superadmin.shops.status', $shop), [
                'status' => Shop::STATUS_BLOCKED,
                'status_reason' => 'Temporary block pending hygiene verification.',
            ])
            ->assertRedirect();

        $shop->refresh();
        $this->assertSame(Shop::STATUS_BLOCKED, $shop->status);
        $this->assertFalse($shop->is_active);
        $this->assertSame('Temporary block pending hygiene verification.', $shop->status_reason);
        $this->assertDatabaseHas('audit_logs', [
            'event_type' => 'shop_status_changed',
            'auditable_id' => $shop->id,
        ]);

        // Super Admin unblocks and reactivates shop -> storefront is live again
        $this->actingAs($superAdmin)
            ->post(route('superadmin.shops.status', $shop), [
                'status' => Shop::STATUS_ACTIVE,
            ])
            ->assertRedirect();

        $shop->refresh();
        $this->assertSame(Shop::STATUS_ACTIVE, $shop->status);
        $this->assertTrue($shop->is_active);
        $this->get(route('shops.menu', ['shop' => $shop->slug]))->assertOk();
    }

    public function test_shop_owner_online_toggle_and_cashier_approve_print_ready_deliver_notification_workflow(): void
    {
        $owner = User::where('email', 'admin@hotel.local')->firstOrFail();
        $cashier = User::where('email', 'cashier@hotel.local')->firstOrFail();
        $shop = $owner->shop;
        $this->assertNotNull($shop);

        // 1. Approved Shop Owner can switch their shop Offline and back Online
        $this->actingAs($owner)
            ->post(route('admin.shop.toggle-online'))
            ->assertRedirect();
        $this->assertSame(Shop::STATUS_INACTIVE, $shop->fresh()?->status);

        $this->actingAs($owner)
            ->post(route('admin.shop.toggle-online'))
            ->assertRedirect();
        $this->assertSame(Shop::STATUS_ACTIVE, $shop->fresh()?->status);

        // 2. Customer places a new order -> Cashier/Manager alert endpoint returns it immediately
        $table = RestaurantTable::where('shop_id', $shop->id)->firstOrFail();
        $item = MenuItem::where('shop_id', $shop->id)->where('is_available', true)->firstOrFail();

        $placeResp = $this->postJson(route('order.place'), [
            'shop_id' => $shop->id,
            'restaurant_table_id' => $table->id,
            'order_type' => 'delivery',
            'customer_name' => 'Saman Perera',
            'customer_phone' => '0771122334',
            'delivery_address' => 'No. 24, Main Street, Uhana, Ampara',
            'items' => [['menu_item_id' => $item->id, 'quantity' => 1]],
        ])->assertCreated();

        $orderId = (int) $placeResp->json('order_id');
        $this->assertSame('No. 24, Main Street, Uhana, Ampara', Order::findOrFail($orderId)->delivery_address);

        $this->actingAs($cashier)
            ->getJson(route('alerts.pending-orders'))
            ->assertOk()
            ->assertJsonPath('pending_count', 1)
            ->assertJsonPath('pending_orders.0.id', $orderId);

        // 3. Cashier CANNOT edit/append or cancel/delete order items (403 Forbidden)
        $orderModel = Order::with('items')->findOrFail($orderId);
        $this->actingAs($cashier)
            ->postJson(route('cashier.orders.append', ['order' => $orderId]), [
                'items' => [['menu_item_id' => $item->id, 'quantity' => 1]],
            ])
            ->assertForbidden();

        $this->actingAs($cashier)
            ->postJson(route('staff.items.cancel', ['item' => $orderModel->items->firstOrFail()->id]))
            ->assertForbidden();

        // 4. Cashier approves & prints bill -> status changes to 'preparing' and redirects with print=1
        $this->actingAs($cashier)
            ->post(route('cashier.orders.approve', ['order' => $orderId]), ['print_bill' => 1])
            ->assertRedirect(route('cashier.billing', ['order_id' => $orderId, 'print' => 1]));

        $this->assertSame('preparing', Order::findOrFail($orderId)->order_status);

        // 4. Cashier marks order Ready to Deliver -> status becomes 'served'
        $this->actingAs($cashier)
            ->postJson(route('cashier.orders.ready-to-deliver', ['order' => $orderId]))
            ->assertOk();

        $this->assertSame('served', Order::findOrFail($orderId)->order_status);

        // 5. Customer pays bill -> Cashier settles and marks Completed & Delivered
        $this->actingAs($cashier)
            ->postJson(route('cashier.orders.settle', ['order' => $orderId]), [
                'payment_method' => 'cash',
            ])
            ->assertOk();

        $this->assertSame('settled', Order::findOrFail($orderId)->order_status);
    }

    public function test_super_admin_quick_onboard_auto_creates_shop_admin_and_imports_markdown_table_menu(): void
    {
        $superAdmin = User::where('email', 'superadmin@rasaampara.local')->firstOrFail();

        $sampleMenu = <<<'MENU'
### රයිස් වර්ග (Rice Varieties)
| ආහාරය (Item) | M (Rs.) | L (Rs.) |
| --- | --- | --- |
| වෙජිටබල් රයිස් (Vegetable Rice) | 500 | 700 |
| චිකන් රයිස් (Chicken Rice) | 600 | 1000 |

### ඩෙවල් වර්ග (Devilled Varieties)
| ආහාරය (Item) | Price (Rs.) |
| --- | --- |
| චිකන් ඩෙවල් (Chicken Devilled) | 1300 |

### Kasara Special Set Menu
* **M:** Rs. 650/-
* **L:** Rs. 900/-
MENU;

        $this->actingAs($superAdmin)
            ->post(route('superadmin.shops.quick-onboard'), [
                'shop_name' => 'Kasara Test Kitchen',
                'phone' => '063 728 40 50',
                'address' => 'Ampara Town',
                'menu_text' => $sampleMenu,
            ])
            ->assertRedirect(route('superadmin.shops.index'))
            ->assertSessionHas('created_shop_credentials');

        $shop = Shop::where('slug', 'kasara-test-kitchen')->firstOrFail();
        $this->assertSame(Shop::STATUS_ACTIVE, $shop->status);
        $this->assertTrue($shop->is_active);

        $owner = User::where('email', 'kasara-test-kitchen@rasaampara.local')->firstOrFail();
        $this->assertSame($shop->id, $owner->shop_id);
        $this->assertTrue($owner->hasRole('admin'));

        // 2 M/L rice items (=4) + 1 devilled (=1) + 2 set menu sizes (=2) = 7 items across 3 categories
        $this->assertSame(3, Category::where('shop_id', $shop->id)->count());
        $this->assertSame(7, MenuItem::where('shop_id', $shop->id)->count());
        $this->assertDatabaseHas('menu_items', [
            'shop_id' => $shop->id,
            'name' => 'වෙජිටබල් රයිස් (Vegetable Rice) (M)',
            'price' => 500.00,
        ]);
        $this->assertDatabaseHas('menu_items', [
            'shop_id' => $shop->id,
            'name' => 'Kasara Special Set Menu (L)',
            'price' => 900.00,
        ]);
    }

    public function test_user_permission_controller_allows_owner_to_customize_cashier_permissions_and_enforces_them(): void
    {
        $owner = User::where('email', 'admin@hotel.local')->firstOrFail();
        $cashier = User::where('email', 'cashier@hotel.local')->firstOrFail();
        $otherShopCashier = User::where('email', 'cashier.rice@ampara.local')->firstOrFail();
        $shop = $owner->shop;
        $this->assertNotNull($shop);

        // 1. Default Cashier cannot access reports or edit order items
        $this->actingAs($cashier)->get(route('admin.reports'))->assertForbidden();
        $this->actingAs($cashier)->get(route('admin.permissions.index'))->assertForbidden();

        // 2. Shop Owner opens User Permissions Control Panel
        $this->actingAs($owner)
            ->get(route('admin.permissions.index'))
            ->assertOk()
            ->assertSee($cashier->name);

        // 3. Cross-shop isolation: Shop #1 Owner cannot modify Shop #2 Cashier permissions
        $this->actingAs($owner)
            ->post(route('admin.permissions.update', $otherShopCashier), [
                'permissions' => ['view_orders' => '1'],
            ])
            ->assertForbidden();

        // 4. Customer places an order at Shop #1
        $table = RestaurantTable::where('shop_id', $shop->id)->firstOrFail();
        $item = MenuItem::where('shop_id', $shop->id)->where('is_available', true)->firstOrFail();
        $orderId = (int) $this->postJson(route('order.place'), [
            'shop_id' => $shop->id,
            'restaurant_table_id' => $table->id,
            'order_type' => 'takeaway',
            'customer_name' => 'Nimal Guest',
            'customer_phone' => '0779988776',
            'items' => [['menu_item_id' => $item->id, 'quantity' => 1]],
        ])->assertCreated()->json('order_id');

        // Default Cashier cannot append/edit items
        $this->actingAs($cashier)
            ->postJson(route('cashier.orders.append', ['order' => $orderId]), [
                'items' => [['menu_item_id' => $item->id, 'quantity' => 1]],
            ])
            ->assertForbidden();

        // 5. Shop Owner grants 'edit_orders' (partial-manager Cashier) while keeping 'view_reports' OFF
        $this->actingAs($owner)
            ->post(route('admin.permissions.update', $cashier), [
                'role_name' => 'cashier',
                'permissions' => [
                    'view_orders' => '1',
                    'confirm_orders' => '1',
                    'mark_order_completed' => '1',
                    'process_payments' => '1',
                    'edit_orders' => '1',
                ],
            ])
            ->assertRedirect();

        $cashier->refresh();
        $this->assertTrue($cashier->hasPermission('edit_orders'));
        $this->assertFalse($cashier->hasPermission('view_reports'));
        $this->assertDatabaseHas('audit_logs', [
            'event_type' => 'user_permissions_updated',
            'auditable_id' => $cashier->id,
        ]);

        // Cashier can now edit/append items, still cannot view reports
        $this->actingAs($cashier)
            ->postJson(route('cashier.orders.append', ['order' => $orderId]), [
                'items' => [['menu_item_id' => $item->id, 'quantity' => 1]],
            ])
            ->assertOk();
        $this->actingAs($cashier)->get(route('admin.reports'))->assertForbidden();

        // 6. Reset to Role Default revokes 'edit_orders' immediately
        $this->actingAs($owner)
            ->post(route('admin.permissions.reset', $cashier))
            ->assertRedirect();

        $cashier->refresh();
        $this->assertFalse($cashier->hasPermission('edit_orders'));
        $this->actingAs($cashier)
            ->postJson(route('cashier.orders.append', ['order' => $orderId]), [
                'items' => [['menu_item_id' => $item->id, 'quantity' => 1]],
            ])
            ->assertForbidden();
    }

    public function test_signature_by_pizza_seeder_and_admin_can_change_default_email_password_and_pin(): void
    {
        $this->seed(SignatureByPizzaShopSeeder::class);

        $shop = Shop::where('slug', 'signature-by-pizza')->firstOrFail();
        $this->assertSame('Signature by Pizza Restaurant', $shop->name);
        $this->assertSame(5, Category::where('shop_id', $shop->id)->count());
        $this->assertSame(16, MenuItem::where('shop_id', $shop->id)->count());

        $pizzaAdmin = User::where('email', 'signature-pizza@amparafoodportal.local')->firstOrFail();

        // Wrong current password must fail
        $this->actingAs($pizzaAdmin)
            ->put(route('admin.account.credentials.update'), [
                'current_password' => 'wrongpass',
                'email' => 'owner@signaturepizza.lk',
                'new_password' => 'NewSecret@2026',
                'new_password_confirmation' => 'NewSecret@2026',
                'pin_code' => '5678',
            ])
            ->assertSessionHasErrors(['current_password']);

        // Valid current password updates email, password, and PIN
        $this->actingAs($pizzaAdmin)
            ->put(route('admin.account.credentials.update'), [
                'current_password' => 'Pizza@2026',
                'email' => 'owner@signaturepizza.lk',
                'new_password' => 'NewSecret@2026',
                'new_password_confirmation' => 'NewSecret@2026',
                'pin_code' => '5678',
            ])
            ->assertRedirect(route('admin.reports', ['tab' => 'staff']));

        $pizzaAdmin->refresh();
        $this->assertSame('owner@signaturepizza.lk', $pizzaAdmin->email);
        $this->assertTrue(Hash::check('NewSecret@2026', $pizzaAdmin->password));
        $this->assertTrue($pizzaAdmin->verifyPin('5678'));
    }
}
