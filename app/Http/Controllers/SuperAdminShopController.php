<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Shop;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SuperAdminShopController extends Controller
{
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
            Shop::STATUS_ACTIVE => "Shop '{$shop->name}' has been approved and is now LIVE on RasaAmpara.",
            Shop::STATUS_INACTIVE => "Shop '{$shop->name}' has been set to INACTIVE (hidden from public portal).",
            Shop::STATUS_BLOCKED => "Shop '{$shop->name}' has been TEMPORARILY BLOCKED and removed from customer ordering.",
            default => "Shop '{$shop->name}' moved to Pending Approval.",
        };

        return back()->with('status', $message);
    }
}
