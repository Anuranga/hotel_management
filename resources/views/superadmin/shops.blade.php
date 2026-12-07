@extends('layouts.app')

@section('title', 'Super Admin — Shop Governance Console | AmparaFoodPortal')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-8" x-data="{ showOnboard: {{ $errors->hasAny(['shop_name', 'phone', 'address', 'owner_email', 'menu_text']) ? 'true' : 'false' }} }">
    <!-- Top Header -->
    <div class="flex flex-wrap items-center justify-between gap-4 rounded-3xl border border-slate-800 bg-slate-900 p-6 shadow-xl">
        <div>
            <span class="rounded-full border border-amber-500/30 bg-amber-500/10 px-3 py-1 text-xs font-extrabold uppercase tracking-wider text-amber-300">
                AmparaFoodPortal &bull; Platform Super Administrator
            </span>
            <h1 class="mt-2 text-2xl font-extrabold text-white">Food Shop Approval &amp; Governance Console</h1>
            <p class="mt-1 text-xs text-slate-400">
                Review newly registered food shops, quick-onboard shops with bulk pasted menus, approve shops to go live, or temporarily block non-compliant shops.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="showOnboard = !showOnboard"
                    class="rounded-xl bg-amber-500 px-4 py-2.5 text-xs font-extrabold text-slate-950 shadow transition hover:bg-amber-400">
                ⚡ Quick Onboard Shop + Paste Menu
            </button>
            <a href="{{ route('home') }}"
               class="rounded-xl border border-slate-700 bg-slate-800 px-4 py-2.5 text-xs font-bold text-slate-200 transition hover:border-amber-500">
                View Public Portal &rarr;
            </a>
        </div>
    </div>

    @if (session('created_shop_credentials'))
        @php
            $creds = session('created_shop_credentials');
        @endphp
        <div class="mt-5 rounded-3xl border border-emerald-500/50 bg-emerald-500/10 p-5 text-xs text-emerald-100 shadow-lg">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <span class="rounded-full bg-emerald-500 px-2.5 py-0.5 text-[10px] font-extrabold uppercase text-slate-950">New Shop Live &amp; Ready</span>
                    <h2 class="mt-1.5 text-lg font-extrabold text-white">{{ $creds['shop_name'] }} — Default Admin Credentials</h2>
                    <div class="mt-2 grid gap-1.5 font-mono text-xs sm:grid-cols-3">
                        <div class="rounded-xl bg-slate-950/70 px-3 py-2">Email: <strong class="text-amber-300">{{ $creds['email'] }}</strong></div>
                        <div class="rounded-xl bg-slate-950/70 px-3 py-2">Password: <strong class="text-amber-300">{{ $creds['password'] }}</strong></div>
                        <div class="rounded-xl bg-slate-950/70 px-3 py-2">Admin PIN: <strong class="text-amber-300">{{ $creds['pin_code'] }}</strong></div>
                    </div>
                    <p class="mt-2 text-emerald-200">
                        Imported <strong>{{ $creds['items_created'] }}</strong> items across <strong>{{ $creds['categories_created'] }}</strong> categories.
                    </p>
                </div>
                <a href="{{ $creds['storefront_url'] }}" target="_blank"
                   class="rounded-xl bg-emerald-500 px-4 py-2.5 text-xs font-extrabold text-slate-950 shadow hover:bg-emerald-400">
                    Open Live Menu &rarr;
                </a>
            </div>
        </div>
    @endif

    <!-- Collapsible Quick Onboard Shop + Bulk Menu Importer -->
    <div x-show="showOnboard" x-cloak x-transition class="mt-6 rounded-3xl border border-amber-500/40 bg-slate-900 p-6 shadow-2xl">
        <div class="flex items-center justify-between border-b border-slate-800 pb-3">
            <div>
                <h2 class="text-base font-extrabold text-amber-400">⚡ Quick Onboard Shop &amp; Bulk Import Menu Text</h2>
                <p class="text-xs text-slate-400">Creates an active shop, auto-generates its default Shop Owner/Admin login from the shop name, and imports Markdown tables (M/L or Single Price) or plain text lists.</p>
            </div>
            <button type="button" @click="showOnboard = false" class="rounded-lg bg-slate-800 px-2.5 py-1 text-xs text-slate-300 hover:text-white">Close &times;</button>
        </div>

        <form method="POST" action="{{ route('superadmin.shops.quick-onboard') }}" class="mt-5 space-y-4 text-xs">
            @csrf
            <div class="grid gap-3 sm:grid-cols-3">
                <div>
                    <label class="block font-bold uppercase tracking-wider text-slate-400">Shop Name *</label>
                    <input type="text" name="shop_name" value="{{ old('shop_name') }}" required placeholder="e.g., Kasara"
                           class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white">
                </div>
                <div>
                    <label class="block font-bold uppercase tracking-wider text-slate-400">Phone *</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" required placeholder="e.g., 0637284050"
                           class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white">
                </div>
                <div>
                    <label class="block font-bold uppercase tracking-wider text-slate-400">Ampara Address *</label>
                    <input type="text" name="address" value="{{ old('address', 'Ampara Town') }}" required placeholder="e.g., Main Street, Ampara"
                           class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white">
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-4">
                <div>
                    <label class="block font-bold uppercase tracking-wider text-slate-400">Owner Name (Optional)</label>
                    <input type="text" name="owner_name" value="{{ old('owner_name') }}" placeholder="Auto: <Shop Name> Owner"
                           class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-white">
                </div>
                <div>
                    <label class="block font-bold uppercase tracking-wider text-slate-400">Default Admin Email (Optional)</label>
                    <input type="email" name="owner_email" value="{{ old('owner_email') }}" placeholder="Auto: shop-slug@rasaampara.local"
                           class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-white">
                </div>
                <div>
                    <label class="block font-bold uppercase tracking-wider text-slate-400">Default Password (Optional)</label>
                    <input type="text" name="owner_password" value="{{ old('owner_password') }}" placeholder="Default: password"
                           class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-white">
                </div>
                <div>
                    <label class="block font-bold uppercase tracking-wider text-slate-400">4-Digit Admin PIN (Optional)</label>
                    <input type="text" inputmode="numeric" name="pin_code" value="{{ old('pin_code') }}" maxlength="4" placeholder="Default: 1234"
                           class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 font-mono text-white">
                </div>
            </div>

            <div>
                <label class="block font-bold uppercase tracking-wider text-amber-400">Paste Menu Text (Markdown Tables, M/L Sizes, or "Item - Price" Lines)</label>
                <textarea name="menu_text" rows="10"
                          placeholder="### Rice Varieties&#10;| Item | M (Rs.) | L (Rs.) |&#10;| Vegetable Rice | 500 | 700 |&#10;| Chicken Rice | 600 | 1000 |"
                          class="mt-1 w-full rounded-2xl border border-slate-700 bg-slate-950 p-3.5 font-mono text-xs text-white focus:border-amber-500 focus:outline-none">{{ old('menu_text') }}</textarea>
            </div>

            <button type="submit" class="rounded-2xl bg-emerald-500 px-6 py-3 text-sm font-extrabold text-slate-950 shadow-lg transition hover:bg-emerald-400">
                ✓ Create Shop, Auto-Create Admin Account &amp; Import All Menu Items
            </button>
        </form>
    </div>

    <!-- Summary KPI Cards -->
    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-6">
        <div class="rounded-2xl border border-slate-800 bg-slate-900 p-4">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Shops</div>
            <div class="mt-1 text-2xl font-extrabold text-white">{{ $counts['total'] }}</div>
        </div>
        <div class="rounded-2xl border border-amber-500/30 bg-amber-500/10 p-4">
            <div class="text-[11px] font-bold uppercase tracking-wider text-amber-300">Pending Approval</div>
            <div class="mt-1 text-2xl font-extrabold text-amber-300">{{ $counts['pending'] }}</div>
        </div>
        <div class="rounded-2xl border border-emerald-500/30 bg-emerald-500/10 p-4">
            <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-300">Active (Live)</div>
            <div class="mt-1 text-2xl font-extrabold text-emerald-300">{{ $counts['active'] }}</div>
        </div>
        <div class="rounded-2xl border border-slate-700 bg-slate-900 p-4">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Inactive</div>
            <div class="mt-1 text-2xl font-extrabold text-slate-200">{{ $counts['inactive'] }}</div>
        </div>
        <div class="rounded-2xl border border-rose-500/30 bg-rose-500/10 p-4">
            <div class="text-[11px] font-bold uppercase tracking-wider text-rose-300">Blocked</div>
            <div class="mt-1 text-2xl font-extrabold text-rose-300">{{ $counts['blocked'] }}</div>
        </div>
        <div class="rounded-2xl border border-sky-500/30 bg-sky-500/10 p-4">
            <div class="text-[11px] font-bold uppercase tracking-wider text-sky-300">Settled Volume</div>
            <div class="mt-1 text-lg font-extrabold text-sky-300">LKR {{ number_format($counts['settled_revenue'], 0) }}</div>
            <div class="text-[10px] text-slate-400">{{ $counts['total_orders'] }} total orders</div>
        </div>
    </div>

    <!-- Filter Bar & Search -->
    <div class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-800 bg-slate-900 p-4">
        <div class="flex flex-wrap gap-2">
            @php
                $filters = [
                    'all' => 'All Shops (' . $counts['total'] . ')',
                    'pending_approval' => 'Pending Approval (' . $counts['pending'] . ')',
                    'active' => 'Active (' . $counts['active'] . ')',
                    'inactive' => 'Inactive (' . $counts['inactive'] . ')',
                    'blocked' => 'Blocked (' . $counts['blocked'] . ')',
                ];
            @endphp
            @foreach ($filters as $key => $label)
                <a href="{{ route('superadmin.shops.index', ['status' => $key, 'q' => $search]) }}"
                   class="rounded-xl px-3.5 py-2 text-xs font-bold transition {{ $statusFilter === $key ? 'bg-amber-500 text-slate-950' : 'bg-slate-800 text-slate-300 hover:bg-slate-700' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('superadmin.shops.index') }}" class="flex items-center gap-2">
            <input type="hidden" name="status" value="{{ $statusFilter }}">
            <input type="text" name="q" value="{{ $search }}" placeholder="Search shop, owner, phone..."
                   class="w-56 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-white focus:border-amber-500 focus:outline-none">
            <button type="submit" class="rounded-xl bg-slate-800 px-3.5 py-2 text-xs font-bold text-slate-200 hover:bg-amber-500 hover:text-slate-950">
                Search
            </button>
        </form>
    </div>

    <!-- Registered Shops List -->
    <div class="mt-6 space-y-4">
        @forelse ($shops as $shop)
            @php
                $badgeClass = match ($shop->status) {
                    \App\Models\Shop::STATUS_ACTIVE => 'border-emerald-500/40 bg-emerald-500/15 text-emerald-300',
                    \App\Models\Shop::STATUS_PENDING => 'border-amber-500/40 bg-amber-500/15 text-amber-300',
                    \App\Models\Shop::STATUS_BLOCKED => 'border-rose-500/40 bg-rose-500/15 text-rose-300',
                    default => 'border-slate-600 bg-slate-800 text-slate-300',
                };
            @endphp
            <div class="rounded-3xl border border-slate-800 bg-slate-900 p-6 shadow-lg">
                <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-start">
                    <div class="space-y-2">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <span class="rounded-full border px-3 py-0.5 text-[11px] font-extrabold uppercase tracking-wider {{ $badgeClass }}">
                                {{ $shop->statusLabel() }}
                            </span>
                            <span class="font-mono text-xs text-slate-400">/{{ $shop->slug }}</span>
                            <span class="text-xs text-slate-500">&bull; Registered {{ $shop->created_at?->diffForHumans() }}</span>
                        </div>

                        <h2 class="text-xl font-extrabold text-white">{{ $shop->name }}</h2>

                        <div class="flex flex-wrap gap-x-5 gap-y-1 text-xs text-slate-400">
                            <span>Owner: <strong class="text-slate-200">{{ $shop->owner_name }}</strong></span>
                            <span>Phone: <strong class="font-mono text-slate-200">{{ $shop->phone }}</strong></span>
                            <span>Address: <strong class="text-slate-200">{{ $shop->address }}</strong></span>
                        </div>

                        <div class="flex flex-wrap gap-2 pt-1 text-[11px]">
                            <span class="rounded-lg border border-slate-800 bg-slate-950 px-2.5 py-1 text-slate-300">
                                Menu Items: <strong class="text-amber-400">{{ $shop->menu_items_count }}</strong>
                            </span>
                            <span class="rounded-lg border border-slate-800 bg-slate-950 px-2.5 py-1 text-slate-300">
                                Team Accounts: <strong class="text-sky-400">{{ $shop->users_count }}</strong>
                            </span>
                            <span class="rounded-lg border border-slate-800 bg-slate-950 px-2.5 py-1 text-slate-300">
                                Total Orders: <strong class="text-emerald-400">{{ $shop->orders_count }}</strong>
                            </span>
                            @if ($shop->approved_at)
                                <span class="rounded-lg border border-slate-800 bg-slate-950 px-2.5 py-1 text-slate-400">
                                    Approved: {{ $shop->approved_at->format('Y-m-d H:i') }}
                                </span>
                            @endif
                        </div>

                        @if ($shop->status_reason)
                            <div class="mt-2 rounded-xl border border-rose-500/30 bg-rose-500/10 px-3 py-2 text-xs text-rose-200">
                                <strong>Governance Note / Reason:</strong> {{ $shop->status_reason }}
                            </div>
                        @endif
                    </div>

                    <!-- Governance Controls -->
                    <div class="flex w-full flex-col gap-2.5 lg:w-80">
                        @if ($shop->status !== \App\Models\Shop::STATUS_ACTIVE)
                            <form method="POST" action="{{ route('superadmin.shops.status', $shop) }}"
                                  data-confirm-type="success"
                                  data-confirm-badge="Super Admin Approval"
                                  data-confirm-title="Approve &amp; Activate {{ $shop->name }}?"
                                  data-confirm-message="This shop will become immediately visible on AmparaFoodPortal and able to receive online and dine-in orders."
                                  data-confirm-button="Yes, Approve &amp; Go Live">
                                @csrf
                                <input type="hidden" name="status" value="active">
                                <button type="submit"
                                        class="w-full rounded-xl bg-emerald-500 px-4 py-2.5 text-xs font-extrabold text-slate-950 shadow transition hover:bg-emerald-400">
                                    ✓ {{ $shop->status === \App\Models\Shop::STATUS_PENDING ? 'Approve & Activate Shop' : ($shop->status === \App\Models\Shop::STATUS_BLOCKED ? 'Unblock & Reactivate Shop' : 'Activate Shop') }}
                                </button>
                            </form>
                        @endif

                        @if ($shop->status === \App\Models\Shop::STATUS_ACTIVE)
                            <form method="POST" action="{{ route('superadmin.shops.status', $shop) }}"
                                  data-confirm-type="warning"
                                  data-confirm-badge="Deactivate Shop"
                                  data-confirm-title="Set {{ $shop->name }} to Inactive?"
                                  data-confirm-message="The shop will be hidden from the public portal and paused from receiving new customer orders until reactivated."
                                  data-confirm-button="Yes, Set Inactive">
                                @csrf
                                <input type="hidden" name="status" value="inactive">
                                <input type="hidden" name="status_reason" value="Temporarily set inactive by Super Admin.">
                                <button type="submit"
                                        class="w-full rounded-xl border border-amber-500/40 bg-amber-500/15 px-4 py-2 text-xs font-extrabold text-amber-300 transition hover:bg-amber-500 hover:text-slate-950">
                                    ⏸ Set Inactive
                                </button>
                            </form>
                        @endif

                        @if ($shop->status !== \App\Models\Shop::STATUS_BLOCKED)
                            <form method="POST" action="{{ route('superadmin.shops.status', $shop) }}" class="space-y-2 rounded-2xl border border-rose-500/25 bg-slate-950 p-3"
                                  data-confirm-type="danger"
                                  data-confirm-badge="Temporary Block"
                                  data-confirm-title="Temporarily Block {{ $shop->name }}?"
                                  data-confirm-message="Blocking immediately removes this shop from the public portal and prevents all customer orders until unblocked by a Super Admin."
                                  data-confirm-button="Yes, Temporarily Block Shop">
                                @csrf
                                <input type="hidden" name="status" value="blocked">
                                <input type="text" name="status_reason" required maxlength="500"
                                       placeholder="Block reason (e.g., Verification pending, policy review)"
                                       class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-1.5 text-xs text-white focus:border-rose-500 focus:outline-none">
                                <button type="submit"
                                        class="w-full rounded-xl bg-rose-600 px-4 py-2 text-xs font-extrabold text-white transition hover:bg-rose-500">
                                    ⛔ Temporarily Block Shop
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="rounded-3xl border border-slate-800 bg-slate-900 p-10 text-center text-sm text-slate-400">
                No food shops match the selected filter.
            </div>
        @endforelse
    </div>

    <!-- Recent Governance Audit Log -->
    @if ($recentAuditLogs->isNotEmpty())
        <div class="mt-10 rounded-3xl border border-slate-800 bg-slate-900 p-6 shadow-xl">
            <h2 class="text-sm font-extrabold uppercase tracking-wider text-amber-400">Recent Shop Governance Audit Trail</h2>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-slate-800 text-[11px] uppercase text-slate-400">
                        <tr>
                            <th class="py-2 pr-4">Timestamp</th>
                            <th class="py-2 pr-4">Super Admin</th>
                            <th class="py-2 pr-4">Shop</th>
                            <th class="py-2 pr-4">Transition</th>
                            <th class="py-2">Reason / Note</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/70 text-slate-300">
                        @foreach ($recentAuditLogs as $log)
                            <tr>
                                <td class="py-2.5 pr-4 font-mono text-[11px] text-slate-400">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                                <td class="py-2.5 pr-4 font-semibold text-white">{{ $log->user?->name ?? 'System' }}</td>
                                <td class="py-2.5 pr-4">{{ $log->new_values['shop_name'] ?? ('Shop #' . $log->auditable_id) }}</td>
                                <td class="py-2.5 pr-4">
                                    <span class="text-slate-400">{{ $log->old_values['status'] ?? '—' }}</span>
                                    &rarr;
                                    <strong class="text-amber-300">{{ $log->new_values['status'] ?? '—' }}</strong>
                                </td>
                                <td class="py-2.5 text-slate-400">{{ $log->new_values['status_reason'] ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
