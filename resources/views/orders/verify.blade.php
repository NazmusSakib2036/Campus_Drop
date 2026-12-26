@extends('layouts.app')

@section('title', 'Garment Authenticity Verification — CampusDrop')

@section('content')
<div class="min-h-[calc(100vh-160px)] bg-slate-50 dark:bg-[#090D16] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8 transition-colors duration-200">
    <div class="max-w-md w-full bg-white dark:bg-[#0D1320] p-8 sm:p-10 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-xl dark:shadow-2xl space-y-6 text-center">

        <div class="flex flex-col items-center gap-3">
            <div class="w-16 h-16 rounded-full bg-black overflow-hidden ring-2 ring-amber-500/80 shadow-lg">
                <img src="{{ asset('images/logo-icon.jpg') }}" alt="CampusDrop Logo" class="w-full h-full object-cover scale-[1.06]">
            </div>
            <span class="px-3.5 py-1 rounded-full bg-emerald-100 dark:bg-emerald-500/15 border border-emerald-200 dark:border-emerald-500/30 text-emerald-700 dark:text-emerald-300 text-[10px] font-black uppercase tracking-widest">
                ✓ Authentic CampusDrop Product
            </span>
        </div>

        <div>
            <span class="text-xs font-bold uppercase tracking-widest text-emerald-600 dark:text-emerald-400">Official Authenticity Confirmed</span>
            <h2 class="text-2xl font-black font-display text-slate-900 dark:text-white mt-1">
                Verified Campus Merchandise
            </h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                This item has been officially manufactured and verified through CampusDrop.
            </p>
        </div>

        <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 space-y-2.5 text-left text-xs">
            <div class="flex justify-between gap-2 text-slate-500 dark:text-slate-400">
                <span>Order Reference:</span>
                <span class="font-mono text-cyan-700 dark:text-cyan-400 font-bold">{{ $order->order_number }}</span>
            </div>
            <div class="flex justify-between gap-2 text-slate-500 dark:text-slate-400">
                <span>Manufacturer:</span>
                <span class="text-slate-900 dark:text-white font-semibold text-right">{{ $order->supplier?->company_name ?? 'Vertex Premium Apparels Ltd.' }}</span>
            </div>
            <div class="flex justify-between gap-2 text-slate-500 dark:text-slate-400">
                <span>Fabric Specification:</span>
                <span class="text-slate-900 dark:text-white font-semibold text-right">{{ $order->items->first()?->fabric_name ?: '320 GSM Brushed French Terry' }}</span>
            </div>
            <div class="flex justify-between gap-2 text-slate-500 dark:text-slate-400">
                <span>Production Date:</span>
                <span class="text-slate-900 dark:text-white font-semibold">{{ $order->created_at->format('M Y') }}</span>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-center gap-2.5 pt-1">
            <a href="{{ route('home') }}" class="cd-on-dark px-6 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-500 font-bold text-white text-xs shadow-sm transition">
                Explore CampusDrop &rarr;
            </a>
        </div>
    </div>
</div>
@endsection
