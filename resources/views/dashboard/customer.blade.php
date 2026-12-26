@extends('layouts.customer')

@section('title', 'My Campus Overview — CampusDrop')
@section('page-title', 'Dashboard Overview')

@section('content')
<div class="space-y-6">

    <!-- Executive Profile Welcome Banner -->
    <div class="relative overflow-hidden rounded-3xl bg-white dark:bg-[#0D1320] border border-slate-200 dark:border-slate-800/80 shadow-xs p-6 sm:p-8">
        <div class="absolute -top-24 -right-24 w-72 h-72 rounded-full bg-violet-500/10 dark:bg-violet-500/15 blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-24 -left-16 w-64 h-64 rounded-full bg-cyan-500/10 dark:bg-cyan-500/10 blur-3xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="flex items-center gap-4">
                <div class="relative shrink-0">
                    <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}"
                         class="w-16 h-16 rounded-2xl object-cover border-2 border-violet-500/50 shadow-md">
                    <span class="absolute -bottom-1 -right-1 w-6 h-6 rounded-full bg-black overflow-hidden ring-2 ring-white dark:ring-[#0D1320] shadow">
                        <img src="{{ asset('images/logo-icon.jpg') }}" alt="CD" class="w-full h-full object-cover scale-[1.06]">
                    </span>
                </div>
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-2xl font-black font-display text-slate-900 dark:text-white">Welcome back, {{ $user->name }}</h1>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-violet-100 text-violet-700 dark:bg-violet-500/20 dark:text-violet-300 border border-violet-200 dark:border-violet-500/30">
                            {{ str_replace('_', ' ', $user->role) }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        {{ $user->university?->name ?? 'Campus Innovator' }} &bull; Manage orders, saved 2D/3D designs, AI credits &amp; group drops from one workspace.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap xl:flex-nowrap items-center gap-2 shrink-0">
                <a href="{{ route('pricing') }}"
                   class="px-3.5 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 dark:bg-amber-500/15 dark:hover:bg-amber-500/25 border border-amber-200 dark:border-amber-500/30 font-bold text-amber-800 dark:text-amber-300 text-xs whitespace-nowrap transition flex items-center gap-1.5">
                    <span>⚡</span>
                    <span>Top Up Credits</span>
                </a>
                <a href="{{ route('support.index') }}"
                   class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700 font-bold text-slate-700 dark:text-slate-200 text-xs whitespace-nowrap transition flex items-center gap-1.5">
                    <span>🎧</span>
                    <span>Helpdesk ({{ $metrics['open_tickets'] ?? 0 }})</span>
                </a>
                <a href="{{ route('editor.index') }}"
                   class="px-3.5 py-2 rounded-xl bg-violet-600 hover:bg-violet-500 font-bold text-white text-xs whitespace-nowrap shadow-md shadow-violet-600/25 transition flex items-center gap-1.5">
                    <span>+ 2D Design</span>
                </a>
                <a href="{{ route('customizer.studio') }}"
                   class="px-3.5 py-2 rounded-xl bg-cyan-600 hover:bg-cyan-500 font-bold text-white text-xs whitespace-nowrap shadow-md shadow-cyan-600/25 transition flex items-center gap-1.5">
                    <span>+ 3D Studio</span>
                </a>
            </div>
        </div>
    </div>

    <!-- 5 KPI Metric Cards (Admin Panel Style) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="bg-white dark:bg-[#0D1320] rounded-2xl border border-slate-200 dark:border-slate-800/80 p-5 shadow-xs hover:shadow-md transition-shadow flex flex-col justify-between gap-3">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Orders</span>
                <span class="w-9 h-9 rounded-xl bg-blue-50 dark:bg-blue-500/15 text-blue-600 dark:text-blue-400 flex items-center justify-center">
                    <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </span>
            </div>
            <div>
                <div class="text-3xl font-black font-display text-slate-900 dark:text-white">{{ $metrics['total_orders'] }}</div>
                <a href="{{ route('dashboard.orders') }}" class="text-[11px] font-semibold text-blue-600 dark:text-blue-400 hover:underline mt-0.5 inline-block">View order history &rarr;</a>
            </div>
        </div>

        <div class="bg-white dark:bg-[#0D1320] rounded-2xl border border-slate-200 dark:border-slate-800/80 p-5 shadow-xs hover:shadow-md transition-shadow flex flex-col justify-between gap-3">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">AI Credits</span>
                <span class="w-9 h-9 rounded-xl bg-violet-50 dark:bg-violet-500/15 text-violet-600 dark:text-violet-400 flex items-center justify-center">
                    <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                </span>
            </div>
            <div>
                <div class="text-3xl font-black font-display text-violet-600 dark:text-violet-400">{{ $metrics['ai_credits'] }}</div>
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400 mt-0.5">Plan: <strong class="text-slate-700 dark:text-slate-200 uppercase">{{ $metrics['ai_tier'] ?? 'standard' }}</strong></div>
            </div>
        </div>

        <div class="bg-white dark:bg-[#0D1320] rounded-2xl border border-slate-200 dark:border-slate-800/80 p-5 shadow-xs hover:shadow-md transition-shadow flex flex-col justify-between gap-3">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Creator Royalties</span>
                <span class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                    <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </span>
            </div>
            <div>
                <div class="text-3xl font-black font-display text-emerald-600 dark:text-emerald-400">৳{{ number_format($metrics['creator_earnings'] ?? 0) }}</div>
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400 mt-0.5">{{ $metrics['published_designs'] ?? 0 }} published designs</div>
            </div>
        </div>

        <div class="bg-white dark:bg-[#0D1320] rounded-2xl border border-slate-200 dark:border-slate-800/80 p-5 shadow-xs hover:shadow-md transition-shadow flex flex-col justify-between gap-3">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Saved Designs</span>
                <span class="w-9 h-9 rounded-xl bg-cyan-50 dark:bg-cyan-500/15 text-cyan-600 dark:text-cyan-400 flex items-center justify-center">
                    <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                    </svg>
                </span>
            </div>
            <div>
                <div class="text-3xl font-black font-display text-cyan-600 dark:text-cyan-400">{{ $metrics['saved_customizations'] }}</div>
                <a href="{{ route('dashboard.customizations') }}" class="text-[11px] font-semibold text-cyan-600 dark:text-cyan-400 hover:underline mt-0.5 inline-block">Open design vault &rarr;</a>
            </div>
        </div>

        <div class="bg-white dark:bg-[#0D1320] rounded-2xl border border-slate-200 dark:border-slate-800/80 p-5 shadow-xs hover:shadow-md transition-shadow flex flex-col justify-between gap-3">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Group Drops</span>
                <span class="w-9 h-9 rounded-xl bg-amber-50 dark:bg-amber-500/15 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                    <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </span>
            </div>
            <div>
                <div class="text-3xl font-black font-display text-amber-600 dark:text-amber-400">{{ $metrics['active_campaigns'] }}</div>
                <a href="{{ route('campaigns.index') }}" class="text-[11px] font-semibold text-amber-600 dark:text-amber-400 hover:underline mt-0.5 inline-block">Browse campaigns &rarr;</a>
            </div>
        </div>
    </div>

    <!-- Main 2-Column Workspace Grid -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">

        <!-- Left: Recent Orders Panel -->
        <div class="xl:col-span-7 bg-white dark:bg-[#0D1320] rounded-2xl border border-slate-200 dark:border-slate-800/80 shadow-xs overflow-hidden flex flex-col">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800/80 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Recent Orders</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Live production status &amp; delivery tracking</p>
                </div>
                <a href="{{ route('dashboard.orders') }}" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-xs font-bold text-violet-600 dark:text-violet-400 transition">
                    View All &rarr;
                </a>
            </div>

            <div class="divide-y divide-slate-100 dark:divide-slate-800/70 flex-1">
                @forelse($orders as $ord)
                <div class="px-6 py-4 flex items-center justify-between gap-4 hover:bg-slate-50/80 dark:hover:bg-slate-800/30 transition">
                    <div class="min-w-0 space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="font-mono font-bold text-xs text-cyan-700 dark:text-cyan-400">{{ $ord->order_number }}</span>
                            <span class="text-[11px] text-slate-400">&bull;</span>
                            <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ $ord->created_at->format('M d, Y') }}</span>
                        </div>
                        <div class="text-sm font-semibold text-slate-900 dark:text-white truncate">
                            {{ $ord->items->first()?->product->name ?? 'Custom Merchandise' }}
                            @if($ord->items->count() > 1)
                                <span class="text-xs font-normal text-slate-500 dark:text-slate-400">+{{ $ord->items->count() - 1 }} more</span>
                            @endif
                        </div>
                    </div>

                    <div class="text-right space-y-1.5 shrink-0">
                        <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $ord->status_color }}">
                            {{ $ord->formatted_status }}
                        </span>
                        <div class="flex items-center justify-end gap-3">
                            <span class="text-xs font-black text-slate-900 dark:text-white">৳{{ number_format($ord->total) }}</span>
                            <a href="{{ route('orders.show', $ord->id) }}" class="text-[11px] font-bold text-violet-600 dark:text-violet-400 hover:underline">
                                Track &rarr;
                            </a>
                        </div>
                    </div>
                </div>
                @empty
                <div class="p-12 text-center space-y-3">
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-xl">📦</div>
                    <div class="text-sm font-bold text-slate-800 dark:text-slate-200">No orders placed yet</div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 max-w-xs mx-auto">Customize a hoodie, jersey, tee, cap, or tote bag and place your first campus drop order.</p>
                    <a href="{{ route('products.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-violet-600 hover:bg-violet-500 text-white text-xs font-bold shadow-sm transition">
                        Explore Products &rarr;
                    </a>
                </div>
                @endforelse
            </div>
        </div>

        <!-- Right: Saved Designs Vault -->
        <div class="xl:col-span-5 bg-white dark:bg-[#0D1320] rounded-2xl border border-slate-200 dark:border-slate-800/80 shadow-xs overflow-hidden flex flex-col">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800/80 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Saved Designs</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Your cloud 2D &amp; 3D custom creations</p>
                </div>
                <a href="{{ route('dashboard.customizations') }}" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-xs font-bold text-violet-600 dark:text-violet-400 transition">
                    View All &rarr;
                </a>
            </div>

            <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-4 flex-1">
                @forelse($customizations as $cust)
                <div class="rounded-2xl p-3 bg-slate-50 dark:bg-slate-900/70 border border-slate-200/80 dark:border-slate-800 flex flex-col justify-between gap-2.5 group hover:border-violet-400/60 transition">
                    <div>
                        <div class="aspect-square rounded-xl bg-white dark:bg-slate-950 border border-slate-200/70 dark:border-slate-800 overflow-hidden relative flex items-center justify-center">
                            <img src="{{ $cust->preview_front_url ?? ($cust->preview_front ? (request()->getBaseUrl() . '/' . ltrim($cust->preview_front, '/')) : ($cust->product?->featured_image_url ?? $cust->product?->featured_image)) }}"
                                 class="w-full h-full object-contain p-2 group-hover:scale-105 transition duration-300"
                                 alt="{{ $cust->title }}"
                                 onerror="this.onerror=null; this.src='{{ $cust->product?->featured_image_url ?? $cust->product?->featured_image }}';">
                            <span class="absolute top-2 left-2 px-1.5 py-0.5 rounded-md text-[9px] font-black text-white shadow-sm {{ $cust->is2D() ? 'bg-violet-600' : 'bg-cyan-600' }}">
                                {{ $cust->is2D() ? '2D' : '3D' }}
                            </span>
                        </div>
                        <h4 class="font-bold text-slate-900 dark:text-white text-xs truncate mt-2.5" title="{{ $cust->title }}">{{ $cust->title }}</h4>
                        <div class="text-[10px] text-slate-500 dark:text-slate-400 truncate">{{ $cust->product?->name ?? 'Custom Apparel' }}</div>
                    </div>
                    <div class="grid grid-cols-2 gap-1.5">
                        <a href="{{ $cust->getEditUrl() }}" class="py-1.5 rounded-lg bg-white hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-center font-bold text-[10px] transition">
                            Edit
                        </a>
                        <a href="{{ route('checkout') }}?customization_id={{ $cust->id }}" class="py-1.5 rounded-lg bg-violet-600 hover:bg-violet-500 text-white text-center font-bold text-[10px] transition">
                            Order
                        </a>
                    </div>
                </div>
                @empty
                <div class="col-span-full py-10 text-center space-y-2">
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-violet-50 dark:bg-violet-500/10 flex items-center justify-center text-xl">🎨</div>
                    <div class="text-sm font-bold text-slate-800 dark:text-slate-200">No saved designs yet</div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Open the 2D Studio or 3D Customizer to build your first merch design.</p>
                </div>
                @endforelse
            </div>
        </div>

    </div>

    <!-- Quick Studio Launcher Row -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <a href="{{ route('editor.index') }}" class="group p-5 rounded-2xl bg-white dark:bg-[#0D1320] border border-slate-200 dark:border-slate-800/80 hover:border-violet-400 shadow-xs transition flex items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-violet-100 dark:bg-violet-500/15 text-violet-600 dark:text-violet-400 flex items-center justify-center text-xl shrink-0">🎨</div>
                <div>
                    <div class="text-sm font-bold text-slate-900 dark:text-white group-hover:text-violet-600 dark:group-hover:text-violet-400 transition">2D Design Studio Pro</div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400">Cut &amp; sew panels + .AI CMYK export</div>
                </div>
            </div>
            <span class="text-slate-400 group-hover:text-violet-600 group-hover:translate-x-1 transition">&rarr;</span>
        </a>

        <a href="{{ route('customizer.studio') }}" class="group p-5 rounded-2xl bg-white dark:bg-[#0D1320] border border-slate-200 dark:border-slate-800/80 hover:border-cyan-400 shadow-xs transition flex items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-cyan-100 dark:bg-cyan-500/15 text-cyan-600 dark:text-cyan-400 flex items-center justify-center text-xl shrink-0">🧊</div>
                <div>
                    <div class="text-sm font-bold text-slate-900 dark:text-white group-hover:text-cyan-600 dark:group-hover:text-cyan-400 transition">3D Customizer Studio</div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400">Live 360° orbit &amp; fabric preview</div>
                </div>
            </div>
            <span class="text-slate-400 group-hover:text-cyan-600 group-hover:translate-x-1 transition">&rarr;</span>
        </a>

        <a href="{{ route('ai-studio.index') }}" class="group p-5 rounded-2xl bg-white dark:bg-[#0D1320] border border-slate-200 dark:border-slate-800/80 hover:border-amber-400 shadow-xs transition flex items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-amber-100 dark:bg-amber-500/15 text-amber-600 dark:text-amber-400 flex items-center justify-center text-xl shrink-0">✨</div>
                <div>
                    <div class="text-sm font-bold text-slate-900 dark:text-white group-hover:text-amber-600 dark:group-hover:text-amber-400 transition">AI Design Studio</div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400">Generate crests &amp; graphics with AI</div>
                </div>
            </div>
            <span class="text-slate-400 group-hover:text-amber-600 group-hover:translate-x-1 transition">&rarr;</span>
        </a>
    </div>

</div>
@endsection
