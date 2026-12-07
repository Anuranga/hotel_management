<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\RestaurantTable;
use App\Models\Role;
use App\Models\Shop;
use App\Models\User;
use App\Services\MenuTextParserService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SuperAdminShopController extends Controller
{
    public function __construct(public MenuTextParserService $menuTextParser) {}

    /**
     * Display the Super Admin Shop Governance Console (Approve, Activate, Deactivate, Temporarily Block).
     */
    public function index(Request $request): View
    {
        $statusFilter = trim((string) $request->query('status', 'all'));
        $search = trim((string) $request->query('q', ''));

        $shopsQuery = Shop::query()
            ->with(['approver'])
            ->withCount(['menuItems', 'users', 'orders'])
            ->orderByRaw("CASE status WHEN 'pending_approval' THEN 0 WHEN 'blocked' THEN 1 WHEN 'inactive' THEN 2 WHEN 'active' THEN 3 ELSE 4 END")
            ->latest('id');

        if (in_array($statusFilter, [Shop::STATUS_PENDING, Shop::STATUS_ACTIVE, Shop::STATUS_INACTIVE, Shop::STATUS_BLOCKED], true)) {
            $shopsQuery->where('status', $statusFilter);
        } else {
            $statusFilter = 'all';
        }

        if ($search !== '') {
            $shopsQuery->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('owner_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $shops = $shopsQuery->get();

        $counts = [
            'total' => Shop::count(),
            'pending' => Shop::where('status', Shop::STATUS_PENDING)->count(),
            'active' => Shop::where('status', Shop::STATUS_ACTIVE)->count(),
            'inactive' => Shop::where('status', Shop::STATUS_INACTIVE)->count(),
            'blocked' => Shop::where('status', Shop::STATUS_BLOCKED)->count(),
            'total_orders' => Order::count(),
            'settled_revenue' => (float) Order::where('order_status', 'settled')->sum('grand_total'),
        ];

        $recentAuditLogs = AuditLog::query()
            ->with('user')
            ->where('event_type', 'shop_status_changed')
            ->latest()
            ->limit(15)
            ->get();

        return view('superadmin.shops', [
            'shops' => $shops,
            'counts' => $counts,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'recentAuditLogs' => $recentAuditLogs,
        ]);
    }

    /**
     * Approve, Activate, Deactivate, or Temporarily Block a registered food shop.
     */
    public function updateStatus(Request $request, Shop $shop): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:pending_approval,active,inactive,blocked'],
            'status_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $newStatus = $validated['status'];
        $reason = isset($validated['status_reason']) && trim($validated['status_reason']) !== ''
            ? trim(strip_tags($validated['status_reason']))
            : null;

        if ($newStatus === Shop::STATUS_ACTIVE && $reason === null) {
            $reason = null;
        }

        $oldValues = [
            'status' => $shop->status,
            'is_active' => $shop->is_active,
            'status_reason' => $shop->status_reason,
        ];

        $shop->update([
            'status' => $newStatus,
            'is_active' => $newStatus === Shop::STATUS_ACTIVE,
            'status_reason' => $reason,
            'approved_at' => $newStatus === Shop::STATUS_ACTIVE ? ($shop->approved_at ?? now()) : $shop->approved_at,
            'approved_by' => Auth::id(),
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'event_type' => 'shop_status_changed',
            'auditable_type' => Shop::class,
            'auditable_id' => $shop->id,
            'old_values' => $oldValues,
            'new_values' => [
                'shop_name' => $shop->name,
                'status' => $shop->status,
                'is_active' => $shop->is_active,
                'status_reason' => $shop->status_reason,
            ],
            'ip_address' => $request->ip(),
        ]);

        $message = match ($newStatus) {
            Shop::STATUS_ACTIVE => "Shop '{$shop->name}' has been approved and is now LIVE on AmparaFoodPortal.",
            Shop::STATUS_INACTIVE => "Shop '{$shop->name}' has been set to INACTIVE (hidden from public portal).",
            Shop::STATUS_BLOCKED => "Shop '{$shop->name}' has been TEMPORARILY BLOCKED and removed from customer ordering.",
            default => "Shop '{$shop->name}' moved to Pending Approval.",
        };

        return back()->with('status', $message);
    }

    /**
     * Quick-onboard a new Food Shop, auto-generate its default Owner/Admin account from the shop name,
     * create starter tables, and bulk-import its pasted Markdown/text menu in one step.
     */
    public function quickOnboardShop(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'shop_name' => ['required', 'string', 'min:2', 'max:140'],
            'owner_name' => ['nullable', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:600'],
            'owner_email' => ['nullable', 'email', 'max:150', 'unique:users,email'],
            'owner_password' => ['nullable', 'string', 'min:6'],
            'pin_code' => ['nullable', 'digits:4'],
            'menu_text' => ['nullable', 'string', 'max:65000'],
        ]);

        $plainPassword = ! empty($validated['owner_password']) ? $validated['owner_password'] : 'password';
        $plainPin = ! empty($validated['pin_code']) ? $validated['pin_code'] : '1234';

        /** @var array{shop: Shop, owner: User} $created */
        $created = DB::transaction(function () use ($validated, $plainPassword, $plainPin): array {
            $shopName = trim(strip_tags($validated['shop_name']));
            $baseSlug = Str::slug($shopName) ?: 'ampara-shop';
            $slug = $baseSlug;
            $counter = 2;

            while (Shop::where('slug', $slug)->exists()) {
                $slug = "{$baseSlug}-{$counter}";
                $counter++;
            }

            $ownerEmail = ! empty($validated['owner_email'])
                ? strtolower(trim($validated['owner_email']))
                : "{$slug}@rasaampara.local";

            $emailCounter = 2;
            while (User::where('email', $ownerEmail)->exists()) {
                $ownerEmail = "{$slug}-{$emailCounter}@rasaampara.local";
                $emailCounter++;
            }

            $ownerName = ! empty($validated['owner_name'])
                ? trim(strip_tags($validated['owner_name']))
                : "{$shopName} Owner";

            $shop = Shop::create([
                'name' => $shopName,
                'slug' => $slug,
                'owner_name' => $ownerName,
                'phone' => trim(strip_tags($validated['phone'])),
                'address' => trim(strip_tags($validated['address'])),
                'description' => ! empty($validated['description']) ? trim(strip_tags($validated['description'])) : null,
                'vat_rate' => 0.00,
                'service_charge_rate' => 0.00,
                'max_cashier_discount' => 10.00,
                'status' => Shop::STATUS_ACTIVE,
                'status_reason' => null,
                'approved_at' => now(),
                'approved_by' => Auth::id(),
                'is_active' => true,
            ]);

            $adminRole = Role::firstOrCreate(
                ['name' => Role::ADMIN],
                ['label' => 'Shop Owner / Administrator']
            );

            $owner = User::create([
                'shop_id' => $shop->id,
                'role_id' => $adminRole->id,
                'name' => "{$ownerName} (Admin)",
                'email' => $ownerEmail,
                'password' => Hash::make($plainPassword),
                'pin_code' => Hash::make($plainPin),
                'is_active' => true,
            ]);

            foreach (['ONLINE-TAKEAWAY', 'T-01', 'T-02', 'T-03', 'T-04'] as $tableNo) {
                RestaurantTable::create([
                    'shop_id' => $shop->id,
                    'table_number' => $tableNo,
                    'qr_token' => (string) Str::uuid(),
                    'status' => 'vacant',
                ]);
            }

            AuditLog::create([
                'user_id' => Auth::id(),
                'event_type' => 'shop_status_changed',
                'auditable_type' => Shop::class,
                'auditable_id' => $shop->id,
                'old_values' => ['status' => null],
                'new_values' => [
                    'shop_name' => $shop->name,
                    'status' => $shop->status,
                    'is_active' => true,
                    'status_reason' => 'Quick-onboarded by Super Admin',
                ],
                'ip_address' => request()->ip(),
            ]);

            return ['shop' => $shop, 'owner' => $owner];
        });

        $importStats = ['categories_created' => 0, 'items_created' => 0, 'items_updated' => 0, 'total_parsed' => 0];
        if (! empty($validated['menu_text'])) {
            $importStats = $this->menuTextParser->importIntoShop($created['shop'], $validated['menu_text']);
        }

        return redirect()
            ->route('superadmin.shops.index')
            ->with('status', "Shop '{$created['shop']->name}' is LIVE! Created Owner account ({$created['owner']->email}) and imported {$importStats['items_created']} menu items across {$importStats['categories_created']} categories.")
            ->with('created_shop_credentials', [
                'shop_name' => $created['shop']->name,
                'storefront_url' => route('shops.menu', ['shop' => $created['shop']->slug]),
                'email' => $created['owner']->email,
                'password' => $plainPassword,
                'pin_code' => $plainPin,
                'items_created' => $importStats['items_created'],
                'categories_created' => $importStats['categories_created'],
            ]);
    }

    /**
     * Bulk-import pasted Markdown/text menu items into an existing shop from Super Admin Console.
     */
    public function importMenuForShop(Request $request, Shop $shop): RedirectResponse
    {
        $validated = $request->validate([
            'menu_text' => ['required', 'string', 'min:5', 'max:65000'],
        ]);

        $stats = $this->menuTextParser->importIntoShop($shop, $validated['menu_text']);

        if ($stats['total_parsed'] === 0) {
            return back()->withErrors([
                'menu_text' => 'No valid menu items with prices were detected. Use Markdown tables (| Item | M (Rs.) | L (Rs.) |) or "Item Name - 950" lines.',
            ]);
        }

        return back()->with(
            'status',
            "Imported into '{$shop->name}': {$stats['items_created']} new items, {$stats['items_updated']} updated items across {$stats['categories_created']} new categories."
        );
    }
}
