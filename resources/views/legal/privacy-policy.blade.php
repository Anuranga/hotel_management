@extends('layouts.app')

@section('title', 'Privacy Policy — AmparaFoodPortal')

@section('content')
<div class="mx-auto max-w-4xl px-4 py-8 sm:py-12">
    <div class="rounded-3xl border border-slate-800 bg-slate-900 p-6 shadow-2xl sm:p-10">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-800 pb-5">
            <div>
                <span class="rounded-full border border-amber-500/30 bg-amber-500/10 px-3 py-1 text-xs font-extrabold uppercase tracking-wider text-amber-300">
                    AmparaFoodPortal &bull; Legal &amp; Data Safety
                </span>
                <h1 class="mt-2 text-2xl font-extrabold text-white sm:text-3xl">Privacy Policy</h1>
                <p class="mt-1 text-xs text-slate-400">Effective Date: {{ now()->format('F j, Y') }} &bull; Website: https://food.jsoftcloud.com</p>
            </div>
            <a href="{{ route('home') }}"
               class="rounded-xl border border-slate-700 bg-slate-800 px-4 py-2 text-xs font-bold text-slate-200 transition hover:border-amber-500">
                &larr; Back to Portal
            </a>
        </div>

        <div class="mt-6 space-y-6 text-sm leading-relaxed text-slate-300">
            <section>
                <h2 class="text-base font-extrabold text-amber-400">1. Overview</h2>
                <p class="mt-2">
                    <strong>AmparaFoodPortal</strong> (accessible via <code>https://food.jsoftcloud.com</code> and our Android/iOS mobile applications) connects customers in the Ampara District, Sri Lanka with local food shops, restaurants, and bakeries for Delivery, Takeaway, and Dine-In ordering. We are committed to protecting your privacy and handling your personal information transparently.
                </p>
            </section>

            <section>
                <h2 class="text-base font-extrabold text-amber-400">2. Information We Collect</h2>
                <ul class="mt-2 list-disc space-y-1.5 pl-5 text-slate-300">
                    <li><strong>Customer Order Details:</strong> Your name, Sri Lankan mobile phone number, delivery address, special order notes, and selected food items when you place an order.</li>
                    <li><strong>Shop Owner &amp; Staff Accounts:</strong> Business name, shop address, contact phone number, staff names, work email addresses, and encrypted passwords/PINs for registered vendors and their employees.</li>
                    <li><strong>Device Local Storage:</strong> We optionally save your name, mobile number, and delivery address in your device's local browser storage so you do not have to re-type them on future orders.</li>
                </ul>
            </section>

            <section>
                <h2 class="text-base font-extrabold text-amber-400">3. How We Use Your Information</h2>
                <ul class="mt-2 list-disc space-y-1.5 pl-5 text-slate-300">
                    <li>To transmit your food order to the selected food shop so they can confirm, prepare, and deliver your meal.</li>
                    <li>To display real-time order status updates (<em>Order Placed, Preparing, Ready to Deliver, Completed</em>) and itemized digital bills/receipts.</li>
                    <li>To allow the food shop's Cashier or Delivery staff to contact you if clarification is needed regarding your order or delivery address.</li>
                    <li>To prevent fraud, maintain platform security, and log administrative actions.</li>
                </ul>
            </section>

            <section>
                <h2 class="text-base font-extrabold text-amber-400">4. Data Sharing &amp; Storage</h2>
                <p class="mt-2">
                    We <strong>never sell or rent</strong> your personal data to third-party advertisers. Your order details (name, phone number, and delivery address) are shared strictly with the specific food shop you chose to order from so they can fulfill your order. All connections to <code>food.jsoftcloud.com</code> are encrypted via HTTPS/TLS, and staff passwords and PINs are securely hashed.
                </p>
            </section>

            <section>
                <h2 class="text-base font-extrabold text-amber-400">5. Data Retention &amp; Deletion Requests</h2>
                <p class="mt-2">
                    Order records are retained by participating food shops for billing, accounting, and customer support purposes. You may request deletion of your personal data or vendor account at any time by contacting our platform administrator with your registered mobile number or email address.
                </p>
            </section>

            <section>
                <h2 class="text-base font-extrabold text-amber-400">6. Contact Us</h2>
                <p class="mt-2">
                    If you have any questions about this Privacy Policy or wish to request account/data deletion, please contact the AmparaFoodPortal team at:
                </p>
                <div class="mt-3 rounded-2xl border border-slate-800 bg-slate-950 p-4 text-xs text-slate-300">
                    <div><strong>Platform:</strong> AmparaFoodPortal (jsoftcloud.com)</div>
                    <div class="mt-1"><strong>Website:</strong> <a href="https://food.jsoftcloud.com" class="text-amber-400 underline">https://food.jsoftcloud.com</a></div>
                    <div class="mt-1"><strong>Email:</strong> support@jsoftcloud.com</div>
                </div>
            </section>
        </div>
    </div>
</div>
@endsection
