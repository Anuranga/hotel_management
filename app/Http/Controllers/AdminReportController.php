<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpsertCategoryRequest;
use App\Http\Requests\UpsertMenuItemRequest;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\InventoryLog;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\RestaurantTable;
use App\Models\Role;
use App\Models\Shop;
use App\Models\User;
use App\Services\MenuTextParserService;
use App\Services\OrderBillingService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminReportController extends Controller
{
    public function __construct(
        public OrderBillingService $billingService
    ) {}

    /**
     * Render the unified Shop Owner / Management Console (Reports, Master Menu CRUD, Staff Team, QR Tables, Audit Logs).
     */
    public function index(Request $request): View
    {
        $viewer = $request->user();
        $shop = $viewer?->shop;
        $shopId = $viewer?->shop_id;
        $startDate = $request->query('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->query('end_date', now()->toDateString());
        $shift = (string) $request->query('shift', 'all');

        $startDateTime = Carbon::parse((string) $startDate)->startOfDay();
        $endDateTime = Carbon::parse((string) $endDate)->endOfDay();

        $settledOrdersQuery = Order::query()
            ->where('order_status', 'settled')
            ->when($shopId !== null, function ($q) use ($shopId): void {
                $q->where(fn ($sub) => $sub->where('shop_id', $shopId)->orWhereNull('shop_id'));
            })
            ->whereBetween('created_at', [$startDateTime, $endDateTime])
            ->with(['restaurantTable', 'discountApprover']);

        $settledOrders = $settledOrdersQuery->latest()->get()->filter(function (Order $order) use ($shift): bool {
            if ($shift === 'all' || $shift === '') {
                return true;
            }

            $hour = (int) ($order->settled_at ?? $order->created_at)?->format('G');

            return match ($shift) {
                'morning' => $hour >= 6 && $hour < 14,
                'afternoon' => $hour >= 14 && $hour < 22,
                'night' => $hour >= 22 || $hour < 6,
                default => true,
            };
        })->values();

        $settledOrderIds = $settledOrders->pluck('id')->all();

        $grossSales = round((float) $settledOrders->sum('gross_subtotal'), 2);
        $totalDiscounts = round((float) $settledOrders->sum('discount_amount'), 2);
        $netRevenue = max(0.0, round($grossSales - $totalDiscounts, 2));
        $collectedVat = round((float) $settledOrders->sum('vat_amount'), 2);
        $collectedServiceCharge = round((float) $settledOrders->sum('service_charge_amount'), 2);
        $grandTotalCollected = round((float) $settledOrders->sum('grand_total'), 2);

        $skuConsumption = OrderItem::query()
            ->where('item_status', '!=', 'cancelled')
            ->whereHas('batch', function ($query) use ($settledOrderIds): void {
                $query->whereIn('order_id', $settledOrderIds ?: [0]);
            })
            ->with('menuItem.category')
            ->get()
            ->groupBy('menu_item_id')
            ->map(function ($rows): array {
                /** @var OrderItem $first */
                $first = $rows->first();
                $menuItem = $first->menuItem;
                $unitsSold = (int) $rows->sum('quantity');
                $revenue = round((float) $rows->sum('total_price'), 2);
                $unitCost = (float) ($menuItem?->cost_price ?? 0.0);
                $totalCogs = round($unitsSold * $unitCost, 2);

                return [
                    'menu_item_id' => $first->menu_item_id,
                    'sku_name' => $menuItem?->name ?? 'Deleted SKU',
                    'category_name' => $menuItem?->category?->name ?? 'Uncategorized',
                    'station' => $menuItem?->category?->station ?? 'kitchen',
                    'units_sold' => $unitsSold,
                    'revenue' => $revenue,
                    'cogs' => $totalCogs,
                    'gross_profit' => round($revenue - $totalCogs, 2),
                ];
            })
            ->sortByDesc('units_sold')
            ->values();

        $categories = Category::query()
            ->when($shopId !== null, function ($q) use ($shopId): void {
                $q->where(fn ($sub) => $sub->where('shop_id', $shopId)->orWhereNull('shop_id'));
            })
            ->orderBy('display_order')
            ->with(['menuItems' => function ($query): void {
                $query->orderBy('name');
            }])
            ->get();

        $menuItems = MenuItem::query()
            ->when($shopId !== null, function ($q) use ($shopId): void {
                $q->where(fn ($sub) => $sub->where('shop_id', $shopId)->orWhereNull('shop_id'));
            })
            ->with('category')
            ->orderBy('category_id')
            ->orderBy('name')
            ->get();

        $tables = RestaurantTable::query()
            ->when($shopId !== null, function ($q) use ($shopId): void {
                $q->where(fn ($sub) => $sub->where('shop_id', $shopId)->orWhereNull('shop_id'));
            })
            ->with('activeOrder')
            ->orderBy('table_number')
            ->get();

        $shopStaff = User::query()
            ->when($shopId !== null, fn ($q) => $q->where('shop_id', $shopId))
            ->with('role')
            ->orderBy('role_id')
            ->orderBy('name')
            ->get();

        $roles = Role::query()->orderBy('id')->get();

        $auditLogs = AuditLog::query()
            ->with('user.role')
            ->latest()
            ->limit(100)
            ->get();

        $inventoryLogs = InventoryLog::query()
            ->with(['menuItem', 'order'])
            ->latest()
            ->limit(50)
            ->get();

        return view('admin.reports', [
            'viewer' => $viewer,
            'shop' => $shop,
            'shopStaff' => $shopStaff,
            'roles' => $roles,
            'filters' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'shift' => $shift,
            ],
            'financialSummary' => [
                'settled_orders_count' => $settledOrders->count(),
                'gross_sales' => $grossSales,
                'applied_discounts' => $totalDiscounts,
                'net_revenue' => $netRevenue,
                'collected_vat' => $collectedVat,
                'collected_service_charge' => $collectedServiceCharge,
                'grand_total_collected' => $grandTotalCollected,
            ],
            'settledOrders' => $settledOrders,
            'skuConsumption' => $skuConsumption,
            'categories' => $categories,
            'menuItems' => $menuItems,
            'tables' => $tables,
            'auditLogs' => $auditLogs,
            'inventoryLogs' => $inventoryLogs,
        ]);
    }

    /**
     * Store a new menu Category for the current shop.
     */
    public function storeCategory(UpsertCategoryRequest $request): JsonResponse|RedirectResponse
    {
        $category = Category::create($request->validated() + [
            'shop_id' => $request->user()?->shop_id,
        ]);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Category created.', 'category' => $category], 201);
        }

        return redirect()->back()->with('status', "Category '{$category->name}' created.");
    }

    /**
     * Update an existing menu Category.
     */
    public function updateCategory(UpsertCategoryRequest $request, Category $category): JsonResponse|RedirectResponse
    {
        $category->update($request->validated());

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Category updated.', 'category' => $category]);
        }

        return redirect()->back()->with('status', "Category '{$category->name}' updated.");
    }

    /**
     * Delete a menu Category if it has no dependent menu items.
     */
    public function destroyCategory(Request $request, Category $category): JsonResponse|RedirectResponse
    {
        if ($category->menuItems()->exists()) {
            return redirect()->back()->withErrors(['category' => 'Cannot delete a category that still has menu items.']);
        }

        $category->delete();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Category deleted.']);
        }

        return redirect()->back()->with('status', 'Category deleted.');
    }

    /**
     * Create a new MenuItem for the current shop.
     */
    public function storeMenuItem(UpsertMenuItemRequest $request): JsonResponse|RedirectResponse
    {
        $menuItem = MenuItem::create($request->validated() + [
            'shop_id' => $request->user()?->shop_id,
        ]);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Menu item created.', 'menu_item' => $menuItem], 201);
        }

        return redirect()->back()->with('status', "Master food item '{$menuItem->name}' added.");
    }

    /**
     * Update an existing MenuItem and log price_update in audit_logs if the price or cost changed.
     */
    public function updateMenuItem(UpsertMenuItemRequest $request, MenuItem $menuItem): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($request, $menuItem, $validated): void {
            $oldPrice = (float) $menuItem->price;
            $oldCost = (float) $menuItem->cost_price;
            $newPrice = (float) $validated['price'];
            $newCost = (float) $validated['cost_price'];

            $menuItem->update($validated);

            if (abs($oldPrice - $newPrice) > 0.005 || abs($oldCost - $newCost) > 0.005) {
                $this->billingService->recordAudit(
                    'price_update',
                    $menuItem,
                    ['price' => $oldPrice, 'cost_price' => $oldCost],
                    ['price' => $newPrice, 'cost_price' => $newCost],
                    $request->user()?->id,
                    (string) $request->ip()
                );
            }
        });

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Menu item updated.', 'menu_item' => $menuItem->fresh()]);
        }

        return redirect()->back()->with('status', "Menu item '{$menuItem->name}' updated.");
    }

    /**
     * Live one-click toggle for a MenuItem's Out-of-Stock / Availability status.
     */
    public function toggleAvailability(Request $request, MenuItem $menuItem): JsonResponse|RedirectResponse
    {
        $menuItem->update([
            'is_available' => ! $menuItem->is_available,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Availability updated for {$menuItem->name}.",
                'is_available' => $menuItem->is_available,
            ]);
        }

        return redirect()->back()->with('status', "Availability toggled for '{$menuItem->name}'.");
    }

    /**
     * Create a new RestaurantTable with a unique UUID qr_token for the current shop.
     */
    public function storeTable(Request $request): JsonResponse|RedirectResponse
    {
        $shopId = $request->user()?->shop_id;

        $validated = $request->validate([
            'table_number' => [
                'required',
                'string',
                'max:30',
                Rule::unique('restaurant_tables', 'table_number')->where(fn ($q) => $q->where('shop_id', $shopId)),
            ],
        ]);

        $table = RestaurantTable::create([
            'shop_id' => $shopId,
            'table_number' => trim(strip_tags((string) $validated['table_number'])),
            'qr_token' => (string) Str::uuid(),
            'status' => 'vacant',
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Restaurant table created.',
                'table' => $table,
                'signed_url' => $table->signedQrUrl(),
            ], 201);
        }

        return redirect()->back()->with('status', "Table '{$table->table_number}' created with new signed QR token.");
    }

    /**
     * Regenerate the UUID qr_token for a RestaurantTable to invalidate old printed QR codes.
     */
    public function regenerateTableQr(Request $request, RestaurantTable $table): JsonResponse|RedirectResponse
    {
        $table->update([
            'qr_token' => (string) Str::uuid(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'QR token regenerated.',
                'table' => $table,
                'signed_url' => $table->signedQrUrl(),
            ]);
        }

        return redirect()->back()->with('status', "QR token rotated for Table '{$table->table_number}'.");
    }

    /**
     * Allow a Shop Owner / Admin to create new Manager, Sales Assistant, Kitchen, or Cashier accounts for their shop.
     */
    public function storeStaffUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'role_name' => ['required', Rule::in([Role::MANAGER, Role::STAFF, Role::KITCHEN, Role::CASHIER])],
            'password' => ['required', 'string', 'min:6'],
            'pin_code' => ['nullable', 'digits:4'],
        ]);

        $role = Role::where('name', $validated['role_name'])->firstOrFail();

        User::create([
            'shop_id' => $request->user()?->shop_id,
            'role_id' => $role->id,
            'name' => trim(strip_tags($validated['name'])),
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'pin_code' => ! empty($validated['pin_code']) ? Hash::make($validated['pin_code']) : null,
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.reports', ['tab' => 'staff'])
            ->with('status', "{$role->label} account created for '{$validated['name']}' ({$validated['email']}).");
    }

    /**
     * Toggle active status of a shop staff member.
     */
    public function toggleStaffUser(Request $request, User $staffUser): RedirectResponse
    {
        if ($staffUser->id === $request->user()?->id) {
            return redirect()->back()->withErrors(['staff' => 'You cannot deactivate your own active owner account.']);
        }

        $staffUser->update(['is_active' => ! $staffUser->is_active]);

        return redirect()
            ->route('admin.reports', ['tab' => 'staff'])
            ->with('status', "Account status updated for '{$staffUser->name}'.");
    }

    /**
     * Update the Shop Owner's shop profile, VAT, Service Charge, and Max Cashier Discount settings.
     */
    public function updateShopSettings(Request $request): RedirectResponse
    {
        $shop = $request->user()?->shop;
        abort_if($shop === null, 404, 'No shop profile associated with this account.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:140'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:600'],
            'vat_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'service_charge_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'max_cashier_discount' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $shop->update([
            'name' => trim(strip_tags($validated['name'])),
            'address' => trim(strip_tags($validated['address'])),
            'phone' => trim(strip_tags($validated['phone'])),
            'description' => ! empty($validated['description']) ? trim(strip_tags($validated['description'])) : null,
            'vat_rate' => round((float) $validated['vat_rate'], 2),
            'service_charge_rate' => round((float) $validated['service_charge_rate'], 2),
            'max_cashier_discount' => round((float) $validated['max_cashier_discount'], 2),
        ]);

        return redirect()->back()->with('status', "Shop settings and tax/discount defaults updated for '{$shop->name}'.");
    }

    /**
     * Allow an approved Shop Owner to toggle their shop Online (active) or Offline (inactive).
     */
    public function toggleShopOnline(Request $request): RedirectResponse
    {
        $shop = $request->user()?->shop;
        abort_if($shop === null, 404, 'No shop profile associated with this account.');

        if ($shop->status === Shop::STATUS_PENDING) {
            return back()->withErrors([
                'shop' => 'Your shop is awaiting Super Admin approval before it can go online.',
            ]);
        }

        if ($shop->status === Shop::STATUS_BLOCKED) {
            return back()->withErrors([
                'shop' => 'Your shop is temporarily blocked by the Super Admin and cannot go online until unblocked.',
            ]);
        }

        $goingOnline = ! $shop->isApprovedAndActive();

        $shop->update([
            'status' => $goingOnline ? Shop::STATUS_ACTIVE : Shop::STATUS_INACTIVE,
            'is_active' => $goingOnline,
            'status_reason' => $goingOnline ? null : 'Shop temporarily switched offline by owner.',
        ]);

        return back()->with(
            'status',
            $goingOnline
                ? "Your shop '{$shop->name}' is now ONLINE and accepting customer orders on AmparaFoodPortal!"
                : "Your shop '{$shop->name}' is now OFFLINE (paused from customer orders)."
        );
    }

    /**
     * Bulk-import pasted Markdown/text menu items into the logged-in Shop Owner's shop.
     */
    public function bulkImportMenuText(Request $request, MenuTextParserService $parser): RedirectResponse
    {
        $shop = $request->user()?->shop;
        abort_if($shop === null, 404, 'No shop profile associated with this account.');

        $validated = $request->validate([
            'menu_text' => ['required', 'string', 'min:5', 'max:65000'],
        ]);

        $stats = $parser->importIntoShop($shop, $validated['menu_text']);

        if ($stats['total_parsed'] === 0) {
            return redirect()
                ->route('admin.reports', ['tab' => 'menu'])
                ->withErrors(['menu_text' => 'No valid menu items with prices were detected.']);
        }

        return redirect()
            ->route('admin.reports', ['tab' => 'menu'])
            ->with('status', "Bulk menu import complete! Added {$stats['items_created']} new items, updated {$stats['items_updated']} items across {$stats['categories_created']} new categories.");
    }

    /**
     * Allow the logged-in Shop Owner / Manager to update their own login email, password, and 4-digit PIN.
     */
    public function updateOwnCredentials(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'new_password' => ['nullable', 'string', 'min:6', 'confirmed'],
            'pin_code' => ['nullable', 'digits:4'],
        ]);

        $oldEmail = $user->email;
        $updateData = [
            'email' => strtolower(trim($validated['email'])),
        ];

        if (! empty($validated['new_password'])) {
            $updateData['password'] = Hash::make($validated['new_password']);
        }

        if (! empty($validated['pin_code'])) {
            $updateData['pin_code'] = Hash::make($validated['pin_code']);
        }

        $user->update($updateData);

        AuditLog::create([
            'user_id' => $user->id,
            'event_type' => 'account_credentials_updated',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'old_values' => ['email' => $oldEmail],
            'new_values' => [
                'email' => $user->email,
                'password_changed' => ! empty($validated['new_password']),
                'pin_changed' => ! empty($validated['pin_code']),
            ],
            'ip_address' => $request->ip(),
        ]);

        return redirect()
            ->route('admin.reports', ['tab' => 'staff'])
            ->with('status', "Your login credentials have been updated! Login Email: {$user->email}");
    }
}
