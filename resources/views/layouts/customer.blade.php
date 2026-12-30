<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'My Workspace — CampusDrop')</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-icon.jpg') }}">

    <!-- Instant Light/Dark Theme Initialization (Default: Light) -->
    <script>
        (function() {
            try {
                const savedTheme = localStorage.getItem('theme');
                if (savedTheme === 'dark') {
                    document.documentElement.classList.add('dark');
                    document.documentElement.setAttribute('data-theme', 'dark');
                } else {
                    document.documentElement.classList.remove('dark');
                    document.documentElement.setAttribute('data-theme', 'light');
                }
            } catch (e) {}
        })();

        window.toggleTheme = function(targetMode = null) {
            const html = document.documentElement;
            const currentlyDark = html.classList.contains('dark');
            const nextTheme = targetMode ? targetMode : (currentlyDark ? 'light' : 'dark');
            if (nextTheme === 'light') {
                html.classList.remove('dark');
                html.setAttribute('data-theme', 'light');
                localStorage.setItem('theme', 'light');
            } else {
                html.classList.add('dark');
                html.setAttribute('data-theme', 'dark');
                localStorage.setItem('theme', 'dark');
            }
            const detail = { theme: nextTheme, isDark: nextTheme === 'dark' };
            window.dispatchEvent(new CustomEvent('theme-changed', { detail }));
            document.dispatchEvent(new CustomEvent('theme-changed', { detail }));
        };
    </script>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700;800&display=swap" rel="stylesheet">

    <!-- Alpine.js -->
    <!-- Alpine.js is bundled locally via Vite (resources/js/app.js) -->

    <!-- Vite Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        [x-cloak] { display: none !important; }
    </style>

    @stack('styles')
</head>
@php
    $authUser = Auth::user();
    $custOrdersCount = $authUser ? \App\Models\Order::where('user_id', $authUser->id)->count() : 0;
    $custDesignsCount = $authUser ? \App\Models\Customization::where('user_id', $authUser->id)->count() : 0;
    $custOpenTickets = $authUser ? \App\Models\SupportTicket::where('user_id', $authUser->id)->whereIn('status', ['open', 'in_progress'])->count() : 0;
    $custCredits = $authUser?->aiCredit?->balance ?? \App\Models\AiCredit::DEFAULT_CREDITS;
