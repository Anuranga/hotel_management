@extends('layouts.app')

@section('title', 'Ampara Food Portal — Multi-Shop Food Ordering, QR POS & KDS Suite')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-10" x-data="qrScannerPortal()">
    <div class="rounded-3xl border border-slate-800 bg-gradient-to-br from-slate-900 via-slate-900 to-slate-950 p-8 shadow-2xl">
        <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-center">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full border border-amber-500/30 bg-amber-500/10 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-amber-300">
                    Ampara District Multi-Shop Food Portal &amp; QR POS Suite
                </span>
                <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">
                    Ampara Food Portal
                </h1>
                <p class="mt-2 max-w-2xl text-sm text-slate-400">
                    Select any registered Ampara food shop to order Rice, Mixed Rice, Kottu, Curries &amp; Beverages online for Takeaway or Dine-In, track live kitchen preparation &amp; billing status, or register your own food shop with dedicated Manager, Staff, Kitchen &amp; Cashier accounts.
                </p>
            </div>
            <div class="flex flex-wrap gap-2.5">
                <a href="{{ route('shops.register') }}"
                   class="rounded-xl border border-amber-500 bg-amber-500/15 px-4 py-2.5 text-xs font-extrabold text-amber-300 shadow transition hover:bg-amber-500 hover:text-slate-950">
                    🏪 Register Your Food Shop
                </a>
                <a href="{{ route('customer.orders') }}"
                   class="rounded-xl border border-sky-500/50 bg-sky-500/15 px-4 py-2.5 text-xs font-extrabold text-sky-300 shadow transition hover:bg-sky-500 hover:text-slate-950">
                    🔎 Track My Order
                </a>
                <button type="button"
                        @click="openScanner()"
                        class="rounded-xl border border-emerald-500/50 bg-emerald-500/15 px-4 py-2.5 text-xs font-extrabold text-emerald-300 shadow transition hover:bg-emerald-500 hover:text-slate-950">
                    📷 Scan Table QR
                </button>
                @auth
                    <a href="{{ route('staff.dashboard') }}" class="rounded-xl bg-amber-500 px-5 py-2.5 text-xs font-extrabold text-slate-950 shadow transition hover:bg-amber-400">
                        Open Shop Terminal ({{ auth()->user()->shop?->name ?? 'Staff' }})
                    </a>
                @else
                    <a href="{{ route('login') }}" class="rounded-xl bg-amber-500 px-5 py-2.5 text-xs font-extrabold text-slate-950 shadow transition hover:bg-amber-400">
                        Shop Owner / Staff Login
                    </a>
                @endauth
            </div>
        </div>

        <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <a href="{{ route('staff.dashboard') }}" class="group rounded-2xl border border-slate-800 bg-slate-900/60 p-5 transition hover:border-amber-500/50">
                <div class="text-xs font-semibold uppercase tracking-wider text-amber-400">1. Shop Owner &amp; Staff Queue</div>
                <div class="mt-1 text-lg font-bold text-white group-hover:text-amber-300">Accept Online &amp; Table Orders</div>
                <p class="mt-1 text-xs text-slate-400">Instant audio notification when a customer places a pending order; 1-tap accept &amp; route to Kitchen.</p>
            </a>

            <a href="{{ route('kitchen.display') }}" class="group rounded-2xl border border-slate-800 bg-slate-900/60 p-5 transition hover:border-emerald-500/50">
                <div class="text-xs font-semibold uppercase tracking-wider text-emerald-400">2. Kitchen / Food Maker KDS</div>
                <div class="mt-1 text-lg font-bold text-white group-hover:text-emerald-300">Prepare &amp; Complete Food</div>
                <p class="mt-1 text-xs text-slate-400">Chef marks order as Processing (Cooking) &rarr; Food Completed (Ready) and dispatches to Cashier.</p>
            </a>

            <a href="{{ route('cashier.billing') }}" class="group rounded-2xl border border-slate-800 bg-slate-900/60 p-5 transition hover:border-sky-500/50">
                <div class="text-xs font-semibold uppercase tracking-wider text-sky-400">3. Cashier &amp; Takeaway Billing</div>
                <div class="mt-1 text-lg font-bold text-white group-hover:text-sky-300">Complete &amp; Settle Takeaway</div>
                <p class="mt-1 text-xs text-slate-400">Add extra packaging/service charges, VAT, discounts, and mark order Completed &amp; Ready for Takeaway.</p>
            </a>

            <a href="{{ route('admin.reports') }}" class="group rounded-2xl border border-slate-800 bg-slate-900/60 p-5 transition hover:border-purple-500/50">
                <div class="text-xs font-semibold uppercase tracking-wider text-purple-400">4. Shop Owner Console</div>
                <div class="mt-1 text-lg font-bold text-white group-hover:text-purple-300">Master Foods, Team &amp; Tables</div>
                <p class="mt-1 text-xs text-slate-400">Create master food items (Rice, Mix Rice, etc.), item discounts, tables, and Manager/Cashier/Kitchen staff.</p>
            </a>
        </div>
    </div>

    <!-- AMPARA FOOD SHOPS DIRECTORY (CUSTOMERS SELECT A SHOP TO ORDER ONLINE / TAKEAWAY / DINE-IN) -->
    <div class="mt-10">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <span class="text-xs font-extrabold uppercase tracking-wider text-amber-400">Customer Ordering Portal</span>
                <h2 class="text-2xl font-extrabold text-white">Select an Ampara Food Shop to Order</h2>
                <p class="text-xs text-slate-400">Choose a food shop below to view their live menu, prices, discounts, and running bill amount, then submit your order.</p>
            </div>
            <a href="{{ route('shops.register') }}"
               class="rounded-xl border border-amber-500/40 bg-amber-500/10 px-4 py-2 text-xs font-extrabold text-amber-300 hover:bg-amber-500 hover:text-slate-950">
                + Own a Food Shop in Ampara? Register Free &rarr;
            </a>
        </div>

        <div class="mt-5 grid gap-6 md:grid-cols-2">
            @forelse ($shops ?? [] as $shopItem)
                <div class="flex flex-col justify-between rounded-3xl border border-slate-800 bg-slate-900 p-6 shadow-xl transition hover:border-amber-500/60">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full bg-emerald-500/15 border border-emerald-500/30 px-2.5 py-0.5 text-[10px] font-extrabold uppercase text-emerald-300">
                                        ● Open for Online &amp; Dine-In Orders
                                    </span>
                                    <span class="text-xs text-slate-400">&bull; {{ $shopItem->address }}</span>
                                </div>
                                <h3 class="mt-2 text-xl font-extrabold text-white">{{ $shopItem->name }}</h3>
                                <p class="mt-1 text-xs leading-relaxed text-slate-400">
                                    {{ $shopItem->description ?: 'Freshly prepared Ampara meals, rice, mixed rice, kottu, and beverages.' }}
                                </p>
                            </div>
                            <div class="shrink-0 rounded-2xl border border-slate-800 bg-slate-950 px-3 py-2 text-center">
                                <div class="text-[10px] font-bold uppercase text-slate-400">Master Menu</div>
                                <div class="text-base font-extrabold text-amber-400">{{ $shopItem->menu_items_count }} Items</div>
                            </div>
                        </div>

                        <!-- Sample Master Foods Preview -->
                        <div class="mt-4 flex flex-wrap gap-1.5">
                            @foreach ($shopItem->categories->flatMap->menuItems->take(5) as $previewFood)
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
                        <div class="text-[11px] text-slate-400">
                            Owner: <span class="font-semibold text-slate-200">{{ $shopItem->owner_name }}</span> &bull; Tel: <span class="font-mono">{{ $shopItem->phone }}</span>
                        </div>

                        <a href="{{ route('shops.menu', ['shop' => $shopItem->slug]) }}"
                           class="rounded-2xl bg-amber-500 px-5 py-2.5 text-xs font-extrabold text-slate-950 shadow-lg transition hover:bg-amber-400">
                            🛍️ Select Shop &amp; Order Food &rarr;
                        </a>
                    </div>
                </div>
            @empty
                <div class="col-span-full rounded-3xl border border-slate-800 bg-slate-900 p-8 text-center text-sm text-slate-400">
                    No food shops registered yet. Click <a href="{{ route('shops.register') }}" class="font-bold text-amber-400 underline">Register Your Food Shop</a> to create the first shop!
                </div>
            @endforelse
        </div>
    </div>

    <div class="mt-10">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-bold text-white">Module A: Guest Self-Service QR Tables (Signed URLs)</h2>
                <p class="text-xs text-slate-400">Click any table below to simulate scanning its tamper-proof signed QR code on a guest smartphone.</p>
            </div>
        </div>

        <div class="mt-4 grid gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
            @forelse ($tables as $table)
                @php
                    $browserSignedUrl = $table->signedQrUrl();
                    $phoneScannableUrl = $table->scannableQrUrl();
                @endphp
                <div class="flex flex-col justify-between rounded-2xl border border-slate-800 bg-slate-900 p-5 transition hover:border-amber-500/60">
                    <div>
                        <div class="flex items-center justify-between">
                            <div>
                                <span class="block text-[10px] font-bold uppercase tracking-wider text-amber-400">{{ $table->shop?->name ?? $hotelName }}</span>
                                <span class="text-lg font-extrabold text-white">Table {{ $table->table_number }}</span>
                            </div>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold uppercase {{ $table->status === 'vacant' ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : ($table->status === 'occupied' ? 'bg-amber-500/15 text-amber-300 border border-amber-500/30' : 'bg-sky-500/15 text-sky-300 border border-sky-500/30') }}">
                                {{ $table->status }}
                            </span>
                        </div>

                        <!-- Scannable QR Code for Phone Camera / QR Scanner -->
                        <div class="mx-auto my-3 flex h-40 w-40 items-center justify-center rounded-xl bg-white p-2 shadow-inner">
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=300x300&margin=12&ecc=M&data={{ urlencode($phoneScannableUrl) }}"
                                 alt="Scan QR for Table {{ $table->table_number }}"
                                 crossorigin="anonymous"
                                 class="h-36 w-36 object-contain">
                        </div>

                        <div class="text-center text-xs text-slate-400">
                            <p class="truncate font-mono text-[10px] text-slate-500">UUID: {{ $table->qr_token }}</p>
                            @if ($table->activeOrder)
                                <p class="mt-1 font-medium text-amber-300">Active Order #{{ $table->activeOrder->id }} ({{ str_replace('_', ' ', $table->activeOrder->order_status) }})</p>
                            @else
                                <p class="mt-1 text-emerald-400">Scan with Phone or Click Below</p>
                            @endif
                        </div>
                    </div>

                    <div class="mt-3 space-y-2">
                        <a href="{{ $browserSignedUrl }}"
                           class="block w-full rounded-xl bg-amber-500 py-2 text-center text-xs font-extrabold text-slate-950 transition hover:bg-amber-400">
                            Open Menu (Table {{ $table->table_number }}) &rarr;
                        </a>

                        <button type="button"
                                @click="downloadQr(@js('https://api.qrserver.com/v1/create-qr-code/?size=300x300&margin=12&ecc=M&data=' . urlencode($phoneScannableUrl)), @js('Table-' . $table->table_number . '-QR.png'))"
                                class="block w-full rounded-xl border border-slate-700 bg-slate-950 py-1.5 text-center text-[11px] font-bold text-slate-300 transition hover:border-amber-500">
                            ⬇️ Download QR Image
                        </button>
                    </div>
                </div>
            @empty
                <div class="col-span-full rounded-2xl border border-slate-800 bg-slate-900 p-6 text-center text-sm text-slate-400">
                    No restaurant tables seeded yet. Run <code class="text-amber-300">php artisan db:seed</code>.
                </div>
            @endforelse
        </div>
    </div>

    <!-- Built-In Camera / Image QR Scanner Modal -->
    <div x-show="scannerOpen"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/85 p-4 backdrop-blur-sm">
        <div class="w-full max-w-md rounded-3xl border border-slate-800 bg-slate-900 p-6 shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <h3 class="text-base font-extrabold text-white">📷 Scan Table QR Code</h3>
                <button type="button" @click="closeScanner()" class="rounded-lg bg-slate-800 px-2.5 py-1 text-xs font-bold text-slate-300 hover:text-white">
                    Close &times;
                </button>
            </div>

            <p class="mt-2 text-xs text-slate-400">
                Use your device camera or upload a saved Table QR image to open that table's digital menu.
            </p>

            <!-- Action Buttons: Live Camera vs Image Upload -->
            <div class="mt-4 grid grid-cols-2 gap-2.5">
                <button type="button"
                        @click="startCamera()"
                        class="rounded-xl bg-amber-500 px-3 py-2.5 text-xs font-extrabold text-slate-950 shadow transition hover:bg-amber-400">
                    🎥 Start Camera
                </button>

                <label class="cursor-pointer rounded-xl border border-emerald-500/50 bg-emerald-500/15 px-3 py-2.5 text-center text-xs font-extrabold text-emerald-300 transition hover:bg-emerald-500 hover:text-slate-950">
                    🖼️ Scan QR Image File
                    <input type="file" accept="image/*" class="hidden" @change="scanImageFile($event)">
                </label>
            </div>

            <div x-show="scanError" x-cloak class="mt-3 rounded-xl border border-rose-500/40 bg-rose-500/10 px-3 py-2 text-xs text-rose-300" x-text="scanError"></div>
            <div x-show="scanStatus" x-cloak class="mt-3 rounded-xl border border-emerald-500/40 bg-emerald-500/10 px-3 py-2 text-xs font-bold text-emerald-300" x-text="scanStatus"></div>

            <div id="qr-reader" class="mt-4 min-h-[240px] overflow-hidden rounded-2xl border border-slate-800 bg-slate-950"></div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
