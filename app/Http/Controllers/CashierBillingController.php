<?php

namespace App\Http\Controllers;

use App\Http\Requests\AppendOrderItemsRequest;
use App\Http\Requests\ApplyDiscountRequest;
use App\Http\Requests\SettleOrderRequest;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderBatch;
use App\Models\RestaurantTable;
use App\Services\OrderBillingService;
use App\Services\SmsReceiptService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashierBillingController extends Controller
{
    public function __construct(
        public OrderBillingService $billingService,
        public SmsReceiptService $smsReceiptService
    ) {}

    /**
     * Render the Cashier Settlement & Billing Terminal.
     */
    public function index(Request $request): View
    {
        $viewer = $request->user();
        abort_unless($viewer?->hasPermission('view_orders'), 403, 'You do not have permission to view shop orders.');
        $shop = $viewer?->shop;
        $shopId = $viewer?->shop_id;

        $activeOrders = Order::query()
            ->active()
            ->when($shopId !== null, function ($q) use ($shopId): void {
                $q->where(fn ($sub) => $sub->where('shop_id', $shopId)->orWhereNull('shop_id'));
            })
            ->with([
                'shop',
                'restaurantTable',
                'batches.items.menuItem.category',
                'discountApprover',
            ])
            ->orderByRaw("CASE WHEN order_status = 'pending_confirmation' THEN 0 WHEN bill_requested_at IS NOT NULL OR order_status = 'served' THEN 1 ELSE 2 END")
            ->orderByDesc('updated_at')
            ->get();

        $recentSettledOrders = Order::query()
            ->settled()
            ->when($shopId !== null, function ($q) use ($shopId): void {
                $q->where(fn ($sub) => $sub->where('shop_id', $shopId)->orWhereNull('shop_id'));
            })
            ->with([
                'shop',
                'restaurantTable',
                'batches.items.menuItem.category',
                'discountApprover',
            ])
            ->latest('settled_at')
            ->limit(10)
            ->get();

        $selectedOrderId = $request->integer('order_id') ?: ($activeOrders->first()?->id ?? $recentSettledOrders->first()?->id);
        $selectedOrder = null;

        if ($selectedOrderId) {
            $selectedOrder = $activeOrders->firstWhere('id', $selectedOrderId)
                ?? $recentSettledOrders->firstWhere('id', $selectedOrderId)
                ?? Order::with(['shop', 'restaurantTable', 'batches.items.menuItem.category', 'discountApprover'])->find($selectedOrderId);
        }

        $categories = Category::query()
            ->when($shopId !== null, function ($q) use ($shopId): void {
                $q->where(fn ($sub) => $sub->where('shop_id', $shopId)->orWhereNull('shop_id'));
            })
            ->active()
            ->with(['menuItems' => function ($query): void {
                $query->where('is_available', true)->orderBy('name');
            }])
            ->get();

        return view('cashier.terminal', [
            'activeOrders' => $activeOrders,
            'recentSettledOrders' => $recentSettledOrders,
            'selectedOrder' => $selectedOrder,
            'categories' => $categories,
            'viewer' => $viewer,
            'shop' => $shop,
            'maxStandardDiscount' => $shop ? (float) $shop->max_cashier_discount : (float) config('hotel.max_cashier_discount_percentage', 10.00),
            'hotelName' => $selectedOrder?->shop?->name ?? $shop?->name ?? (string) config('hotel.name', 'AmparaFoodPortal'),
        ]);
    }

    /**
     * Apply discount, service charge rate, tax/VAT rate, and extra charges to an active order.
     * Discounts > 10% require Manager/Admin PIN verification and trigger an audit_logs entry.
     */
    public function applyDiscount(ApplyDiscountRequest $request, Order $order): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();
        $discountPercentage = round((float) $validated['discount_percentage'], 2);
        $maxStandard = (float) config('hotel.max_cashier_discount_percentage', 10.00);

        $updatedOrder = DB::transaction(function () use ($request, $order, $discountPercentage, $maxStandard, $validated): Order {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedOrder->isActive()) {
                throw ValidationException::withMessages([
                    'order' => ['Cannot modify charges or discounts on a settled or cancelled order.'],
                ]);
            }

            $oldDiscountPct = (float) $lockedOrder->discount_percentage;
            $oldDiscountAmt = (float) $lockedOrder->discount_amount;
            $approverId = null;

            if ($discountPercentage > $maxStandard) {
                $authorizer = $this->billingService->verifyManagerOrAdminPin((string) ($validated['manager_pin'] ?? ''));

                if ($authorizer === null) {
                    throw ValidationException::withMessages([
                        'manager_pin' => ['Invalid Manager or Admin PIN code for discount override.'],
                    ]);
                }

                $approverId = $authorizer->id;
            }

            $vatRate = array_key_exists('vat_rate', $validated) && $validated['vat_rate'] !== null
                ? round((float) $validated['vat_rate'], 2)
                : (float) $lockedOrder->vat_rate;

            $serviceChargeRate = array_key_exists('service_charge_rate', $validated) && $validated['service_charge_rate'] !== null
                ? round((float) $validated['service_charge_rate'], 2)
                : (float) $lockedOrder->service_charge_rate;

            $extraChargeAmount = array_key_exists('extra_charge_amount', $validated) && $validated['extra_charge_amount'] !== null
                ? round((float) $validated['extra_charge_amount'], 2)
                : (float) ($lockedOrder->extra_charge_amount ?? 0.0);

            $extraChargeLabel = array_key_exists('extra_charge_label', $validated)
                ? (string) $validated['extra_charge_label']
                : $lockedOrder->extra_charge_label;

            $lockedOrder->discount_approved_by = $approverId;
            $recalculated = $this->billingService->recalculateOrder(
                $lockedOrder,
                $discountPercentage,
                $vatRate,
                $serviceChargeRate,
                $extraChargeAmount,
                $extraChargeLabel
            );

            if ($discountPercentage > $maxStandard) {
                $this->billingService->recordAudit(
                    'discount_override',
                    $recalculated,
                    [
                        'discount_percentage' => $oldDiscountPct,
                        'discount_amount' => $oldDiscountAmt,
                    ],
                    [
                        'discount_percentage' => (float) $recalculated->discount_percentage,
                        'discount_amount' => (float) $recalculated->discount_amount,
                        'approved_by_user_id' => $approverId,
                    ],
                    $approverId ?? $request->user()?->id,
                    (string) $request->ip()
                );
            }

            return $recalculated;
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Bill charges, taxes, and discount ({$updatedOrder->discount_percentage}%) updated.",
                'order' => $updatedOrder->fresh(['restaurantTable', 'discountApprover']),
            ]);
        }

        return redirect()
            ->route('cashier.billing', ['order_id' => $updatedOrder->id])
            ->with('status', "Bill charges, taxes, and discount updated for Order #{$updatedOrder->id}.");
    }

    /**
     * Allow Manager/Admin to append additional menu items at the billing counter before settlement.
     * Cashiers are strictly prevented from editing or modifying order items.
     */
    public function appendCashierItems(AppendOrderItemsRequest $request, Order $order): JsonResponse|RedirectResponse
    {
        abort_unless(
            $request->user()?->hasPermission('edit_orders'),
            403,
            'You do not have permission to edit or modify order items.'
        );

        $validated = $request->validated();

        DB::transaction(function () use ($order, $validated): void {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedOrder->isActive()) {
                throw ValidationException::withMessages([
                    'order' => ['Cannot append items to a settled or cancelled order.'],
                ]);
            }

            $nextBatchNumber = ((int) $lockedOrder->batches()->max('batch_number')) + 1;

            $batch = OrderBatch::create([
                'order_id' => $lockedOrder->id,
                'batch_number' => $nextBatchNumber,
                'status' => 'delivered',
            ]);

            $createdItems = $this->billingService->attachItemsToBatchWithLock($lockedOrder, $batch, $validated['items']);

            foreach ($createdItems as $item) {
                $item->update(['item_status' => 'served']);
            }

            $this->billingService->recalculateOrder($lockedOrder);
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Items added to Order #{$order->id} bill.",
            ]);
        }

        return redirect()
            ->route('cashier.billing', ['order_id' => $order->id])
            ->with('status', "Additional items appended to Order #{$order->id} invoice.");
    }

    /**
     * Settle and checkout an active order inside a pessimistic DB transaction,
     * reset the table to vacant, and dispatch the rate-limited SMS receipt.
     */
    public function settle(SettleOrderRequest $request, Order $order): JsonResponse|RedirectResponse
    {
        abort_unless(
            $request->user()?->hasPermission('process_payments'),
            403,
            'You do not have permission to process payments or settle orders.'
        );

        $validated = $request->validated();
        $maxStandard = (float) config('hotel.max_cashier_discount_percentage', 10.00);

        /** @var Order $settledOrder */
        $settledOrder = DB::transaction(function () use ($request, $order, $validated, $maxStandard): Order {
            $lockedOrder = Order::query()
                ->with(['batches.items.menuItem'])
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->order_status === 'settled') {
                throw ValidationException::withMessages([
                    'order' => ["Order #{$lockedOrder->id} has already been settled."],
                ]);
            }

            if ($lockedOrder->order_status === 'cancelled') {
                throw ValidationException::withMessages([
                    'order' => ["Cannot settle cancelled Order #{$lockedOrder->id}."],
                ]);
            }

            $discountPercentage = array_key_exists('discount_percentage', $validated) && $validated['discount_percentage'] !== null
                ? round((float) $validated['discount_percentage'], 2)
                : (float) $lockedOrder->discount_percentage;

            $vatRate = array_key_exists('vat_rate', $validated) && $validated['vat_rate'] !== null
                ? round((float) $validated['vat_rate'], 2)
                : (float) $lockedOrder->vat_rate;

            $serviceChargeRate = array_key_exists('service_charge_rate', $validated) && $validated['service_charge_rate'] !== null
                ? round((float) $validated['service_charge_rate'], 2)
                : (float) $lockedOrder->service_charge_rate;

            $extraChargeAmount = array_key_exists('extra_charge_amount', $validated) && $validated['extra_charge_amount'] !== null
                ? round((float) $validated['extra_charge_amount'], 2)
                : (float) ($lockedOrder->extra_charge_amount ?? 0.0);

            $extraChargeLabel = array_key_exists('extra_charge_label', $validated)
                ? (string) $validated['extra_charge_label']
                : $lockedOrder->extra_charge_label;

            $oldDiscountPct = (float) $lockedOrder->discount_percentage;
            $oldDiscountAmt = (float) $lockedOrder->discount_amount;

            if ($discountPercentage > $maxStandard) {
                $pinProvided = (string) ($validated['manager_pin'] ?? '');

                if ($pinProvided !== '') {
                    $authorizer = $this->billingService->verifyManagerOrAdminPin($pinProvided);

                    if ($authorizer === null) {
                        throw ValidationException::withMessages([
                            'manager_pin' => ['Invalid Manager or Admin PIN code for discount override.'],
                        ]);
                    }

                    $lockedOrder->discount_approved_by = $authorizer->id;
                } elseif ($lockedOrder->discount_approved_by === null || abs($discountPercentage - $oldDiscountPct) > 0.005) {
                    throw ValidationException::withMessages([
                        'manager_pin' => ["Discounts exceeding {$maxStandard}% require a valid Manager or Admin PIN code."],
                    ]);
                }
            } elseif ($discountPercentage <= $maxStandard) {
                $lockedOrder->discount_approved_by = null;
            }

            $recalculated = $this->billingService->recalculateOrder(
                $lockedOrder,
                $discountPercentage,
                $vatRate,
                $serviceChargeRate,
                $extraChargeAmount,
                $extraChargeLabel
            );

            if ($discountPercentage > $maxStandard && abs($discountPercentage - $oldDiscountPct) > 0.005) {
                $this->billingService->recordAudit(
                    'discount_override',
                    $recalculated,
                    [
                        'discount_percentage' => $oldDiscountPct,
                        'discount_amount' => $oldDiscountAmt,
                    ],
                    [
                        'discount_percentage' => (float) $recalculated->discount_percentage,
                        'discount_amount' => (float) $recalculated->discount_amount,
                        'approved_by_user_id' => $recalculated->discount_approved_by,
                    ],
                    $recalculated->discount_approved_by ?? $request->user()?->id,
                    (string) $request->ip()
                );
            }

            $recalculated->update([
                'order_status' => 'settled',
                'payment_method' => $validated['payment_method'],
                'settled_at' => now(),
            ]);

            $recalculated->batches()
                ->where('status', '!=', 'delivered')
                ->update(['status' => 'delivered']);

            $recalculated->items()
                ->where('item_status', '!=', 'cancelled')
                ->update(['item_status' => 'served']);

            $lockedTable = RestaurantTable::query()
                ->whereKey($recalculated->restaurant_table_id)
                ->lockForUpdate()
                ->first();

            if ($lockedTable !== null) {
                $hasOtherActiveOrders = Order::query()
                    ->where('restaurant_table_id', $lockedTable->id)
                    ->where('id', '!=', $recalculated->id)
                    ->active()
                    ->exists();

                if (! $hasOtherActiveOrders) {
                    $lockedTable->update(['status' => 'vacant']);
                }
            }

            return $recalculated->fresh(['restaurantTable', 'batches.items.menuItem', 'discountApprover']);
        });

        $smsResult = $this->smsReceiptService->sendReceipt($settledOrder);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Order #{$settledOrder->id} settled via ".strtoupper($settledOrder->payment_method).'.',
                'order' => $settledOrder,
                'sms_receipt' => $smsResult,
            ]);
        }

        $smsBanner = $smsResult['sent']
            ? 'Digital SMS receipt dispatched to customer.'
            : 'SMS receipt rate-limited; receipt ready for thermal print.';

        return redirect()
            ->route('cashier.billing', ['order_id' => $settledOrder->id, 'print' => 1])
            ->with('status', "Order #{$settledOrder->id} completed & delivered! {$smsBanner}");
    }

    /**
     * Cashier or Manager approves a pending order, switches status to 'preparing' (සූදානම් වෙමින් පවතී),
     * dispatches pending batches to Kitchen KDS, and optionally triggers immediate bill printing.
     */
    public function approveOrder(Request $request, Order $order): JsonResponse|RedirectResponse
    {
        abort_unless(
            $request->user()?->hasPermission('confirm_orders'),
            403,
            'You do not have permission to confirm or approve orders.'
        );

        $viewerShopId = $request->user()?->shop_id;
        if ($viewerShopId !== null && $order->shop_id !== null && $order->shop_id !== $viewerShopId) {
            abort(403, 'You can only approve orders belonging to your own shop.');
        }

        if (! $order->isActive()) {
            return $this->statusErrorResponse($request, 'Settled or cancelled orders cannot be approved.');
        }

        DB::transaction(function () use ($order): void {
            $order->batches()
                ->where('status', 'pending')
                ->update(['status' => 'confirmed']);

            $order->items()
                ->where('item_status', 'pending')
                ->update(['item_status' => 'cooking']);

            $order->update([
                'order_status' => 'preparing',
            ]);
        });

        $order->refresh();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Order #{$order->id} approved and marked as Preparing (සූදානම් වෙමින් පවතී).",
                'order' => $order,
            ]);
        }

        $params = ['order_id' => $order->id];
        if ($request->boolean('print_bill')) {
            $params['print'] = 1;
        }

        return redirect()
            ->route('cashier.billing', $params)
            ->with('status', "Order #{$order->id} approved! Status is now Preparing (සූදානම් වෙමින් පවතී) and dispatched to Kitchen.");
    }

    /**
     * Cashier or Manager marks an active order as Ready to Deliver (බෙදා හැරීමට සූදානම්).
     */
    public function markReadyToDeliver(Request $request, Order $order): JsonResponse|RedirectResponse
    {
        abort_unless(
            $request->user()?->hasPermission('mark_order_completed'),
            403,
            'You do not have permission to mark orders ready or completed.'
        );

        $viewerShopId = $request->user()?->shop_id;
        if ($viewerShopId !== null && $order->shop_id !== null && $order->shop_id !== $viewerShopId) {
            abort(403, 'You can only update orders belonging to your own shop.');
        }

        if (! $order->isActive()) {
            return $this->statusErrorResponse($request, 'Settled or cancelled orders cannot be marked ready to deliver.');
        }

        DB::transaction(function () use ($order): void {
            $order->batches()
                ->whereIn('status', ['pending', 'confirmed', 'preparing'])
                ->update(['status' => 'ready']);

            $order->items()
                ->whereIn('item_status', ['pending', 'cooking'])
                ->update(['item_status' => 'ready']);

            $order->update([
                'order_status' => 'served',
                'bill_requested_at' => $order->bill_requested_at ?? now(),
            ]);
        });

        $order->refresh();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Order #{$order->id} is now Ready to Deliver (බෙදා හැරීමට සූදානම්).",
                'order' => $order,
            ]);
        }

        return redirect()
            ->route('cashier.billing', ['order_id' => $order->id])
            ->with('status', "Order #{$order->id} marked as Ready to Deliver (බෙදා හැරීමට සූදානම්). Collect payment to mark Completed & Delivered.");
    }

    /**
     * Lightweight JSON polling endpoint for real-time Cashier/Manager/Assistant order notifications.
     */
    public function pendingAlerts(Request $request): JsonResponse
    {
        $shopId = $request->user()?->shop_id;

        $pendingOrders = Order::query()
            ->where('order_status', 'pending_confirmation')
            ->when($shopId !== null, function ($q) use ($shopId): void {
                $q->where(fn ($sub) => $sub->where('shop_id', $shopId)->orWhereNull('shop_id'));
            })
            ->with('restaurantTable')
            ->latest('id')
            ->limit(10)
            ->get();

        $readyCount = Order::query()
            ->where('order_status', 'served')
            ->when($shopId !== null, function ($q) use ($shopId): void {
                $q->where(fn ($sub) => $sub->where('shop_id', $shopId)->orWhereNull('shop_id'));
            })
            ->count();

        return response()->json([
            'pending_count' => $pendingOrders->count(),
            'ready_count' => $readyCount,
            'pending_orders' => $pendingOrders->map(static fn (Order $ord): array => [
                'id' => $ord->id,
                'customer_name' => $ord->customer_name,
                'grand_total' => number_format((float) $ord->grand_total, 2),
                'order_type' => $ord->order_type ?? 'dine_in',
                'table_number' => $ord->restaurantTable?->table_number ?? 'ONLINE',
                'created_at_human' => $ord->created_at?->diffForHumans(),
                'cashier_url' => route('cashier.billing', ['order_id' => $ord->id]),
                'staff_url' => route('staff.dashboard'),
            ])->values()->all(),
        ]);
    }

    /**
     * Return a consistent JSON or redirect error for invalid order state transitions.
     */
    private function statusErrorResponse(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 422);
        }

        return back()->withErrors(['order' => $message]);
    }
}
