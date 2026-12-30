@extends('layouts.app')

@section('title', 'AI Studio Credits & Pro Pricing — CampusDrop')

@section('content')
<div class="min-h-screen bg-slate-50 dark:bg-slate-950 py-14"
     x-data="{
         contactAdminModal: false,
         selectedPack: null,
         openAdminContact(pack) {
             this.selectedPack = pack || null;
             this.contactAdminModal = true;
         }
     }">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">

        <!-- Hero Header -->
        <div class="text-center max-w-3xl mx-auto space-y-4">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-violet-500/10 border border-violet-500/25 text-violet-600 dark:text-violet-400 text-xs font-bold uppercase tracking-wider">
                <span>⚡</span>
                <span>CampusDrop Studio Credits &amp; Creator Pro</span>
            </span>
            <h1 class="text-3xl sm:text-5xl font-display font-black text-slate-900 dark:text-white tracking-tight">
                Power Up Your Merchandise Empire
            </h1>
            <p class="text-sm sm:text-base text-slate-600 dark:text-slate-400 leading-relaxed">
                Every new account includes <strong class="text-violet-600 dark:text-violet-400">2 free AI generation credits</strong>. To request additional credits or unlock a Creator / Club pack, contact our administrator directly.
            </p>

            @auth
                <div class="inline-flex flex-wrap items-center justify-center gap-3 px-4 py-2 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm text-xs">
                    <span class="text-slate-500 dark:text-slate-400">Your Current Balance:</span>
                    <span class="font-display font-black text-violet-600 dark:text-cyan-400 text-sm">{{ $userCredit?->balance ?? \App\Models\AiCredit::DEFAULT_CREDITS }} Credits</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-violet-500/15 text-violet-600 dark:text-violet-300">
                        {{ $userCredit?->tier ?? 'standard' }} Tier
                    </span>
                </div>
            @endauth
        </div>

        <!-- Disabled Online Purchase Notice Banner -->
        <div class="max-w-3xl mx-auto p-4 rounded-2xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
            <div class="flex items-start gap-3">
                <span class="text-lg shrink-0">🔒</span>
                <div>
                    <div class="font-bold text-amber-900 dark:text-amber-200">Manual Administrator Activation Enabled</div>
                    <div class="text-amber-800/90 dark:text-amber-300/90 mt-0.5">
                        Direct online purchase is turned off. Click any package below to view administrator contact details (<strong class="font-mono">{{ $adminEmail ?? \App\Http\Controllers\CommercialController::ADMIN_CONTACT_EMAIL }}</strong> / <strong class="font-mono">{{ $adminPhone ?? \App\Http\Controllers\CommercialController::ADMIN_CONTACT_PHONE }}</strong>).
                    </div>
                </div>
            </div>
            <button type="button" @click="openAdminContact(null)"
                    class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-500 text-white font-bold text-xs shrink-0 transition cursor-pointer">
                Contact Admin
            </button>
        </div>

        <!-- 3 Monetization Credit Packs (Request via Admin Only) -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-stretch">
            @foreach($packs as $pack)
            <div class="relative rounded-3xl p-7 flex flex-col justify-between transition-all duration-300 {{ !empty($pack['popular']) ? 'bg-white dark:bg-slate-900 border-2 border-violet-500 shadow-2xl shadow-violet-600/15 md:-translate-y-2' : 'bg-white dark:bg-slate-900/90 border border-slate-200 dark:border-slate-800 shadow-sm' }}">
                @if(!empty($pack['popular']))
                    <div class="absolute -top-3.5 left-1/2 -translate-x-1/2 px-3.5 py-1 rounded-full bg-gradient-to-r from-violet-600 to-cyan-500 text-white text-[10px] font-black uppercase tracking-wider shadow-md">
                        Most Popular Choice
                    </div>
                @endif

                <div class="space-y-5">
                    <div class="flex items-center justify-between">
                        <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                            {{ $pack['badge'] }}
                        </span>
                        <span class="text-xs font-mono font-bold text-violet-600 dark:text-cyan-400">
                            +{{ $pack['credits'] }} CREDITS
                        </span>
                    </div>

                    <div>
                        <h3 class="text-xl font-display font-extrabold text-slate-900 dark:text-white">{{ $pack['name'] }}</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ $pack['description'] }}</p>
                    </div>

                    <div class="flex items-baseline gap-1.5 pt-2">
                        <span class="text-4xl font-display font-black text-slate-900 dark:text-white">৳{{ number_format($pack['price']) }}</span>
                        <span class="text-xs text-slate-500 dark:text-slate-400">/ one-time pack</span>
                    </div>

                    <ul class="space-y-2.5 pt-3 border-t border-slate-200 dark:border-slate-800 text-xs text-slate-700 dark:text-slate-300">
                        @foreach($pack['features'] as $feat)
                        <li class="flex items-start gap-2">
                            <span class="w-4 h-4 rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">✓</span>
                            <span>{{ $feat }}</span>
                        </li>
                        @endforeach
                    </ul>
                </div>

                <div class="pt-6 mt-6 border-t border-slate-200 dark:border-slate-800 space-y-2.5">
                    <button type="button"
                            @click='openAdminContact(@json(["name" => $pack["name"], "credits" => $pack["credits"], "price" => number_format($pack["price"])]))'
                            class="w-full py-3 rounded-xl font-bold text-xs transition cursor-pointer {{ !empty($pack['popular']) ? 'bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-500 hover:to-indigo-500 text-white shadow-lg shadow-violet-600/25' : 'bg-slate-900 hover:bg-slate-800 dark:bg-violet-600 dark:hover:bg-violet-500 text-white' }}">
                        Contact Admin to Purchase &rarr;
                    </button>
                    <p class="text-[10px] text-center text-slate-500 dark:text-slate-400">
                        Activated manually by the CampusDrop administrator
                    </p>
                </div>
            </div>
            @endforeach
        </div>

        <!-- Additional Revenue / Business Opportunity Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-4">
            <div class="p-6 sm:p-7 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 flex flex-col justify-between gap-4">
                <div class="space-y-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-cyan-600 dark:text-cyan-400">High-Volume Club Orders</span>
                    <h3 class="text-xl font-display font-bold text-slate-900 dark:text-white">Planning 20+ Hoodies, Jerseys or Rag Day Merch?</h3>
                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">Unlock up to <strong>25% wholesale factory discounts</strong> with our automated Bulk Quote Estimator and dedicated account manager.</p>
                </div>
                <div>
                    <a href="{{ route('bulk-quote') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white font-bold text-xs transition">
                        Request Instant Bulk Quote &rarr;
                    </a>
                </div>
            </div>

            <div class="p-6 sm:p-7 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 flex flex-col justify-between gap-4">
                <div class="space-y-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Textile Manufacturers &amp; Printing Studios</span>
                    <h3 class="text-xl font-display font-bold text-slate-900 dark:text-white">Fulfill University Production Batches &amp; Earn Weekly</h3>
                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">Keep <strong>{{ 100 - $commissionRate }}%</strong> of every manufacturing batch routed to your factory hub with transparent digital payout tracking.</p>
                </div>
                <div>
                    <a href="{{ route('suppliers.apply') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs transition">
                        Apply as Verified Supplier &rarr;
                    </a>
                </div>
            </div>
        </div>

    </div>

    @include('partials.contact-admin-modal')
</div>
@endsection