@endphp
<body class="admin-shell h-screen w-screen overflow-hidden bg-[#F8FAFC] dark:bg-[#090D16] text-slate-900 dark:text-slate-100 font-sans antialiased selection:bg-violet-600 selection:text-white" x-data="{ sidebarOpen: false }">

    <div class="flex h-screen w-full overflow-hidden">

        <!-- Mobile Drawer Backdrop -->
        <div x-show="sidebarOpen"
             x-cloak
             x-transition:enter="transition-opacity ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="sidebarOpen = false"
             class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-sm lg:hidden">
        </div>

        <!-- ======================================================== -->
        <!-- LEFT PANE: FIXED CUSTOMER PORTAL SIDEBAR                 -->
        <!-- ======================================================== -->
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed inset-y-0 left-0 z-50 w-[264px] h-screen flex flex-col shrink-0 bg-white dark:bg-[#0D1320] border-r border-slate-200 dark:border-slate-800/80 transition-transform duration-200 ease-out lg:static">

            <!-- Brand Header (Locked Top) -->
            <div class="h-16 shrink-0 px-5 border-b border-slate-200 dark:border-slate-800/80 flex items-center justify-between">
                <a href="{{ route('customer.dashboard') }}" class="flex items-center group">
                    <x-brand-logo size="md" badge="PORTAL" subtitle="Campus Workspace" />
                </a>

                <button type="button" @click="sidebarOpen = false" class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Scrollable Navigation List -->
            <nav class="flex-1 overflow-y-auto admin-scrollbar px-3.5 py-5 space-y-6">

                <!-- Overview -->
                <div class="space-y-1">
                    <div class="px-3 pb-1 text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">Overview</div>

                    <a href="{{ route('customer.dashboard') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-semibold transition-all {{ request()->routeIs('customer.dashboard') ? 'bg-violet-600 text-white shadow-md shadow-violet-600/25' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800/60' }}">
                        <svg class="w-[18px] h-[18px] shrink-0 {{ request()->routeIs('customer.dashboard') ? 'text-white' : 'text-slate-400 dark:text-slate-500' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v5a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM14 5a1 1 0 011-1h4a1 1 0 011 1v2a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 16a1 1 0 011-1h4a1 1 0 011 1v3a1 1 0 01-1 1H5a1 1 0 01-1-1v-3zM14 13a1 1 0 011-1h4a1 1 0 011 1v6a1 1 0 01-1 1h-4a1 1 0 01-1-1v-6z" />
                        </svg>
                        <span>Dashboard</span>
                    </a>

                    <a href="{{ route('dashboard.orders') }}"
                       class="flex items-center justify-between px-3 py-2.5 rounded-xl text-[13px] font-semibold transition-all {{ request()->routeIs('dashboard.orders') ? 'bg-violet-600 text-white shadow-md shadow-violet-600/25' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800/60' }}">
                        <div class="flex items-center gap-3">
                            <svg class="w-[18px] h-[18px] shrink-0 {{ request()->routeIs('dashboard.orders') ? 'text-white' : 'text-slate-400 dark:text-slate-500' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                            </svg>
                            <span>My Orders</span>
                        </div>
                        @if($custOrdersCount > 0)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ request()->routeIs('dashboard.orders') ? 'bg-white/20 text-white' : 'bg-cyan-100 text-cyan-800 dark:bg-cyan-500/20 dark:text-cyan-300' }}">
                                {{ $custOrdersCount }}
                            </span>
                        @endif
                    </a>

                    <a href="{{ route('dashboard.customizations') }}"
                       class="flex items-center justify-between px-3 py-2.5 rounded-xl text-[13px] font-semibold transition-all {{ request()->routeIs('dashboard.customizations') ? 'bg-violet-600 text-white shadow-md shadow-violet-600/25' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800/60' }}">
                        <div class="flex items-center gap-3">
                            <svg class="w-[18px] h-[18px] shrink-0 {{ request()->routeIs('dashboard.customizations') ? 'text-white' : 'text-slate-400 dark:text-slate-500' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />
                            </svg>
                            <span>Saved Designs</span>
                        </div>
                        @if($custDesignsCount > 0)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ request()->routeIs('dashboard.customizations') ? 'bg-white/20 text-white' : 'bg-violet-100 text-violet-700 dark:bg-violet-500/20 dark:text-violet-300' }}">
                                {{ $custDesignsCount }}
                            </span>
                        @endif
                    </a>
                </div>

                <!-- Design Studios -->
                <div class="space-y-1">
                    <div class="px-3 pb-1 text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">Design Studios</div>

                    <a href="{{ route('editor.index') }}"
                       class="flex items-center justify-between px-3 py-2.5 rounded-xl text-[13px] font-semibold text-slate-600 dark:text-slate-400 hover:text-violet-700 dark:hover:text-violet-300 hover:bg-violet-50 dark:hover:bg-violet-500/10 transition-all">
                        <div class="flex items-center gap-3">
                            <svg class="w-[18px] h-[18px] shrink-0 text-violet-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                            </svg>
                            <span>2D Design Studio</span>
                        </div>
                        <span class="px-1.5 py-0.5 rounded text-[9px] font-black bg-violet-100 text-violet-700 dark:bg-violet-500/20 dark:text-violet-300">PRO</span>
                    </a>

                    <a href="{{ route('customizer.studio') }}"
                       class="flex items-center justify-between px-3 py-2.5 rounded-xl text-[13px] font-semibold text-slate-600 dark:text-slate-400 hover:text-cyan-700 dark:hover:text-cyan-300 hover:bg-cyan-50 dark:hover:bg-cyan-500/10 transition-all">
                        <div class="flex items-center gap-3">
                            <svg class="w-[18px] h-[18px] shrink-0 text-cyan-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/>
                            </svg>
                            <span>3D Customizer</span>
                        </div>
                        <span class="px-1.5 py-0.5 rounded text-[9px] font-black bg-cyan-100 text-cyan-700 dark:bg-cyan-500/20 dark:text-cyan-300">3D</span>
                    </a>

                    <a href="{{ route('ai-studio.index') }}"
                       class="flex items-center justify-between px-3 py-2.5 rounded-xl text-[13px] font-semibold text-slate-600 dark:text-slate-400 hover:text-fuchsia-700 dark:hover:text-fuchsia-300 hover:bg-fuchsia-50 dark:hover:bg-fuchsia-500/10 transition-all">
                        <div class="flex items-center gap-3">
                            <svg class="w-[18px] h-[18px] shrink-0 text-fuchsia-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                            <span>AI Design Studio</span>
                        </div>
                        <span class="px-1.5 py-0.5 rounded text-[9px] font-black bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300">AI</span>
                    </a>
                </div>

                <!-- Campus & Marketplace -->
                <div class="space-y-1">
                    <div class="px-3 pb-1 text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">Campus &amp; Marketplace</div>

                    <a href="{{ route('products.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-semibold text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800/60 transition-all">
                        <svg class="w-[18px] h-[18px] shrink-0 text-slate-400 dark:text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                        </svg>
                        <span>Explore Products</span>
                    </a>

                    <a href="{{ route('campaigns.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-semibold text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800/60 transition-all">
                        <svg class="w-[18px] h-[18px] shrink-0 text-slate-400 dark:text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <span>Group Drops</span>
                    </a>

                    <a href="{{ route('designs.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-semibold text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800/60 transition-all">
                        <svg class="w-[18px] h-[18px] shrink-0 text-slate-400 dark:text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span>Community Gallery</span>
                    </a>

                    <a href="{{ route('bulk-quote') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-semibold text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800/60 transition-all">
                        <svg class="w-[18px] h-[18px] shrink-0 text-slate-400 dark:text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <span>Bulk Quotes</span>
                    </a>
                </div>

                <!-- Credits & Support -->
                <div class="space-y-1">
                    <div class="px-3 pb-1 text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">Billing &amp; Help</div>

                    <a href="{{ route('pricing') }}"
                       class="flex items-center justify-between px-3 py-2.5 rounded-xl text-[13px] font-semibold text-slate-600 dark:text-slate-400 hover:text-amber-700 dark:hover:text-amber-300 hover:bg-amber-50 dark:hover:bg-amber-500/10 transition-all">
                        <div class="flex items-center gap-3">
                            <svg class="w-[18px] h-[18px] shrink-0 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span>AI Credits &amp; Pricing</span>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300">
                            {{ $custCredits }}
                        </span>
                    </a>

                    <a href="{{ route('support.index') }}"
                       class="flex items-center justify-between px-3 py-2.5 rounded-xl text-[13px] font-semibold text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800/60 transition-all">
                        <div class="flex items-center gap-3">
                            <svg class="w-[18px] h-[18px] shrink-0 text-slate-400 dark:text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"/>
                            </svg>
                            <span>Support Helpdesk</span>
                        </div>
                        @if($custOpenTickets > 0)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">
                                {{ $custOpenTickets }}
                            </span>
                        @endif
                    </a>

                    @if($authUser && in_array($authUser->role, ['admin', 'super_admin']))
                        <a href="{{ route('admin.dashboard') }}"
                           class="flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold text-violet-700 dark:text-violet-300 bg-violet-50 dark:bg-violet-500/10 hover:bg-violet-100 dark:hover:bg-violet-500/20 transition">
                            <span>Admin Command Center</span>
                            <span>↗</span>
                        </a>
                    @endif

                    <a href="{{ route('home') }}"
                       class="flex items-center justify-between px-3 py-2 rounded-xl text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-violet-700 dark:hover:text-violet-300 hover:bg-slate-100 dark:hover:bg-slate-800/50 transition">
                        <div class="flex items-center gap-3">
                            <svg class="w-4 h-4 text-violet-600 dark:text-violet-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                            </svg>
                            <span>Back to Storefront</span>
                        </div>
                        <span class="text-[10px] opacity-60">↗</span>
                    </a>
                </div>

            </nav>

            <!-- User Profile Footer (Locked Bottom) -->
            <div class="shrink-0 p-3.5 border-t border-slate-200 dark:border-slate-800/80 bg-slate-50/70 dark:bg-[#090D16]/60">
                <div class="flex items-center justify-between gap-2.5">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <img src="{{ $authUser?->avatar_url }}" alt="{{ $authUser?->name }}"
                             class="w-9 h-9 rounded-full object-cover ring-2 ring-violet-500/40 shrink-0">
                        <div class="min-w-0 flex-1">
                            <div class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ $authUser?->name ?? 'Student' }}</div>
                            <div class="text-[10px] font-semibold uppercase tracking-wide text-violet-600 dark:text-violet-400 truncate">
                                {{ str_replace('_', ' ', $authUser?->role ?? 'Customer') }}
                            </div>
                        </div>
                    </div>

                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" title="Sign Out" class="p-2 rounded-lg text-slate-500 hover:text-rose-600 dark:text-slate-400 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/10 transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- ======================================================== -->
        <!-- RIGHT PANE: COMPACT HEADER + SCROLLABLE WORKSPACE        -->
        <!-- ======================================================== -->
        <div class="flex-1 flex flex-col h-screen min-w-0 overflow-hidden bg-[#F8FAFC] dark:bg-[#090D16]">

            <!-- Top Bar (Matches Admin Panel) -->
            <header class="h-16 shrink-0 border-b border-slate-200 dark:border-slate-800/80 bg-white/90 dark:bg-[#0D1320]/90 backdrop-blur-md px-4 sm:px-6 lg:px-8 flex items-center justify-between z-30">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" @click="sidebarOpen = true" class="lg:hidden p-2 rounded-xl text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>

                    <div class="flex items-center gap-2 text-xs truncate">
                        <a href="{{ route('customer.dashboard') }}" class="text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 font-medium transition">Portal</a>
                        <svg class="w-3.5 h-3.5 text-slate-300 dark:text-slate-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                        </svg>
                        <span class="text-slate-900 dark:text-white font-bold truncate">@yield('page-title', 'Dashboard')</span>
                    </div>
                </div>

                <!-- Right Header Controls -->
                <div class="flex items-center gap-2.5 shrink-0">
                    <!-- Segmented Light/Dark Switch -->
                    <div class="inline-flex items-center p-0.5 rounded-xl bg-slate-100 dark:bg-slate-800/90 border border-slate-200 dark:border-slate-700/80" role="group" aria-label="Theme Switcher">
                        <button type="button" onclick="window.toggleTheme('light')"
                                class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition cursor-pointer bg-white text-slate-900 shadow-xs dark:bg-transparent dark:text-slate-400 dark:shadow-none dark:hover:text-slate-200">
                            <svg class="w-3.5 h-3.5 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                            <span class="hidden sm:inline">Light</span>
                        </button>
                        <button type="button" onclick="window.toggleTheme('dark')"
                                class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition cursor-pointer text-slate-500 hover:text-slate-900 dark:bg-slate-700 dark:text-white dark:shadow-xs">
                            <svg class="w-3.5 h-3.5 text-indigo-500 dark:text-indigo-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                            </svg>
                            <span class="hidden sm:inline">Dark</span>
                        </button>
                    </div>

                    <!-- High-Contrast AI Credits Pill -->
                    <a href="{{ route('pricing') }}"
                       class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-violet-100 hover:bg-violet-200 dark:bg-violet-500/20 dark:hover:bg-violet-500/30 border border-violet-300 dark:border-violet-500/40 text-violet-800 dark:text-violet-200 font-bold text-xs transition">
                        <span>⚡</span>
                        <span>{{ $custCredits }} Credits</span>
                    </a>

                    <!-- Storefront Shortcut -->
                    <a href="{{ route('home') }}"
                       class="hidden md:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800/80 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-semibold text-xs border border-slate-200 dark:border-slate-700/80 transition">
                        <span>Storefront</span>
                        <span class="opacity-60">↗</span>
                    </a>
                </div>
            </header>

            <!-- Scrollable Content Pane -->
            <main id="customer-main-scroll" class="flex-1 overflow-y-auto admin-scrollbar p-4 sm:p-6 lg:p-8">
                <div class="max-w-[1440px] mx-auto space-y-6 pb-8">
                    @yield('content')
                </div>
            </main>

        </div>
    </div>

    <!-- Compact Bottom-Right Flash Toast Listener -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof window.showToast !== 'function') return;
            @if(session('success'))
                window.showToast('success', @json(session('success')));
            @endif
            @if(session('error'))
                window.showToast('error', @json(session('error')));
            @endif
            @if(session('info'))
                window.showToast('info', @json(session('info')));
            @endif
            @if(session('warning'))
                window.showToast('warning', @json(session('warning')));
            @endif
        });
    </script>

    @stack('scripts')
</body>
</html>
