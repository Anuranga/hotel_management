@extends('layouts.app')

@section('title', 'Sign In — ' . $hotelName)

@section('content')
<div class="mx-auto flex min-h-[80vh] max-w-md items-center justify-center px-4 py-12" x-data="{ email: '{{ old('email', '') }}', password: '', showPassword: false }">
    <div class="w-full rounded-3xl border border-slate-800 bg-slate-900 p-8 shadow-2xl">
        <div class="mb-6">
            <span class="text-xs font-bold uppercase tracking-wider text-amber-400">{{ $hotelName }}</span>
            <h1 class="mt-1 text-2xl font-extrabold text-white">Staff &amp; Shop Owner Sign-In</h1>
            <p class="mt-1 text-xs text-slate-400">Sign in to access your Super Admin, Shop Owner, Manager, Cashier, Kitchen, or Staff console.</p>
        </div>

        <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-300">Work Email</label>
                <input id="email" name="email" type="email" x-model="email" required autofocus
                       placeholder="you@example.com"
                       class="mt-1.5 w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-2.5 text-sm text-white focus:border-amber-500 focus:outline-none">
            </div>

            <div>
                <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-300">Password</label>
                <div class="relative mt-1.5">
                    <input id="password" name="password" :type="showPassword ? 'text' : 'password'" x-model="password" required
                           placeholder="Enter your account password"
                           class="w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-2.5 pr-16 text-sm text-white focus:border-amber-500 focus:outline-none">
                    <button type="button" @click="showPassword = !showPassword"
                            class="absolute inset-y-0 right-2 my-1 rounded-lg px-2.5 text-xs font-bold text-slate-400 hover:text-amber-400"
                            x-text="showPassword ? 'Hide' : 'Show'"></button>
                </div>
            </div>

            <button type="submit"
                    class="w-full rounded-xl bg-amber-500 px-5 py-3 text-sm font-bold text-slate-950 shadow transition hover:bg-amber-400">
                Sign In
            </button>
        </form>

        <div class="mt-6 flex items-center justify-between border-t border-slate-800 pt-4 text-xs text-slate-400">
            <a href="{{ route('home') }}" class="font-semibold hover:text-amber-400">&larr; Back to Portal</a>
            <a href="{{ route('shops.register') }}" class="font-semibold text-amber-400 hover:text-amber-300">Register a Food Shop &rarr;</a>
        </div>
    </div>
</div>
@endsection