function qrScannerPortal() {
    return {
        scannerOpen: false,
        html5QrCode: null,
        cameraRunning: false,
        scanError: '',
        scanStatus: '',

        openScanner() {
            this.scannerOpen = true;
            this.scanError = '';
            this.scanStatus = '';
            this.$nextTick(() => {
                this.startCamera();
            });
        },

        ensureInstance() {
            if (!this.html5QrCode && typeof Html5Qrcode !== 'undefined') {
                this.html5QrCode = new Html5Qrcode('qr-reader');
            }
            return this.html5QrCode;
        },

        startCamera() {
            this.scanError = '';
            this.scanStatus = 'Requesting camera access...';
            const qr = this.ensureInstance();
            if (!qr) {
                this.scanError = 'QR Scanner library failed to load.';
                this.scanStatus = '';
                return;
            }

            if (this.cameraRunning) {
                return;
            }

            qr.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 220, height: 220 } },
                (decodedText) => {
                    this.handleDecodedUrl(decodedText);
                },
                () => {}
            ).then(() => {
                this.cameraRunning = true;
                this.scanStatus = 'Camera active — point at any Table QR code.';
            }).catch((err) => {
                this.cameraRunning = false;
                this.scanStatus = '';
                this.scanError = 'Camera unavailable or permission denied. You can click "Scan QR Image File" above to upload a QR image instead.';
            });
        },

        async scanImageFile(event) {
            const file = event.target.files && event.target.files[0];
            if (!file) return;

            this.scanError = '';
            this.scanStatus = 'Decoding QR image...';

            try {
                if (this.html5QrCode && this.cameraRunning) {
                    await this.html5QrCode.stop();
                    this.cameraRunning = false;
                }

                // 1. Try native hardware-accelerated BarcodeDetector first (Chrome/Edge/Android)
                if ('BarcodeDetector' in window) {
                    try {
                        const detector = new BarcodeDetector({ formats: ['qr_code'] });
                        const bitmap = await createImageBitmap(file);
                        const barcodes = await detector.detect(bitmap);
                        if (barcodes && barcodes.length > 0 && barcodes[0].rawValue) {
                            this.handleDecodedUrl(barcodes[0].rawValue);
                            return;
                        }
                    } catch (nativeErr) {}
                }

                // 2. Fallback to Html5Qrcode file scanner
                const qr = this.ensureInstance();
                if (!qr) throw new Error('Scanner unavailable');
                const decodedText = await qr.scanFile(file, true);
                this.handleDecodedUrl(decodedText);
            } catch (err) {
                this.scanStatus = '';
                this.scanError = 'Could not detect a valid QR code in that image. Please use the "Download QR Image" button on a table card and select that file.';
            } finally {
                event.target.value = '';
            }
        },

        async downloadQr(qrImageUrl, filename) {
            try {
                const res = await fetch(qrImageUrl);
                const blob = await res.blob();
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = filename;
                document.body.appendChild(a);
                a.click();
                a.remove();
                URL.revokeObjectURL(url);
            } catch (e) {
                window.open(qrImageUrl, '_blank');
            }
        },

        handleDecodedUrl(decodedText) {
            this.scanStatus = 'QR Code verified! Redirecting to table menu...';
            this.closeScanner();

            try {
                const parsed = new URL(decodedText, window.location.origin);
                if (parsed.pathname.startsWith('/table/')) {
                    window.location.href = parsed.pathname + parsed.search;
                    return;
                }
            } catch (e) {}

            window.location.href = decodedText;
        },

        closeScanner() {
            this.scannerOpen = false;
            if (this.html5QrCode && this.cameraRunning) {
                this.html5QrCode.stop().then(() => {
                    this.cameraRunning = false;
                    this.html5QrCode.clear();
                }).catch(() => {
                    this.cameraRunning = false;
                });
            }
        }
    };
}
</script>
@endpush
@endsection
