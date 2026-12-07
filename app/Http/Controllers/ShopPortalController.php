<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Models\RestaurantTable;
use App\Models\Role;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ShopPortalController extends Controller
{
    /**
     * Show the Shop Owner self-registration form for AmparaFoodPortal.
     */
    public function showRegisterForm(): View
    {
        return view('shops.register');
    }

    /**
     * Register a new Food Shop in Ampara, create its Owner account, seed default tables & categories, and sign in.
     */
    public function registerShop(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'shop_name' => ['required', 'string', 'min:3', 'max:140'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^(?:0|94|\+94)?7[0-9]{8}$/'],
            'description' => ['nullable', 'string', 'max:600'],
            'vat_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'service_charge_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'owner_name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'pin_code' => ['required', 'digits:4'],
        ]);

        /** @var User $owner */
        $owner = DB::transaction(function () use ($validated): User {
            $baseSlug = Str::slug($validated['shop_name']) ?: 'ampara-shop';
            $slug = $baseSlug;
            $counter = 2;

            while (Shop::where('slug', $slug)->exists()) {
                $slug = "{$baseSlug}-{$counter}";
                $counter++;
            }

            $shop = Shop::create([
                'name' => trim(strip_tags($validated['shop_name'])),
                'slug' => $slug,
                'owner_name' => trim(strip_tags($validated['owner_name'])),
                'phone' => trim(strip_tags($validated['phone'])),
                'address' => trim(strip_tags($validated['address'])),
                'description' => ! empty($validated['description']) ? trim(strip_tags($validated['description'])) : null,
                'vat_rate' => round((float) $validated['vat_rate'], 2),
                'service_charge_rate' => round((float) $validated['service_charge_rate'], 2),
                'max_cashier_discount' => 10.00,
                'status' => Shop::STATUS_PENDING,
                'status_reason' => 'Awaiting Super Admin review and approval before going live on AmparaFoodPortal.',
                'is_active' => false,
            ]);

            $adminRole = Role::firstOrCreate(
                ['name' => Role::ADMIN],
                ['label' => 'Shop Owner / Administrator']
            );

            $user = User::create([
                'shop_id' => $shop->id,
                'role_id' => $adminRole->id,
                'name' => trim(strip_tags($validated['owner_name'])).' (Owner)',
                'email' => strtolower(trim($validated['email'])),
                'password' => Hash::make($validated['password']),
                'pin_code' => Hash::make($validated['pin_code']),
                'is_active' => true,
            ]);

            // Seed starter master tables (including Online/Takeaway counter) for this shop
            foreach (['ONLINE-TAKEAWAY', 'T-01', 'T-02', 'T-03', 'T-04'] as $tableNo) {
                RestaurantTable::create([
                    'shop_id' => $shop->id,
                    'table_number' => $tableNo,
                    'qr_token' => (string) Str::uuid(),
                    'status' => 'vacant',
                ]);
            }

            // Seed starter master categories (Rice & Mixed Rice, Kottu & Short Eats, Beverages)
            $starterCategories = [
                ['name' => 'Rice & Mixed Rice', 'slug' => 'rice-mixed-rice', 'station' => 'kitchen', 'order' => 1],
                ['name' => 'Kottu & Short Eats', 'slug' => 'kottu-short-eats', 'station' => 'kitchen', 'order' => 2],
                ['name' => 'Beverages & Desserts', 'slug' => 'beverages-desserts', 'station' => 'bar', 'order' => 3],
            ];

            foreach ($starterCategories as $cat) {
                Category::create([
                    'shop_id' => $shop->id,
                    'name' => $cat['name'],
                    'slug' => $cat['slug'],
                    'station' => $cat['station'],
                    'display_order' => $cat['order'],
                    'is_active' => true,
                ]);
            }

            return $user;
        });

        Auth::login($owner);
        $request->session()->regenerate();

        return redirect()
            ->route('admin.reports', ['tab' => 'menu'])
            ->with('status', "Welcome to AmparaFoodPortal! Your shop '{$owner->shop?->name}' has been submitted for Super Admin approval. You can prepare your menu items and staff accounts now; your storefront will go live once approved.");
    }

    /**
     * Public Storefront for an Ampara Food Shop: allows customers to browse foods and place Online/Takeaway or Dine-in orders.
     */
    public function showShopMenu(Request $request, Shop $shop): View
    {
        abort_unless($shop->isApprovedAndActive(), 404, 'This shop is currently offline or awaiting approval.');

        $tables = RestaurantTable::query()
            ->where('shop_id', $shop->id)
            ->orderByRaw("CASE WHEN table_number = 'ONLINE-TAKEAWAY' THEN 0 ELSE 1 END")
            ->orderBy('table_number')
            ->get();

        $defaultTable = $tables->firstWhere('table_number', 'ONLINE-TAKEAWAY') ?? $tables->first();

        if ($defaultTable === null) {
            $defaultTable = RestaurantTable::create([
                'shop_id' => $shop->id,
                'table_number' => 'ONLINE-TAKEAWAY',
                'qr_token' => (string) Str::uuid(),
                'status' => 'vacant',
            ]);
            $tables->prepend($defaultTable);
        }

        $categories = Category::query()
            ->where('shop_id', $shop->id)
            ->active()
            ->with(['menuItems' => function ($query): void {
                $query->orderBy('name');
            }])
            ->get();

        return view('guest.menu', [
            'shop' => $shop,
            'table' => $defaultTable,
            'shopTables' => $tables,
            'categories' => $categories,
            'vatRate' => (float) $shop->vat_rate,
            'serviceChargeRate' => (float) $shop->service_charge_rate,
            'isOnlinePortalOrder' => true,
        ]);
    }

    /**
     * Customer Order Lookup & Live Status Directory by mobile phone number or Order ID.
     */
    public function customerOrders(Request $request): View
    {
        $phone = preg_replace('/\s+/', '', (string) $request->query('phone', ''));
        $orderId = $request->integer('order_id');

        $cookieName = (string) config('hotel.table_session_cookie', 'hotel_table_session_token');
        $sessionToken = $request->cookie($cookieName) ?? $request->session()->get($cookieName);

        $ordersQuery = Order::query()
            ->with(['shop', 'restaurantTable', 'batches.items.menuItem'])
            ->latest();

        if ($phone !== '' || $orderId > 0) {
            $ordersQuery->where(function ($q) use ($phone, $orderId): void {
                if ($phone !== '') {
                    $q->where('customer_phone', 'like', '%'.substr($phone, -9).'%');
                }
                if ($orderId > 0) {
                    $q->orWhere('id', $orderId);
                }
            });
            $orders = $ordersQuery->limit(25)->get();
        } elseif (is_string($sessionToken) && $sessionToken !== '') {
            $orders = $ordersQuery->where('session_token', $sessionToken)->limit(10)->get();
        } else {
            $orders = collect();
        }

        return view('shops.customer-orders', [
            'orders' => $orders,
            'searchPhone' => $phone,
            'searchOrderId' => $orderId ?: '',
        ]);
    }
}
