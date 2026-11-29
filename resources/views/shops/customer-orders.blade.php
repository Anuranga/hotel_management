@extends('layouts.app')

@section('title', 'Track My Food Orders — Ampara Food Portal')

@section('content')
<div class="mx-auto max-w-4xl px-4 py-8">
    <div class="rounded-3xl border border-slate-800 bg-slate-900 p-6 shadow-xl">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-800 pb-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-amber-400">Ampara Food Portal &bull; Live Customer Order Tracker</span>
                <h1 class="mt-1 text-2xl font-extrabold text-white">Track Your Pending, Processing &amp; Takeaway Orders</h1>
                <p class="text-xs text-slate-400">Enter your mobile phone number or Order ID to view real-time preparation status and your itemized bill.</p>
            </div>
            <a href="{{ route('home') }}" class="rounded-xl border border-slate-700 bg-slate-800 px-4 py-2 text-xs font-bold text-slate-200 hover:border-amber-500">
                &larr; Browse Ampara Food Shops
            </a>
        </div>

        <form method="GET" action="{{ route('customer.orders') }}" class="mt-5 grid gap-3 sm:grid-cols-12">
            <div class="sm:col-span-6">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-400">Your Mobile Phone Number</label>
                <input type="tel" name="phone" value="{{ $searchPhone }}" placeholder="e.g., 0771234567"
                       class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white">
            </div>
            <div class="sm:col-span-3">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-400">Or Order ID #</label>
                <input type="number" name="order_id" value="{{ $searchOrderId }}" placeholder="e.g., 1"
                       class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white">
            </div>
            <div class="flex items-end sm:col-span-3">
                <button type="submit" class="w-full rounded-xl bg-amber-500 py-2.5 text-sm font-extrabold text-slate-950 shadow hover:bg-amber-400">
                    🔎 Find My Orders
                </button>
            </div>
        </form>
    </div>

    <div class="mt-6 space-y-4">
        @forelse ($orders as $ord)
            @php
                $allReady = $ord->batches->isNotEmpty() && $ord->batches->every(fn ($b) => in_array($b->status, ['ready', 'delivered'], true));
            @endphp
            <div class="rounded-3xl border border-slate-800 bg-slate-900 p-5 shadow-xl">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-800 pb-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-lg bg-amber-500 px-3 py-1 text-xs font-extrabold text-slate-950">
                                {{ $ord->shop?->name ?? 'Ampara Food Shop' }}
                            </span>
                            <span class="rounded-lg border border-slate-700 bg-slate-950 px-2.5 py-1 font-mono text-xs font-bold text-white">
                                Order #{{ $ord->id }}
                            </span>
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-extrabold uppercase {{ ($ord->order_type ?? 'dine_in') === 'takeaway' ? 'bg-sky-500/20 text-sky-300' : 'bg-purple-500/20 text-purple-300' }}">
                                {{ ($ord->order_type ?? 'dine_in') === 'takeaway' ? '🛍️ Online / Takeaway' : '🍽️ Dine-In (' . ($ord->restaurantTable?->table_number ?? 'Table') . ')' }}
                            </span>
                        </div>
                        <div class="mt-2 text-xs text-slate-400">
                            Customer: <span class="font-bold text-white">{{ $ord->customer_name }}</span> &bull; Placed {{ $ord->created_at?->diffForHumans() }}
                        </div>
                    </div>

                    <div class="text-right">
                        @if ($ord->order_status === 'pending_confirmation')
                            <span class="inline-block rounded-full bg-amber-500/20 border border-amber-500/40 px-3 py-1 text-xs font-extrabold text-amber-300">
                                ⏳ Pending Shop Owner Acceptance
                            </span>
                        @elseif ($ord->order_status === 'confirmed' && ! $allReady)
                            <span class="inline-block rounded-full bg-sky-500/20 border border-sky-500/40 px-3 py-1 text-xs font-extrabold text-sky-300">
                                ✓ Accepted by Shop — Sent to Kitchen
                            </span>
                        @elseif ($ord->order_status === 'preparing' && ! $allReady)
                            <span class="inline-block rounded-full bg-purple-500/20 border border-purple-500/40 px-3 py-1 text-xs font-extrabold text-purple-300">
                                🔥 Kitchen Processing / Preparing Food
                            </span>
                        @elseif (($allReady || $ord->order_status === 'served') && $ord->order_status !== 'settled')
                            <span class="inline-block rounded-full bg-emerald-500/20 border border-emerald-500/40 px-3 py-1 text-xs font-extrabold text-emerald-300">
                                🍱 Food Completed — At Cashier for Takeaway / Billing
                            </span>
                        @elseif ($ord->order_status === 'settled')
                            <span class="inline-block rounded-full bg-emerald-500 px-3 py-1 text-xs font-extrabold text-slate-950">
                                ✓ Completed &amp; Ready for Takeaway / Settled
                            </span>
                        @else
                            <span class="inline-block rounded-full bg-rose-500/20 px-3 py-1 text-xs font-extrabold text-rose-300">
                                {{ strtoupper($ord->order_status) }}
                            </span>
                        @endif

                        <div class="mt-1.5 text-sm font-extrabold text-amber-400">
                            Bill Total: LKR {{ number_format((float) $ord->grand_total, 2) }}
                        </div>
                    </div>
                </div>

                <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                    <div class="text-xs text-slate-300">
                        @foreach ($ord->batches as $b)
                            @foreach ($b->items as $it)
                                <span class="mr-2 inline-block rounded-lg bg-slate-950 px-2.5 py-1 text-xs">
                                    <strong>{{ $it->quantity }}&times;</strong> {{ $it->menuItem?->name }}
                                </span>
                            @endforeach
                        @endforeach
                    </div>

                    <a href="{{ route('order.live-status', ['order' => $ord->id]) }}"
                       class="rounded-xl bg-amber-500 px-4 py-2 text-xs font-extrabold text-slate-950 shadow transition hover:bg-amber-400">
                        Open Live Status &amp; Full Bill &rarr;
                    </a>
                </div>
            </div>
        @empty
            <div class="rounded-3xl border border-slate-800 bg-slate-900 p-10 text-center">
                <p class="text-sm font-bold text-slate-300">No matching orders found yet.</p>
                <p class="mt-1 text-xs text-slate-400">Enter the mobile number you used when ordering or select a food shop from the portal to place a new order.</p>
            </div>
        @endforelse
    </div>
</div>
@endsection
