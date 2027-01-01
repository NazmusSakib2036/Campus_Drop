@extends('layouts.app')

@section('title', 'CampusDrop — AI-Powered 3D Campus Merchandise & Custom Bulk-Order Marketplace')

@section('content')
<div id="cd-scroll-progress" aria-hidden="true"></div>
@if(!empty($homeAnimation['enabled']) && ($homeAnimation['type'] ?? 'none') !== 'none')
<canvas id="cd-home-snow-canvas"
        data-animation-type="{{ $homeAnimation['type'] }}"
        data-animation-intensity="{{ $homeAnimation['intensity'] ?? 'medium' }}"
        data-animation-speed="{{ $homeAnimation['speed'] ?? 'normal' }}"
        class="fixed inset-0 w-full h-full pointer-events-none z-[15]"
        aria-hidden="true"></canvas>
@endif
<div class="relative overflow-hidden bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 transition-colors duration-300">

    <!-- ======================================================== -->
    <!-- SECTION 1: ANIMATED 3D HERO SECTION (THREE.JS STAGE)     -->
    <!-- ======================================================== -->
    <section class="relative min-h-[92vh] flex items-center bg-gradient-to-b from-white via-slate-50 to-indigo-50/40 dark:from-[#060914] dark:via-slate-950 dark:to-slate-950 bg-grid-pattern overflow-hidden pt-8 pb-16"
             x-data="{
                 heroGarment: 'hoodie',
                 heroSpin: true,
                 heroSide: 'front',
                 heroDeg: 0,
                 activeTone: 0,
                 tones: [
                     { name: 'Obsidian Aurora', c1: '#0F172A', c2: '#312E81', acc: '#06B6D4' },
                     { name: 'Electric Violet', c1: '#5B21B6', c2: '#2563EB', acc: '#38BDF8' },
                     { name: 'Arctic Pearl', c1: '#F1F5F9', c2: '#CBD5E1', acc: '#7C3AED' },
                     { name: 'Emerald Strike', c1: '#064E3B', c2: '#0F766E', acc: '#34D399' },
                     { name: 'Midnight Indigo', c1: '#1E1B4B', c2: '#4C1D95', acc: '#E879F9' },
                     { name: 'Crimson Velocity', c1: '#881337', c2: '#BE123C', acc: '#FBBF24' },
                 ],
                 selectGarment(t) {
                     this.heroGarment = t;
                     if (window.setHeroGarmentType) window.setHeroGarmentType(t);
                 },
                 selectTone(idx) {
                     this.activeTone = idx;
                     const t = this.tones[idx];
                     if (window.setHeroGarmentColor) window.setHeroGarmentColor(t.c1, t.c2, t.acc);
                 },
                 snapView(view) {
                     this.heroSpin = false;
                     this.heroSide = view;
                     if (window.setHeroView) window.setHeroView(view);
                 },
                 toggleSpin() {
                     if (window.toggleHeroAutoRotate) this.heroSpin = window.toggleHeroAutoRotate();
                 },
                 resetView() {
                     if (window.resetHero3DView) { window.resetHero3DView(); this.heroSpin = true; }
                 }
             }"
             @hero-view-changed.window="heroSide = $event.detail.side; heroDeg = $event.detail.deg">
        <!-- Drifting Ambient Aurora Orbs -->
        <div class="orb-float-1 absolute -top-28 -left-24 w-[520px] h-[520px] bg-violet-500/20 dark:bg-violet-600/25 rounded-full blur-[130px] pointer-events-none"></div>
        <div class="orb-float-2 absolute -bottom-32 -right-24 w-[560px] h-[560px] bg-cyan-400/20 dark:bg-cyan-500/20 rounded-full blur-[130px] pointer-events-none"></div>
        <div class="orb-float-3 absolute top-1/3 left-1/2 -translate-x-1/2 w-[380px] h-[380px] bg-indigo-400/10 dark:bg-fuchsia-600/10 rounded-full blur-[110px] pointer-events-none"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full relative z-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                
                <!-- Hero Left: Typography, 3D Controls & CTAs -->
                <div class="lg:col-span-6 xl:col-span-7 space-y-6 text-center lg:text-left">
                    <div id="hero-badge" class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-white/80 dark:bg-violet-500/10 border border-violet-500/30 backdrop-blur-md text-xs font-bold text-violet-700 dark:text-violet-300 shadow-sm">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span>Next-Gen 3D Campus Merch Platform v2.6</span>
                        <span class="px-1.5 py-0.5 rounded-full bg-violet-600 text-white text-[9px] font-black uppercase">Three.js Live</span>
                    </div>

                    <h1 id="hero-headline" class="text-4xl sm:text-6xl xl:text-7xl font-black font-display tracking-tight text-slate-900 dark:text-white leading-[1.05]">
                        Your Campus.<br>
                        Your Identity.<br>
                        <span class="animate-gradient-text bg-gradient-to-r from-violet-600 via-fuchsia-500 to-cyan-500 dark:from-violet-400 dark:via-pink-400 dark:to-cyan-300 bg-clip-text text-transparent">
                            Your Merchandise.
                        </span>
                    </h1>

                    <p id="hero-subtext" class="text-base sm:text-lg text-slate-600 dark:text-slate-400 max-w-xl mx-auto lg:mx-0 leading-relaxed">
                        Sculpt in interactive 3D &amp; 2D studios, generate custom crests with Gemini AI, export CMYK <strong>.ai</strong> print packs, and launch bulk group drops with automatic volume discounts.
                    </p>

                    <!-- Interactive Live 3D Model Switcher + Gradient Tone Jewels -->
                    <div id="hero-controls" class="space-y-3 pt-1">
                        <!-- 5-Garment 3D Switcher -->
                        <div class="flex flex-wrap items-center justify-center lg:justify-start gap-1.5">
                            <template x-for="item in [
                                { key: 'hoodie', label: 'Hoodie' },
                                { key: 'jersey', label: 'Jersey' },
                                { key: 'tshirt', label: 'T-Shirt' },
                                { key: 'cap', label: 'Cap' },
                                { key: 'bag', label: 'Tote Bag' }
                            ]" :key="item.key">
                                <button type="button"
                                        @click="selectGarment(item.key)"
                                        :class="heroGarment === item.key ? 'bg-gradient-to-r from-violet-600 to-indigo-600 text-white shadow-lg shadow-violet-600/30 scale-105' : 'bg-white/85 dark:bg-slate-900/80 text-slate-700 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-800 border border-slate-200 dark:border-white/10'"
                                        class="px-3.5 py-1.5 rounded-xl text-xs font-black transition-all duration-200 cursor-pointer"
                                        x-text="item.label"></button>
                            </template>
                        </div>

                        <!-- Gradient Swatch Jewels -->
                        <div class="flex items-center justify-center lg:justify-start gap-2.5">
                            <span class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mr-1">
                                3D Tone:
                            </span>
                            <template x-for="(t, idx) in tones" :key="t.name">
                                <button type="button"
                                        @click="selectTone(idx)"
                                        :title="t.name"
                                        :class="activeTone === idx ? 'ring-2 ring-violet-500 ring-offset-2 ring-offset-white dark:ring-offset-slate-950 scale-115' : 'opacity-85 hover:opacity-100 hover:scale-110'"
                                        class="w-7 h-7 rounded-full border border-white/60 dark:border-slate-700 shadow-md transition-all cursor-pointer"
                                        :style="`background: linear-gradient(135deg, ${t.c1}, ${t.c2});`"></button>
                            </template>
                        </div>
                    </div>

                    <!-- CTA Action Cluster -->
                    <div id="hero-cta-group" class="flex flex-wrap items-center justify-center lg:justify-start gap-3.5 pt-2">
                        <a href="{{ route('editor.index') }}" class="btn-shimmer px-6 py-3.5 rounded-2xl text-xs sm:text-sm font-black text-white bg-gradient-to-r from-violet-600 via-indigo-600 to-purple-600 hover:from-violet-500 hover:to-purple-500 shadow-xl shadow-violet-600/30 flex items-center gap-2 transition duration-200 hover:scale-105 active:scale-95 group">
                            <span class="px-1.5 py-0.5 rounded bg-white/20 text-[10px] font-black">2D</span>
                            <span>Design Studio Pro</span>
                            <svg class="w-4 h-4 group-hover:translate-x-1 transition" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                            </svg>
                        </a>

                        <a href="{{ route('customizer.studio') }}" class="btn-shimmer px-6 py-3.5 rounded-2xl text-xs sm:text-sm font-black text-slate-900 dark:text-white bg-white/90 hover:bg-white dark:bg-slate-900/90 dark:hover:bg-slate-800 border border-slate-200 dark:border-white/10 hover:border-cyan-500/60 shadow-lg flex items-center gap-2 transition duration-200 hover:scale-105 active:scale-95">
                            <span class="px-1.5 py-0.5 rounded bg-cyan-500/20 text-cyan-700 dark:text-cyan-300 text-[10px] font-black">3D</span>
                            <span>3D Customizer</span>
                        </a>

                        <a href="{{ route('ai-studio.index') }}" class="px-5 py-3.5 rounded-2xl text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-300 hover:text-violet-700 dark:hover:text-white hover:bg-white/80 dark:hover:bg-slate-800/60 transition flex items-center gap-1.5 border border-transparent hover:border-violet-500/30">
                            <span>✨ AI Studio</span>
                        </a>
                    </div>

                    <!-- Platform Animated Metrics Bar -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-6 border-t border-slate-200/80 dark:border-slate-800/80 max-w-xl mx-auto lg:mx-0">
                        <div class="p-2.5 rounded-2xl bg-white/70 dark:bg-slate-900/50 border border-slate-200/70 dark:border-white/5 backdrop-blur-sm">
                            <div class="text-xl sm:text-2xl font-black font-display text-slate-900 dark:text-white" data-count-to="15" data-count-suffix="+">15+</div>
                            <div class="text-[10px] font-semibold text-slate-500 dark:text-slate-400">Campuses Active</div>
                        </div>
                        <div class="p-2.5 rounded-2xl bg-white/70 dark:bg-slate-900/50 border border-slate-200/70 dark:border-white/5 backdrop-blur-sm">
                            <div class="text-xl sm:text-2xl font-black font-display text-cyan-600 dark:text-cyan-400" data-count-to="14.8" data-count-decimals="1" data-count-suffix="k+">14.8k+</div>
                            <div class="text-[10px] font-semibold text-slate-500 dark:text-slate-400">Pieces Made</div>
                        </div>
                        <div class="p-2.5 rounded-2xl bg-white/70 dark:bg-slate-900/50 border border-slate-200/70 dark:border-white/5 backdrop-blur-sm">
                            <div class="text-xl sm:text-2xl font-black font-display text-violet-600 dark:text-violet-400" data-count-to="99.4" data-count-decimals="1" data-count-suffix="%">99.4%</div>
                            <div class="text-[10px] font-semibold text-slate-500 dark:text-slate-400">DTF &amp; Fleece Sat.</div>
                        </div>
                        <div class="p-2.5 rounded-2xl bg-white/70 dark:bg-slate-900/50 border border-slate-200/70 dark:border-white/5 backdrop-blur-sm">
                            <div class="text-xl sm:text-2xl font-black font-display text-emerald-600 dark:text-emerald-400">৳{{ (int) \App\Models\Setting::get('shipping_campus_dhaka', \App\Models\Setting::get('shipping_campus_pickup', 50)) }}</div>
                            <div class="text-[10px] font-semibold text-slate-500 dark:text-slate-400">Campus Delivery</div>
                        </div>
                    </div>
                </div>

                <!-- Hero Right: Upgraded Interactive 3D Three.js Stage -->
                <div id="hero-3d-stage" class="lg:col-span-6 xl:col-span-5 relative">
                    <div class="stage-3d-frame relative w-full aspect-square max-w-[520px] mx-auto rounded-[28px] p-[2px] bg-gradient-to-br from-violet-500/60 via-indigo-400/30 to-cyan-400/60">
                        <!-- Canvas Container -->
                        <div id="hero-3d-canvas" class="w-full h-full rounded-[26px] cursor-grab active:cursor-grabbing relative overflow-hidden flex items-center justify-center">
                            <div class="text-center text-xs text-slate-400 dark:text-slate-500 space-y-2 pointer-events-none">
                                <div class="w-8 h-8 mx-auto border-2 border-violet-500 border-t-transparent rounded-full animate-spin"></div>
                                <div>Initializing Three.js 3D Stage...</div>
                            </div>
                        </div>

                        <!-- Floating Top-Left 3D HUD Pill -->
                        <div class="float-hud-slow hidden sm:flex absolute -top-3.5 -left-3.5 px-3 py-1.5 rounded-2xl bg-white/95 dark:bg-slate-900/95 border border-violet-500/30 shadow-xl backdrop-blur-md items-center gap-2 pointer-events-none">
                            <span class="w-2.5 h-2.5 rounded-full bg-violet-500 animate-pulse"></span>
                            <div class="leading-tight">
                                <div class="text-[10px] font-black text-slate-900 dark:text-white">360° All-Side 3D View</div>
                                <div class="text-[9px] font-mono text-violet-600 dark:text-violet-300" x-text="heroGarment.toUpperCase() + ' • ' + heroSide.toUpperCase() + ' (' + heroDeg + '°)'"></div>
                            </div>
                        </div>

                        <!-- Floating Top-Right Mini Controls (Front / Side / Back / Spin / Reset) -->
                        <div class="absolute top-3 right-3 flex items-center gap-1 z-20">
                            <div class="inline-flex items-center p-0.5 rounded-xl bg-white/90 dark:bg-slate-900/90 border border-slate-200/80 dark:border-slate-700 shadow-md backdrop-blur-md">
                                <button type="button"
                                        @click="snapView('front')"
                                        :class="heroSide === 'front' && !heroSpin ? 'bg-violet-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-violet-600'"
                                        class="px-2 py-1 rounded-lg text-[10px] font-black transition cursor-pointer">
                                    Front
                                </button>
                                <button type="button"
                                        @click="snapView('side')"
                                        :class="heroSide === 'side' && !heroSpin ? 'bg-violet-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-violet-600'"
                                        class="px-2 py-1 rounded-lg text-[10px] font-black transition cursor-pointer">
                                    Side
                                </button>
                                <button type="button"
                                        @click="snapView('back')"
                                        :class="heroSide === 'back' && !heroSpin ? 'bg-violet-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-violet-600'"
                                        class="px-2 py-1 rounded-lg text-[10px] font-black transition cursor-pointer">
                                    Back
                                </button>
                            </div>
                            <button type="button"
                                    @click="toggleSpin()"
                                    :class="heroSpin ? 'bg-violet-600 text-white' : 'bg-white/90 dark:bg-slate-900/90 text-slate-700 dark:text-slate-300'"
                                    class="px-2.5 py-1.5 rounded-xl text-[10px] font-black border border-white/40 dark:border-slate-700 shadow-md backdrop-blur-md transition cursor-pointer">
                                <span x-text="heroSpin ? '⟳ 360°' : '❚❚'"></span>
                            </button>
                            <button type="button"
                                    @click="resetView()"
                                    title="Reset Camera"
                                    class="px-2 py-1.5 rounded-xl text-[10px] font-black bg-white/90 dark:bg-slate-900/90 text-slate-700 dark:text-slate-300 border border-white/40 dark:border-slate-700 shadow-md backdrop-blur-md hover:scale-105 transition cursor-pointer">
                                ↺
                            </button>
                        </div>

                        <!-- Floating Bottom-Right Spec Pill -->
                        <div class="float-hud-rev hidden sm:flex absolute -bottom-3 -right-3 px-3 py-1.5 rounded-2xl bg-white/95 dark:bg-slate-900/95 border border-cyan-500/35 shadow-xl backdrop-blur-md items-center gap-2 pointer-events-none">
                            <span class="px-1.5 py-0.5 rounded-md bg-cyan-500/15 text-cyan-700 dark:text-cyan-300 text-[9px] font-black font-mono">CMYK</span>
                            <div class="leading-tight">
                                <div class="text-[10px] font-black text-slate-900 dark:text-white">.AI Vector Pack Ready</div>
                                <div class="text-[9px] text-slate-500 dark:text-slate-400">Print-Grade Cut &amp; Sew</div>
                            </div>
                        </div>

                        <!-- 3D Interaction Hint Pill -->
                        <div class="absolute bottom-3.5 left-1/2 -translate-x-1/2 px-3.5 py-1 rounded-full bg-white/90 dark:bg-slate-900/90 border border-slate-200 dark:border-slate-700/80 text-[10px] font-bold text-slate-800 dark:text-slate-200 backdrop-blur-md flex items-center gap-2 pointer-events-none shadow-lg whitespace-nowrap">
                            <span class="w-1.5 h-1.5 rounded-full bg-cyan-500 animate-ping"></span>
                            <span>Drag 360° to Orbit All Sides • Scroll to Zoom</span>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- ======================================================== -->
    <!-- KINETIC INFINITE MARQUEE RIBBON                          -->
    <!-- ======================================================== -->
    <div class="cd-on-dark py-3.5 bg-gradient-to-r from-violet-600 via-indigo-600 to-cyan-600 text-white shadow-inner border-y border-white/15 select-none">
        <div class="cd-marquee">
            <div class="cd-marquee-track text-[11px] font-black uppercase tracking-[0.18em]">
                @for($m = 0; $m < 2; $m++)
                <div class="flex items-center gap-8 pr-8 whitespace-nowrap">
                    <span>✦ Interactive Three.js 3D Studio</span>
                    <span>✦ 2D Cut &amp; Sew Pattern Editor</span>
                    <span>✦ Brush Jacquard • Leaf Jacquard • Honeycomb • Mesh</span>
                    <span>✦ AI Vector Crest Studio (Gemini)</span>
                    <span>✦ Adobe Illustrator (.AI) CMYK Print Pack</span>
                    <span>✦ 100+ Editable Pro Templates</span>
                    <span>✦ Group Campaigns &amp; Tiered Bulk Discounts</span>
                    <span>✦ Verified Campus Factories</span>
                </div>
                @endfor
            </div>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- SECTION 2: FEATURED MERCHANDISE COLLECTIONS              -->
    <!-- ======================================================== -->
    <section class="py-20 bg-slate-100/70 dark:bg-slate-900/50 border-y border-slate-200 dark:border-slate-800/80 relative" x-data="{ activeCategory: 'all' }">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <div data-reveal class="flex flex-col md:flex-row md:items-end justify-between mb-10 gap-4">
                <div>
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-violet-500/10 border border-violet-500/20 text-xs font-bold text-violet-700 dark:text-violet-300 uppercase tracking-wider mb-2">
                        <span>🏷️</span> University Grade Merchandise
                    </div>
                    <h2 class="text-3xl sm:text-4xl font-black font-display text-slate-900 dark:text-white">
                        Featured Merchandise Collections
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1 max-w-xl leading-relaxed">
                        Precision cut, heavyweight textiles tailored for university departments, esports rosters, debating teams, and campus batch reunions.
                    </p>
                </div>
                
                <a href="{{ route('products.index') }}" class="text-xs sm:text-sm font-bold text-violet-600 dark:text-violet-400 hover:text-violet-500 flex items-center gap-1.5 group shrink-0">
                    <span>Explore All Garments & Accessories</span>
                    <span class="group-hover:translate-x-1 transition">&rarr;</span>
                </a>
            </div>

            <!-- Category Pills / Tabs -->
            <div class="flex flex-wrap items-center gap-2 pb-6 border-b border-slate-200 dark:border-slate-800/80 mb-8">
                <button type="button" 
                        @click="activeCategory = 'all'" 
                        :class="activeCategory === 'all' ? 'bg-violet-600 text-white font-black shadow-md shadow-violet-600/30' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-800'" 
                        class="px-4 py-2 rounded-xl text-xs font-bold transition-all">
                    All Collections
                </button>
                @foreach($categories as $cat)
                    <button type="button" 
                            @click="activeCategory = '{{ $cat->slug }}'" 
                            :class="activeCategory === '{{ $cat->slug }}' ? 'bg-violet-600 text-white font-black shadow-md shadow-violet-600/30' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-800'" 
                            class="px-4 py-2 rounded-xl text-xs font-bold transition-all">
                        {{ $cat->name }}
                    </button>
                @endforeach
            </div>

            <!-- Real Merchandise Products Grid -->
            <div data-reveal-grid class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                @forelse($featuredProducts as $prod)
                <div x-show="activeCategory === 'all' || activeCategory === '{{ $prod->category?->slug }}'" 
                     x-transition 
                     class="tilt-3d glass-card rounded-3xl p-4 border border-slate-200 dark:border-slate-800/80 bg-white dark:bg-slate-900/60 shadow-lg hover:shadow-2xl transition-all duration-300 flex flex-col justify-between group">
                    
                    <div>
                        <!-- Product Image with 3D/2D Badges -->
                        <div class="relative aspect-square rounded-2xl bg-slate-100 dark:bg-slate-950 overflow-hidden mb-4 border border-slate-200/80 dark:border-white/5 flex items-center justify-center">
                            <img src="{{ $prod->featured_image_url }}" 
                                 alt="{{ $prod->name }}" 
                                 class="w-full h-full object-contain p-3 group-hover:scale-105 transition duration-500" 
                                 onerror="this.onerror=null; this.src='{{ $prod->fallback_image_url }}';">
                            
                            <!-- Badges -->
                            <div class="absolute top-2.5 left-2.5 flex items-center gap-1.5">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-black bg-violet-600 text-white shadow-sm">
                                    2D & 3D Ready
                                </span>
                            </div>

                            @if($prod->category)
                                <div class="absolute bottom-2.5 left-2.5">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-white/90 dark:bg-slate-900/90 text-slate-800 dark:text-slate-200 backdrop-blur-md border border-slate-200 dark:border-slate-700">
                                        {{ $prod->category->name }}
                                    </span>
                                </div>
                            @endif
                        </div>

                        <!-- Product Title & Fabric Description -->
                        <div class="space-y-1.5">
                            <h3 class="font-bold text-slate-900 dark:text-white text-base group-hover:text-violet-600 dark:group-hover:text-violet-400 transition line-clamp-1">
                                {{ $prod->name }}
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2 leading-relaxed">
                                {{ $prod->description ?? 'Premium university-grade apparel optimized for DTF & screen print applications.' }}
                            </p>
                        </div>

                        <!-- Pricing & Bulk Tier Note -->
                        <div class="pt-3 border-t border-slate-100 dark:border-slate-800/80 mt-3 flex items-baseline justify-between">
                            <div>
                                <span class="text-xs text-slate-400">Starting Price:</span>
                                <div class="text-lg font-black text-slate-900 dark:text-white">
                                    ৳{{ rtrim(rtrim(number_format($prod->main_print_price, 2), '0'), '.') }}
                                </div>
                                <span class="text-[10px] text-slate-400 dark:text-slate-500 font-medium">Plain base: ৳{{ number_format($prod->base_price) }}</span>
                            </div>
                            <div class="text-right">
                                <span class="text-[10px] px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 font-black">
                                    Up to 30% OFF bulk
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Direct Dual Actions: 2D Studio + 3D View -->
                    <div class="grid grid-cols-2 gap-2 pt-4 border-t border-slate-100 dark:border-slate-800 mt-3">
                        <a href="{{ route('editor.index', ['product_id' => $prod->id]) }}" 
                           class="py-2.5 px-2 rounded-xl bg-violet-600 hover:bg-violet-500 text-white font-bold text-xs text-center shadow-md shadow-violet-600/20 transition flex items-center justify-center gap-1.5">
                            <span class="text-[10px] px-1 py-0.2 rounded bg-white/20 font-black">2D</span>
                            <span>Design</span>
                        </a>

                        <a href="{{ route('customizer.studio', ['product_id' => $prod->id]) }}" 
                           class="py-2.5 px-2 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 font-bold text-xs text-center transition flex items-center justify-center gap-1.5">
                            <span class="text-[10px] px-1 py-0.2 rounded bg-cyan-500/20 text-cyan-700 dark:text-cyan-300 font-black">3D</span>
                            <span>Preview</span>
                        </a>
                    </div>
                </div>
                @empty
                <div class="col-span-full p-12 text-center rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-500">
                    No products found.
                </div>
                @endforelse
            </div>

            <!-- Bottom Bulk Merch Callout Strip -->
            <div class="cd-on-dark mt-12 rounded-3xl p-6 sm:p-8 bg-gradient-to-r from-violet-600 via-indigo-600 to-cyan-600 text-white shadow-2xl flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div class="space-y-1">
                    <span class="px-2.5 py-0.5 rounded-full bg-white/20 text-[10px] font-black uppercase tracking-wider">Department & Fest Bulk Sourcing</span>
                    <h3 class="text-xl sm:text-2xl font-black font-display">Need 50 to 5,000+ pieces for your university club?</h3>
                    <p class="text-xs sm:text-sm text-white/80 max-w-xl">Get instant factory tiered pricing, free physical sizing samples, and guaranteed delivery before your event.</p>
                </div>
                <div class="flex items-center gap-3 shrink-0">
                    <a href="{{ route('bulk-quote') }}" class="px-6 py-3.5 rounded-2xl bg-white text-slate-950 font-black text-xs sm:text-sm shadow-xl hover:bg-slate-100 transition hover:scale-105 active:scale-95">
                        Get Instant Quote &rarr;
                    </a>
                </div>
            </div>

        </div>
    </section>

    <!-- ======================================================== -->
    <!-- SECTION 2B: 100+ READY-TO-EDIT PRO TEMPLATES (FRONT+BACK) -->
    <!-- ======================================================== -->
    <section id="pro-templates" class="py-20 bg-slate-50 dark:bg-slate-950 relative" x-data="homeTemplateShowcase()">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <div data-reveal class="flex flex-col lg:flex-row lg:items-end justify-between mb-8 gap-4">
                <div>
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-cyan-500/10 border border-cyan-500/30 text-xs font-bold text-cyan-700 dark:text-cyan-300 uppercase tracking-wider mb-2">
                        <span>🎨</span> 100+ Editable Front &amp; Back Templates
                    </div>
                    <h2 class="text-3xl sm:text-4xl font-black font-display text-slate-900 dark:text-white">
                        Pick a Pro Template. Swap Logo &amp; Order.
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1 max-w-2xl leading-relaxed">
                        20+ gradient-styled Front &amp; Back templates for every product category — Jerseys (Brush Jacquard, Leaf Jacquard, Honeycomb, Mesh), T-Shirts, Hoodies, Tote Bags &amp; Caps. Click <strong>Edit</strong> to open the exact design in the studio!
                    </p>
                </div>

                <!-- Live Search Input -->
                <div class="w-full lg:w-72 shrink-0">
                    <div class="relative">
                        <input type="text"
                               x-model="search"
                               @input="visibleLimit = 12"
                               placeholder="Search jersey, jacquard, esports..."
                               class="w-full pl-9 pr-3.5 py-2.5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-800 dark:text-white focus:outline-none focus:ring-2 focus:ring-violet-500 shadow-sm">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Category Filter Pills (20+ per product) -->
            <div class="flex flex-wrap items-center gap-2 pb-6 border-b border-slate-200 dark:border-slate-800/80 mb-8">
                <template x-for="cat in categories" :key="cat.key">
                    <button type="button"
                            @click="selectCategory(cat.key)"
                            :class="activeType === cat.key ? 'bg-gradient-to-r from-violet-600 to-indigo-600 text-white font-black shadow-md shadow-violet-600/30' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-800'"
                            class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5">
                        <span x-text="cat.icon"></span>
                        <span x-text="cat.label"></span>
                        <span class="px-1.5 py-0.2 rounded-full text-[10px] font-black"
                              :class="activeType === cat.key ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400'"
                              x-text="countByType(cat.key)"></span>
                    </button>
                </template>
            </div>

            <!-- Templates Grid (Dual Front + Back Preview Cards) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
                <template x-for="tpl in visibleTemplates" :key="tpl.id">
                    <div class="tilt-3d glass-card rounded-3xl p-4 border border-slate-200 dark:border-slate-800/80 bg-white dark:bg-slate-900/70 shadow-lg hover:shadow-2xl hover:border-violet-500/40 transition-all duration-300 flex flex-col justify-between group">
                        <div>
                            <!-- Front + Back Dual Mockup Stage -->
                            <div class="relative rounded-2xl bg-gradient-to-b from-slate-100 to-slate-200/70 dark:from-[#0B0F17] dark:to-[#111827] border border-slate-200/80 dark:border-white/10 p-3 mb-3.5 overflow-hidden">
                                <div class="flex items-center justify-between mb-1.5">
                                    <span class="px-2 py-0.5 rounded-md text-[9px] font-black uppercase tracking-wider bg-violet-600/90 text-white shadow-sm" x-text="tpl.category_tag"></span>
                                    <div class="flex items-center gap-1">
                                        <span class="w-3.5 h-3.5 rounded-full border border-white/50 shadow-sm" :style="`background: linear-gradient(135deg, ${tpl.color_primary}, ${tpl.color_secondary});`" title="Gradient Body"></span>
                                        <span class="w-2.5 h-2.5 rounded-full border border-white/40" :style="`background-color: ${tpl.accent_color};`" title="Accent Trim"></span>
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-1.5 items-center py-1">
                                    <div class="text-center">
                                        <img :src="getSvgPreview(tpl, 'front')" :alt="tpl.name + ' Front'" class="w-full h-36 object-contain drop-shadow-md group-hover:scale-105 transition duration-300" loading="lazy">
                                        <span class="text-[9px] font-bold uppercase tracking-wider text-slate-400">Front</span>
                                    </div>
                                    <div class="text-center">
                                        <img :src="getSvgPreview(tpl, 'back')" :alt="tpl.name + ' Back'" class="w-full h-36 object-contain drop-shadow-md group-hover:scale-105 transition duration-300" loading="lazy">
                                        <span class="text-[9px] font-bold uppercase tracking-wider text-slate-400">Back</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Template Info -->
                            <div class="space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[10px] font-black uppercase tracking-wider text-violet-600 dark:text-cyan-400" x-text="tpl.product_label"></span>
                                    <span class="text-[9px] font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 px-1.5 py-0.5 rounded" x-text="tpl.recommended_fabric.split('(')[0].trim()"></span>
                                </div>
                                <h3 class="font-bold text-slate-900 dark:text-white text-sm group-hover:text-violet-600 dark:group-hover:text-violet-400 transition line-clamp-1" x-text="tpl.name"></h3>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 line-clamp-1" x-text="tpl.subtitle"></p>
                                <div class="text-[9px] font-mono text-cyan-600 dark:text-cyan-400 font-bold truncate pt-0.5"
                                     x-text="window.cdHexToCmyk ? window.cdHexToCmyk(tpl.color_primary).formatted : tpl.color_primary"></div>
                            </div>
                        </div>

                        <!-- Edit & Customize CTA -> Opens directly in /editor with exact design -->
                        <div class="pt-3 mt-3 border-t border-slate-100 dark:border-slate-800/80 flex items-center gap-2">
                            <a :href="'{{ route('editor.index') }}?template=' + encodeURIComponent(tpl.id)"
                               class="flex-1 py-2.5 px-3 rounded-xl bg-gradient-to-r from-violet-600 via-indigo-600 to-purple-600 hover:from-violet-500 hover:to-purple-500 text-white font-black text-xs text-center shadow-md shadow-violet-600/25 transition hover:scale-[1.02] active:scale-95 flex items-center justify-center gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                <span>Edit Design &amp; Order</span>
                            </a>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Load More / Show All Bar -->
            <div class="mt-8 flex flex-wrap items-center justify-center gap-3" x-show="filteredTemplates.length > visibleLimit">
                <button type="button"
                        @click="visibleLimit += 12"
                        class="px-6 py-3 rounded-2xl bg-white dark:bg-slate-900 hover:bg-slate-100 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-black text-slate-800 dark:text-white shadow-md transition hover:scale-105">
                    Load More Templates (<span x-text="filteredTemplates.length - visibleLimit"></span> remaining)
                </button>
                <button type="button"
                        @click="visibleLimit = filteredTemplates.length"
                        class="px-5 py-3 rounded-2xl bg-violet-600/10 hover:bg-violet-600/20 border border-violet-500/30 text-xs font-black text-violet-700 dark:text-violet-300 transition">
                    Show All <span x-text="filteredTemplates.length"></span>
                </button>
            </div>

        </div>
    </section>

    <!-- ======================================================== -->
    <!-- SECTION 3: ⚡ AI DESIGN INTELLIGENCE                      -->
    <!-- ======================================================== -->
    <section class="py-24 relative overflow-hidden bg-slate-50 dark:bg-slate-950" x-data="{
        samplePrompt: 'Futuristic cybernetic falcon mascot for BUET Robotics with neon circuit lines and geometric vector shield',
        activeConcept: 0,
        concepts: [
            { id: 1, title: 'BUET Robotics Cyber Falcon', img: '{{ asset('images/products/jersey.svg') }}', style: 'Neon Vector Emblem' },
            { id: 2, title: 'NUB CSE Day Tech Laurel', img: '{{ asset('images/products/tshirt.svg') }}', style: 'Dark Gradient Badge' },
            { id: 3, title: 'DU Debating Heritage Crest', img: '{{ asset('images/products/hoodie.svg') }}', style: 'Metallic Crest 300DPI' },
            { id: 4, title: 'NSU Wildcats Athletic Predator', img: '{{ asset('images/products/cap.svg') }}', style: 'Geometric Streetwear' }
        ]
    }">
        <div class="absolute w-[500px] h-[500px] bg-violet-600/10 dark:bg-violet-600/20 rounded-full blur-[140px] pointer-events-none top-1/2 left-0"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
                
                <!-- Left Details Column -->
                <div data-reveal class="lg:col-span-5 space-y-6">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-violet-500/10 border border-violet-500/30 text-xs font-bold text-violet-700 dark:text-violet-300">
                        ⚡ AI Design Intelligence
                    </div>

                    <h2 class="text-3xl sm:text-4xl font-black font-display text-slate-900 dark:text-white leading-tight">
                        Turn Simple Prompts Into High-Impact Campus Merch.
                    </h2>

                    <p class="text-slate-600 dark:text-slate-400 text-sm leading-relaxed">
                        No graphic design degree required. CampusDrop's neural apparel engine generates print-ready vector concepts, balances contrast for silk-screen & DTF printing, and seamlessly imports into both our 2D Studio and 3D Customizer.
                    </p>

                    <div class="space-y-3.5 text-xs text-slate-700 dark:text-slate-300">
                        <div class="flex items-start gap-3">
                            <div class="w-6 h-6 rounded-lg bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 font-bold">✓</div>
                            <div>
                                <strong class="text-slate-900 dark:text-white block font-bold">Neural Campus Crests & Mascot Vectors:</strong>
                                Generates 4 tailored variations per prompt styled for university departments and clubs.
                            </div>
                        </div>

                        <div class="flex items-start gap-3">
                            <div class="w-6 h-6 rounded-lg bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 font-bold">✓</div>
                            <div>
                                <strong class="text-slate-900 dark:text-white block font-bold">Automatic Background Transparency:</strong>
                                Isolates silhouettes with zero edge halos, ready for dark and light textile placements.
                            </div>
                        </div>

                        <div class="flex items-start gap-3">
                            <div class="w-6 h-6 rounded-lg bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 font-bold">✓</div>
                            <div>
                                <strong class="text-slate-900 dark:text-white block font-bold">1-Click 2D & 3D Studio Bridge:</strong>
                                Seamlessly transfer generated vectors onto the garment canvas with full scale, rotate, and color controls.
                            </div>
                        </div>
                    </div>

                    <div class="pt-2 flex items-center gap-3">
                        <a href="{{ route('ai-studio.index') }}" class="inline-flex items-center gap-2 px-6 py-3.5 rounded-2xl bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-500 hover:to-indigo-500 font-black text-white text-xs sm:text-sm shadow-xl shadow-violet-600/30 transition hover:scale-105 active:scale-95">
                            <span>Open AI Design Studio</span>
                            <span class="text-xs">&rarr;</span>
                        </a>
                        <span class="text-xs text-slate-500 dark:text-slate-400">⚡ 2 Free Starter Credits</span>
                    </div>
                </div>

                <!-- Right Interactive Prompt Simulation Box -->
                <div data-reveal class="lg:col-span-7">
                    <div class="tilt-3d glass-card p-6 sm:p-8 rounded-3xl border border-slate-200 dark:border-slate-800/80 bg-white/95 dark:bg-slate-900/90 shadow-2xl relative space-y-6">
                        
                        <div class="flex items-center justify-between pb-4 border-b border-slate-200 dark:border-slate-800 text-xs">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-violet-500 animate-ping"></span>
                                <span class="font-black text-slate-900 dark:text-white">Neural Merch Generator Demo</span>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-violet-500/15 text-violet-700 dark:text-violet-300 font-mono text-[10px] font-bold">MODEL: CAMPUS-AI-V3</span>
                        </div>

                        <!-- Prompt Input Simulation -->
                        <div class="space-y-2">
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">Merchandise Idea Prompt:</label>
                            <div class="relative">
                                <input type="text" 
                                       x-model="samplePrompt" 
                                       class="w-full px-4 py-3.5 pr-28 rounded-2xl bg-slate-100 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-violet-500 transition shadow-inner">
                                <a href="{{ route('ai-studio.index') }}" 
                                   class="absolute right-2 top-2 px-4 py-2 rounded-xl bg-violet-600 hover:bg-violet-500 text-white text-xs font-black shadow-md transition hover:scale-105 active:scale-95">
                                    Generate
                                </a>
                            </div>

                            <!-- Preset Chips -->
                            <div class="flex flex-wrap items-center gap-1.5 pt-1">
                                <span class="text-[10px] text-slate-400 font-bold">Try ideas:</span>
                                <button type="button" @click="samplePrompt = 'Tech laurel badge with code brackets for NUB CSE Day'" class="px-2.5 py-1 rounded-lg bg-violet-600/15 dark:bg-violet-500/20 border border-violet-500/40 hover:bg-violet-600/25 text-[10px] font-bold text-violet-700 dark:text-violet-200 transition">
                                    ⚡ NUB CSE Day
                                </button>
                                <button type="button" @click="samplePrompt = 'Futuristic cyber falcon mascot for BUET Robotics with neon circuit lines'" class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-[10px] font-bold text-slate-600 dark:text-slate-300 transition">
                                    🤖 BUET Robotics
                                </button>
                                <button type="button" @click="samplePrompt = 'Heritage gold laurel crest with open book for DU Debating'" class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-[10px] font-bold text-slate-600 dark:text-slate-300 transition">
                                    🏆 DU Debating
                                </button>
                                <button type="button" @click="samplePrompt = 'Geometric wildcat predator emblem for NSU Esports'" class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-[10px] font-bold text-slate-600 dark:text-slate-300 transition">
                                    🐅 NSU Wildcats
                                </button>
                            </div>
                        </div>

                        <!-- Generated Concept Thumbnails -->
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2">
                            <template x-for="(c, idx) in concepts" :key="c.id">
                                <div class="rounded-2xl overflow-hidden border border-slate-200 dark:border-slate-800 bg-slate-100 dark:bg-slate-950 aspect-square group relative shadow-sm hover:shadow-md transition">
                                    <img :src="c.img" :alt="c.title" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                                    
                                    <div class="absolute inset-0 bg-slate-950/80 opacity-0 group-hover:opacity-100 transition flex flex-col items-center justify-center p-2 text-center space-y-1.5 backdrop-blur-xs">
                                        <div class="text-[10px] font-bold text-white line-clamp-1" x-text="c.title"></div>
                                        <div class="flex flex-col gap-1 w-full px-1">
                                            <a :href="'{{ route('editor.index') }}?imported_artwork=' + encodeURIComponent(c.img) + '&imported_title=' + encodeURIComponent(c.title)" 
                                               class="w-full py-1 rounded-lg bg-violet-600 hover:bg-violet-500 text-white text-[10px] font-black transition">
                                                Edit in 2D
                                            </a>
                                            <a :href="'{{ route('customizer.studio') }}?imported_artwork=' + encodeURIComponent(c.img) + '&imported_title=' + encodeURIComponent(c.title)" 
                                               class="w-full py-1 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white text-[10px] font-black transition">
                                                Apply in 3D
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>

                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- ======================================================== -->
    <!-- SECTION 4: LIVE GROUP ORDERING CAMPAIGNS (Strength)       -->
    <!-- ======================================================== -->
    <section class="py-24 bg-slate-100/60 dark:bg-slate-900/50 border-y border-slate-200 dark:border-slate-800/80 relative">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between mb-12">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-cyan-600 dark:text-cyan-400">Strength in Numbers</span>
                    <h2 class="text-3xl sm:text-4xl font-black font-display text-slate-900 dark:text-white mt-1">
                        Live Group Drops & Volume Tiers
                    </h2>
                    <p class="text-slate-600 dark:text-slate-400 text-xs sm:text-sm mt-1 max-w-xl">
                        Join an active campus campaign. As more students and alumni join, the unit price automatically drops for everyone!
                    </p>
                </div>
                <div class="mt-4 md:mt-0 flex gap-3">
                    <a href="{{ route('campaigns.create') }}" class="px-4 py-2.5 rounded-xl text-xs font-bold text-violet-600 dark:text-violet-300 bg-violet-500/10 border border-violet-500/30 hover:bg-violet-500/20 transition">
                        + Launch New Campaign
                    </a>
                    <a href="{{ route('campaigns.index') }}" class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-800 dark:text-white bg-slate-200 hover:bg-slate-300 dark:bg-slate-800 dark:hover:bg-slate-700 transition">
                        View All Drops &rarr;
                    </a>
                </div>
            </div>

            <!-- Campaign Cards Grid -->
            <div data-reveal-grid class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                @foreach($liveCampaigns as $camp)
                <div class="tilt-3d glass-card rounded-3xl overflow-hidden flex flex-col justify-between border border-slate-200 dark:border-slate-800/80 bg-white dark:bg-slate-900/60 shadow-lg">
                    <div>
                        <!-- Cover Image with Badge -->
                        <div class="relative aspect-[16/9] overflow-hidden bg-slate-100 dark:bg-slate-950 flex items-center justify-center">
                            <img src="{{ \App\Models\Product::normalizeImageUrl($camp->cover_image, $camp->product?->default_model_type ?? 'hoodie') }}" alt="{{ $camp->title }}" class="w-full h-full object-contain p-3">
                            <div class="absolute top-3 left-3 px-2.5 py-1 rounded-full text-[10px] font-bold bg-violet-600/90 text-white backdrop-blur-md">
                                {{ $camp->club?->name ?? 'Campus Special' }}
                            </div>
                            <div class="absolute bottom-3 right-3 px-2.5 py-1 rounded-lg text-xs font-bold bg-slate-900/80 text-cyan-300 backdrop-blur-md">
                                From BDT {{ number_format($camp->current_tier_price) }}
                            </div>
                        </div>

                        <!-- Content -->
                        <div class="p-6 space-y-4">
                            <h3 class="font-display font-black text-lg text-slate-900 dark:text-white line-clamp-1">
                                {{ $camp->title }}
                            </h3>
                            <p class="text-xs text-slate-600 dark:text-slate-400 line-clamp-2 leading-relaxed">
                                {{ $camp->description }}
                            </p>

                            <!-- Live Quantity Progress Bar -->
                            <div class="space-y-1.5 pt-2">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $camp->current_quantity }} / {{ $camp->target_quantity }} Units Ordered</span>
                                    <span class="font-bold text-violet-600 dark:text-violet-400">{{ $camp->progress_percentage }}%</span>
                                </div>
                                <div class="w-full h-2.5 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden">
                                    <div class="h-full rounded-full bg-gradient-to-r from-violet-500 to-cyan-400 transition-all duration-700" style="width: {{ $camp->progress_percentage }}%"></div>
                                </div>
                            </div>

                            <!-- Pricing Tiers Badge -->
                            <div class="grid grid-cols-3 gap-2 text-center text-[11px] pt-1">
                                <div class="p-2 rounded-xl bg-slate-100 dark:bg-slate-950/70 border border-slate-200 dark:border-slate-800">
                                    <div class="text-slate-500">{{ $camp->tier_1_qty }}+ pcs</div>
                                    <div class="font-bold text-slate-800 dark:text-slate-300">৳{{ number_format($camp->tier_1_price) }}</div>
                                </div>
                                <div class="p-2 rounded-xl bg-slate-100 dark:bg-slate-950/70 border border-slate-200 dark:border-slate-800">
                                    <div class="text-slate-500">{{ $camp->tier_2_qty }}+ pcs</div>
                                    <div class="font-bold text-slate-800 dark:text-slate-300">৳{{ number_format($camp->tier_2_price) }}</div>
                                </div>
                                <div class="p-2 rounded-xl bg-cyan-50 dark:bg-slate-950/70 border border-cyan-500/40 dark:bg-cyan-950/20">
                                    <div class="text-cyan-600 dark:text-cyan-400 font-bold">{{ $camp->tier_3_qty }}+ pcs</div>
                                    <div class="font-bold text-cyan-700 dark:text-cyan-300">৳{{ number_format($camp->tier_3_price) }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Card Footer CTA -->
                    <div class="p-6 pt-0">
                        <a href="{{ route('campaigns.show', $camp->slug) }}" class="w-full py-2.5 rounded-xl bg-slate-100 hover:bg-violet-600 text-slate-900 hover:text-white dark:bg-slate-800 dark:hover:bg-violet-600 font-bold dark:text-white text-xs flex items-center justify-center gap-1.5 transition">
                            <span>Join Drop & Select Size</span>
                            <span>&rarr;</span>
                        </a>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- ======================================================== -->
    <!-- SECTION 5: TRENDING CAMPUS STREETWEAR & COMMUNITY         -->
    <!-- ======================================================== -->
    <section class="py-24 bg-slate-50 dark:bg-slate-950">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between mb-12">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-pink-500 dark:text-pink-400">Community Gallery</span>
                    <h2 class="text-3xl sm:text-4xl font-black font-display text-slate-900 dark:text-white mt-1">
                        Trending Campus Streetwear
                    </h2>
                </div>
                <a href="{{ route('designs.index') }}" class="text-sm font-semibold text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white mt-4 md:mt-0">
                    Explore All Designs &rarr;
                </a>
            </div>

            <div data-reveal-grid class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($trendingDesigns as $design)
                <div class="tilt-3d glass-card rounded-2xl overflow-hidden p-4 space-y-3 group border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/60 shadow-md">
                    <div class="relative aspect-square rounded-xl overflow-hidden bg-slate-100 dark:bg-slate-900 flex items-center justify-center">
                        <img src="{{ \App\Models\Product::normalizeImageUrl($design->preview_image, $design->product?->default_model_type ?? 'tshirt') }}" alt="{{ $design->title }}" class="w-full h-full object-contain p-3 group-hover:scale-105 transition duration-300">
                        <div class="absolute top-2.5 right-2.5 px-2 py-1 rounded-lg bg-white/90 dark:bg-slate-950/80 backdrop-blur-md text-[11px] font-bold text-pink-500 dark:text-pink-400 flex items-center gap-1 shadow-sm">
                            <span>❤️</span>
                            <span>{{ $design->likes_count }}</span>
                        </div>
                    </div>
                    <div>
                        <div class="text-xs text-violet-600 dark:text-violet-400 font-medium">{{ $design->club?->name ?? 'Independent Creator' }}</div>
                        <h4 class="font-bold text-slate-900 dark:text-white text-sm truncate">{{ $design->title }}</h4>
                    </div>
                    <div class="flex items-center justify-between pt-2 border-t border-slate-200 dark:border-slate-800/80 text-xs">
                        <span class="text-slate-500 dark:text-slate-400">{{ $design->sales_count }} produced</span>
                        <a href="{{ route('customizer.studio') }}?design_id={{ $design->id }}" class="px-3 py-1.5 rounded-lg bg-violet-600/10 hover:bg-violet-600 text-violet-600 dark:text-violet-300 hover:text-white dark:hover:text-white font-semibold transition">
                            Customize in 3D
                        </a>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- ======================================================== -->
    <!-- SECTION 6: HOW CAMPUSDROP WORKS (6-Step Architecture)    -->
    <!-- ======================================================== -->
    <section class="py-24 bg-slate-100/50 dark:bg-slate-900/40 border-y border-slate-200 dark:border-slate-800/80 relative">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-16">
                <span class="text-xs font-bold uppercase tracking-wider text-violet-600 dark:text-violet-400">Streamlined Architecture</span>
                <h2 class="text-3xl sm:text-4xl font-black font-display text-slate-900 dark:text-white mt-1">
                    How CampusDrop Works
                </h2>
                <p class="text-slate-600 dark:text-slate-400 text-xs sm:text-sm mt-2">
                    From digital prompt to physical heavyweight garment delivered right to your campus hall or club booth.
                </p>
            </div>

            <div class="relative">
                <div class="hidden lg:block absolute top-12 left-8 right-8 h-1 rounded-full bg-gradient-to-r from-violet-500 via-cyan-400 to-emerald-500 opacity-30 pointer-events-none"></div>
                <div data-reveal-grid class="relative grid grid-cols-1 md:grid-cols-3 lg:grid-cols-6 gap-6 text-center">
                <div class="tilt-3d glass-card p-6 rounded-2xl space-y-3 border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/60 shadow-sm">
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-violet-500/10 border border-violet-500/30 text-violet-600 dark:text-violet-400 flex items-center justify-center font-black text-lg">
                        1
                    </div>
                    <h4 class="font-bold text-slate-900 dark:text-white text-sm">AI Creation</h4>
                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">Input your club prompt or upload sketches to get 4 artwork concepts.</p>
                </div>

                <div class="tilt-3d glass-card p-6 rounded-2xl space-y-3 border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/60 shadow-sm">
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-cyan-500/10 border border-cyan-500/30 text-cyan-600 dark:text-cyan-400 flex items-center justify-center font-black text-lg">
                        2
                    </div>
                    <h4 class="font-bold text-slate-900 dark:text-white text-sm">2D & 3D Studio</h4>
                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">Rotate 360°, adjust fabric colors, scale artwork & preview text.</p>
                </div>

                <div class="tilt-3d glass-card p-6 rounded-2xl space-y-3 border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/60 shadow-sm">
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-indigo-500/10 border border-indigo-500/30 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-black text-lg">
                        3
                    </div>
                    <h4 class="font-bold text-slate-900 dark:text-white text-sm">Club Approval</h4>
                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">Collaborative voting and version feedback with committee members.</p>
                </div>

                <div class="tilt-3d glass-card p-6 rounded-2xl space-y-3 border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/60 shadow-sm">
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-pink-500/10 border border-pink-500/30 text-pink-600 dark:text-pink-400 flex items-center justify-center font-black text-lg">
                        4
                    </div>
                    <h4 class="font-bold text-slate-900 dark:text-white text-sm">Group Drop</h4>
                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">Batch preorders unlock cheaper volume pricing for everyone.</p>
                </div>

                <div class="tilt-3d glass-card p-6 rounded-2xl space-y-3 border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/60 shadow-sm">
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-amber-500/10 border border-amber-500/30 text-amber-600 dark:text-amber-400 flex items-center justify-center font-black text-lg">
                        5
                    </div>
                    <h4 class="font-bold text-slate-900 dark:text-white text-sm">Verified Making</h4>
                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">Produced by audited textile hubs with 320 GSM fleece & DTF prints.</p>
                </div>

                <div class="tilt-3d glass-card p-6 rounded-2xl space-y-3 border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/60 shadow-sm">
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-600 dark:text-emerald-400 flex items-center justify-center font-black text-lg">
                        6
                    </div>
                    <h4 class="font-bold text-slate-900 dark:text-white text-sm">Campus Delivery</h4>
                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">Direct hall delivery or batch pickup with QR authenticity scan.</p>
                </div>
            </div>
            </div>
        </div>
    </section>

    <!-- ======================================================== -->
    <!-- SECTION 7: VERIFIED SUPPLIERS & AUDITED MILLS             -->
    <!-- ======================================================== -->
    <section class="py-24 bg-slate-50 dark:bg-slate-950">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between mb-12">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-cyan-600 dark:text-cyan-400">Ethical & Audited</span>
                    <h2 class="text-3xl sm:text-4xl font-black font-display text-slate-900 dark:text-white mt-1">
                        Verified Production Partners
                    </h2>
                </div>
                <a href="{{ route('suppliers.index') }}" class="text-sm font-semibold text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white mt-4 md:mt-0">
                    View Supplier Directory &rarr;
                </a>
            </div>

            <div data-reveal-grid class="grid grid-cols-1 md:grid-cols-3 gap-8">
                @foreach($verifiedSuppliers as $sup)
                <div class="tilt-3d glass-card rounded-3xl p-6 border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/60 shadow-lg space-y-4 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between">
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30 flex items-center gap-1">
                                <span>✓</span> VERIFIED MANUFACTURER
                            </span>
                            <span class="text-xs font-bold text-amber-500 dark:text-amber-400">★ {{ $sup->rating }}</span>
                        </div>

                        <h3 class="font-display font-black text-xl text-slate-900 dark:text-white mt-3">{{ $sup->company_name }}</h3>
                        <p class="text-xs text-slate-600 dark:text-slate-400 mt-1 line-clamp-3 leading-relaxed">{{ $sup->bio }}</p>

                        <div class="grid grid-cols-3 gap-2 text-center text-xs pt-4 border-t border-slate-200 dark:border-slate-800/80 mt-4">
                            <div>
                                <div class="text-slate-500 text-[10px]">Min. MOQ</div>
                                <div class="font-bold text-slate-900 dark:text-white">{{ $sup->min_order_qty }} pcs</div>
                            </div>
                            <div>
                                <div class="text-slate-500 text-[10px]">Lead Time</div>
                                <div class="font-bold text-slate-900 dark:text-white">{{ $sup->avg_lead_days }} Days</div>
                            </div>
                            <div>
                                <div class="text-slate-500 text-[10px]">Capacity</div>
                                <div class="font-bold text-cyan-600 dark:text-cyan-400">{{ $sup->capacity_per_week }}/wk</div>
                            </div>
                        </div>
                    </div>

                    <a href="{{ route('suppliers.show', $sup->slug) }}" class="w-full py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 font-semibold text-xs text-center text-slate-800 dark:text-slate-200 transition">
                        View Supplier Portfolio & Specs
                    </a>
                </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- ======================================================== -->
    <!-- SECTION 8: REVIEWS & CAMPUS SOCIAL PROOF                 -->
    <!-- ======================================================== -->
    <section class="py-24 bg-slate-100/60 dark:bg-slate-900/60 border-t border-slate-200 dark:border-slate-800/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto mb-12 space-y-3">
                <span class="text-xs font-bold uppercase tracking-wider text-violet-600 dark:text-violet-400">Student Voices</span>
                <h2 class="text-3xl sm:text-4xl font-black font-display text-slate-900 dark:text-white mt-1">
                    Loved by Campus Innovators
                </h2>
                <!-- Partner Campuses Strip (NUB Priority #1) -->
                <div class="flex flex-wrap items-center justify-center gap-2 pt-3">
                    <span class="text-[10px] uppercase tracking-widest text-slate-500 dark:text-slate-400 font-bold mr-1">Priority Campus</span>
                    @foreach($universities as $uni)
                        @php $isNub = strtoupper($uni->code) === 'NUB'; @endphp
                        <span class="inline-flex items-center gap-1.5 rounded-full text-xs font-bold transition {{ $isNub ? 'px-3.5 py-1 bg-violet-600 text-white shadow-md shadow-violet-600/25 ring-2 ring-violet-400/40' : 'px-3 py-1 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300' }}"
                              title="{{ $uni->name }}">
                            @if($isNub)<span>★</span>@endif
                            <span>{{ $uni->code }}</span>
                            @if($isNub)<span class="hidden sm:inline font-medium text-violet-100">— {{ $uni->name }}</span>@endif
                        </span>
                    @endforeach
                </div>
            </div>

            @php
                $revCount = $reviews->count();
                $revGridClass = match (true) {
                    $revCount <= 1 => 'max-w-md mx-auto grid-cols-1',
                    $revCount === 2 => 'max-w-3xl mx-auto grid-cols-1 md:grid-cols-2',
                    $revCount === 3 => 'max-w-5xl mx-auto grid-cols-1 md:grid-cols-3',
                    default => 'grid-cols-1 md:grid-cols-2 lg:grid-cols-4',
                };
            @endphp
            <div data-reveal-grid class="grid {{ $revGridClass }} gap-6">
                @foreach($reviews as $rev)
                @php $isNubRev = strtoupper($rev->user->university?->code ?? '') === 'NUB'; @endphp
                <div class="tilt-3d glass-card p-6 rounded-2xl border {{ $isNubRev ? 'border-violet-500/50 ring-1 ring-violet-500/20' : 'border-slate-200 dark:border-slate-800' }} bg-white dark:bg-slate-900/60 shadow-sm space-y-3 flex flex-col justify-between">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-amber-400 text-xs">★★★★★</span>
                            @if($isNubRev)
                                <span class="px-2 py-0.5 rounded-full bg-violet-600/15 text-violet-700 dark:text-violet-300 border border-violet-500/30 text-[9px] font-black uppercase tracking-wider">★ NUB Priority</span>
                            @endif
                        </div>
                        <p class="text-xs text-slate-600 dark:text-slate-300 italic leading-relaxed">
                            "{{ $rev->comment }}"
                        </p>
                    </div>
                    <div class="pt-3 border-t border-slate-200 dark:border-slate-800/80 flex items-center gap-2.5">
                        <img src="{{ $rev->user->avatar_url }}" alt="{{ $rev->user->name }}" class="w-8 h-8 rounded-full border border-violet-500/30 object-cover">
                        <div>
                            <div class="text-xs font-bold text-slate-900 dark:text-white">{{ $rev->user->name }}</div>
                            <div class="text-[10px] {{ $isNubRev ? 'text-violet-600 dark:text-violet-400 font-bold' : 'text-slate-500 dark:text-slate-400' }}">
                                {{ $rev->user->university?->code ?? 'Campus Member' }}{{ $isNubRev ? ' — Northern University Bangladesh' : '' }}
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </section>

</div>

@push('scripts')
<script>
function homeTemplateShowcase() {
    const templates = @json($templateCatalog ?? []);
    const categories = Object.values(@json($templateCategories ?? []));
    const svgCache = {};

    const esc = (str) => String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

    const renderGarmentPreviewSvg = (tpl, side) => {
        const cacheKey = tpl.id + ':' + side;
        if (svgCache[cacheKey]) return svgCache[cacheKey];

        const c1 = tpl.color_primary || '#0F172A';
        const c2 = tpl.color_secondary || '#1D4ED8';
        const acc = tpl.accent_color || '#06B6D4';
        const pat = tpl.pattern || 'solid';
        const gType = tpl.product_type || 'jersey';
        const gradAngle = tpl.gradient_angle || 'vertical';

        let x1 = '0%', y1 = '0%', x2 = '0%', y2 = '100%';
        if (gradAngle === 'diagonal') { x2 = '100%'; y2 = '100%'; }
        else if (gradAngle === 'horizontal') { y1 = '50%'; x2 = '100%'; y2 = '50%'; }

        const gid = 'g_' + tpl.id.replace(/[^a-z0-9]/gi, '_') + '_' + side;
        const cid = 'c_' + gid;
        const pid = 'p_' + gid;

        let bodyPath = 'M95,30 C115,52 195,52 215,30 L286,70 L250,130 L220,115 L220,320 L90,320 L90,115 L60,130 L24,70 Z';
        let extraDecor = '';

        if (gType === 'jersey') {
            bodyPath = 'M95,34 C112,48 135,59 155,61 C175,59 198,48 215,34 L289,70 C277,92 265,115 252,132 L222,115 L222,318 C222,322 218,325 210,325 L100,325 C92,325 88,322 88,318 L88,115 L58,132 C45,115 33,92 21,70 Z';
            extraDecor = side === 'front'
                ? `<path d="M130,56 L180,56 L155,86 Z" fill="#0B132B" stroke="${acc}" stroke-width="2.5"/><line x1="21" y1="70" x2="58" y2="132" stroke="${acc}" stroke-width="4"/><line x1="289" y1="70" x2="252" y2="132" stroke="${acc}" stroke-width="4"/>`
                : `<path d="M128,54 C140,64 170,64 182,54" fill="#0B132B" stroke="${acc}" stroke-width="2.5"/><line x1="21" y1="70" x2="58" y2="132" stroke="${acc}" stroke-width="4"/><line x1="289" y1="70" x2="252" y2="132" stroke="${acc}" stroke-width="4"/>`;
        } else if (gType === 'hoodie') {
            bodyPath = 'M95,41 C112,58 198,58 215,41 L294,78 C282,135 270,190 258,200 L230,188 L230,318 C230,322 225,325 218,325 L92,325 C85,325 80,322 80,318 L80,188 L52,200 C40,190 28,135 16,78 Z';
            extraDecor = side === 'front'
                ? `<path d="M95,41 C100,6 210,6 215,41 C195,26 115,26 95,41 Z" fill="rgba(0,0,0,0.35)" stroke="#475569" stroke-width="1.5"/><line x1="142" y1="56" x2="140" y2="112" stroke="#E2E8F0" stroke-width="3"/><line x1="168" y1="56" x2="170" y2="112" stroke="#E2E8F0" stroke-width="3"/><path d="M105,235 L205,235 L220,300 L90,300 Z" fill="rgba(0,0,0,0.2)" stroke="#475569" stroke-width="1.5"/>`
                : `<path d="M108,42 C125,75 185,75 202,42 Z" fill="rgba(0,0,0,0.3)" stroke="#475569" stroke-width="1.5"/>`;
        } else if (gType === 'bag') {
            bodyPath = 'M60,100 L250,100 L238,320 C238,328 230,332 220,332 L90,332 C80,332 72,328 72,320 Z';
            extraDecor = `<path d="M115,108 C115,18 125,10 155,10 C185,10 195,18 195,108" fill="none" stroke="#334155" stroke-width="10" stroke-linecap="round"/><rect x="60" y="100" width="190" height="14" fill="rgba(0,0,0,0.22)"/>`;
        } else if (gType === 'cap') {
            bodyPath = 'M82,210 C82,105 115,68 155,68 C195,68 228,105 228,210 Z';
            extraDecor = side === 'front'
                ? `<line x1="155" y1="68" x2="155" y2="210" stroke="#475569" stroke-width="1.2"/><ellipse cx="155" cy="68" rx="7" ry="4.5" fill="${acc}"/><path d="M72,209 C90,258 220,258 238,209 C208,224 102,224 72,209 Z" fill="url(#${gid})" stroke="#334155" stroke-width="2"/><path d="M72,209 C90,258 220,258 238,209 C208,224 102,224 72,209 Z" fill="rgba(0,0,0,0.22)"/>`
                : `<path d="M118,210 C125,180 185,180 192,210 Z" fill="#0B132B"/><rect x="118" y="202" width="74" height="10" rx="3" fill="#1E293B"/>`;
        } else {
            extraDecor = side === 'front'
                ? `<path d="M98,32 C112,56 198,56 212,32 C198,46 112,46 98,32 Z" fill="rgba(0,0,0,0.28)" stroke="${acc}" stroke-width="1.5"/>`
                : `<path d="M98,32 C112,44 198,44 212,32" fill="rgba(0,0,0,0.28)"/>`;
        }

        let patMarkup = '';
        if (pat === 'geometric_shards') {
            patMarkup = `<pattern id="${pid}" width="40" height="40" patternUnits="userSpaceOnUse"><polygon points="0,0 20,10 10,30" fill="${acc}" opacity="0.2"/><polygon points="20,10 40,0 40,22" fill="#000" opacity="0.18"/></pattern><rect x="0" y="0" width="310" height="340" fill="url(#${pid})"/>`;
        } else if (pat === 'side_panels') {
            patMarkup = `<rect x="82" y="110" width="18" height="220" fill="${acc}" opacity="0.88"/><rect x="210" y="110" width="18" height="220" fill="${acc}" opacity="0.88"/><path d="M95,34 L112,50 L42,84 L24,70 Z" fill="${acc}" opacity="0.9"/><path d="M215,34 L198,50 L268,84 L286,70 Z" fill="${acc}" opacity="0.9"/>`;
        } else if (pat === 'polygonal_web') {
            patMarkup = `<pattern id="${pid}" width="45" height="45" patternUnits="userSpaceOnUse"><path d="M0,10 L18,3 L35,15 L45,8 M8,0 L20,22 L5,42 M20,22 L42,30" fill="none" stroke="${acc}" stroke-width="1" opacity="0.45"/></pattern><rect x="0" y="0" width="310" height="340" fill="url(#${pid})"/>`;
        } else if (pat === 'camo_splash') {
            patMarkup = `<pattern id="${pid}" width="55" height="55" patternUnits="userSpaceOnUse"><path d="M5,10 C15,2 25,12 21,24 C15,31 2,25 5,10 Z" fill="${acc}" opacity="0.3"/><path d="M32,5 C45,8 50,22 40,30 C30,32 28,18 32,5 Z" fill="#000" opacity="0.3"/></pattern><rect x="0" y="0" width="310" height="340" fill="url(#${pid})"/>`;
        } else if (pat === 'diagonal_slash') {
            patMarkup = `<line x1="60" y1="235" x2="248" y2="92" stroke="${acc}" stroke-width="10" opacity="0.9"/><line x1="72" y1="268" x2="245" y2="135" stroke="${acc}" stroke-width="4" opacity="0.7"/>`;
        } else if (pat === 'halftone_v') {
            patMarkup = `<polygon points="88,68 155,142 222,68 222,98 155,172 88,98" fill="${acc}" opacity="0.28"/><path d="M92,46 L155,104 L218,46" fill="none" stroke="${acc}" stroke-width="5" stroke-linecap="round"/>`;
        } else if (pat === 'cyber_stripes') {
            patMarkup = `<line x1="50" y1="80" x2="190" y2="320" stroke="${acc}" stroke-width="18" opacity="0.45"/><line x1="75" y1="70" x2="215" y2="310" stroke="${acc}" stroke-width="7" opacity="0.6"/>`;
        } else if (pat === 'hex_mesh') {
            patMarkup = `<pattern id="${pid}" width="16" height="28" patternUnits="userSpaceOnUse"><path d="M8,0 L16,5 L16,14 L8,19 L0,14 L0,5 Z" fill="none" stroke="${acc}" stroke-width="1" opacity="0.45"/></pattern><rect x="0" y="0" width="310" height="340" fill="url(#${pid})"/>`;
        } else if (pat === 'varsity_split') {
            patMarkup = `<rect x="155" y="30" width="145" height="300" fill="${acc}" opacity="0.45"/>`;
        } else if (pat === 'chevron_rise') {
            patMarkup = `<g fill="none" stroke="${acc}" stroke-width="5" opacity="0.8"><polyline points="110,175 155,148 200,175"/><polyline points="104,218 155,188 206,218"/></g>`;
        } else if (pat === 'retro_hoops') {
            patMarkup = `<rect x="70" y="130" width="170" height="14" fill="${acc}" opacity="0.8"/>`;
        }

        let artwork = '';
        if (side === 'front') {
            const f = tpl.front || {};
            const tc = esc(f.text_color || '#FFFFFF');
            const isCap = gType === 'cap';
            const isBag = gType === 'bag';
            const crestX = (f.logo_pos === 'chest_left' && !isCap && !isBag) ? 176 : (isCap ? 136 : 132);
            const crestY = isCap ? 98 : (isBag ? 136 : (f.logo_pos === 'chest_left' ? 88 : 88));
            const crestSz = isCap ? 38 : (f.logo_pos === 'chest_left' && !isBag ? 30 : 46);
            const teamY = isCap ? 162 : (isBag ? 215 : 158);
            const spY = isCap ? 182 : (isBag ? 236 : (f.number_text ? 240 : 182));

            artwork = `
                ${tpl.crest_svg ? `<image href="${tpl.crest_svg}" x="${crestX}" y="${crestY}" width="${crestSz}" height="${crestSz}"/>` : ''}
                ${f.team_text ? `<text x="155" y="${teamY}" font-family="'Space Grotesk', Impact, sans-serif" font-size="${isCap ? 12 : 14}" font-weight="900" fill="${tc}" text-anchor="middle">${esc(f.team_text).slice(0, 18)}</text>` : ''}
                ${f.number_text && !isCap ? `<text x="155" y="218" font-family="Impact, sans-serif" font-size="44" font-weight="900" fill="${tc}" text-anchor="middle">${esc(f.number_text)}</text>` : ''}
                ${f.sponsor_text ? `<text x="155" y="${spY}" font-family="'Space Grotesk', sans-serif" font-size="9" font-weight="700" fill="${tc}" opacity="0.85" text-anchor="middle">${esc(f.sponsor_text).slice(0, 20)}</text>` : ''}
            `;
        } else {
            const b = tpl.back || {};
            const tc = esc(b.text_color || '#FFFFFF');
            const isCap = gType === 'cap';
            artwork = `
                ${b.player_name ? `<text x="155" y="${isCap ? 128 : 112}" font-family="'Space Grotesk', Impact, sans-serif" font-size="${isCap ? 11 : 14}" font-weight="900" fill="${tc}" text-anchor="middle">${esc(b.player_name).slice(0, 16)}</text>` : ''}
                ${b.player_number ? `<text x="155" y="${isCap ? 166 : 206}" font-family="Impact, sans-serif" font-size="${isCap ? 28 : 82}" font-weight="900" fill="${tc}" text-anchor="middle">${esc(b.player_number)}</text>` : ''}
                ${b.sub_text && !isCap ? `<text x="155" y="232" font-family="'Space Grotesk', sans-serif" font-size="9" font-weight="700" fill="${tc}" opacity="0.82" text-anchor="middle">${esc(b.sub_text).slice(0, 18)}</text>` : ''}
            `;
        }

        const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 310 340" width="310" height="340">
            <defs>
                <linearGradient id="${gid}" x1="${x1}" y1="${y1}" x2="${x2}" y2="${y2}">
                    <stop offset="0%" stop-color="${esc(c1)}"/>
                    <stop offset="100%" stop-color="${esc(c2)}"/>
                </linearGradient>
                <clipPath id="${cid}"><path d="${bodyPath}"/></clipPath>
            </defs>
            <path d="${bodyPath}" fill="url(#${gid})" stroke="#334155" stroke-width="2"/>
            <g clip-path="url(#${cid})">${patMarkup}</g>
            ${extraDecor}
            ${artwork}
        </svg>`;

        const url = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg);
        svgCache[cacheKey] = url;
        return url;
    };

    return {
        templates: templates,
        categories: categories,
        activeType: 'all',
        search: '',
        visibleLimit: 8,

        selectCategory(key) {
            this.activeType = key;
            this.visibleLimit = key === 'all' ? 8 : 20;
        },

        countByType(key) {
            if (key === 'all') return this.templates.length;
            return this.templates.filter(t => t.product_type === key).length;
        },

        get filteredTemplates() {
            const q = (this.search || '').trim().toLowerCase();
            return this.templates.filter(t => {
                const matchType = this.activeType === 'all' || t.product_type === this.activeType;
                if (!matchType) return false;
                if (!q) return true;
                return (t.name + ' ' + t.subtitle + ' ' + t.category_tag + ' ' + t.recommended_fabric + ' ' + t.product_label).toLowerCase().includes(q);
            });
        },

        get visibleTemplates() {
            return this.filteredTemplates.slice(0, this.visibleLimit);
        },

        getSvgPreview(tpl, side) {
            return renderGarmentPreviewSvg(tpl, side);
        }
    };
}

// Floating Back-to-Top button controller
(function () {
    const btn = document.getElementById('cd-back-to-top');
    if (!btn) return;
    const toggle = () => {
        const show = window.scrollY > 320;
        btn.classList.toggle('opacity-0', !show);
        btn.classList.toggle('translate-y-4', !show);
        btn.classList.toggle('pointer-events-none', !show);
        btn.classList.toggle('opacity-100', show);
        btn.classList.toggle('translate-y-0', show);
    };
    window.addEventListener('scroll', toggle, { passive: true });
    btn.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
    toggle();
})();
</script>
@endpush

<!-- Floating Back-to-Top Button -->
<button id="cd-back-to-top"
        type="button"
        aria-label="Back to top"
        title="Back to top"
        class="fixed bottom-6 right-6 z-40 w-12 h-12 rounded-2xl bg-gradient-to-br from-violet-600 to-indigo-600 hover:from-violet-500 hover:to-indigo-500 text-white shadow-xl shadow-violet-600/35 border border-white/20 flex items-center justify-center transition-all duration-300 opacity-0 translate-y-4 pointer-events-none hover:-translate-y-1 active:scale-95 cursor-pointer">
    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
        <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
    </svg>
</button>
@endsection
