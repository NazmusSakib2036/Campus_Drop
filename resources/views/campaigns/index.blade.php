@extends('layouts.app')

@section('title', 'Group Order Campaigns & Volume Tiers — CampusDrop')

@section('content')
<div class="min-h-screen bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 py-10 sm:py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

        <!-- Hero Header Card -->
        <div class="relative overflow-hidden rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm p-6 sm:p-8">
            <div class="pointer-events-none absolute -top-20 -right-20 w-72 h-72 rounded-full bg-violet-500/10 dark:bg-violet-500/15 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-1/3 w-72 h-72 rounded-full bg-cyan-500/10 dark:bg-cyan-500/10 blur-3xl"></div>

            <div class="relative flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="space-y-2.5 max-w-2xl">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-violet-50 dark:bg-violet-500/15 border border-violet-200 dark:border-violet-500/30 text-[11px] font-extrabold uppercase tracking-wider text-violet-700 dark:text-violet-300">
                        <span class="w-1.5 h-1.5 rounded-full bg-violet-600 dark:bg-violet-400"></span>
                        <span>Campus Volume Pricing</span>
                    </div>
                    <h1 class="text-3xl sm:text-4xl font-black font-display tracking-tight text-slate-900 dark:text-white">
                        Active Group Order Drops
                    </h1>
                    <p class="text-slate-600 dark:text-slate-400 text-sm leading-relaxed">
                        Join live university batches. As orders reach milestone tiers, the unit price drops automatically for every participant.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <div class="px-4 py-2.5 rounded-2xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 text-center">
                        <div class="text-lg font-display font-black text-slate-900 dark:text-white leading-none">{{ $campaigns->total() }}</div>
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mt-1">Drops Listed</div>
                    </div>
                    <a href="{{ route('campaigns.create') }}" class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-500 hover:to-indigo-500 text-white font-bold text-xs sm:text-sm shadow-lg shadow-violet-600/25 transition hover:-translate-y-0.5">
                        <span>+ Launch New Drop</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-2 overflow-x-auto pb-1 no-scrollbar text-xs">
                @php $activeStatus = request('status', 'active'); @endphp
                <a href="{{ route('campaigns.index') }}"
                   class="px-4 py-2 rounded-xl font-bold transition shadow-xs {{ $activeStatus === 'active' ? 'bg-violet-600 text-white shadow-violet-600/25' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-800 hover:border-violet-400' }}">
                    Active Live Drops
                </a>
                <a href="{{ route('campaigns.index', ['status' => 'target_reached']) }}"
                   class="px-4 py-2 rounded-xl font-bold transition shadow-xs {{ $activeStatus === 'target_reached' ? 'bg-emerald-600 text-white shadow-emerald-600/25' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-800 hover:border-emerald-400' }}">
                    Target Reached
                </a>
                <a href="{{ route('campaigns.index', ['status' => 'in_production']) }}"
                   class="px-4 py-2 rounded-xl font-bold transition shadow-xs {{ $activeStatus === 'in_production' ? 'bg-blue-600 text-white shadow-blue-600/25' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-800 hover:border-blue-400' }}">
                    In Production
                </a>
            </div>

            <form method="GET" action="{{ route('campaigns.index') }}" class="flex items-center gap-2 w-full sm:w-auto">
                @if(request('status'))
                    <input type="hidden" name="status" value="{{ request('status') }}">
                @endif
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search drops..."
                       class="w-full sm:w-56 px-3.5 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-none focus:border-violet-500">
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-xs font-bold hover:opacity-90 transition cursor-pointer">
                    Filter
                </button>
            </form>
        </div>

        <!-- Campaigns Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse($campaigns as $camp)
            @php
                $isExpired = $camp->isExpired();
                $coverUrl = $camp->resolved_cover_image;
                $bestPrice = min((float) $camp->tier_1_price, (float) $camp->tier_2_price, (float) $camp->tier_3_price);
            @endphp
            <div class="group bg-white dark:bg-slate-900 rounded-3xl overflow-hidden flex flex-col justify-between border border-slate-200 dark:border-slate-800 shadow-sm hover:shadow-xl hover:border-violet-300 dark:hover:border-violet-500/40 transition-all duration-300 hover:-translate-y-1">
                <div>
                    <!-- Studio Product Stage (Zero Cropping!) -->
                    <a href="{{ route('campaigns.show', $camp->slug) }}" class="relative block h-56 overflow-hidden bg-gradient-to-br from-slate-100 via-white to-indigo-50/70 dark:from-slate-950 dark:via-slate-900 dark:to-indigo-950/30 border-b border-slate-100 dark:border-slate-800">
                        <img src="{{ $coverUrl }}"
                             alt="{{ $camp->title }}"
                             loading="lazy"
                             onerror="this.onerror=null; this.src='/images/hero/hoodie.png';"
                             class="w-full h-full object-contain p-4 transition-transform duration-500 group-hover:scale-105">

                        <!-- Top-left Club Badge -->
                        <div class="absolute top-3 left-3 px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-violet-600 text-white shadow-sm">
                            {{ $camp->club?->name ?? 'Campus Special' }}
                        </div>

                        <!-- Top-right Status Badge -->
                        @if($camp->status === 'target_reached')
                            <span class="absolute top-3 right-3 px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-emerald-600 text-white shadow-sm">Target Reached</span>
                        @elseif($camp->status === 'in_production')
                            <span class="absolute top-3 right-3 px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-blue-600 text-white shadow-sm">In Production</span>
                        @elseif($isExpired)
                            <span class="absolute top-3 right-3 px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-800 border border-amber-300 dark:bg-amber-500/20 dark:text-amber-300 dark:border-amber-500/40">Ended</span>
                        @else
                            <span class="absolute top-3 right-3 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                Live
                            </span>
                        @endif

                        <!-- Bottom-right High-Contrast Price Pill -->
                        <div class="absolute bottom-3 right-3 px-3 py-1 rounded-xl text-xs font-extrabold bg-slate-900 text-white dark:bg-white dark:text-slate-900 shadow-md">
                            From ৳{{ number_format($camp->current_tier_price) }}
                        </div>
                    </a>

                    <!-- Card Details -->
                    <div class="p-5 space-y-4">
                        <div>
                            <h3 class="font-display font-black text-base sm:text-lg text-slate-900 dark:text-white line-clamp-1">
                                <a href="{{ route('campaigns.show', $camp->slug) }}" class="hover:text-violet-600 dark:hover:text-violet-400 transition">{{ $camp->title }}</a>
                            </h3>
                            <p class="text-xs text-slate-600 dark:text-slate-400 line-clamp-2 mt-1 leading-relaxed min-h-[2.4rem]">
                                {{ $camp->description ?: 'Group merchandise batch drop with automatic volume discounts.' }}
                            </p>
                        </div>

                        <!-- Progress Bar -->
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold text-slate-800 dark:text-slate-200">{{ $camp->current_quantity }} / {{ $camp->target_quantity }} pcs</span>
                                <span class="font-extrabold text-violet-600 dark:text-violet-400">{{ $camp->progress_percentage }}%</span>
                            </div>
                            <div class="w-full h-2.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden border border-slate-200/70 dark:border-slate-700/70">
                                <div class="h-full rounded-full bg-gradient-to-r from-violet-600 via-indigo-500 to-cyan-500 transition-all duration-700" style="width: {{ max(2, $camp->progress_percentage) }}%"></div>
                            </div>
                            @if($camp->deadline)
                            <div class="flex items-center justify-between text-[10px] text-slate-500 dark:text-slate-400 pt-0.5">
                                <span>{{ $isExpired ? 'Closed ' . $camp->deadline->diffForHumans() : 'Ends ' . $camp->deadline->diffForHumans() }}</span>
                                <span class="font-semibold text-emerald-600 dark:text-emerald-400">Best: ৳{{ number_format($bestPrice) }}/pc</span>
                            </div>
                            @endif
                        </div>

                        <!-- 3 Milestone Price Tiers -->
                        <div class="grid grid-cols-3 gap-2 text-center text-[11px]">
                            <div class="p-2 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700">
                                <div class="text-slate-500 dark:text-slate-400 font-medium">{{ $camp->tier_1_qty }}+ pcs</div>
                                <div class="font-extrabold text-slate-900 dark:text-white mt-0.5">৳{{ number_format($camp->tier_1_price) }}</div>
                            </div>
                            <div class="p-2 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700">
                                <div class="text-slate-500 dark:text-slate-400 font-medium">{{ $camp->tier_2_qty }}+ pcs</div>
                                <div class="font-extrabold text-slate-900 dark:text-white mt-0.5">৳{{ number_format($camp->tier_2_price) }}</div>
                            </div>
                            <div class="p-2 rounded-xl bg-violet-50 dark:bg-violet-500/15 border border-violet-200 dark:border-violet-500/40">
                                <div class="text-violet-700 dark:text-violet-300 font-bold">{{ $camp->tier_3_qty }}+ pcs</div>
                                <div class="font-extrabold text-violet-700 dark:text-violet-200 mt-0.5">৳{{ number_format($camp->tier_3_price) }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action CTA -->
                <div class="p-5 pt-0">
                    <a href="{{ route('campaigns.show', $camp->slug) }}"
                       class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-violet-600 text-white dark:bg-slate-800 dark:hover:bg-violet-600 font-bold text-xs flex items-center justify-center gap-1.5 shadow-sm transition">
                        <span>View Drop & Select Size</span>
                        <span>&rarr;</span>
                    </a>
                </div>
            </div>
            @empty
            <div class="col-span-full py-16 px-6 text-center bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 space-y-3">
                <div class="text-3xl">📦</div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white">No campaigns found</h3>
                <p class="text-slate-500 dark:text-slate-400 text-xs">Try a different filter or launch a brand new campus group drop.</p>
                <a href="{{ route('campaigns.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-violet-600 hover:bg-violet-500 text-white text-xs font-bold transition">
                    + Launch New Drop
                </a>
            </div>
            @endforelse
        </div>

        <div class="pt-4">
            {{ $campaigns->links() }}
        </div>
    </div>
</div>
@endsection
