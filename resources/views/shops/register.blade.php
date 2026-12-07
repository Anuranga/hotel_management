@extends('layouts.app')

@section('title', 'Register Your Food Shop — AmparaFoodPortal')

@section('content')
<div class="mx-auto max-w-3xl px-4 py-8">
    <div class="rounded-3xl border border-slate-800 bg-slate-900 p-6 sm:p-8 shadow-2xl">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-800 pb-5">
            <div>
                <span class="rounded-full border border-amber-500/30 bg-amber-500/10 px-3 py-1 text-xs font-extrabold uppercase tracking-wider text-amber-300">
                    AmparaFoodPortal &bull; Vendor Onboarding
                </span>
                <h1 class="mt-2 text-2xl font-extrabold text-white">Register Your Food Shop / Restaurant</h1>
                <p class="mt-1 text-xs text-slate-400">
                    Create your shop account to publish your master food menu (Rice, Mixed Rice, Kottu, Curries, Beverages), manage prices &amp; discounts, generate table QR codes, and create accounts for your Managers, Sales Assistants, Kitchen Chefs, and Cashiers.
                </p>
            </div>
            <a href="{{ route('home') }}" class="rounded-xl border border-slate-700 bg-slate-800 px-3.5 py-2 text-xs font-bold text-slate-300 hover:text-white">
                &larr; Back to Portal
            </a>
        </div>

        <form method="POST" action="{{ route('shops.register.submit') }}" class="mt-6 space-y-6"
              data-confirm-type="success"
              data-confirm-badge="New Ampara Shop Registration"
              data-confirm-title="Create Your Ampara Food Shop Account?"
              data-confirm-message="This will submit your food shop for AmparaFoodPortal Super Admin approval and log you into your Shop Owner Console so you can set up your menu and staff immediately."
              data-confirm-button="✓ Yes, Submit Shop Registration">
            @csrf

            <!-- Section 1: Food Shop Details -->
            <div class="rounded-2xl border border-slate-800 bg-slate-950 p-5 space-y-4">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-amber-400">1. Food Shop / Restaurant Profile</h2>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-300">Shop / Restaurant Name *</label>
                        <input type="text" name="shop_name" value="{{ old('shop_name') }}" required maxlength="140"
                               placeholder="e.g., Ampara Royal Mix Rice & Curry House"
                               class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-900 px-3.5 py-2.5 text-sm text-white focus:border-amber-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-300">Shop Contact Mobile (Sri Lanka) *</label>
                        <input type="tel" name="phone" value="{{ old('phone') }}" required maxlength="20"
                               placeholder="0771234567"
                               class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-900 px-3.5 py-2.5 text-sm text-white focus:border-amber-500 focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-300">Shop Location / Address in Ampara *</label>
                    <input type="text" name="address" value="{{ old('address', 'D.S. Senanayake Street, Ampara') }}" required maxlength="255"
                           placeholder="e.g., No. 18, Clock Tower Junction, Ampara"
                           class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-900 px-3.5 py-2.5 text-sm text-white focus:border-amber-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-300">Specialties &amp; Shop Description</label>
                    <textarea name="description" rows="2" maxlength="600"
                              placeholder="e.g., Special Chicken & Seafood Mixed Rice, Fried Rice, Village Rice & Curry, Kottu, and Fresh Juices..."
                              class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-900 px-3.5 py-2 text-xs text-white focus:border-amber-500 focus:outline-none">{{ old('description') }}</textarea>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-300">Default Tax / VAT Rate (%)</label>
                        <input type="number" step="0.01" min="0" max="100" name="vat_rate" value="{{ old('vat_rate', '0.00') }}" required
                               class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-900 px-3.5 py-2 text-sm font-mono text-white">
                        <span class="text-[11px] text-slate-400">Can be adjusted per bill by your Cashier (0%, 15%, 18%, etc.)</span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-300">Default Dine-In Service Charge (%)</label>
                        <input type="number" step="0.01" min="0" max="100" name="service_charge_rate" value="{{ old('service_charge_rate', '5.00') }}" required
                               class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-900 px-3.5 py-2 text-sm font-mono text-white">
                        <span class="text-[11px] text-slate-400">Automatically set to 0% for Online / Takeaway orders</span>
                    </div>
                </div>
            </div>

            <!-- Section 2: Shop Owner Credentials -->
            <div class="rounded-2xl border border-slate-800 bg-slate-950 p-5 space-y-4">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-amber-400">2. Shop Owner Login &amp; Security PIN</h2>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-300">Owner Full Name *</label>
                        <input type="text" name="owner_name" value="{{ old('owner_name') }}" required maxlength="120"
                               placeholder="e.g., Saman Kumara"
                               class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-900 px-3.5 py-2.5 text-sm text-white">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-300">Owner Login Email *</label>
                        <input type="email" name="email" value="{{ old('email') }}" required maxlength="150"
                               placeholder="owner@myfoodshop.lk"
                               class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-900 px-3.5 py-2.5 text-sm text-white">
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-300">Password *</label>
                        <input type="password" name="password" required minlength="6"
                               placeholder="Min 6 characters"
                               class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-900 px-3.5 py-2.5 text-sm text-white">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-300">Confirm Password *</label>
                        <input type="password" name="password_confirmation" required minlength="6"
                               placeholder="Repeat password"
                               class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-900 px-3.5 py-2.5 text-sm text-white">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-amber-400">4-Digit Security PIN *</label>
                        <input type="password" name="pin_code" required pattern="[0-9]{4}" maxlength="4"
                               placeholder="e.g., 1234"
                               class="mt-1 w-full rounded-xl border border-amber-500/60 bg-slate-900 px-3.5 py-2.5 text-sm font-mono text-white">
                        <span class="text-[10px] text-slate-400">Used to approve &gt;10% cashier discounts</span>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-4 pt-2">
                <a href="{{ route('login') }}" class="text-xs font-bold text-amber-400 hover:underline">
                    Already registered a shop? Sign in here &rarr;
                </a>

                <button type="submit"
                        class="rounded-2xl bg-amber-500 px-8 py-3.5 text-sm font-extrabold text-slate-950 shadow-xl transition hover:bg-amber-400">
                    🏪 Create Shop &amp; Open Owner Console &rarr;
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
