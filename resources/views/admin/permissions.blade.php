@extends('layouts.app')

@section('title', 'User Permissions Control Panel — ' . config('hotel.name'))

@section('content')
<div class="mx-auto max-w-7xl px-4 py-6 sm:py-8">
    <!-- Top Header -->
    <div class="flex flex-wrap items-center justify-between gap-4 rounded-3xl border border-slate-800 bg-slate-900 p-6 shadow-xl">
        <div>
            <span class="rounded-full border border-amber-500/30 bg-amber-500/10 px-3 py-1 text-xs font-extrabold uppercase tracking-wider text-amber-300">
                {{ $isSuperAdmin ? 'Platform Super Admin' : ($viewer->shop?->name ?? 'Shop Owner') }} &bull; Access &amp; Permission Controller
            </span>
            <h1 class="mt-2 text-2xl font-extrabold text-white">User Permissions Control Panel</h1>
            <p class="mt-1 max-w-3xl text-xs leading-relaxed text-slate-400">
                Fine-tune exactly what each staff member can do. By default, <strong>Cashiers</strong> can view all incoming shop orders, confirm &amp; print bills, mark orders completed, and collect payments — <em>without</em> editing/deleting items or viewing financial reports. For shops where a Cashier acts as a partial manager, toggle individual permissions below.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($isSuperAdmin)
                <a href="{{ route('superadmin.shops.index') }}"
                   class="rounded-xl border border-slate-700 bg-slate-800 px-4 py-2 text-xs font-bold text-slate-200 hover:border-amber-500">
                    &larr; Super Admin Shops
                </a>
            @else
                <a href="{{ route('admin.reports', ['tab' => 'staff']) }}"
                   class="rounded-xl border border-slate-700 bg-slate-800 px-4 py-2 text-xs font-bold text-slate-200 hover:border-amber-500">
                    &larr; Back to My Staff
                </a>
            @endif
        </div>
    </div>

    @if ($isSuperAdmin && $shops->isNotEmpty())
        <form method="GET" action="{{ route('admin.permissions.index') }}" class="mt-5 flex flex-wrap items-center gap-3 rounded-2xl border border-slate-800 bg-slate-900 p-4 text-xs">
            <label class="font-bold uppercase tracking-wider text-slate-400">Filter by Shop:</label>
            <select name="shop_id" onchange="this.form.submit()" class="rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2 text-white">
                <option value="0">All Registered Shops ({{ $shops->count() }})</option>
                @foreach ($shops as $s)
                    <option value="{{ $s->id }}" @selected($selectedShopId === $s->id)>{{ $s->name }}</option>
                @endforeach
            </select>
        </form>
    @endif

    <!-- User Permission Cards -->
    <div class="mt-6 space-y-5">
        @forelse ($users as $u)
            @php
                $effective = $u->resolvedPermissions();
                $isOwnerRow = $u->hasRole(\App\Models\Role::ADMIN);
            @endphp
            <div class="rounded-3xl border border-slate-800 bg-slate-900 p-5 shadow-xl sm:p-6"
                 x-data="{
                     perms: @js($effective),
                     applyPreset(preset) {
                         const presets = {
                             cashier_standard: { view_orders: true, confirm_orders: true, mark_order_completed: true, process_payments: true, edit_orders: false, manage_kitchen: false, view_reports: false, manage_menu_staff: false },
                             cashier_partial_mgr: { view_orders: true, confirm_orders: true, mark_order_completed: true, process_payments: true, edit_orders: true, manage_kitchen: true, view_reports: false, manage_menu_staff: false },
                             kitchen_only: { view_orders: true, confirm_orders: false, mark_order_completed: true, process_payments: false, edit_orders: false, manage_kitchen: true, view_reports: false, manage_menu_staff: false },
                             full_manager: { view_orders: true, confirm_orders: true, mark_order_completed: true, process_payments: true, edit_orders: true, manage_kitchen: true, view_reports: true, manage_menu_staff: true }
                         };
                         if (presets[preset]) {
                             this.perms = { ...presets[preset] };
                         }
                     }
                 }">
                <form method="POST" action="{{ route('admin.permissions.update', $u) }}">
                    @csrf
                    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-800 pb-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-base font-extrabold text-white">{{ $u->name }}</span>
                                <span class="rounded-full bg-amber-500/15 px-2.5 py-0.5 text-[10px] font-extrabold uppercase text-amber-300">
                                    {{ $u->role?->label ?? $u->role?->name }}
                                </span>
                                @if ($u->shop)
                                    <span class="rounded-full border border-slate-700 bg-slate-950 px-2.5 py-0.5 text-[10px] font-semibold text-slate-300">
                                        🏪 {{ $u->shop->name }}
                                    </span>
                                @endif
                                @if (is_array($u->permissions))
                                    <span class="rounded-full bg-sky-500/15 px-2 py-0.5 text-[10px] font-bold text-sky-300">
                                        Custom Overrides Active
                                    </span>
                                @endif
                            </div>
                            <div class="mt-1 font-mono text-xs text-slate-400">{{ $u->email }}</div>
                        </div>

                        @if (! $isOwnerRow || $isSuperAdmin)
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <label class="text-slate-400">Role:</label>
                                <select name="role_name" class="rounded-xl border border-slate-700 bg-slate-950 px-3 py-1.5 text-xs font-bold text-white">
                                    @foreach ($assignableRoles as $roleOption)
                                        @if ($roleOption->name !== 'admin' || $isSuperAdmin)
                                            <option value="{{ $roleOption->name }}" @selected($u->role?->name === $roleOption->name)>
                                                {{ $roleOption->label }}
                                            </option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    </div>

                    @if ($isOwnerRow)
                        <div class="mt-4 rounded-2xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-xs text-emerald-200">
                            <strong>Shop Owner / Administrator</strong> accounts always retain full access to all terminals, menu items, staff, and reports for their shop.
                        </div>
                    @else
                        <!-- Quick Presets -->
                        <div class="mt-4 flex flex-wrap items-center gap-2 text-[11px]">
                            <span class="font-bold uppercase tracking-wider text-slate-400">Quick Presets:</span>
                            <button type="button" @click="applyPreset('cashier_standard')"
                                    class="rounded-lg border border-emerald-500/40 bg-emerald-500/10 px-2.5 py-1 font-bold text-emerald-300 hover:bg-emerald-500 hover:text-slate-950">
                                Cashier (Orders, Confirm, Print &amp; Pay — No Reports/Edit)
                            </button>
                            <button type="button" @click="applyPreset('cashier_partial_mgr')"
                                    class="rounded-lg border border-amber-500/40 bg-amber-500/10 px-2.5 py-1 font-bold text-amber-300 hover:bg-amber-500 hover:text-slate-950">
                                Cashier + Partial Manager (No Reports)
                            </button>
                            <button type="button" @click="applyPreset('kitchen_only')"
                                    class="rounded-lg border border-sky-500/40 bg-sky-500/10 px-2.5 py-1 font-bold text-sky-300 hover:bg-sky-500 hover:text-slate-950">
                                Kitchen KDS Only
                            </button>
                            <button type="button" @click="applyPreset('full_manager')"
                                    class="rounded-lg border border-purple-500/40 bg-purple-500/10 px-2.5 py-1 font-bold text-purple-300 hover:bg-purple-500 hover:text-slate-950">
                                Full Manager
                            </button>
                        </div>

                        <!-- Permission Checkboxes Grid -->
                        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            @foreach ($availablePermissions as $permKey => $permMeta)
                                <label class="flex cursor-pointer items-start gap-2.5 rounded-2xl border p-3 transition"
                                       :class="perms['{{ $permKey }}'] ? 'border-emerald-500/40 bg-emerald-500/10' : 'border-slate-800 bg-slate-950/70 opacity-75'">
                                    <input type="checkbox"
                                           name="permissions[{{ $permKey }}]"
                                           value="1"
                                           x-model="perms['{{ $permKey }}']"
                                           class="mt-0.5 h-4 w-4 rounded border-slate-600 text-amber-500 focus:ring-amber-500">
                                    <div class="text-xs">
                                        <div class="font-bold text-white">{{ $permMeta['label'] }}</div>
                                        <div class="mt-0.5 text-[11px] leading-snug text-slate-400">{{ $permMeta['description'] }}</div>
                                    </div>
                                </label>
                            @endforeach
                        </div>

                        <div class="mt-4 flex flex-wrap items-center justify-end gap-2">
                            <button type="submit"
                                    formaction="{{ route('admin.permissions.reset', $u) }}"
                                    class="rounded-xl border border-slate-700 bg-slate-800 px-3.5 py-2 text-xs font-bold text-slate-300 hover:border-amber-500">
                                Reset to Role Default
                            </button>
                            <button type="submit"
                                    class="rounded-xl bg-amber-500 px-5 py-2 text-xs font-extrabold text-slate-950 shadow transition hover:bg-amber-400">
                                ✓ Save Permissions for {{ $u->name }}
                            </button>
                        </div>
                    @endif
                </form>
            </div>
        @empty
            <div class="rounded-3xl border border-slate-800 bg-slate-900 p-10 text-center text-sm text-slate-400">
                No staff accounts found. Create staff members under <a href="{{ route('admin.reports', ['tab' => 'staff']) }}" class="font-bold text-amber-400 underline">My Staff</a> first.
            </div>
        @endforelse
    </div>
</div>
@endsection
