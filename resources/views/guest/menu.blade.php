@extends('layouts.app')

@section('title', ($shop?->name ?? config('hotel.name')) . ' — Digital Food Menu & Online / QR Ordering')

@section('content')
<!-- Instant Pure-CSS Boot Spinner (Prevents Menu Flashing Before Name/Phone Modal Loads) -->
<div id="guest-menu-boot-loader"
     class="fixed inset-0 z-[70] flex flex-col items-center justify-center bg-slate-950/95 px-6 text-center backdrop-blur-sm transition-opacity duration-200">
    <div class="h-11 w-11 animate-spin rounded-full border-4 border-slate-700 border-t-amber-500"></div>
    <p class="mt-4 text-sm font-extrabold text-white">{{ $shop?->name ?? config('hotel.name') }}</p>
    <p class="mt-1 text-xs text-slate-400">Loading digital menu...</p>
</div>
<script>
    setTimeout(function () {
        var el = document.getElementById('guest-menu-boot-loader');
        if (el) { el.style.opacity = '0'; setTimeout(function () { if (el.parentNode) el.remove(); }, 200); }
    }, 3500);
</script>

<div class="mx-auto max-w-2xl pb-32"
     x-data="guestMenuApp({
         shopId: {{ $shop?->id ?? 'null' }},
         tableId: {{ $table->id }},
         tableNumber: @js($table->table_number),
         orderType: @js(!empty($isOnlinePortalOrder) || $table->table_number === 'ONLINE-TAKEAWAY' ? 'takeaway' : 'dine_in'),
         vatRate: {{ $vatRate }},
         serviceChargeRate: {{ $serviceChargeRate }},
         initialCategory: @js($categories->first()?->slug ?? 'all'),
         oldName: @js(old('customer_name', '')),
         oldPhone: @js(old('customer_phone', '')),
         oldAddress: @js(old('delivery_address', '')),
     })"
     x-init="init()">

    <!-- Mobile Sticky Top Bar -->
    <div class="sticky top-0 z-30 border-b border-slate-800 bg-slate-950/95 px-4 py-3.5 backdrop-blur">
        <div class="flex items-center justify-between gap-2">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('home') }}" class="rounded-lg border border-slate-700 bg-slate-900 px-2 py-0.5 text-[11px] font-bold text-slate-300 hover:border-amber-500">
                        &larr; All Shops
                    </a>
                    <span class="rounded-lg bg-amber-500 px-2.5 py-0.5 text-xs font-extrabold text-slate-950"
                          x-text="orderType === 'takeaway' ? '🛍️ ONLINE / TAKEAWAY' : '🍽️ TABLE ' + tableNumber">
                    </span>
                </div>
                <h1 class="mt-1 text-lg font-extrabold text-white">{{ $shop?->name ?? config('hotel.name') }}</h1>
                @if ($shop)
                    <p class="text-[11px] text-slate-400">{{ $shop->address }} &bull; Tel: {{ $shop->phone }}</p>
                @endif
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('customer.orders') }}"
                   class="rounded-xl border border-sky-500/40 bg-sky-500/10 px-2.5 py-2 text-xs font-bold text-sky-300 hover:bg-sky-500 hover:text-slate-950">
                    🔎 My Orders
                </a>
                <button type="button"
                        @click="onboardingModal = true"
                        class="rounded-xl border border-slate-700 bg-slate-900 px-3 py-2 text-right text-xs transition hover:border-amber-500/50">
                    <span class="block text-[10px] uppercase tracking-wider text-slate-400">Customer</span>
                    <span class="font-bold text-amber-300" x-text="customerName ? customerName : 'Tap to Register'"></span>
                </button>
            </div>
        </div>

        <!-- Department Category Pills (Starters, Mains, Desserts, Beverages) -->
        <div class="mt-3 flex gap-2 overflow-x-auto pb-1 no-scrollbar">
            <button type="button"
                    @click="activeCategory = 'all'"
                    :class="activeCategory === 'all' ? 'bg-amber-500 text-slate-950 font-bold' : 'bg-slate-900 text-slate-300 border border-slate-800'"
                    class="shrink-0 rounded-full px-4 py-1.5 text-xs transition">
                All Departments
            </button>
            @foreach ($categories as $category)
                <button type="button"
                        @click="activeCategory = '{{ $category->slug }}'"
                        :class="activeCategory === '{{ $category->slug }}' ? 'bg-amber-500 text-slate-950 font-bold' : 'bg-slate-900 text-slate-300 border border-slate-800'"
                        class="shrink-0 rounded-full px-4 py-1.5 text-xs transition">
                    {{ $category->name }}
                </button>
            @endforeach
        </div>
    </div>

    <!-- Menu Items Grouped by Department -->
    <div class="space-y-8 px-4 pt-5">
        @foreach ($categories as $category)
            <section x-show="activeCategory === 'all' || activeCategory === '{{ $category->slug }}'" x-transition>
                <div class="mb-3 flex items-center justify-between border-b border-slate-800 pb-2">
                    <div>
                        <h2 class="text-base font-extrabold tracking-tight text-white">{{ $category->name }}</h2>
                        <span class="text-[11px] uppercase tracking-wider text-slate-400">
                            Station: {{ ucfirst($category->station) }}
                        </span>
                    </div>
                    <span class="rounded-full bg-slate-900 px-2.5 py-0.5 text-xs text-slate-400">
                        {{ $category->menuItems->count() }} items
                    </span>
                </div>

                <div class="space-y-3">
                    @foreach ($category->menuItems as $item)
                        @php
                            $canOrder = $item->is_available && ($item->current_stock === -1 || $item->current_stock > 0);
                            $effectivePrice = $item->effectivePrice();
                            $hasItemDiscount = (float) ($item->discount_percentage ?? 0) > 0;
                        @endphp
                        <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-4 transition {{ $canOrder ? 'hover:border-slate-700' : 'opacity-60' }}">
                            <div class="flex items-start justify-between gap-3">
                                <div class="grow">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-sm font-bold text-white">{{ $item->name }}</h3>
                                        @if ($hasItemDiscount)
                                            <span class="rounded bg-amber-500 px-1.5 py-0.5 text-[10px] font-extrabold uppercase text-slate-950">
                                                {{ number_format((float) $item->discount_percentage, 0) }}% OFF
                                            </span>
                                        @endif
                                        @if ($item->is_vat_exempt)
                                            <span class="rounded bg-emerald-500/15 px-1.5 py-0.5 text-[10px] font-semibold uppercase text-emerald-300">
                                                VAT Exempt
                                            </span>
                                        @endif
                                        @if (! $canOrder)
                                            <span class="rounded bg-rose-500/20 px-2 py-0.5 text-[10px] font-bold uppercase text-rose-300">
                                                Out of Stock
                                            </span>
                                        @elseif ($item->current_stock > 0 && $item->current_stock <= 10)
                                            <span class="rounded bg-amber-500/15 px-1.5 py-0.5 text-[10px] font-semibold text-amber-300">
                                                Only {{ $item->current_stock }} left
                                            </span>
                                        @endif
                                    </div>
                                    @if ($item->description)
                                        <p class="mt-1 text-xs leading-relaxed text-slate-400">{{ $item->description }}</p>
                                    @endif
                                    <div class="mt-2.5 flex items-center gap-2 text-sm font-extrabold text-amber-400">
                                        <span>LKR {{ number_format($effectivePrice, 2) }}</span>
                                        @if ($hasItemDiscount)
                                            <span class="text-xs font-normal text-slate-500 line-through">
                                                LKR {{ number_format((float) $item->price, 2) }}
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                @if ($canOrder)
                                    <div class="flex shrink-0 flex-col items-end gap-2">
                                        <div class="flex items-center gap-2">
                                            <button type="button"
                                                    x-show="getQty({{ $item->id }}) > 0"
                                                    @click="decrementItem({{ $item->id }})"
                                                    class="flex h-8 w-8 items-center justify-center rounded-xl border border-slate-700 bg-slate-950 text-base font-bold text-white hover:border-amber-500">
                                                &minus;
                                            </button>

                                            <span x-show="getQty({{ $item->id }}) > 0"
                                                  x-text="getQty({{ $item->id }})"
                                                  class="min-w-[1.5rem] text-center text-sm font-extrabold text-white"></span>

                                            <button type="button"
                                                    @click="incrementItem({
                                                        id: {{ $item->id }},
                                                        name: @js($item->name),
                                                        price: {{ $effectivePrice }},
                                                        isVatExempt: {{ $item->is_vat_exempt ? 'true' : 'false' }},
                                                        maxStock: {{ $item->current_stock }}
                                                    })"
                                                    class="flex h-8 items-center justify-center rounded-xl bg-amber-500 px-3 text-xs font-extrabold text-slate-950 shadow hover:bg-amber-400">
                                                <span x-show="getQty({{ $item->id }}) === 0">+ Add</span>
                                                <span x-show="getQty({{ $item->id }}) > 0">+</span>
                                            </button>
                                        </div>
                                    </div>
                                @endif
                            </div>

                            <!-- Special preparation notes input when item is in cart -->
                            <div x-show="getQty({{ $item->id }}) > 0" x-cloak class="mt-3 border-t border-slate-800/80 pt-2.5">
                                <input type="text"
                                       :value="getNotes({{ $item->id }})"
                                       @input="setNotes({{ $item->id }}, $event.target.value)"
                                       maxlength="255"
                                       placeholder="Special kitchen/bar note (e.g., less spicy, no ice, allergy info)..."
                                       class="w-full rounded-lg border border-slate-800 bg-slate-950 px-3 py-1.5 text-xs text-slate-200 placeholder-slate-500 focus:border-amber-500 focus:outline-none">
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    <!-- Bottom Sticky Cart Bar -->
    <div x-show="totalItemsCount > 0"
         x-cloak
         class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-800 bg-slate-900/95 p-4 shadow-2xl backdrop-blur">
        <div class="mx-auto flex max-w-2xl items-center justify-between gap-4">
            <div>
                <div class="text-xs text-slate-400">
                    <span class="font-bold text-white" x-text="totalItemsCount"></span> item(s) &bull; Est. Total
                </div>
                <div class="text-lg font-extrabold text-amber-400">
                    LKR <span x-text="estimatedGrandTotal.toFixed(2)"></span>
                </div>
            </div>

            <button type="button"
                    @click="cartDrawerOpen = true"
                    class="rounded-2xl bg-amber-500 px-6 py-3 text-sm font-extrabold text-slate-950 shadow-lg transition hover:bg-amber-400">
                Review &amp; Place Order &rarr;
            </button>
        </div>
    </div>

    <!-- Guest Onboarding Modal -->
    <div x-show="onboardingModal"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-4 backdrop-blur-sm">
        <div class="w-full max-w-md rounded-3xl border border-slate-800 bg-slate-900 p-6 shadow-2xl">
            <div class="flex items-center justify-between gap-2">
                <span class="rounded-full bg-amber-500/15 px-3 py-1 text-xs font-bold uppercase text-amber-300">
                    {{ $table->table_number === 'ONLINE-TAKEAWAY' ? 'Online / Takeaway Order' : 'Table ' . $table->table_number . ' Welcome' }}
                </span>
                <div class="flex items-center gap-2">
                    <a href="{{ route('home') }}"
                       class="rounded-lg border border-slate-700 bg-slate-800 px-2.5 py-1 text-xs font-semibold text-slate-300 transition hover:border-amber-500 hover:text-white">
                        &larr; Main Page
                    </a>
                    <button type="button"
                            x-show="customerName && isValidPhone(customerPhone)"
                            @click="onboardingModal = false"
                            class="text-xs text-slate-400 hover:text-white">
                        Close &times;
                    </button>
                </div>
            </div>

            <div class="mt-3">
                <span class="text-[11px] font-bold uppercase tracking-wider text-amber-400">Ordering From</span>
                <h2 class="text-xl font-extrabold text-white">{{ $shop?->name ?? config('hotel.name') }}</h2>
                @if ($shop)
                    <p class="mt-0.5 text-xs text-slate-400">{{ $shop->address }} &bull; Tel: {{ $shop->phone }}</p>
                @endif
            </div>
            <p class="mt-2 text-xs text-slate-400">
                Enter your name and mobile number to start ordering and track your live order status.
            </p>

            <div class="mt-4 space-y-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300">Your Name</label>
                    <input type="text"
                           x-model.trim="customerName"
                           maxlength="100"
                           placeholder="e.g., Kasun Perera"
                           class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white focus:border-amber-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300">Mobile Number (Sri Lanka) *</label>
                    <input type="tel"
                           x-model.trim="customerPhone"
                           maxlength="20"
                           placeholder="0771234567 or +94771234567"
                           class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white focus:border-amber-500 focus:outline-none">
                    <p x-show="customerPhone.length > 0 && !isValidPhone(customerPhone)"
                       class="mt-1 text-xs text-rose-400">
                        Format required: 07XXXXXXXX, 947XXXXXXXX, or +947XXXXXXXX
                    </p>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300">Delivery Address</label>
                    <textarea x-model.trim="deliveryAddress"
                              rows="2"
                              maxlength="500"
                              placeholder="e.g., No. 24, Main Street, Uhana, Ampara (near Clock Tower)"
                              class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white focus:border-amber-500 focus:outline-none"></textarea>
                </div>

                <button type="button"
                        @click="completeOnboarding()"
                        class="w-full rounded-xl bg-amber-500 py-3 text-sm font-extrabold text-slate-950 transition hover:bg-amber-400">
                    Continue to {{ $shop?->name ?? 'Shop' }} Menu
                </button>

                <a href="{{ route('home') }}"
                   class="block w-full rounded-xl border border-slate-700 bg-slate-950 py-2.5 text-center text-xs font-bold text-slate-300 transition hover:border-amber-500 hover:text-white">
                    &larr; Back to Main Page (Choose Another Shop)
                </a>
            </div>
        </div>
    </div>

    <!-- Slide-Over Cart & Order Submission Drawer -->
    <div x-show="cartDrawerOpen"
         x-cloak
         class="fixed inset-0 z-50 flex flex-col justify-end bg-slate-950/80 backdrop-blur-sm">
        <div @click.away="cartDrawerOpen = false"
             class="mx-auto max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-t-3xl border border-slate-800 bg-slate-900 p-6 shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-800 pb-4">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-amber-400">{{ $shop?->name ?? config('hotel.name') }}</span>
                    <h2 class="text-lg font-extrabold text-white">
                        {{ $table->table_number === 'ONLINE-TAKEAWAY' ? 'Your Online / Takeaway Order' : 'Your Table ' . $table->table_number . ' Order' }}
                    </h2>
                    <p class="text-xs text-slate-400">Initial Batch #1 &bull; Stock verified with pessimistic locking</p>
                </div>
                <button type="button" @click="cartDrawerOpen = false" class="rounded-lg bg-slate-800 px-3 py-1 text-xs text-slate-300">
                    Back to Menu
                </button>
            </div>

            <form method="POST" action="{{ route('order.place') }}" class="mt-4 space-y-5"
                  data-confirm-type="success"
                  data-confirm-badge="{{ $shop?->name ?? 'Food Shop' }} Order Confirmation"
                  data-confirm-title="Place Your Order Now?"
                  data-confirm-message="Your order will be sent as a Pending Order to the Shop Owner for acceptance, and you will see live preparation updates on your screen."
                  data-confirm-button="✓ Yes, Place My Order">
                @csrf
                @if ($shop)
                    <input type="hidden" name="shop_id" value="{{ $shop->id }}">
                @endif
                <input type="hidden" name="order_type" :value="orderType">

                <!-- Order Type Selector: Online/Takeaway vs Dine-In -->
                <div class="rounded-2xl border border-slate-800 bg-slate-950 p-3.5 space-y-3">
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-amber-400">Order Mode</label>
                    <div class="grid grid-cols-3 gap-2">
                        <button type="button"
                                @click="orderType = 'delivery'"
                                :class="orderType === 'delivery' ? 'border-amber-500 bg-amber-500 text-slate-950 font-extrabold' : 'border-slate-800 bg-slate-900 text-slate-300'"
                                class="rounded-xl border py-2.5 text-xs transition">
                            🚚 Delivery
                        </button>
                        <button type="button"
                                @click="orderType = 'takeaway'"
                                :class="orderType === 'takeaway' ? 'border-amber-500 bg-amber-500 text-slate-950 font-extrabold' : 'border-slate-800 bg-slate-900 text-slate-300'"
                                class="rounded-xl border py-2.5 text-xs transition">
                            🛍️ Takeaway
                        </button>
                        <button type="button"
                                @click="orderType = 'dine_in'"
                                :class="orderType === 'dine_in' ? 'border-amber-500 bg-amber-500 text-slate-950 font-extrabold' : 'border-slate-800 bg-slate-900 text-slate-300'"
                                class="rounded-xl border py-2.5 text-xs transition">
                            🍽️ Dine-In
                        </button>
                    </div>

                    @if (!empty($shopTables) && $shopTables->count() > 1)
                        <div x-show="orderType === 'dine_in'">
                            <label class="block text-[11px] font-bold uppercase text-slate-400">Select Shop Table</label>
                            <select name="restaurant_table_id" x-model="selectedTableId"
                                    class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-900 px-3 py-2 text-xs font-bold text-white">
                                @foreach ($shopTables as $st)
                                    <option value="{{ $st->id }}">{{ $st->table_number === 'ONLINE-TAKEAWAY' ? 'Online / Takeaway Counter' : 'Table ' . $st->table_number }}</option>
                                @endforeach
                            </select>
                        </div>
                        <template x-if="orderType !== 'dine_in'">
                            <input type="hidden" name="restaurant_table_id" value="{{ $table->id }}">
                        </template>
                    @else
                        <input type="hidden" name="restaurant_table_id" value="{{ $table->id }}">
                    @endif
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400">Customer Name *</label>
                        <input type="text" name="customer_name" x-model="customerName" required maxlength="100"
                               class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2 text-sm text-white focus:border-amber-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400">Sri Lankan Mobile *</label>
                        <input type="tel" name="customer_phone" x-model="customerPhone" required maxlength="20"
                               pattern="^(?:0|94|\+94)?7[0-9]{8}$"
                               class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2 text-sm text-white focus:border-amber-500 focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400">
                        Delivery Address <span x-show="orderType === 'delivery'" class="text-amber-400">*</span>
                    </label>
                    <textarea name="delivery_address" x-model.trim="deliveryAddress" rows="2" maxlength="500"
                              :required="orderType === 'delivery'"
                              placeholder="Enter full delivery address &amp; landmark (e.g., No. 24, Main Street, Uhana, Ampara)"
                              class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2 text-sm text-white focus:border-amber-500 focus:outline-none"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400">Pickup Time / Special Instructions (Optional)</label>
                    <input type="text" name="delivery_notes" maxlength="255"
                           placeholder="e.g., Picking up in 20 mins / Extra gravy on mix rice..."
                           class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2 text-xs text-white focus:border-amber-500 focus:outline-none">
                </div>

                <!-- Dynamic Cart Hidden Inputs & Item List -->
                <div class="space-y-3">
                    <template x-for="(entry, index) in cartArray" :key="entry.id">
                        <div class="rounded-2xl border border-slate-800 bg-slate-950 p-3.5">
                            <input type="hidden" :name="`items[${index}][menu_item_id]`" :value="entry.id">
                            <input type="hidden" :name="`items[${index}][quantity]`" :value="entry.quantity">
                            <input type="hidden" :name="`items[${index}][notes]`" :value="entry.notes">

                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="text-sm font-bold text-white" x-text="entry.name"></div>
                                    <div class="text-xs text-slate-400">
                                        LKR <span x-text="entry.price.toFixed(2)"></span> &times; <span x-text="entry.quantity"></span>
                                    </div>
                                    <div x-show="entry.notes" class="mt-1 text-xs italic text-amber-300" x-text="'Note: ' + entry.notes"></div>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="text-sm font-extrabold text-amber-400">
                                        LKR <span x-text="(entry.price * entry.quantity).toFixed(2)"></span>
                                    </span>
                                    <div class="flex items-center gap-1">
                                        <button type="button" @click="decrementItem(entry.id)" class="h-7 w-7 rounded-lg bg-slate-800 text-xs font-bold text-white">&minus;</button>
                                        <button type="button" @click="incrementItem(entry)" class="h-7 w-7 rounded-lg bg-amber-500 text-xs font-bold text-slate-950">+</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Financial Estimate Summary -->
                <div class="rounded-2xl border border-slate-800 bg-slate-950/90 p-4 text-xs space-y-1.5">
                    <div class="flex justify-between text-slate-300">
                        <span>Gross Subtotal</span>
                        <span>LKR <span x-text="grossSubtotal.toFixed(2)"></span></span>
                    </div>
                    <div class="flex justify-between text-slate-400">
                        <span>Service Charge ({{ $serviceChargeRate }}%)</span>
                        <span>LKR <span x-text="estimatedServiceCharge.toFixed(2)"></span></span>
                    </div>
                    <div class="flex justify-between text-slate-400">
                        <span>Estimated VAT ({{ $vatRate }}%)</span>
                        <span>LKR <span x-text="estimatedVat.toFixed(2)"></span></span>
                    </div>
                    <div class="flex justify-between border-t border-slate-800 pt-2 text-sm font-extrabold text-amber-400">
                        <span>Estimated Grand Total</span>
                        <span>LKR <span x-text="estimatedGrandTotal.toFixed(2)"></span></span>
                    </div>
                </div>

                <button type="submit"
                        :disabled="cartArray.length === 0 || !customerName || !isValidPhone(customerPhone)"
                        class="w-full rounded-2xl bg-amber-500 py-3.5 text-sm font-extrabold text-slate-950 shadow-lg transition hover:bg-amber-400 disabled:cursor-not-allowed disabled:opacity-50">
                    Confirm &amp; Send Order to Table Queue
                </button>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
