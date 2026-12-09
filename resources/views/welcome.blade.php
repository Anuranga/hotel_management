@extends('layouts.app')

@section('title', 'AmparaFoodPortal — Order Fresh Food from Ampara Shops')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-6 sm:py-10"
     x-data="{
         search: '',
         selectedTag: 'all',
         matchesShop(name, address, itemsText) {
             const q = this.search.trim().toLowerCase();
             const hay = (name + ' ' + address + ' ' + itemsText).toLowerCase();
             const tagOk = this.selectedTag === 'all' || hay.includes(this.selectedTag);
             const searchOk = q === '' || hay.includes(q);
             return tagOk && searchOk;
         }
     }">

    <!-- World-Class Modern Food Portal Hero -->
    <div class="relative overflow-hidden rounded-3xl border border-slate-800 bg-gradient-to-br from-slate-900 via-slate-900 to-slate-950 p-6 shadow-2xl sm:p-10">
        <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-center">
            <div class="max-w-2xl">
                <div class="inline-flex items-center gap-2 rounded-full border border-amber-500/30 bg-amber-500/10 px-3.5 py-1 text-xs font-bold tracking-wide text-amber-300">
                    <span class="h-2 w-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    Ampara's Live Multi-Shop Food Ordering Platform
                </div>
                <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-white sm:text-5xl">
                    AmparaFoodPortal
                </h1>
                <p class="mt-3 text-sm leading-relaxed text-slate-400 sm:text-base">
                    Discover verified local food shops in Ampara. Order freshly made Rice, Mixed Rice, Kottu, Seafood &amp; Beverages with instant kitchen updates and zero hassle.
                </p>

                <!-- Instant Live Search Bar (Uber Eats / PickMe Food style) -->
                <div class="mt-5 flex flex-col gap-2.5 sm:flex-row">
                    <div class="relative grow">
                        <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-slate-400">🔍</span>
                        <input type="text"
                               x-model="search"
                               placeholder="Search shops or dishes (e.g., Mix Rice, Kottu, Lamprais, Odara)..."
                               class="w-full rounded-2xl border border-slate-700 bg-slate-950 py-3.5 pl-10 pr-4 text-sm text-white placeholder-slate-500 shadow-inner focus:border-amber-500 focus:outline-none">
                    </div>
                    <a href="{{ route('customer.orders') }}"
                       class="inline-flex min-h-[46px] shrink-0 items-center justify-center rounded-2xl border border-sky-500/50 bg-sky-500/15 px-5 py-3 text-xs font-extrabold text-sky-300 shadow transition hover:bg-sky-500 hover:text-slate-950">
                        📦 Track My Order
                    </a>
                </div>
            </div>

            <!-- Action Buttons (Mobile-Friendly Touch Targets) -->
            <div class="flex flex-wrap gap-2.5 lg:flex-col lg:items-stretch">
                @auth
                    @if (auth()->user()->hasRole('super_admin'))
                        <a href="{{ route('superadmin.shops.index') }}"
                           class="inline-flex min-h-[44px] items-center justify-center rounded-2xl bg-amber-500 px-5 py-3 text-xs font-extrabold text-slate-950 shadow-lg transition hover:bg-amber-400">
                            🛡️ Super Admin Console
                        </a>
                    @else
                        <a href="{{ auth()->user()->hasRole('cashier') ? route('cashier.billing') : (auth()->user()->hasRole('kitchen') ? route('kitchen.display') : route('staff.dashboard')) }}"
                           class="inline-flex min-h-[44px] items-center justify-center rounded-2xl bg-amber-500 px-5 py-3 text-xs font-extrabold text-slate-950 shadow-lg transition hover:bg-amber-400">
                            Open Shop Terminal ({{ auth()->user()->shop?->name ?? 'Staff' }})
                        </a>
                    @endif
                @else
                    <a href="{{ route('login') }}"
                       class="inline-flex min-h-[44px] items-center justify-center rounded-2xl bg-amber-500 px-5 py-3 text-xs font-extrabold text-slate-950 shadow-lg transition hover:bg-amber-400">
                        🔐 Shop Owner / Staff Sign-In
                    </a>
                @endauth

                <a href="{{ route('shops.register') }}"
                   class="inline-flex min-h-[44px] items-center justify-center rounded-2xl border border-amber-500/40 bg-amber-500/10 px-5 py-3 text-xs font-extrabold text-amber-300 transition hover:bg-amber-500 hover:text-slate-950">
                    🏪 Register Your Food Shop
                </a>
            </div>
        </div>

        <!-- Quick Cuisine Filter Chips -->
        <div class="mt-6 flex gap-2 overflow-x-auto pb-1">
            @php
                $tags = [
                    'all' => '🍽️ All Shops',
                    'rice' => '🍛 Rice & Mix Rice',
                    'kottu' => '🥘 Kottu & Short Eats',
                    'seafood' => '🦐 Seafood',
                    'beverage' => '🥤 Beverages',
                ];
            @endphp
            @foreach ($tags as $tagKey => $tagLabel)
                <button type="button"
                        @click="selectedTag = '{{ $tagKey }}'"
                        :class="selectedTag === '{{ $tagKey }}' ? 'bg-amber-500 text-slate-950 font-extrabold shadow' : 'border border-slate-700 bg-slate-950/80 text-slate-300 hover:border-amber-500/50'"
                        class="shrink-0 rounded-full px-4 py-2 text-xs font-semibold transition">
                    {{ $tagLabel }}
                </button>
            @endforeach
        </div>
    </div>

    <!-- AMPARA FOOD SHOPS DIRECTORY -->
    <div class="mt-8 sm:mt-10">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <span class="text-xs font-extrabold uppercase tracking-wider text-amber-400">Verified &amp; Online Now</span>
                <h2 class="text-xl font-extrabold text-white sm:text-2xl">Choose a Food Shop in Ampara</h2>
            </div>
            <span class="text-xs text-slate-400">{{ count($shops ?? []) }} active shop(s) online</span>
        </div>

        <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-2">
            @forelse ($shops ?? [] as $shopItem)
                @php
                    $previewItems = $shopItem->categories->flatMap->menuItems;
                    $searchableItems = $previewItems->pluck('name')->implode(' ') . ' ' . $shopItem->categories->pluck('name')->implode(' ') . ' ' . ($shopItem->description ?? '');
                    $maxDiscount = (float) ($previewItems->max('discount_percentage') ?? 0);
                @endphp
                <div x-show="matchesShop(@js($shopItem->name), @js($shopItem->address), @js($searchableItems))"
                     x-transition
                     class="group flex flex-col justify-between rounded-3xl border border-slate-800 bg-slate-900 p-5 shadow-xl transition duration-200 hover:-translate-y-0.5 hover:border-amber-500/60 hover:shadow-2xl sm:p-6">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center gap-1 rounded-full border border-emerald-500/30 bg-emerald-500/15 px-2.5 py-0.5 text-[10px] font-extrabold uppercase text-emerald-300">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                                        Open Now
                                    </span>
                                    @if ($maxDiscount > 0)
                                        <span class="rounded-full bg-amber-500 px-2.5 py-0.5 text-[10px] font-extrabold uppercase text-slate-950">
                                            Up to {{ number_format($maxDiscount, 0) }}% OFF
                                        </span>
                                    @endif
                                    <span class="text-xs text-slate-400">📍 {{ $shopItem->address }}</span>
                                </div>
                                <h3 class="mt-2.5 text-xl font-extrabold text-white transition group-hover:text-amber-400">{{ $shopItem->name }}</h3>
                                <p class="mt-1 text-xs leading-relaxed text-slate-400">
                                    {{ $shopItem->description ?: 'Freshly prepared Ampara meals, rice, mixed rice, kottu, and beverages.' }}
                                </p>
                            </div>
                            <div class="shrink-0 rounded-2xl border border-slate-800 bg-slate-950 px-3 py-2 text-center">
                                <div class="text-[10px] font-bold uppercase text-slate-400">Menu</div>
                                <div class="text-base font-extrabold text-amber-400">{{ $shopItem->menu_items_count }}</div>
                            </div>
                        </div>

                        <!-- Popular Master Foods Preview -->
                        <div class="mt-4 flex flex-wrap gap-1.5">
                            @foreach ($previewItems->take(5) as $previewFood)
                                <span class="rounded-xl border border-slate-800 bg-slate-950 px-2.5 py-1 text-[11px] font-semibold text-slate-200">
                                    {{ $previewFood->name }}
                                    <strong class="text-amber-400">LKR {{ number_format($previewFood->effectivePrice(), 0) }}</strong>
                                    @if ((float) $previewFood->discount_percentage > 0)
                                        <span class="ml-1 rounded bg-emerald-500/20 px-1 py-0.5 text-[9px] font-extrabold text-emerald-300">
                                            -{{ number_format((float) $previewFood->discount_percentage, 0) }}%
                                        </span>
                                    @endif
                                </span>
                            @endforeach
                        </div>
                    </div>

                    <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-slate-800 pt-4">
                        <div class="text-xs text-slate-400">
                            <span class="font-semibold text-slate-200">{{ $shopItem->owner_name }}</span> &bull;
                            <span class="font-mono">{{ $shopItem->phone }}</span>
                        </div>

                        <a href="{{ route('shops.menu', ['shop' => $shopItem->slug]) }}"
                           class="inline-flex min-h-[42px] items-center justify-center rounded-2xl bg-amber-500 px-5 py-2.5 text-xs font-extrabold text-slate-950 shadow-lg transition hover:bg-amber-400 active:scale-[0.98]">
                            Order Now &rarr;
                        </a>
                    </div>
                </div>
            @empty
                <div class="col-span-full rounded-3xl border border-slate-800 bg-slate-900 p-8 text-center text-sm text-slate-400">
                    No active food shops online right now. <a href="{{ route('shops.register') }}" class="font-bold text-amber-400 underline">Register Your Food Shop</a> to join AmparaFoodPortal.
                </div>
            @endforelse
        </div>
    </div>

    <!-- Clean Footer with Privacy Policy Link (Required for Play Store / App Store) -->
    <footer class="mt-12 flex flex-wrap items-center justify-between gap-3 border-t border-slate-800 pt-6 text-xs text-slate-500">
        <div>&copy; {{ date('Y') }} AmparaFoodPortal &bull; Ampara District Multi-Shop Food Ordering Platform</div>
        <div class="flex items-center gap-4">
            <a href="{{ route('privacy-policy') }}" class="font-semibold text-slate-400 hover:text-amber-400">Privacy Policy</a>
            <a href="{{ route('shops.register') }}" class="font-semibold text-slate-400 hover:text-amber-400">Register a Shop</a>
        </div>
    </footer>
</div>
@endsection
