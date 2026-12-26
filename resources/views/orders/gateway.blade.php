@extends('layouts.app')

@section('title', 'Payment Gateway — ' . strtoupper($provider) . ' Checkout')

@section('content')
<div class="min-h-[calc(100vh-160px)] bg-slate-50 dark:bg-[#090D16] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8 transition-colors duration-200">
    <div class="max-w-md w-full bg-white dark:bg-[#0D1320] p-8 sm:p-10 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-xl dark:shadow-2xl space-y-6">

        <!-- Gateway Header Branding -->
        <div class="text-center space-y-2">
            @if($provider === 'bkash')
                <div class="cd-on-dark inline-block px-5 py-2 rounded-2xl bg-pink-600 text-white font-black text-xl shadow-lg shadow-pink-600/25">
                    bKash
                </div>
            @elseif($provider === 'nagad')
                <div class="cd-on-dark inline-block px-5 py-2 rounded-2xl bg-orange-600 text-white font-black text-xl shadow-lg shadow-orange-600/25">
                    Nagad
                </div>
            @else
                <div class="cd-on-dark inline-block px-5 py-2 rounded-2xl bg-blue-600 text-white font-black text-xl shadow-lg shadow-blue-600/25">
                    SSLCommerz
                </div>
            @endif

            <h2 class="text-xl font-black text-slate-900 dark:text-white font-display mt-3">
                Merchant Payment Gateway
            </h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Encrypted server-side sandbox checkout verification.
            </p>
        </div>

        <!-- Payment Details Card -->
        <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 space-y-2.5 text-xs">
            <div class="flex justify-between text-slate-500 dark:text-slate-400">
                <span>Order Reference:</span>
                <span class="font-mono text-slate-900 dark:text-white font-bold">{{ $order->order_number }}</span>
            </div>
            <div class="flex justify-between text-slate-500 dark:text-slate-400">
                <span>Simulated Trx ID:</span>
                <span class="font-mono text-cyan-700 dark:text-cyan-400 font-semibold">{{ $trx }}</span>
            </div>
            <div class="flex justify-between items-center pt-2.5 border-t border-slate-200 dark:border-slate-800 text-sm">
                <span class="font-bold text-slate-900 dark:text-white">Amount Due:</span>
                <span class="font-black text-violet-700 dark:text-cyan-300 font-mono">BDT {{ number_format($order->total, 2) }}</span>
            </div>
        </div>

        <!-- Verification Form -->
        <form action="{{ route('checkout.gateway.callback', $order->id) }}" method="POST" class="space-y-4">
            @csrf
            <input type="hidden" name="provider" value="{{ $provider }}">
            <input type="hidden" name="trx_id" value="{{ $trx }}">

            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Mobile / Card Account</label>
                <input type="text" readonly value="{{ Auth::user()->phone ?? '+880 1711-000006' }} ({{ Auth::user()->name ?? 'Campus Customer' }})"
                       class="w-full px-4 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 text-xs">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">OTP / Sandbox PIN</label>
                <input type="password" value="1234" readonly
                       class="w-full px-4 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 text-xs text-center tracking-widest font-mono">
            </div>

            <button type="submit" class="cd-on-dark w-full py-3.5 rounded-2xl font-black text-white text-sm shadow-xl transition duration-200 cursor-pointer {{ $provider === 'bkash' ? 'bg-pink-600 hover:bg-pink-500 shadow-pink-600/25' : ($provider === 'nagad' ? 'bg-orange-600 hover:bg-orange-500 shadow-orange-600/25' : 'bg-blue-600 hover:bg-blue-500 shadow-blue-600/25') }}">
                Confirm &amp; Verify BDT {{ number_format($order->total, 2) }} &rarr;
            </button>
        </form>

        <div class="text-center">
            <a href="{{ route('orders.show', $order->id) }}" class="text-xs font-semibold text-slate-500 hover:text-violet-600 dark:hover:text-slate-300 transition">
                Cancel &amp; Return to Order
            </a>
        </div>
    </div>
</div>
@endsection