function guestMenuApp(config) {
    const savedName = config.oldName || localStorage.getItem('ampara_guest_name') || '';
    const savedPhone = config.oldPhone || localStorage.getItem('ampara_guest_phone') || '';
    const savedAddress = config.oldAddress || localStorage.getItem('ampara_guest_address') || '';
    const hasSavedValidGuest = Boolean(savedName && /^(?:0|94|\+94)?7[0-9]{8}$/.test(savedPhone.replace(/\s+/g, '')));

    return {
        activeCategory: 'all',
        onboardingModal: !hasSavedValidGuest,
        cartDrawerOpen: false,
        orderType: config.orderType === 'takeaway' ? 'delivery' : (config.orderType || 'delivery'),
        selectedTableId: config.tableId,
        tableNumber: config.tableNumber,
        customerName: savedName,
        customerPhone: savedPhone,
        deliveryAddress: savedAddress,
        cart: {},

        init() {
            const loader = document.getElementById('guest-menu-boot-loader');
            if (loader) {
                loader.style.opacity = '0';
                setTimeout(() => loader.remove(), 180);
            }
        },

        isValidPhone(phone) {
            return /^(?:0|94|\+94)?7[0-9]{8}$/.test((phone || '').replace(/\s+/g, ''));
        },

        completeOnboarding() {
            if (!this.customerName || !this.isValidPhone(this.customerPhone)) {
                window.hotelNotify({
                    type: 'warning',
                    title: 'Guest Details Required',
                    message: 'Please enter your name and a valid Sri Lankan mobile number (e.g., 0771234567) to continue.'
                });
                return;
            }
            try {
                localStorage.setItem('ampara_guest_name', this.customerName);
                localStorage.setItem('ampara_guest_phone', this.customerPhone);
                localStorage.setItem('ampara_guest_address', this.deliveryAddress || '');
            } catch (e) {}
            this.onboardingModal = false;
            window.hotelNotify({
                type: 'success',
                title: `Welcome, ${this.customerName}!`,
                message: 'You can now browse the menu and add items to your order.'
            });
        },

        get cartArray() {
            return Object.values(this.cart);
        },

        get totalItemsCount() {
            return this.cartArray.reduce((sum, item) => sum + item.quantity, 0);
        },

        get grossSubtotal() {
            return this.cartArray.reduce((sum, item) => sum + (item.price * item.quantity), 0);
        },

        get estimatedServiceCharge() {
            if (this.orderType === 'takeaway' || this.orderType === 'delivery') return 0;
            return Math.round(this.grossSubtotal * (config.serviceChargeRate / 100) * 100) / 100;
        },

        get estimatedVat() {
            const taxableSubtotal = this.cartArray.reduce((sum, item) => {
                return sum + (item.isVatExempt ? 0 : item.price * item.quantity);
            }, 0);
            return Math.round(taxableSubtotal * (config.vatRate / 100) * 100) / 100;
        },

        get estimatedGrandTotal() {
            return Math.round((this.grossSubtotal + this.estimatedServiceCharge + this.estimatedVat) * 100) / 100;
        },

        getQty(id) {
            return this.cart[id] ? this.cart[id].quantity : 0;
        },

        getNotes(id) {
            return this.cart[id] ? this.cart[id].notes : '';
        },

        setNotes(id, value) {
            if (this.cart[id]) {
                this.cart[id].notes = value;
            }
        },

        incrementItem(item) {
            const current = this.cart[item.id] ? this.cart[item.id].quantity : 0;
            if (item.maxStock !== -1 && current >= item.maxStock) {
                window.hotelNotify({
                    type: 'warning',
                    title: 'Stock Limit Reached',
                    message: `Only ${item.maxStock} portion(s) of "${item.name}" are currently available.`
                });
                return;
            }
            if (!this.cart[item.id]) {
                this.cart[item.id] = {
                    id: item.id,
                    name: item.name,
                    price: Number(item.price),
                    isVatExempt: Boolean(item.isVatExempt),
                    maxStock: item.maxStock,
                    quantity: 1,
                    notes: ''
                };
            } else {
                this.cart[item.id].quantity++;
            }
        },

        decrementItem(id) {
            if (!this.cart[id]) return;
            if (this.cart[id].quantity <= 1) {
                delete this.cart[id];
            } else {
                this.cart[id].quantity--;
            }
        }
    };
}
</script>
@endpush
@endsection

