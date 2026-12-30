@extends('layouts.app')

@section('title', 'AI Merchandise Design Studio — CampusDrop')

@section('content')
<div class="min-h-screen bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 py-8 sm:py-10" x-data="aiStudioApp()">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

        <!-- Hero Studio Header -->
        <div class="relative overflow-hidden rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm p-6 sm:p-8">
            <div class="pointer-events-none absolute -top-24 -right-20 w-80 h-80 rounded-full bg-violet-500/10 dark:bg-violet-500/15 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-1/4 w-72 h-72 rounded-full bg-cyan-500/10 dark:bg-cyan-500/10 blur-3xl"></div>

            <div class="relative flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="space-y-3 max-w-2xl">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-violet-50 dark:bg-violet-500/15 border border-violet-200 dark:border-violet-500/30 text-[11px] font-extrabold text-violet-700 dark:text-violet-300">
                            <span>✨</span> Neural Vector Engine
                        </span>
                        @if($geminiReady ?? false)
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 dark:bg-emerald-500/15 border border-emerald-200 dark:border-emerald-500/30 text-[11px] font-bold text-emerald-700 dark:text-emerald-300">
                                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                Gemini AI Connected
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-cyan-50 dark:bg-cyan-500/15 border border-cyan-200 dark:border-cyan-500/30 text-[11px] font-bold text-cyan-700 dark:text-cyan-300">
                                <span class="w-2 h-2 rounded-full bg-cyan-500"></span>
                                Prompt Vector Mode
                            </span>
                        @endif
                        @if(auth()->user()?->isAdmin())
                            <a href="{{ route('admin.api-settings') }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700 text-[11px] font-bold text-slate-700 dark:text-slate-200 transition">
                                <span>🔑</span> Admin API Settings
                            </a>
                        @endif
                    </div>

                    <h1 class="text-3xl sm:text-4xl font-black font-display tracking-tight text-slate-900 dark:text-white">
                        AI Merchandise Design Studio
                    </h1>
                    <p class="text-slate-600 dark:text-slate-400 text-sm leading-relaxed">
                        Describe any mascot, club crest, or event theme to synthesize 4 distinct print-ready concepts tailored strictly to your prompt — then drop straight into our 2D or 3D Studio.
                    </p>
                </div>

                <!-- Studio Credits Card -->
                <div class="bg-slate-50 dark:bg-slate-800/70 px-5 py-4 rounded-2xl border border-slate-200 dark:border-slate-700 flex items-center gap-5 self-start lg:self-auto shrink-0 shadow-xs">
                    <div>
                        <div class="text-[10px] uppercase font-extrabold text-slate-500 dark:text-slate-400 tracking-wider">Studio Credits</div>
                        <div class="text-2xl font-display font-black flex items-baseline gap-1.5 mt-0.5"
                             :class="credits > 0 ? 'text-violet-700 dark:text-violet-300' : 'text-rose-600 dark:text-rose-400'">
                            <span x-text="credits">{{ $userCredits }}</span>
                            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">left</span>
                        </div>
                    </div>
                    <button type="button" @click="selectedPack = null; contactAdminModal = true"
                            class="px-4 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-500 text-white text-xs font-bold shadow-md shadow-violet-600/25 transition hover:-translate-y-0.5 cursor-pointer">
                        + Request More
                    </button>
                </div>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="inline-flex items-center gap-1.5 p-1.5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
                <button type="button" @click="activeTab = 'prompt'"
                        :class="activeTab === 'prompt' ? 'bg-violet-600 text-white shadow-sm shadow-violet-600/30' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800'"
                        class="py-2 px-4 rounded-xl text-xs font-bold transition cursor-pointer flex items-center gap-1.5">
                    <span>✨</span> Text-to-Design
                </button>
                <button type="button" @click="activeTab = 'club'"
                        :class="activeTab === 'club' ? 'bg-violet-600 text-white shadow-sm shadow-violet-600/30' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800'"
                        class="py-2 px-4 rounded-xl text-xs font-bold transition cursor-pointer flex items-center gap-1.5">
                    <span>🎓</span> Club Merch Generator
                </button>
                <button type="button" @click="activeTab = 'advisor'"
                        :class="activeTab === 'advisor' ? 'bg-violet-600 text-white shadow-sm shadow-violet-600/30' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800'"
                        class="py-2 px-4 rounded-xl text-xs font-bold transition cursor-pointer flex items-center gap-1.5">
                    <span>💡</span> AI Advisor
                </button>
            </div>

            <div class="hidden sm:flex items-center gap-2 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                <span class="px-2.5 py-1 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">4 concepts / generation</span>
                <span class="px-2.5 py-1 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">1-Click → 2D &amp; 3D Studio</span>
            </div>
        </div>

        <!-- ============================================== -->
        <!-- TAB 1: TEXT-TO-DESIGN STUDIO                   -->
        <!-- ============================================== -->
        <div x-show="activeTab === 'prompt'" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- Left Config Sidebar -->
            <div class="lg:col-span-5 bg-white dark:bg-slate-900 p-6 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-5 lg:sticky lg:top-24">
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Creative Prompt Builder</h2>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Customize style, garment &amp; color harmony</p>
                    </div>
                    <span class="px-2 py-0.5 rounded-md bg-violet-50 dark:bg-violet-500/15 text-violet-700 dark:text-violet-300 border border-violet-200 dark:border-violet-500/30 text-[10px] font-bold">1 Credit</span>
                </div>

                <!-- Prompt Textarea -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-slate-800 dark:text-slate-200">Apparel Prompt</label>
                    <textarea x-model="prompt" rows="3"
                              placeholder="e.g. Northern University Bangladesh CSE Day emblem with glowing neural crest..."
                              class="w-full px-4 py-3 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white text-sm focus:border-violet-500 focus:ring-2 focus:ring-violet-500/15 focus:outline-none placeholder-slate-400 dark:placeholder-slate-500 leading-relaxed transition"></textarea>

                    <!-- Quick Starter Chips (NUB First) -->
                    <div class="flex flex-wrap gap-1.5 pt-0.5">
                        <button type="button" @click="prompt = 'Northern University Bangladesh CSE Day 2026 official crest with circuit wings'; theme = 'NUB CSE Day 2026'; badgeText = 'NUB CSE'; primaryColor = '#1E3A8A'; secondaryColor = '#06B6D4'" class="px-2.5 py-1 rounded-lg bg-violet-50 hover:bg-violet-100 dark:bg-violet-500/10 dark:hover:bg-violet-500/20 border border-violet-200 dark:border-violet-500/30 text-[10px] font-bold text-violet-700 dark:text-violet-300 transition cursor-pointer">🎓 NUB CSE</button>
                        <button type="button" @click="prompt = 'Golden Dragon Esports crest with lightning aura'; theme = 'Champions League 2026'; badgeText = 'DRAGON ESPORTS'; primaryColor = '#0F172A'; secondaryColor = '#F59E0B'" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700 text-[10px] font-semibold text-slate-700 dark:text-slate-300 transition cursor-pointer">🐉 Dragon Esports</button>
                        <button type="button" @click="prompt = 'Deep Space Nebula Astronomy Club rocket orbit'; theme = 'Cosmos Explorer'; badgeText = 'ASTRO CLUB'; primaryColor = '#312E81'; secondaryColor = '#38BDF8'" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700 text-[10px] font-semibold text-slate-700 dark:text-slate-300 transition cursor-pointer">🚀 Astronomy</button>
                        <button type="button" @click="prompt = 'Apex Lion Varsity Athletics shield'; theme = 'Est 2026 Heritage'; badgeText = 'APEX LIONS'; primaryColor = '#991B1B'; secondaryColor = '#F59E0B'" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700 text-[10px] font-semibold text-slate-700 dark:text-slate-300 transition cursor-pointer">🦁 Apex Lion</button>
                        <button type="button" @click="prompt = 'Quantum Bio Pharmacy DNA molecule emblem'; theme = 'Life Science Summit'; badgeText = 'BIO GUILD'; primaryColor = '#065F46'; secondaryColor = '#2DD4BF'" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700 text-[10px] font-semibold text-slate-700 dark:text-slate-300 transition cursor-pointer">🧬 DNA Science</button>
                    </div>
                </div>

                <!-- Target Garment & Aesthetic -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Target Garment</label>
                        <select x-model="category" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white text-xs font-semibold focus:border-violet-500 focus:ring-2 focus:ring-violet-500/15 focus:outline-none">
                            <option value="hoodie">Heavyweight Hoodie</option>
                            <option value="tshirt">Boxy Cotton Tee</option>
                            <option value="jersey">Esports Performance Jersey</option>
                            <option value="cap">6-Panel Snapback Cap</option>
                            <option value="tote">Canvas Tote Bag</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Visual Aesthetic</label>
                        <select x-model="style" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white text-xs font-semibold focus:border-violet-500 focus:ring-2 focus:ring-violet-500/15 focus:outline-none">
                            <option value="Cyberpunk / Futuristic">Cyberpunk / Futuristic</option>
                            <option value="Minimalist Varsity">Minimalist Varsity</option>
                            <option value="Retro Synthwave">Retro Synthwave 80s</option>
                            <option value="Anime Mecha">Anime Mecha Mascot</option>
                            <option value="Geometric Typographic">Geometric Typographic</option>
                        </select>
                    </div>
                </div>

                <!-- Color Pickers with Hex Labels -->
                <div class="grid grid-cols-2 gap-4">
                    <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700">
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="text-[11px] font-bold text-slate-700 dark:text-slate-300">Primary</label>
                            <span class="text-[10px] font-mono font-bold text-slate-500 dark:text-slate-400 uppercase" x-text="primaryColor"></span>
                        </div>
                        <input type="color" x-model="primaryColor" class="w-full h-9 rounded-lg border-0 bg-transparent cursor-pointer">
                    </div>
                    <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700">
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="text-[11px] font-bold text-slate-700 dark:text-slate-300">Secondary</label>
                            <span class="text-[10px] font-mono font-bold text-slate-500 dark:text-slate-400 uppercase" x-text="secondaryColor"></span>
                        </div>
                        <input type="color" x-model="secondaryColor" class="w-full h-9 rounded-lg border-0 bg-transparent cursor-pointer">
                    </div>
                </div>

                <!-- Complexity & Theme -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Graphic Complexity</label>
                        <select x-model="complexity" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white text-xs font-semibold focus:border-violet-500 focus:ring-2 focus:ring-violet-500/15 focus:outline-none">
                            <option value="Simple / Clean">Simple / Clean Emblem</option>
                            <option value="Medium">Medium Balanced Detail</option>
                            <option value="High / Intricate">High / Intricate Vector</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Campus Theme</label>
                        <input type="text" x-model="theme" placeholder="e.g. NUB CSE Day 2026"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white text-xs font-semibold focus:border-violet-500 focus:ring-2 focus:ring-violet-500/15 focus:outline-none placeholder-slate-400">
                    </div>
                </div>

                <!-- Optional Badge / Title Override -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">Badge / Title Text <span class="text-[10px] font-normal text-slate-400">(Optional)</span></label>
                        <span class="text-[10px] font-mono text-slate-400" x-text="(badgeText || '').length + '/28'"></span>
                    </div>
                    <input type="text" x-model="badgeText" maxlength="28" placeholder="Auto from prompt (e.g. NUB CSE)"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white text-xs font-semibold focus:border-violet-500 focus:ring-2 focus:ring-violet-500/15 focus:outline-none placeholder-slate-400">
                </div>

                <!-- Generate CTA -->
                <template x-if="credits > 0">
                    <button type="button" @click="generateDesign()" :disabled="loading"
                            class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-violet-600 via-purple-600 to-indigo-600 hover:from-violet-500 hover:to-indigo-500 disabled:opacity-70 font-bold text-white text-sm shadow-lg shadow-violet-600/25 transition hover:-translate-y-0.5 flex items-center justify-center gap-2 cursor-pointer">
                        <span x-show="!loading" x-text="'✨ Generate 4 Concepts (' + credits + ' Credit' + (credits === 1 ? '' : 's') + ' left)'"></span>
                        <span x-show="loading" class="flex items-center gap-2">
                            <span class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                            <span>Synthesizing Vector Artworks...</span>
                        </span>
                    </button>
                </template>
                <template x-if="credits <= 0">
                    <button type="button" @click="selectedPack = null; contactAdminModal = true"
                            class="w-full py-3.5 rounded-2xl bg-rose-600 hover:bg-rose-500 font-bold text-white text-sm shadow-lg shadow-rose-600/25 transition flex items-center justify-center gap-2 cursor-pointer">
                        <span>🔒 Limit Reached (0 Left) — Contact Admin</span>
                    </button>
                </template>
            </div>

            <!-- Right Concept Variations Output -->
            <div class="lg:col-span-7 space-y-5">
                <!-- Live Status Bar -->
                <div class="bg-white dark:bg-slate-900 px-4 py-3 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-2 h-2 rounded-full shrink-0" :class="loading ? 'bg-amber-500 animate-ping' : 'bg-emerald-500'"></span>
                        <span class="text-slate-700 dark:text-slate-300 font-semibold truncate" x-text="statusMessage"></span>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-lg bg-violet-50 dark:bg-violet-500/15 border border-violet-200 dark:border-violet-500/30 text-violet-700 dark:text-violet-300 font-mono font-bold text-[10px] uppercase shrink-0"
                          x-text="lastProvider ? 'ENGINE: ' + lastProvider : 'READY'"></span>
                </div>

                <!-- Active Prompt Provenance Banner (Prevents stale history confusion!) -->
                <div x-show="generatedConcepts.length > 0 && lastPrompt"
                     :class="isShowingStaleHistory() ? 'bg-amber-50 dark:bg-amber-500/10 border-amber-200 dark:border-amber-500/30' : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800'"
                     class="px-4 py-3 rounded-2xl border flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 text-xs shadow-xs">
                    <div class="min-w-0 space-y-0.5">
                        <div class="flex items-center gap-2">
                            <span x-show="isShowingStaleHistory()" class="px-2 py-0.5 rounded-md bg-amber-100 dark:bg-amber-500/20 text-amber-800 dark:text-amber-200 text-[10px] font-extrabold uppercase tracking-wide shrink-0">Previous Generation</span>
                            <span x-show="!isShowingStaleHistory()" class="px-2 py-0.5 rounded-md bg-emerald-100 dark:bg-emerald-500/20 text-emerald-800 dark:text-emerald-200 text-[10px] font-extrabold uppercase tracking-wide shrink-0">Matches Prompt</span>
                            <span class="text-[11px] font-bold text-slate-600 dark:text-slate-300">Showing designs for:</span>
                        </div>
                        <p class="text-xs font-semibold text-slate-900 dark:text-white truncate" x-text="lastPrompt"></p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" x-show="isShowingStaleHistory()" @click="prompt = lastPrompt"
                                class="px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 border border-slate-300 dark:border-slate-700 text-[11px] font-bold text-slate-700 dark:text-slate-200 transition cursor-pointer">
                            Use Prompt
                        </button>
                        <button type="button" @click="clearConcepts()"
                                class="px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-800 hover:bg-rose-50 dark:hover:bg-rose-500/15 border border-slate-300 hover:border-rose-300 dark:border-slate-700 text-[11px] font-bold text-slate-700 hover:text-rose-600 dark:text-slate-200 dark:hover:text-rose-300 transition cursor-pointer">
                            Clear
                        </button>
                    </div>
                </div>

                <!-- Empty State -->
                <div x-show="generatedConcepts.length === 0" class="bg-white dark:bg-slate-900 rounded-3xl p-10 sm:p-14 border-2 border-dashed border-slate-300 dark:border-slate-700 text-center space-y-4 shadow-xs">
                    <div class="w-16 h-16 mx-auto rounded-2xl bg-gradient-to-br from-violet-100 to-indigo-100 dark:from-violet-500/20 dark:to-indigo-500/20 border border-violet-200 dark:border-violet-500/30 flex items-center justify-center text-3xl">✨</div>
                    <div class="space-y-1.5">
                        <h3 class="text-lg font-display font-black text-slate-900 dark:text-white">Your AI Canvas Awaits</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto leading-relaxed">
                            Pick a starter chip or type any prompt, then click <strong>Generate 4 Concepts</strong>. Every artwork opens directly inside our 2D &amp; 3D studios for final editing and printing.
                        </p>
                    </div>
                    <div class="grid grid-cols-4 gap-3 max-w-sm mx-auto pt-2 opacity-50">
                        <div class="aspect-square rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700"></div>
                        <div class="aspect-square rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700"></div>
                        <div class="aspect-square rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700"></div>
                        <div class="aspect-square rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700"></div>
                    </div>
                </div>

                <!-- 4 Concepts Grid -->
                <div x-show="generatedConcepts.length > 0" class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <template x-for="(img, idx) in generatedConcepts" :key="img + '-' + idx">
                        <div class="bg-white dark:bg-slate-900 rounded-3xl p-4 border border-slate-200 dark:border-slate-800 shadow-sm hover:shadow-xl hover:border-violet-300 dark:hover:border-violet-500/40 transition-all duration-300 flex flex-col justify-between space-y-3.5 group">
                            <div>
                                <div class="flex items-center justify-between mb-2.5 px-1">
                                    <span class="text-xs font-black text-slate-900 dark:text-white" x-text="'Concept #' + (idx + 1)"></span>
                                    <span class="px-2 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/30 text-[9px] font-mono font-bold uppercase" x-text="lastProvider || 'PRINT READY'"></span>
                                </div>

                                <div class="aspect-square rounded-2xl bg-gradient-to-br from-slate-100 via-white to-slate-100 dark:from-slate-950 dark:via-slate-900 dark:to-slate-950 border border-slate-200 dark:border-slate-800 p-4 flex items-center justify-center overflow-hidden relative">
                                    <img :src="img" alt="AI Generated Concept" class="w-full h-full object-contain group-hover:scale-105 transition duration-300">
                                </div>
                            </div>

                            <!-- Actions -->
                            <div class="space-y-2">
                                <a :href="'{{ route('editor.index') }}?product_id=' + resolveProductId() + '&imported_artwork=' + encodeURIComponent(img) + '&imported_title=' + encodeURIComponent(lastPrompt || prompt)"
                                   class="w-full py-2.5 rounded-xl bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-500 hover:to-indigo-500 font-bold text-white text-xs flex items-center justify-center gap-1.5 shadow-sm shadow-violet-600/25 transition">
                                    <span>🎨 Send to 2D Studio</span>
                                    <span>&rarr;</span>
                                </a>

                                <div class="grid grid-cols-3 gap-1.5">
                                    <a :href="'{{ route('customizer.studio') }}?product_id=' + resolveProductId() + '&imported_artwork=' + encodeURIComponent(img) + '&imported_title=' + encodeURIComponent(lastPrompt || prompt)"
                                       class="w-full py-2 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 font-bold text-slate-800 dark:text-slate-200 text-[11px] border border-slate-200 dark:border-slate-700 flex items-center justify-center gap-1 transition">
                                        <span>👕 3D</span>
                                    </a>

                                    <button type="button" @click="downloadConcept(img, idx)"
                                            class="w-full py-2 rounded-xl bg-slate-100 hover:bg-blue-50 dark:bg-slate-800 dark:hover:bg-blue-500/15 font-bold text-slate-800 hover:text-blue-700 dark:text-slate-200 dark:hover:text-blue-300 text-[11px] border border-slate-200 hover:border-blue-300 dark:border-slate-700 transition cursor-pointer">
                                        ⬇ Save
                                    </button>

                                    <button type="button" @click="publishToCommunity(img)"
                                            class="w-full py-2 rounded-xl bg-slate-100 hover:bg-emerald-50 dark:bg-slate-800 dark:hover:bg-emerald-500/15 font-bold text-slate-800 hover:text-emerald-700 dark:text-slate-200 dark:hover:text-emerald-300 text-[11px] border border-slate-200 hover:border-emerald-300 dark:border-slate-700 transition cursor-pointer">
                                        🌐 Publish
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Recent Generations History Strip -->
                <div x-show="historyItems.length > 0" class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200 dark:border-slate-800 shadow-sm space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xs font-black uppercase tracking-wider text-slate-700 dark:text-slate-300">Recent Generations</h3>
                        <span class="text-[11px] text-slate-400" x-text="historyItems.length + ' saved'"></span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                        <template x-for="item in historyItems" :key="item.id">
                            <button type="button" @click="loadHistoryItem(item)"
                                    :class="lastPrompt === item.prompt ? 'border-violet-400 bg-violet-50/70 dark:bg-violet-500/10' : 'border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 hover:border-violet-300'"
                                    class="p-2.5 rounded-2xl border flex items-center gap-2.5 text-left transition cursor-pointer min-w-0">
                                <img :src="(item.images && item.images[0]) ? item.images[0] : ''" alt="Preview"
                                     class="w-11 h-11 rounded-xl object-contain bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 p-1 shrink-0">
                                <div class="min-w-0 flex-1">
                                    <div class="text-[11px] font-bold text-slate-900 dark:text-white truncate" x-text="item.prompt"></div>
                                    <div class="text-[10px] text-slate-500 dark:text-slate-400 truncate" x-text="(item.style || 'Vector') + ' • ' + (item.created_at || '')"></div>
                                </div>
                            </button>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================== -->
        <!-- TAB 2: CLUB MERCHANDISE GENERATOR              -->
        <!-- ============================================== -->
        <div x-show="activeTab === 'club'" class="bg-white dark:bg-slate-900 p-6 sm:p-8 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm max-w-3xl mx-auto space-y-6">
            <div class="border-b border-slate-100 dark:border-slate-800 pb-4">
                <span class="inline-flex px-2.5 py-0.5 rounded-full bg-cyan-50 dark:bg-cyan-500/15 border border-cyan-200 dark:border-cyan-500/30 text-[10px] font-extrabold uppercase tracking-wider text-cyan-700 dark:text-cyan-300">Club Automation</span>
                <h3 class="text-2xl font-black font-display text-slate-900 dark:text-white mt-2">
                    Generate Complete Club Merchandise Identity
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    Fill in your university club details to synthesize a cohesive batch crest and merchandise suite.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Club Name</label>
                    <input type="text" x-model="clubForm.name" placeholder="e.g. NUB Computer Club"
                           class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white text-sm focus:border-violet-500 focus:ring-2 focus:ring-violet-500/15 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">University Name</label>
                    <input type="text" x-model="clubForm.university" placeholder="e.g. Northern University Bangladesh"
                           class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white text-sm focus:border-violet-500 focus:ring-2 focus:ring-violet-500/15 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Event / Milestone</label>
                    <input type="text" x-model="clubForm.event" placeholder="e.g. CSE Day 2026"
                           class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white text-sm focus:border-violet-500 focus:ring-2 focus:ring-violet-500/15 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Core Theme</label>
                    <input type="text" x-model="clubForm.theme" placeholder="e.g. Knowledge for Innovation"
                           class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white text-sm focus:border-violet-500 focus:ring-2 focus:ring-violet-500/15 focus:outline-none">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Badge Title Text <span class="text-[10px] font-normal text-slate-400">(Optional)</span></label>
                    <input type="text" x-model="clubForm.badge_text" maxlength="28" placeholder="e.g. NUB CSE CLUB"
                           class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white text-sm focus:border-violet-500 focus:ring-2 focus:ring-violet-500/15 focus:outline-none">
                </div>
            </div>

            <button type="button" @click="credits > 0 ? generateClubPackage() : (selectedPack = null, contactAdminModal = true)" :disabled="loading"
                    class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-cyan-600 via-blue-600 to-violet-600 hover:from-cyan-500 hover:to-violet-500 disabled:opacity-70 font-bold text-white text-sm shadow-lg shadow-blue-600/25 transition hover:-translate-y-0.5 flex items-center justify-center gap-2 cursor-pointer">
                <span x-show="!loading && credits > 0">🚀 Generate Club Merchandise Concept Suite</span>
                <span x-show="!loading && credits <= 0">🔒 Limit Reached — Contact Admin</span>
                <span x-show="loading">Synthesizing...</span>
            </button>
        </div>

        <!-- ============================================== -->
        <!-- TAB 3: AI ADVISOR & SLOGAN GENERATOR           -->
        <!-- ============================================== -->
        <div x-show="activeTab === 'advisor'" class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- Slogans (Click to copy!) -->
            <div class="bg-white dark:bg-slate-900 p-6 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <h4 class="font-display font-black text-slate-900 dark:text-white text-sm">💡 Catchy Campus Slogans</h4>
                    <span class="text-[10px] font-semibold text-slate-400">Click to copy</span>
                </div>
                <div class="space-y-2.5 text-xs">
                    @foreach([
                        'Engineered in the Lab. Tested on the Campus.',
                        'Code. Create. Conquer.',
                        'Identity Worn Boldly.',
                        'Built for the Relentless.',
                    ] as $slogan)
                    <button type="button" @click="navigator.clipboard?.writeText('{{ $slogan }}'); window.showToast?.('success', 'Copied slogan to clipboard!')"
                            class="w-full text-left p-3.5 rounded-xl bg-slate-50 hover:bg-violet-50 dark:bg-slate-950 dark:hover:bg-violet-500/10 border border-slate-200 hover:border-violet-300 dark:border-slate-800 text-slate-700 dark:text-slate-300 font-medium transition cursor-pointer">
                        "{{ $slogan }}"
                    </button>
                    @endforeach
                </div>
            </div>

            <!-- Color Harmony (Click to apply!) -->
            <div class="bg-white dark:bg-slate-900 p-6 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <h4 class="font-display font-black text-slate-900 dark:text-white text-sm">🎨 Recommended Palettes</h4>
                    <span class="text-[10px] font-semibold text-slate-400">Click to apply</span>
                </div>
                <div class="space-y-3 text-xs">
                    <button type="button" @click="primaryColor='#1E3A8A'; secondaryColor='#06B6D4'; activeTab='prompt'; window.showToast?.('info','Applied NUB Royal Blue palette!')"
                            class="w-full text-left p-3.5 rounded-xl bg-slate-50 hover:bg-blue-50 dark:bg-slate-950 dark:hover:bg-blue-500/10 border border-slate-200 hover:border-blue-300 dark:border-slate-800 space-y-2 transition cursor-pointer">
                        <div class="font-bold text-slate-900 dark:text-white">NUB Royal Blue</div>
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-full bg-[#1E3A8A] border border-slate-300 dark:border-slate-700"></span>
                            <span class="w-6 h-6 rounded-full bg-[#06B6D4] border border-slate-300 dark:border-slate-700"></span>
                            <span class="w-6 h-6 rounded-full bg-[#0F172A] border border-slate-300 dark:border-slate-700"></span>
                        </div>
                    </button>
                    <button type="button" @click="primaryColor='#7C3AED'; secondaryColor='#06B6D4'; activeTab='prompt'; window.showToast?.('info','Applied Cyber Neon palette!')"
                            class="w-full text-left p-3.5 rounded-xl bg-slate-50 hover:bg-violet-50 dark:bg-slate-950 dark:hover:bg-violet-500/10 border border-slate-200 hover:border-violet-300 dark:border-slate-800 space-y-2 transition cursor-pointer">
                        <div class="font-bold text-slate-900 dark:text-white">Cyber Neon</div>
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-full bg-[#7C3AED] border border-slate-300 dark:border-slate-700"></span>
                            <span class="w-6 h-6 rounded-full bg-[#06B6D4] border border-slate-300 dark:border-slate-700"></span>
                            <span class="w-6 h-6 rounded-full bg-[#0B0F17] border border-slate-300 dark:border-slate-700"></span>
                        </div>
                    </button>
                    <button type="button" @click="primaryColor='#991B1B'; secondaryColor='#F59E0B'; activeTab='prompt'; window.showToast?.('info','Applied Varsity Heritage palette!')"
                            class="w-full text-left p-3.5 rounded-xl bg-slate-50 hover:bg-amber-50 dark:bg-slate-950 dark:hover:bg-amber-500/10 border border-slate-200 hover:border-amber-300 dark:border-slate-800 space-y-2 transition cursor-pointer">
                        <div class="font-bold text-slate-900 dark:text-white">Varsity Heritage</div>
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-full bg-[#991B1B] border border-slate-300 dark:border-slate-700"></span>
                            <span class="w-6 h-6 rounded-full bg-[#F59E0B] border border-slate-300 dark:border-slate-700"></span>
                            <span class="w-6 h-6 rounded-full bg-[#18181B] border border-slate-300 dark:border-slate-700"></span>
                        </div>
                    </button>
                </div>
            </div>

            <!-- Print Placement Tips -->
            <div class="bg-white dark:bg-slate-900 p-6 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
                <h4 class="font-display font-black text-slate-900 dark:text-white text-sm">📐 Print Placement Guidance</h4>
                <ul class="space-y-3 text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                    <li class="p-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800">
                        <strong class="text-slate-900 dark:text-white block mb-0.5">Heavyweight Hoodies</strong>
                        Place a 10" × 12" center-chest graphic with an optional 3" badge on the left sleeve.
                    </li>
                    <li class="p-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800">
                        <strong class="text-slate-900 dark:text-white block mb-0.5">Boxy T-Shirts</strong>
                        3.5" left-chest crest with an oversized 14" statement typography layout on the back.
                    </li>
                    <li class="p-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800">
                        <strong class="text-slate-900 dark:text-white block mb-0.5">Esports Jerseys</strong>
                        Sublimated diagonal geometry across shoulders to emphasize athletic posture.
                    </li>
                </ul>
            </div>
        </div>

    </div>

    @include('partials.contact-admin-modal')
</div>

@push('scripts')
@php
    $latestGen = ($recentGenerations ?? collect())->first();
    $aiHistoryPayload = ($recentGenerations ?? collect())->map(fn ($g) => [
        'id' => $g->id,
        'prompt' => (string) $g->prompt,
        'style' => (string) ($g->style ?? ''),
        'theme' => (string) ($g->theme ?? ''),
        'provider' => (string) ($g->provider ?? 'procedural'),
        'images' => array_values((array) ($g->generated_images ?? [])),
        'created_at' => optional($g->created_at)->diffForHumans() ?? '',
    ])->values();
@endphp
<script>
function aiStudioApp() {
    const initialHistory = @json($aiHistoryPayload);
    return {
        activeTab: 'prompt',
        prompt: 'Northern University Bangladesh CSE Day 2026 official crest with glowing circuits and bold typography',
        badgeText: '',
        category: 'jersey',
        style: 'Cyberpunk / Futuristic',
        primaryColor: '#1E3A8A',
        secondaryColor: '#06B6D4',
        complexity: 'Medium',
        theme: 'NUB CSE Day 2026',
        credits: {{ $userCredits }},
        contactAdminModal: false,
        selectedPack: null,
        loading: false,
        lastProvider: @json($latestGen?->provider ?? ''),
        lastPrompt: @json($latestGen?->prompt ?? ''),
        statusMessage: 'Ready to synthesize unique artworks for your prompt.',
        productMap: @json($productMap ?? []),
        historyItems: initialHistory,
        generatedConcepts: @json($latestGen?->generated_images ?? []),

        isShowingStaleHistory() {
            if (!this.lastPrompt || !this.generatedConcepts.length) return false;
            return this.lastPrompt.trim().toLowerCase() !== (this.prompt || '').trim().toLowerCase();
        },

        clearConcepts() {
            this.generatedConcepts = [];
            this.lastPrompt = '';
            this.lastProvider = '';
            this.statusMessage = 'Canvas cleared. Ready to generate fresh designs for your prompt.';
        },

        loadHistoryItem(item) {
            if (!item || !item.images || !item.images.length) return;
            this.generatedConcepts = item.images;
            this.lastPrompt = item.prompt || '';
            this.lastProvider = item.provider || 'procedural';
            this.statusMessage = 'Loaded saved concepts from history.';
        },

        downloadConcept(img, idx) {
            const link = document.createElement('a');
            link.href = img;
            const slug = ((this.badgeText || this.lastPrompt || 'campusdrop-concept') + '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 32) || 'campusdrop';
            const ext = img.includes('.png') ? 'png' : (img.includes('.jpg') || img.includes('.jpeg') ? 'jpg' : 'svg');
            link.download = `${slug}-concept-${idx + 1}.${ext}`;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            window.showToast?.('success', `Downloaded Concept #${idx + 1}!`);
        },

        resolveProductId() {
            const key = (this.category || 'hoodie').toLowerCase();
            return this.productMap[key] || Object.values(this.productMap)[0] || 1;
        },

        clubForm: {
            name: 'NUB Computer Club',
            university: 'Northern University Bangladesh',
            event: 'CSE Day 2026',
            theme: 'Knowledge for Innovation',
            badge_text: '',
        },

        async generateDesign() {
            if (!this.prompt || this.prompt.length < 3) {
                window.showToast('warning', 'Please enter a design prompt.');
                return;
            }

            this.loading = true;
            this.statusMessage = 'Communicating with Neural Vector Generator...';

            try {
                const res = await fetch("{{ route('api.ai-studio.generate') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        prompt: this.prompt,
                        category: this.category,
                        style: this.style,
                        primary_color: this.primaryColor,
                        secondary_color: this.secondaryColor,
                        complexity: this.complexity,
                        theme: this.theme,
                        badge_text: this.badgeText,
                    })
                });

                const data = await res.json();
                this.loading = false;

                if (data.success) {
                    this.generatedConcepts = data.images;
                    this.credits = data.remaining_credits;
                    this.lastProvider = data.provider || 'procedural';
                    this.lastPrompt = this.prompt;
                    this.statusMessage = data.message;
                    this.historyItems.unshift({
                        id: data.generation_id || Date.now(),
                        prompt: this.prompt,
                        style: this.style,
                        theme: this.theme,
                        provider: this.lastProvider,
                        images: data.images,
                        created_at: 'just now',
                    });
                    if (this.historyItems.length > 6) this.historyItems.pop();
                    window.showToast('success', 'Generated 4 fresh design concepts!');
                } else if (data.redirect) {
                    window.location.href = data.redirect;
                } else {
                    if (data.limit_reached) {
                        this.credits = 0;
                        this.selectedPack = null;
                        this.contactAdminModal = true;
                    }
                    this.statusMessage = data.message || 'Generation failed.';
                    window.showToast('error', data.message || 'Generation failed.');
                }
            } catch(e) {
                this.loading = false;
                this.statusMessage = 'Network error during AI generation.';
                window.showToast('error', 'Network error. Please try again.');
            }
        },

        async generateClubPackage() {
            this.loading = true;
            try {
                const res = await fetch("{{ route('api.ai-studio.club-package') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        club_name: this.clubForm.name,
                        university: this.clubForm.university,
                        event_name: this.clubForm.event,
                        theme: this.clubForm.theme,
                        primary_color: this.primaryColor,
                        secondary_color: this.secondaryColor,
                        badge_text: this.clubForm.badge_text,
                    })
                });

                const data = await res.json();
                this.loading = false;

                if (data.success) {
                    this.generatedConcepts = data.images;
                    this.credits = data.remaining_credits;
                    this.lastProvider = data.provider || 'procedural';
                    this.lastPrompt = `${this.clubForm.university} ${this.clubForm.name} ${this.clubForm.event}`.trim();
                    this.statusMessage = data.message || 'Generated club package!';
                    this.historyItems.unshift({
                        id: data.generation_id || Date.now(),
                        prompt: this.lastPrompt,
                        style: 'Club Merchandise',
                        theme: this.clubForm.theme,
                        provider: this.lastProvider,
                        images: data.images,
                        created_at: 'just now',
                    });
                    if (this.historyItems.length > 6) this.historyItems.pop();
                    this.activeTab = 'prompt';
                    window.showToast('success', 'Generated club merchandise package!');
                } else {
                    if (data.limit_reached) {
                        this.credits = 0;
                        this.selectedPack = null;
                        this.contactAdminModal = true;
                    }
                    window.showToast('error', data.message || 'Error creating package.');
                }
            } catch(e) {
                this.loading = false;
                window.showToast('error', 'Network error.');
            }
        },

        async publishToCommunity(img) {
            try {
                const res = await fetch("{{ route('api.ai-studio.publish') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        title: this.lastPrompt || this.prompt,
                        preview_image: img,
                        description: 'Generated with CampusDrop AI Studio (' + this.style + ')'
                    })
                });

                const data = await res.json();
                if (data.success) {
                    window.showToast('success', data.message);
                } else {
                    window.showToast('error', data.message || 'Could not publish design.');
                }
            } catch(e) {
                window.showToast('error', 'Network error.');
            }
        }
    };
}
</script>
@endpush
@endsection
