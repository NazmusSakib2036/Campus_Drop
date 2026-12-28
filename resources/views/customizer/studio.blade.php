@extends('layouts.app')

@section('title', '3D Apparel Studio Pro — CampusDrop')

@section('content')
<div class="min-h-[calc(100vh-76px)] bg-slate-100 dark:bg-[#070B14] text-slate-900 dark:text-slate-100 flex flex-col lg:flex-row relative overflow-hidden" x-data="customizerApp()">

    <!-- ============================================================ -->
    <!-- LEFT / MAIN: INTERACTIVE 3D STAGE (Light & Dark Theme Sync)  -->
    <!-- ============================================================ -->
    <div class="flex-1 flex flex-col relative min-h-[54vh] lg:min-h-[calc(100vh-76px)] border-b lg:border-b-0 lg:border-r border-slate-200 dark:border-slate-800/80 overflow-hidden transition-colors duration-300"
         :class="{
             'bg-gradient-to-br from-slate-100 via-white to-indigo-50/80 dark:from-slate-900 dark:via-[#090E1A] dark:to-[#0B1221]': stageBackdrop === 'auto',
             'bg-gradient-to-br from-white via-slate-50 to-slate-100': stageBackdrop === 'white',
             'bg-gradient-to-br from-slate-200 via-slate-100 to-indigo-100/70': stageBackdrop === 'slate',
             'bg-gradient-to-br from-slate-900 via-[#090E1A] to-[#0B1221]': stageBackdrop === 'dark'
         }">

        <!-- Background Studio Spotlight Glows (Theme-Aware) -->
        <div class="absolute inset-0 pointer-events-none bg-[radial-gradient(circle_at_50%_40%,rgba(124,58,237,0.12),transparent_60%)] dark:bg-[radial-gradient(circle_at_50%_40%,rgba(124,58,237,0.18),transparent_60%)]"></div>
        <div class="absolute inset-0 pointer-events-none bg-[radial-gradient(rgba(15,23,42,0.06)_1px,transparent_1px)] dark:bg-[radial-gradient(rgba(255,255,255,0.06)_1px,transparent_1px)] [background-size:24px_24px]"></div>

        <!-- Top Studio Bar (Light & Dark Theme Aware) -->
        <div class="relative z-20 p-3 sm:p-4 flex flex-wrap items-center justify-between gap-2 bg-white/85 dark:bg-slate-950/70 backdrop-blur-md border-b border-slate-200 dark:border-white/10 transition-colors">
            <!-- Camera Presets -->
            <div class="flex flex-wrap items-center gap-1 p-1 rounded-2xl bg-slate-100/95 dark:bg-slate-900/90 border border-slate-200 dark:border-white/10 shadow-xs">
                <button type="button" @click="setView('hero')" :class="view === 'hero' ? 'bg-violet-600 text-white font-bold shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white'" class="px-2.5 py-1.5 rounded-xl text-[11px] transition cursor-pointer">
                    3/4 Hero
                </button>
                <button type="button" @click="setView('front')" :class="view === 'front' ? 'bg-violet-600 text-white font-bold shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white'" class="px-2.5 py-1.5 rounded-xl text-[11px] transition cursor-pointer">
                    Front
                </button>
                <button type="button" @click="setView('back')" :class="view === 'back' ? 'bg-violet-600 text-white font-bold shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white'" class="px-2.5 py-1.5 rounded-xl text-[11px] transition cursor-pointer">
                    Back
                </button>
                <button type="button" x-show="supportsSleeves()" @click="setView('left_sleeve')" :class="view === 'left_sleeve' ? 'bg-cyan-600 text-white font-bold shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white'" class="px-2.5 py-1.5 rounded-xl text-[11px] transition cursor-pointer">
                    L Sleeve
                </button>
                <button type="button" x-show="supportsSleeves()" @click="setView('right_sleeve')" :class="view === 'right_sleeve' ? 'bg-cyan-600 text-white font-bold shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white'" class="px-2.5 py-1.5 rounded-xl text-[11px] transition cursor-pointer">
                    R Sleeve
                </button>
            </div>

            <!-- Lighting, Stage Backdrop, Grid, Turntable, Undo/Redo, 2D Handoff, Snapshot -->
            <div class="flex flex-wrap items-center gap-1.5">
                <!-- Studio Lighting Mode -->
                <div class="hidden xl:flex items-center gap-1 p-1 rounded-xl bg-slate-100/95 dark:bg-slate-900/90 border border-slate-200 dark:border-white/10 text-[10px] font-bold">
                    <button type="button" @click="setLighting('runway')" :class="lightingMode === 'runway' ? 'bg-violet-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'" class="px-2 py-1 rounded-lg transition cursor-pointer">Runway</button>
                    <button type="button" @click="setLighting('daylight')" :class="lightingMode === 'daylight' ? 'bg-violet-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'" class="px-2 py-1 rounded-lg transition cursor-pointer">Daylight</button>
                    <button type="button" @click="setLighting('neon')" :class="lightingMode === 'neon' ? 'bg-violet-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'" class="px-2 py-1 rounded-lg transition cursor-pointer">Cyber</button>
                </div>

                <!-- Stage Backdrop Switcher -->
                <select x-model="stageBackdrop" @change="syncStageTheme()" title="Stage Backdrop"
                        class="hidden sm:block px-2 py-1.5 rounded-xl bg-slate-100/95 dark:bg-slate-900/90 border border-slate-200 dark:border-white/10 text-[11px] font-bold text-slate-700 dark:text-slate-200 cursor-pointer focus:outline-none">
                    <option value="auto">Auto BG</option>
                    <option value="white">White BG</option>
                    <option value="slate">Slate BG</option>
                    <option value="dark">Dark BG</option>
                </select>

                <!-- Print Zone Guide Toggle -->
                <button type="button" @click="showPrintGrid = !showPrintGrid"
                        :class="showPrintGrid ? 'bg-violet-600 text-white border-violet-500' : 'bg-slate-100/95 dark:bg-slate-900/90 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-white/10'"
                        class="px-2.5 py-1.5 rounded-xl border text-[11px] font-bold transition cursor-pointer" title="Toggle 12x16 Print Safe Guide">
                    Grid
                </button>

                <button type="button" @click="toggleAutoSpin()"
                        :class="autoSpin ? 'bg-emerald-600 text-white border-emerald-500' : 'bg-slate-100/95 dark:bg-slate-900/90 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-white/10 hover:text-slate-900 dark:hover:text-white'"
                        class="px-2.5 py-1.5 rounded-xl border text-[11px] font-bold transition flex items-center gap-1 cursor-pointer">
                    <span>🔄</span>
                    <span class="hidden sm:inline" x-text="autoSpin ? 'Spinning' : 'Turntable'">Turntable</span>
                </button>

                <button type="button" @click="openIn2DStudio()" :disabled="saving" title="Transfer full 3D design & open in 2D Vector Studio"
                        class="px-2.5 py-1.5 rounded-xl bg-cyan-50 dark:bg-cyan-600/15 hover:bg-cyan-600 text-cyan-800 dark:text-cyan-300 hover:text-white border border-cyan-300 dark:border-cyan-500/35 text-[11px] font-bold transition flex items-center gap-1 cursor-pointer disabled:opacity-50">
                    <span>2D</span>
                    <span class="hidden md:inline">Studio</span>
                </button>

                <div class="flex items-center gap-1 p-1 rounded-xl bg-slate-100/95 dark:bg-slate-900/90 border border-slate-200 dark:border-white/10">
                    <button type="button" @click="undo()" title="Undo (Ctrl+Z)" class="p-1.5 rounded-lg text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-slate-200 dark:hover:bg-slate-800 transition cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
                    </button>
                    <button type="button" @click="redo()" title="Redo (Ctrl+Y)" class="p-1.5 rounded-lg text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-slate-200 dark:hover:bg-slate-800 transition cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 10h-10a8 8 0 00-8 8v2M21 10l-6 6m6-6l-6-6"/></svg>
                    </button>
                    <button type="button" @click="downloadSnapshot()" title="Download 3D PNG Snapshot" class="px-2 py-1 rounded-lg bg-violet-600 hover:bg-violet-500 text-white text-[10px] font-bold transition cursor-pointer">
                        📷 PNG
                    </button>
                </div>
            </div>
        </div>

        <!-- 3D Three.js Canvas Container -->
        <div class="flex-1 w-full min-h-[340px] relative flex items-center justify-center">
            <div id="customizer-3d-viewport" class="w-full h-full min-h-[340px] cursor-grab active:cursor-grabbing flex items-center justify-center relative">
                <div class="text-center text-xs text-slate-500 dark:text-slate-400 space-y-2 pointer-events-none">
                    <div class="w-8 h-8 mx-auto border-2 border-violet-500 border-t-transparent rounded-full animate-spin"></div>
                    <div>Initializing Sculpted 3D Garment Engine...</div>
                </div>
            </div>

            <!-- Safe Print Zone Overlay Guide (Toggleable) -->
            <div x-show="showPrintGrid" x-cloak class="pointer-events-none absolute inset-0 flex items-center justify-center z-10">
                <div class="w-44 sm:w-52 h-56 sm:h-64 border-2 border-dashed border-violet-500/70 dark:border-cyan-400/70 rounded-xl relative">
                    <span class="absolute -top-5 left-1/2 -translate-x-1/2 px-2 py-0.5 rounded-full bg-violet-600 text-white text-[9px] font-mono font-bold whitespace-nowrap">
                        SAFE PRINT 12&quot; &times; 16&quot;
                    </span>
                    <div class="absolute inset-x-0 top-1/2 border-t border-dashed border-violet-400/40"></div>
                    <div class="absolute inset-y-0 left-1/2 border-l border-dashed border-violet-400/40"></div>
                </div>
            </div>
        </div>

        <!-- Bottom Status Pill (Light & Dark Theme Aware) -->
        <div class="relative z-20 p-3 flex flex-wrap items-center justify-between gap-2 bg-white/85 dark:bg-slate-950/70 backdrop-blur-md border-t border-slate-200 dark:border-white/10 text-[11px] text-slate-600 dark:text-slate-300 transition-colors">
            <div class="flex flex-wrap items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                <span>Garment: <strong class="text-slate-900 dark:text-white uppercase" x-text="productType"></strong></span>
                <span class="text-slate-300 dark:text-slate-600">|</span>
                <span class="font-mono text-violet-700 dark:text-cyan-300 font-semibold" x-text="(window.cdHexToCmyk ? window.cdHexToCmyk(currentColor).formatted : currentColor)"></span>
                <span class="hidden md:inline text-slate-400 dark:text-slate-500">&bull; Drag 360&deg; &bull; Scroll Zoom &bull; Space: Spin &bull; R: Reset</span>
            </div>
            <div class="flex items-center gap-2">
                <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[10px] font-bold text-slate-700 dark:text-slate-200">Size <span x-text="garmentSize"></span></span>
                <span class="font-bold text-emerald-600 dark:text-emerald-400 font-mono">
                    ৳<span x-text="estimatedUnitPrice().toFixed(0)"></span> / unit
                </span>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- RIGHT: PRO DESIGN & ORDER CONTROL DOCK                       -->
    <!-- ============================================================ -->
    <div class="w-full lg:w-[460px] xl:w-[500px] flex flex-col bg-white dark:bg-[#0D1320] border-l border-slate-200 dark:border-slate-800 max-h-[85vh] lg:max-h-[calc(100vh-76px)] overflow-hidden">

        <!-- Studio Panel Tabs -->
        <div class="p-3 border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/60 shrink-0">
            <div class="grid grid-cols-3 gap-1.5 p-1 rounded-2xl bg-slate-200/70 dark:bg-slate-900 border border-slate-300 dark:border-slate-800">
                <button type="button" @click="panelTab = 'style'"
                        :class="panelTab === 'style' ? 'bg-violet-600 text-white shadow-md' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                        class="py-2 px-2 rounded-xl text-xs font-bold transition">
                    1. Model &amp; Style
                </button>
                <button type="button" @click="panelTab = 'artwork'"
                        :class="panelTab === 'artwork' ? 'bg-violet-600 text-white shadow-md' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                        class="py-2 px-2 rounded-xl text-xs font-bold transition">
                    2. Print &amp; Sleeves
                </button>
                <button type="button" @click="panelTab = 'export'"
                        :class="panelTab === 'export' ? 'bg-violet-600 text-white shadow-md' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                        class="py-2 px-2 rounded-xl text-xs font-bold transition">
                    3. Export &amp; Order
                </button>
            </div>
        </div>

        <!-- Scrollable Tab Content -->
        <div class="flex-1 overflow-y-auto p-5 pb-8 space-y-5">

            <!-- ========== TAB 1: MODEL, THEMES, COLORS, FABRICS & PATTERNS ========== -->
            <div x-show="panelTab === 'style'" class="space-y-5">
                <!-- Garment Silhouette Picker -->
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">Select Garment Silhouette</label>
                    <select x-model="productType" @change="switchProductType()" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white text-sm font-semibold focus:border-violet-500 focus:outline-none">
                        <option value="hoodie">AeroDrop Heavyweight Hoodie (Sculpted 3D)</option>
                        <option value="jersey">Apex Pro Esports Jersey (Athletic V/Crew)</option>
                        <option value="tshirt">Quantum Boxy Cotton Tee (Crewneck)</option>
                        <option value="cap">Heritage 6-Panel Snapback Cap (Curved Visor)</option>
                        <option value="tote">Campus Heavy Canvas Tote Bag (Bevel Gusset)</option>
                    </select>
                </div>

                <!-- 1-Click Ready Themes -->
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-800 dark:text-white">🎨 1-Click Campus &amp; NUB Themes</span>
                        <span class="text-[10px] font-semibold text-cyan-500" x-text="activeThemeName"></span>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                        @foreach([
                            ['key' => 'nub_cseday', 'tag' => 'NUB', 'name' => 'NUB CSE Day', 'sub' => 'Batch 64', 'dot' => '#38BDF8'],
                            ['key' => 'cyber_mecha', 'tag' => 'BUET', 'name' => 'Cyber Mecha', 'sub' => 'Robotics', 'dot' => '#06B6D4'],
                            ['key' => 'du_varsity', 'tag' => 'DU', 'name' => 'DU Heritage', 'sub' => 'Varsity 1921', 'dot' => '#881337'],
                            ['key' => 'nsu_cyberfest', 'tag' => 'NSU', 'name' => 'NSU CyberFest', 'sub' => 'ACM Hack', 'dot' => '#C084FC'],
                            ['key' => 'apex_esports', 'tag' => 'PRO', 'name' => 'Apex Esports', 'sub' => 'Gaming Crest', 'dot' => '#F59E0B'],
                            ['key' => 'cse_matrix', 'tag' => 'CSE', 'name' => 'CSE Matrix', 'sub' => 'Neural Chip', 'dot' => '#10B981'],
                        ] as $th)
                            <button type="button" @click="applyTheme('{{ $th['key'] }}')"
                                    :class="selectedThemeKey === '{{ $th['key'] }}' ? 'border-violet-500 bg-violet-500/15 ring-1 ring-violet-500' : 'border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/70 hover:border-slate-400 dark:hover:border-slate-700'"
                                    class="p-2.5 rounded-xl border text-left transition">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="w-3 h-3 rounded-full border border-white/40" style="background:{{ $th['dot'] }}"></span>
                                    <span class="text-[9px] font-mono font-bold text-cyan-500">{{ $th['tag'] }}</span>
                                </div>
                                <div class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ $th['name'] }}</div>
                                <div class="text-[10px] text-slate-500 dark:text-slate-400 truncate">{{ $th['sub'] }}</div>
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Color Mode, Primary/Secondary Swatches & CMYK -->
                <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-950/70 border border-slate-200 dark:border-slate-800 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-800 dark:text-white">CMYK Color &amp; Gradient Engine</span>
                        <div class="inline-flex rounded-lg p-0.5 bg-slate-200 dark:bg-slate-900 text-[10px] font-bold">
                            <button type="button" @click="setColorMode('solid')" :class="colorMode === 'solid' ? 'bg-violet-600 text-white' : 'text-slate-500'" class="px-2 py-1 rounded-md transition">Solid</button>
                            <button type="button" @click="setColorMode('gradient')" :class="colorMode === 'gradient' ? 'bg-violet-600 text-white' : 'text-slate-500'" class="px-2 py-1 rounded-md transition">Gradient</button>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 flex-wrap">
                        @foreach(['#0F172A', '#1E1B4B', '#7C3AED', '#064E3B', '#881337', '#0D9488', '#374151', '#F8FAFC'] as $sw)
                            <button type="button" @click="setColor('{{ $sw }}')" class="w-7 h-7 rounded-full border-2 transition"
                                    style="background:{{ $sw }}"
                                    :class="currentColor === '{{ $sw }}' ? 'border-cyan-400 scale-110 shadow-md' : 'border-slate-300 dark:border-slate-700'"></button>
                        @endforeach
                        <input type="color" x-model="currentColor" @input="setColor(currentColor)" class="w-7 h-7 rounded-lg border border-slate-600 cursor-pointer bg-transparent" title="Custom Primary">
                    </div>

                    <div x-show="colorMode === 'gradient'" class="grid grid-cols-2 gap-2.5 pt-1">
                        <div>
                            <label class="block text-[10px] font-semibold text-slate-500 mb-1">Secondary Blend</label>
                            <div class="flex items-center gap-2">
                                <input type="color" x-model="secondaryColor" @input="updateSurface()" class="w-8 h-8 rounded-lg border border-slate-600 cursor-pointer">
                                <span class="text-[10px] font-mono text-cyan-500 truncate" x-text="window.cdHexToCmyk ? window.cdHexToCmyk(secondaryColor).short : secondaryColor"></span>
                            </div>
                        </div>
                        <div>
                            <label class="block text-[10px] font-semibold text-slate-500 mb-1">Gradient Direction</label>
                            <select x-model="gradientAngle" @change="updateSurface()" class="w-full px-2.5 py-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-xs">
                                <option value="diagonal">Diagonal 45°</option>
                                <option value="vertical">Top → Bottom</option>
                                <option value="horizontal">Left → Right</option>
                                <option value="radial">Radial Glow</option>
                            </select>
                        </div>
                    </div>

                    <!-- Live Collar & Fit Selector -->
                    <div class="grid grid-cols-2 gap-2.5">
                        <div x-show="productType === 'jersey'">
                            <label class="block text-[10px] font-bold text-slate-600 dark:text-slate-400 mb-1">Collar Style</label>
                            <div class="grid grid-cols-2 gap-1 p-0.5 rounded-xl bg-slate-100 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-[10px] font-bold">
                                <button type="button" @click="setCollar('vneck')" :class="collarStyle === 'vneck' ? 'bg-violet-600 text-white' : 'text-slate-500'" class="py-1.5 rounded-lg transition cursor-pointer">V-Neck</button>
                                <button type="button" @click="setCollar('crew')" :class="collarStyle === 'crew' ? 'bg-violet-600 text-white' : 'text-slate-500'" class="py-1.5 rounded-lg transition cursor-pointer">Crew</button>
                            </div>
                        </div>
                        <div :class="productType === 'jersey' ? '' : 'col-span-2'">
                            <label class="block text-[10px] font-bold text-slate-600 dark:text-slate-400 mb-1">Fit Scale Preview</label>
                            <div class="grid grid-cols-5 gap-1 p-0.5 rounded-xl bg-slate-100 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-[10px] font-bold">
                                @foreach(['S', 'M', 'L', 'XL', '2XL'] as $fsz)
                                    <button type="button" @click="setPreviewSize('{{ $fsz }}')" :class="garmentSize === '{{ $fsz }}' ? 'bg-violet-600 text-white' : 'text-slate-500'" class="py-1.5 rounded-lg transition cursor-pointer">{{ $fsz }}</button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="text-[10px] font-mono text-cyan-600 dark:text-cyan-400 pt-1">
                        Primary: <span x-text="window.cdHexToCmyk ? window.cdHexToCmyk(currentColor).formatted : currentColor"></span> (<span x-text="currentColor"></span>)
                    </div>
                </div>

                <!-- Graphic Body Pattern + Accent -->
                <div class="grid grid-cols-3 gap-2.5">
                    <div class="col-span-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Sublimation Pattern</label>
                        <select x-model="jerseyPattern" @change="updateSurface()" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs font-semibold">
                            <option value="solid">Clean Solid Body</option>
                            <option value="polygonal_web">Polygonal Shatter Web</option>
                            <option value="geometric_shards">Geometric Shards</option>
                            <option value="diagonal_slash">Diagonal Speed Slash</option>
                            <option value="cyber_stripes">Cyber Speed Stripes</option>
                            <option value="hex_mesh">Honeycomb Hex Matrix</option>
                            <option value="circuit">Tech Circuit Grid</option>
                            <option value="camo_splash">Athletic Camo Splash</option>
                            <option value="halftone_v">Halftone Chevron V</option>
                            <option value="side_panels">Side Seam Panels</option>
                            <option value="varsity_split">Varsity 50/50 Split</option>
                            <option value="chevron_rise">Triple Rising Chevron</option>
                            <option value="retro_hoops">Classic Chest Hoops</option>
                            <option value="minimal_crest">Heritage Crest Frame</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Accent Trim</label>
                        <input type="color" x-model="accentColor" @input="updateSurface()" class="w-full h-9 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 cursor-pointer">
                    </div>
                </div>

                <!-- Fabric Texture & Material -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">Fabric Weave &amp; GSM Spec</label>
                    <select x-model="selectedFabricName" @change="onFabricChange()" class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs font-semibold">
                        <template x-for="fab in currentProductMaterials()" :key="fab.id">
                            <option :value="fab.name" x-text="fab.name + (fab.price_modifier > 0 ? ' (+৳' + fab.price_modifier + ')' : '')"></option>
                        </template>
                        <option x-show="currentProductMaterials().length === 0" value="Combed Cotton (220 GSM)">Combed Cotton (220 GSM)</option>
                    </select>
                    <div class="grid grid-cols-3 gap-2">
                        <button type="button" @click="setFinish('standard')" :class="fabricFinish === 'standard' ? 'border-violet-500 bg-violet-500/15 text-violet-600 dark:text-white' : 'border-slate-200 dark:border-slate-800 text-slate-500'" class="p-2 rounded-xl border text-[11px] font-bold transition">Cotton Knit</button>
                        <button type="button" @click="setFinish('fleece')" :class="fabricFinish === 'fleece' ? 'border-violet-500 bg-violet-500/15 text-violet-600 dark:text-white' : 'border-slate-200 dark:border-slate-800 text-slate-500'" class="p-2 rounded-xl border text-[11px] font-bold transition">French Terry</button>
                        <button type="button" @click="setFinish('dryfit')" :class="fabricFinish === 'dryfit' ? 'border-violet-500 bg-violet-500/15 text-violet-600 dark:text-white' : 'border-slate-200 dark:border-slate-800 text-slate-500'" class="p-2 rounded-xl border text-[11px] font-bold transition">DryFit Mesh</button>
                    </div>
                </div>
            </div>

            <!-- ========== TAB 2: PRINT ARTWORK, TEXT & SLEEVE LOGOS ========== -->
            <div x-show="panelTab === 'artwork'" class="space-y-4">
                <!-- Placement Zone Tabs -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Active 3D Print Zone</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5 p-1 rounded-xl bg-slate-100 dark:bg-slate-950 border border-slate-200 dark:border-slate-800">
                        <button type="button" @click="setSide('front')" :class="activeSide === 'front' ? 'bg-violet-600 text-white font-bold' : 'text-slate-500 hover:text-slate-900 dark:hover:text-white'" class="py-1.5 px-2 rounded-lg text-[11px] transition">Front</button>
                        <button type="button" @click="setSide('back')" :class="activeSide === 'back' ? 'bg-emerald-600 text-white font-bold' : 'text-slate-500 hover:text-slate-900 dark:hover:text-white'" class="py-1.5 px-2 rounded-lg text-[11px] transition">Back</button>
                        <button type="button" x-show="supportsSleeves()" @click="setSide('left_sleeve')" :class="activeSide === 'left_sleeve' ? 'bg-cyan-600 text-white font-bold' : 'text-slate-500 hover:text-slate-900 dark:hover:text-white'" class="py-1.5 px-2 rounded-lg text-[11px] transition">L Sleeve</button>
                        <button type="button" x-show="supportsSleeves()" @click="setSide('right_sleeve')" :class="activeSide === 'right_sleeve' ? 'bg-cyan-600 text-white font-bold' : 'text-slate-500 hover:text-slate-900 dark:hover:text-white'" class="py-1.5 px-2 rounded-lg text-[11px] transition">R Sleeve</button>
                    </div>
                </div>

                <!-- Upload Artwork + AI Studio -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">
                        Upload Graphic / Sponsor Logo (<span class="uppercase text-cyan-500" x-text="activeSide.replace('_', ' ')"></span>)
                    </label>
                    <div class="flex items-center gap-2">
                        <input type="file" id="artwork-upload-3d" accept="image/*" @change="uploadImage($event)" class="hidden">
                        <label for="artwork-upload-3d" class="flex-1 py-2.5 px-3 rounded-xl bg-slate-50 dark:bg-slate-950 hover:bg-slate-100 dark:hover:bg-slate-800 border border-dashed border-slate-400 dark:border-slate-700 hover:border-violet-500 text-xs text-center font-bold cursor-pointer transition">
                            📁 Upload PNG / SVG / JPG
                        </label>
                        <a href="{{ route('ai-studio.index') }}" class="px-3 py-2.5 rounded-xl bg-violet-600/15 hover:bg-violet-600 border border-violet-500/40 text-violet-600 dark:text-violet-300 hover:text-white text-xs font-bold transition">
                            ✨ AI Gen
                        </a>
                    </div>

                    <div x-show="hasArtwork" class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <img :src="artworkPreviewUrl" alt="Active Logo" class="w-10 h-10 object-contain rounded-lg bg-slate-900 border border-slate-700 p-0.5 shrink-0">
                            <div class="min-w-0">
                                <div class="text-xs font-bold truncate">Artwork Applied</div>
                                <div class="text-[10px] text-slate-500 uppercase font-mono" x-text="activeSide.replace('_', ' ')"></div>
                            </div>
                        </div>
                        <button type="button" @click="clearArtwork()" class="px-2.5 py-1 rounded-lg bg-rose-500/10 text-rose-500 hover:bg-rose-500 hover:text-white text-[11px] font-bold transition">Remove</button>
                    </div>
                </div>

                <!-- Typography -->
                <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-950/70 border border-slate-200 dark:border-slate-800 space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-bold">Custom Typography / Player Name</label>
                        <button type="button" x-show="customText.length > 0" @click="clearText()" class="text-[11px] font-semibold text-rose-500 hover:underline">Clear</button>
                    </div>
                    <input type="text" x-model="customText" @input="updateText()" placeholder="e.g. CAMPUS DROP // 2026" class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-xs font-bold focus:border-violet-500 focus:outline-none">

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[10px] text-slate-500 mb-1">Font Family</label>
                            <select x-model="fontFamily" @change="updateFont()" class="w-full px-2 py-1.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-xs">
                                <option value="'Space Grotesk', sans-serif">Space Grotesk</option>
                                <option value="'Plus Jakarta Sans', sans-serif">Jakarta Sans</option>
                                <option value="'Courier New', monospace">Cyber Mono</option>
                                <option value="'Times New Roman', serif">Collegiate Serif</option>
                                <option value="Impact, 'Arial Black', sans-serif">Impact Display</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-500 mb-1">Ink Color (CMYK)</label>
                            <div class="flex items-center gap-2">
                                <input type="color" x-model="textColor" @input="updateTextColor()" class="w-8 h-7 rounded border border-slate-600 cursor-pointer">
                                <span class="text-[10px] font-mono text-cyan-500 truncate" x-text="window.cdHexToCmyk ? window.cdHexToCmyk(textColor).short : textColor"></span>
                            </div>
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-500 mb-1">Position</label>
                            <select x-model="textPosition" @change="updateTextPosition()" class="w-full px-2 py-1.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-xs">
                                <option value="below">Below Graphic</option>
                                <option value="above">Above Graphic</option>
                                <option value="center">Center</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-500 mb-1">Size</label>
                            <select x-model="fontSize" @change="updateFontSize()" class="w-full px-2 py-1.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-xs">
                                <option value="52">Small (52px)</option>
                                <option value="72">Medium (72px)</option>
                                <option value="92">Large (92px)</option>
                                <option value="112">XL (112px)</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Fine Placement Sliders -->
                <div class="space-y-2.5 p-4 rounded-2xl bg-slate-50 dark:bg-slate-950/70 border border-slate-200 dark:border-slate-800">
                    <div class="text-xs font-bold mb-1">Transform Controls</div>
                    <div>
                        <div class="flex justify-between text-[11px] text-slate-500 mb-0.5"><span>Scale</span><span class="font-mono" x-text="artworkScale + 'x'"></span></div>
                        <input type="range" min="0.25" max="1.05" step="0.03" x-model="artworkScale" @input="updateScale()" class="w-full accent-violet-600 cursor-pointer">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <div class="flex justify-between text-[11px] text-slate-500 mb-0.5"><span>Horizontal (X)</span><span class="font-mono" x-text="artworkX"></span></div>
                            <input type="range" min="-0.35" max="0.35" step="0.02" x-model="artworkX" @input="updateX()" class="w-full accent-violet-600 cursor-pointer">
                        </div>
                        <div>
                            <div class="flex justify-between text-[11px] text-slate-500 mb-0.5"><span>Vertical (Y)</span><span class="font-mono" x-text="artworkY"></span></div>
                            <input type="range" min="-0.35" max="0.35" step="0.02" x-model="artworkY" @input="updateY()" class="w-full accent-violet-600 cursor-pointer">
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between text-[11px] text-slate-500 mb-0.5"><span>Rotation</span><span class="font-mono" x-text="artworkRotation + '°'"></span></div>
                        <input type="range" min="-180" max="180" step="5" x-model="artworkRotation" @input="updateRotation()" class="w-full accent-cyan-500 cursor-pointer">
                    </div>
                </div>
            </div>

            <!-- ========== TAB 3: EXPORT PACKS, SPECS & CHECKOUT ========== -->
            <div x-show="panelTab === 'export'" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Project Name</label>
                    <input type="text" x-model="designTitle" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-sm font-semibold focus:border-violet-500 focus:outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Garment Size</label>
                        <select x-model="garmentSize" class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs font-bold">
                            @foreach(['XS', 'S', 'M', 'L', 'XL', '2XL'] as $sz)
                                <option value="{{ $sz }}">{{ $sz }}</option>
                            @endforeach
                        </select>
                    </div>
                    @php $studioMinQty = max(1, (int) \App\Models\Setting::get('min_order_quantity', 20)); @endphp
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Quantity <span class="text-violet-600 dark:text-violet-400">(Min {{ $studioMinQty }})</span></label>
                        <input type="number" min="{{ $studioMinQty }}" max="500" x-model.number="quantity" @change="if(!quantity || quantity < minOrderQty) quantity = minOrderQty" class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs font-mono font-bold">
                    </div>
                </div>

                <!-- Print Technology & Location (Synced to Admin Pricing) -->
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Print Method</label>
                        <select x-model="printMethod" class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs font-bold">
                            <option value="dtf">DTF (Direct to Film)</option>
                            <option value="sublimation">Sublimation</option>
                            <option value="screen">Screen Printing</option>
                            <option value="dtg">DTG Print</option>
                            <option value="embroidery">Embroidery Crest</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Print Locations</label>
                        <select x-model.number="printLocations" class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs font-bold">
                            <option value="1">Front Only (1)</option>
                            <option value="2">Front &amp; Back (2)</option>
                        </select>
                    </div>
                </div>

                <!-- Transparent Itemized Pricing Breakdown Card -->
                <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 space-y-2 text-xs">
                    <div class="flex justify-between items-center pb-2 border-b border-slate-200 dark:border-slate-800">
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Custom Total (<span x-text="quantity"></span> pcs)</div>
                            <div class="text-lg font-black text-emerald-600 dark:text-emerald-400 font-mono">৳<span x-text="pricingBreakdown().totalEstimated.toLocaleString()"></span></div>
                        </div>
                        <div class="text-right">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Unit Price</div>
                            <div class="text-sm font-black text-slate-900 dark:text-white font-mono">৳<span x-text="pricingBreakdown().unitPrice.toFixed(2)"></span></div>
                        </div>
                    </div>
                    <div class="flex justify-between"><span class="text-slate-500">Plain Fabric Base</span><span class="font-bold font-mono">৳<span x-text="pricingBreakdown().basePlain.toFixed(2)"></span></span></div>
                    <div class="flex justify-between" x-show="pricingBreakdown().fabricAddon > 0"><span class="text-slate-500">Fabric Add-on</span><span class="font-bold font-mono">+৳<span x-text="pricingBreakdown().fabricAddon.toFixed(2)"></span></span></div>
                    <div class="flex justify-between" x-show="pricingBreakdown().discountPct > 0"><span class="text-slate-500">Bulk Discount</span><span class="font-bold font-mono text-violet-600 dark:text-violet-400" x-text="pricingBreakdown().discountPct + '% OFF'"></span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Print Fee (<span x-text="printMethod.toUpperCase()"></span> • <span x-text="printLocations === 2 ? 'F+B' : 'F'"></span>)</span><span class="font-bold font-mono">+৳<span x-text="pricingBreakdown().printUnit.toFixed(2)"></span></span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Handling / Extra Charge</span><span class="font-bold font-mono">+৳<span x-text="pricingBreakdown().handlingUnit.toFixed(2)"></span></span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Platform Fee (<span x-text="pricingBreakdown().platformPct"></span>%)</span><span class="font-bold font-mono">+৳<span x-text="pricingBreakdown().platformFee.toLocaleString()"></span></span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Est. Delivery</span><span class="font-bold font-mono" :class="pricingBreakdown().delivery === 0 ? 'text-emerald-600 dark:text-emerald-400' : ''" x-text="pricingBreakdown().delivery === 0 ? 'FREE' : '৳' + pricingBreakdown().delivery.toFixed(0)"></span></div>
                </div>

                <!-- Pro Print Exports & 2D Studio Handoff -->
                <div class="grid grid-cols-2 gap-2.5">
                    <button type="button" @click="downloadSnapshot()" class="py-2.5 px-3 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-white text-xs font-bold transition cursor-pointer">
                        📷 Download 3D PNG
                    </button>
                    <button type="button" @click="exportAiPrintFile()" class="py-2.5 px-3 rounded-xl bg-amber-50 hover:bg-amber-500 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300 hover:text-white border border-amber-300 dark:border-amber-500/35 text-xs font-bold transition cursor-pointer">
                        📐 Export .AI CMYK
                    </button>
                </div>

                <button type="button" @click="openIn2DStudio()" :disabled="saving"
                        class="w-full py-2.5 rounded-xl bg-cyan-50 hover:bg-cyan-600 dark:bg-cyan-600/15 dark:hover:bg-cyan-600 border border-cyan-300 dark:border-cyan-500/35 text-cyan-800 dark:text-cyan-300 hover:text-white text-xs font-bold flex items-center justify-center gap-2 transition cursor-pointer disabled:opacity-50">
                    <span x-show="!saving">🎨 Edit Flat Patterns &amp; Layers in 2D Studio</span>
                    <span x-show="saving">Transferring to 2D Studio...</span>
                    <span x-show="!saving">&rarr;</span>
                </button>
            </div>
        </div>

        <!-- Sticky Bottom Save & Order Bar -->
        <div class="p-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/80 grid grid-cols-2 gap-3 shrink-0">
            <button type="button" @click="saveCustomization()" :disabled="saving" class="py-3 rounded-xl bg-slate-200 dark:bg-slate-800 hover:bg-slate-300 dark:hover:bg-slate-700 text-slate-900 dark:text-white font-bold text-xs transition flex items-center justify-center gap-1.5">
                <span x-show="!saving">💾 Save Design</span>
                <span x-show="saving">Saving...</span>
            </button>

            <button type="button" @click="proceedToOrder()" :disabled="saving" class="py-3 rounded-xl bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-500 hover:to-indigo-500 text-white font-bold text-xs shadow-lg shadow-violet-600/30 transition flex items-center justify-center gap-1.5">
                <span>Order Now</span>
                <span>&rarr;</span>
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
function customizerApp() {
    const initialCatalog = @json($productsCatalog ?? []);
    const initialProductId = {{ (int) ($selectedProduct->id ?? ($products->first()?->id ?? 1)) }};
    const initialType = '{{ $selectedProduct->default_model_type ?? "hoodie" }}';

    return {
        catalog: initialCatalog,
        productId: initialProductId,
        customizationId: @json($preloadedCustomization->id ?? null),
        productType: initialType,
        panelTab: 'style',
        view: 'hero',
        activeSide: 'front',
        lightingMode: 'runway',
        stageBackdrop: 'auto',
        showPrintGrid: false,
        collarStyle: @json($preloadedCustomization->config_json['collar_style'] ?? 'vneck'),
        autoSpin: false,

        colorMode: @json($preloadedCustomization->config_json['color_mode'] ?? 'gradient'),
        currentColor: @json($preloadedCustomization->config_json['product_color'] ?? '#0F172A'),
        secondaryColor: @json($preloadedCustomization->config_json['product_color_secondary'] ?? '#1D4ED8'),
        gradientAngle: @json($preloadedCustomization->config_json['gradient_angle'] ?? 'diagonal'),
        jerseyPattern: @json($preloadedCustomization->config_json['jersey_pattern'] ?? 'solid'),
        accentColor: @json($preloadedCustomization->config_json['jersey_accent_color'] ?? '#06B6D4'),
        fabricFinish: 'standard',
        selectedFabricName: @json($preloadedCustomization->config_json['fabric_name'] ?? ''),
        garmentSize: @json($preloadedCustomization->config_json['garment_size'] ?? 'L'),
        minOrderQty: {{ max(1, (int) \App\Models\Setting::get('min_order_quantity', 20)) }},
        quantity: {{ max(1, (int) \App\Models\Setting::get('min_order_quantity', 20)) }},
        printMethod: @json($preloadedCustomization->config_json['print_method'] ?? 'dtf'),
        printLocations: {{ (int) ($preloadedCustomization->config_json['print_locations'] ?? 1) === 2 ? 2 : 1 }},
        pricingRules: @json($pricingRules ?? []),

        customText: '',
        fontFamily: "'Space Grotesk', sans-serif",
        fontSize: '72',
        textColor: '#FFFFFF',
        textPosition: 'below',
        artworkScale: 0.72,
        artworkX: 0,
        artworkY: 0.04,
        artworkRotation: 0,
        designTitle: @json($preloadedCustomization->title ?? ($importedTitle ?? 'Campus Custom 3D Drop')),
        selectedThemeKey: '',
        activeThemeName: 'Custom Studio',
        hasArtwork: false,
        artworkPreviewUrl: '',
        saving: false,
        // Keep Three.js instance outside Alpine's reactive Proxy so WebGL exports/renders never fail
        get engine() {
            return window.CampusDropCustomizer3DInstance || null;
        },
        set engine(val) {
            window.CampusDropCustomizer3DInstance = (typeof window.Alpine !== 'undefined' && typeof window.Alpine.raw === 'function')
                ? window.Alpine.raw(val)
                : val;
        },

        supportsSleeves() {
            return ['jersey', 'tshirt'].includes(this.productType);
        },

        currentProductRecord() {
            return (this.catalog || []).find(p => p.id == this.productId) || (this.catalog || [])[0] || null;
        },

        currentProductMaterials() {
            const p = this.currentProductRecord();
            return p && p.materials ? p.materials : [];
        },

        pricingBreakdown() {
            const p = this.currentProductRecord();
            const basePlain = p ? parseFloat(p.base_price || 300) : 300;
            const mat = this.currentProductMaterials().find(m => m.name === this.selectedFabricName);
            const fabricAddon = mat ? parseFloat(mat.additional_cost ?? mat.price_modifier ?? 0) : 0;
            const qty = Math.max(1, parseInt(this.quantity, 10) || this.minOrderQty || 20);
            const rules = this.pricingRules || {};
            const frontFee = parseFloat(rules.front_print_fee ?? 80);
            const backFee = parseFloat(rules.back_print_fee ?? 60);
            const handlingUnit = parseFloat(rules.handling_fee ?? 25);
            const platformPct = parseFloat(rules.platform_fee_percent ?? 5);
            const freeEnabled = !!rules.free_shipping_enabled;
            const freeThreshold = parseFloat(rules.free_shipping_threshold ?? 3000);
            const shipInside = parseFloat(rules.shipping_inside_dhaka ?? 75);

            const tiers = Array.isArray(rules.bulk_tiers) ? [...rules.bulk_tiers].sort((a, b) => b.min - a.min) : [];
            let discountPct = 0;
            for (const t of tiers) {
                if (t.min > 0 && qty >= t.min) { discountPct = Math.max(0, Math.min(80, parseFloat(t.discount || 0))); break; }
            }
            const baseUnit = basePlain + fabricAddon;
            const discountedGarment = baseUnit * (1 - discountPct / 100);
            const locFee = parseInt(this.printLocations, 10) === 2 ? (frontFee + backFee) : frontFee;
            let printUnit = locFee;
            if (this.printMethod === 'screen') {
                printUnit = Math.round(locFee * 0.65 * 100) / 100 + ((qty >= 50 ? 300 : 600) / qty);
            } else if (this.printMethod === 'dtg') {
                printUnit = Math.round(locFee * 1.25 * 100) / 100;
            } else if (this.printMethod === 'sublimation') {
                printUnit = Math.round(locFee * 0.90 * 100) / 100;
            } else if (this.printMethod === 'embroidery') {
                printUnit = Math.round(locFee * 1.50 * 100) / 100 + (800 / qty);
            }
            const subtotalBeforePlatform = (discountedGarment + printUnit + handlingUnit) * qty;
            const platformFee = Math.round(subtotalBeforePlatform * (platformPct / 100) * 100) / 100;
            const subtotalWithPlatform = subtotalBeforePlatform + platformFee;
            const delivery = (freeEnabled || subtotalBeforePlatform >= freeThreshold) ? 0 : shipInside;
            const totalEstimated = Math.round((subtotalWithPlatform + delivery) * 100) / 100;
            const unitPrice = subtotalWithPlatform / qty;
            return { basePlain, fabricAddon, discountPct, printUnit, handlingUnit, platformPct, platformFee, delivery, unitPrice, totalEstimated };
        },

        estimatedUnitPrice() {
            return this.pricingBreakdown().unitPrice;
        },

        init() {
            const mats = this.currentProductMaterials();
            if (!this.selectedFabricName && mats.length > 0) {
                this.selectedFabricName = mats[0].name;
            }

            const startEngine = () => {
                if (typeof window.Customizer3D === 'undefined') {
                    setTimeout(startEngine, 40);
                    return;
                }
                if (this.engine) return;

                this.engine = new window.Customizer3D('customizer-3d-viewport', {
                    productType: this.productType,
                    defaultColor: this.currentColor,
                    secondaryColor: this.secondaryColor,
                    colorMode: this.colorMode,
                    gradientAngle: this.gradientAngle,
                    pattern: this.jerseyPattern,
                    accentColor: this.accentColor,
                    fabricFinish: this.fabricFinish,
                    onStateChange: (surface) => {
                        if (surface) {
                            this.currentColor = surface.primaryColor || this.currentColor;
                            this.secondaryColor = surface.secondaryColor || this.secondaryColor;
                            this.colorMode = surface.colorMode || this.colorMode;
                            this.jerseyPattern = surface.pattern || this.jerseyPattern;
                            this.accentColor = surface.accentColor || this.accentColor;
                        }
                        this.syncControlsFromLayer();
                    }
                });

                this.engine.setView('hero');
                this.syncStageTheme();
                this.engine.setSizeScale(this.garmentSize);

                // Keep 3D stage lighting & pedestal synced whenever Light/Dark theme toggles
                if (window.MutationObserver && !this._themeObserver) {
                    this._themeObserver = new MutationObserver(() => this.syncStageTheme());
                    this._themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
                }

                // Helpful studio keyboard shortcuts (Space: spin, R: reset, Ctrl+Z/Y: undo/redo)
                if (!this._kbBound) {
                    this._kbBound = true;
                    window.addEventListener('keydown', (ev) => {
                        if (['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) return;
                        if (ev.code === 'Space') { ev.preventDefault(); this.toggleAutoSpin(); }
                        else if (ev.key === 'r' || ev.key === 'R') { this.setView('hero'); }
                        else if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 'z' && !ev.shiftKey) { ev.preventDefault(); this.undo(); }
                        else if ((ev.ctrlKey || ev.metaKey) && (ev.key.toLowerCase() === 'y' || (ev.shiftKey && ev.key.toLowerCase() === 'z'))) { ev.preventDefault(); this.redo(); }
                    });
                }

                @if(!empty($importedArtwork))
                    this.hasArtwork = true;
                    this.artworkPreviewUrl = @json($importedArtwork);
                    this.engine.setArtwork(this.artworkPreviewUrl, 'front');
                @elseif(!empty($preloadedDesign) && !empty($preloadedDesign->print_file_url))
                    this.hasArtwork = true;
                    this.artworkPreviewUrl = @json($preloadedDesign->print_file_url);
                    this.engine.setArtwork(this.artworkPreviewUrl, 'front');
                @elseif(!empty($preloadedCustomization))
                    const savedFront = @json($preloadedCustomization->preview_front);
                    const savedBack = @json($preloadedCustomization->preview_back);
                    const savedLS = @json($preloadedCustomization->config_json['preview_left_sleeve'] ?? null);
                    const savedRS = @json($preloadedCustomization->config_json['preview_right_sleeve'] ?? null);
                    if (savedFront) {
                        this.hasArtwork = true;
                        this.artworkPreviewUrl = savedFront;
                        this.engine.setArtwork(savedFront, 'front');
                    }
                    if (savedBack) this.engine.setArtwork(savedBack, 'back');
                    if (savedLS) this.engine.setArtwork(savedLS, 'left_sleeve');
                    if (savedRS) this.engine.setArtwork(savedRS, 'right_sleeve');
                @else
                    this.applyTheme('nub_cseday');
                @endif
            };

            this.$nextTick(() => startEngine());
        },

        switchProductType() {
            const match = (this.catalog || []).find(p => p.model_type === this.productType);
            if (match) {
                this.productId = match.id;
                const mats = match.materials || [];
                this.selectedFabricName = mats.length > 0 ? mats[0].name : 'Standard Campus Grade';
            }
            if (!this.supportsSleeves() && (this.activeSide === 'left_sleeve' || this.activeSide === 'right_sleeve')) {
                this.activeSide = 'front';
            }
            if (this.engine) {
                this.engine.setProductType(this.productType);
                this.updateSurface();
            }
        },

        onFabricChange() {
            const low = (this.selectedFabricName || '').toLowerCase();
            if (low.includes('terry') || low.includes('fleece')) this.setFinish('fleece');
            else if (low.includes('mesh') || low.includes('honeycomb') || low.includes('jacquard') || low.includes('dry')) this.setFinish('dryfit');
            else this.setFinish('standard');
        },

        setColorMode(mode) {
            this.colorMode = mode;
            this.updateSurface();
        },

        setColor(hex) {
            this.currentColor = hex;
            this.updateSurface();
        },

        updateSurface() {
            if (!this.engine) return;
            this.engine.setSurfaceStyle({
                colorMode: this.colorMode,
                primaryColor: this.currentColor,
                secondaryColor: this.secondaryColor,
                gradientAngle: this.gradientAngle,
                pattern: this.jerseyPattern,
                accentColor: this.accentColor,
                cuffColor: this.accentColor,
            });
        },

        setFinish(finish) {
            this.fabricFinish = finish;
            if (this.engine) this.engine.setMaterialFinish(finish);
        },

        setView(v) {
            this.view = v;
            if (this.engine) this.engine.setView(v);
        },

        setLighting(mode) {
            this.lightingMode = mode;
            if (this.engine) this.engine.setLightingMode(mode);
        },

        syncStageTheme() {
            if (!this.engine || typeof this.engine.setStudioTheme !== 'function') return;
            const isDark = this.stageBackdrop === 'dark'
                || (this.stageBackdrop === 'auto' && document.documentElement.classList.contains('dark'));
            this.engine.setStudioTheme(isDark);
        },

        setCollar(style) {
            this.collarStyle = style;
            if (this.engine && typeof this.engine.setCollarStyle === 'function') {
                this.engine.setCollarStyle(style);
            }
        },

        setPreviewSize(sz) {
            this.garmentSize = sz;
            if (this.engine && typeof this.engine.setSizeScale === 'function') {
                this.engine.setSizeScale(sz);
            }
        },

        editor2DUrl() {
            if (this.customizationId) {
                return "{{ route('editor.index') }}?customization_id=" + encodeURIComponent(this.customizationId);
            }
            return "{{ route('editor.index') }}?product_id=" + encodeURIComponent(this.productId);
        },

        toggleAutoSpin() {
            this.autoSpin = !this.autoSpin;
            if (this.engine) this.engine.setAutoRotate(this.autoSpin);
        },

        setSide(s) {
            this.activeSide = s;
            this.setView(s);
            this.syncControlsFromLayer();
        },

        syncControlsFromLayer() {
            if (!this.engine || !this.engine.layers[this.activeSide]) return;
            const layer = this.engine.layers[this.activeSide];
            this.customText = layer.text || '';
            this.textColor = layer.textColor || '#FFFFFF';
            this.fontFamily = layer.fontFamily || "'Space Grotesk', sans-serif";
            this.fontSize = (layer.fontSize || 72).toString();
            this.textPosition = layer.textPosition || 'below';
            this.artworkScale = layer.scale ?? 0.72;
            this.artworkX = layer.x ?? 0;
            this.artworkY = layer.y ?? 0.04;
            this.artworkRotation = layer.rotation ?? 0;
            this.hasArtwork = !!layer.image;
            this.artworkPreviewUrl = layer.image?.src || '';
        },

        applyTheme(themeKey) {
            this.selectedThemeKey = themeKey;
            const themes = window.READY_THEMES;
            if (!themes || !themes[themeKey]) return;

            const theme = themes[themeKey];
            this.activeThemeName = theme.name;
            this.designTitle = theme.name + ' 3D Edition';
            this.currentColor = theme.color;
            this.secondaryColor = theme.secondaryColor || theme.color;
            this.colorMode = theme.secondaryColor ? 'gradient' : 'solid';
            this.jerseyPattern = theme.pattern || 'solid';
            this.accentColor = theme.accentColor || '#06B6D4';
            this.customText = theme.defaultText;
            this.textColor = theme.textColor;
            this.fontFamily = theme.fontFamily;
            this.fontSize = theme.fontSize.toString();
            this.textPosition = theme.textPosition;
            this.artworkScale = theme.scale;
            this.artworkY = theme.y;
            this.hasArtwork = true;
            this.artworkPreviewUrl = theme.graphicSvg;

            if (this.engine) {
                this.engine.applyTheme(themeKey, this.activeSide);
            }
        },

        uploadImage(e) {
            const file = e.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (event) => {
                const dataUrl = event.target.result;
                this.hasArtwork = true;
                this.artworkPreviewUrl = dataUrl;
                this.selectedThemeKey = '';
                this.activeThemeName = 'Custom Upload';
                if (this.engine) {
                    this.engine.setArtwork(dataUrl, this.activeSide);
                }
                if (typeof window.showToast === 'function') {
                    window.showToast('success', 'Applied graphic to ' + this.activeSide.replace('_', ' '));
                }
            };
            reader.readAsDataURL(file);
        },

        clearArtwork() {
            this.hasArtwork = false;
            this.artworkPreviewUrl = '';
            if (this.engine) this.engine.clearArtwork(this.activeSide);
        },

        updateText() { if (this.engine) this.engine.setText(this.customText, this.activeSide); },
        clearText() { this.customText = ''; if (this.engine) this.engine.clearText(this.activeSide); },
        updateFont() { if (this.engine) this.engine.setFontFamily(this.fontFamily, this.activeSide); },
        updateFontSize() { if (this.engine) this.engine.setFontSize(this.fontSize, this.activeSide); },
        updateTextColor() { if (this.engine) this.engine.setTextColor(this.textColor, this.activeSide); },
        updateTextPosition() { if (this.engine) this.engine.setTextPosition(this.textPosition, this.activeSide); },
        updateScale() { if (this.engine) this.engine.setArtworkScale(this.artworkScale, this.activeSide); },
        updateX() { if (this.engine) this.engine.setArtworkX(this.artworkX, this.activeSide); },
        updateY() { if (this.engine) this.engine.setArtworkY(this.artworkY, this.activeSide); },
        updateRotation() { if (this.engine) this.engine.setArtworkRotation(this.artworkRotation, this.activeSide); },
        undo() { if (this.engine) this.engine.undo(); },
        redo() { if (this.engine) this.engine.redo(); },

        async saveCurrentDesignToServer(silentSuccess = false) {
            if (!this.engine) {
                if (typeof window.showToast === 'function') window.showToast('error', '3D engine is still loading. Please try again.');
                return null;
            }
            this.saving = true;
            try {
                const exportData = this.engine.getExportData(false);
                exportData.garment_size = this.garmentSize;
                exportData.fabric_name = this.selectedFabricName || 'Standard Campus Grade';
                exportData.print_method = this.printMethod || 'dtf';
                exportData.print_locations = parseInt(this.printLocations, 10) === 2 ? 2 : 1;
                exportData.collar_style = this.collarStyle;
                exportData.collar_color = exportData.collar_color || '#0B132B';
                exportData.cuff_color = this.accentColor || exportData.cuff_color || '#06B6D4';
                exportData.garment_type = this.productType === 'tote' ? 'bag' : this.productType;

                const payloadFront = exportData.preview_front_layer || null;
                const payloadBack = exportData.preview_back_layer || null;
                const payloadLS = exportData.preview_left_sleeve_layer || null;
                const payloadRS = exportData.preview_right_sleeve_layer || null;

                const res = await fetch("{{ route('customizer.save') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        product_id: this.productId,
                        customization_id: this.customizationId,
                        title: this.designTitle || 'Campus Custom 3D Drop',
                        config_json: exportData,
                        preview_front: payloadFront,
                        preview_back: payloadBack,
                        preview_left_sleeve: payloadLS,
                        preview_right_sleeve: payloadRS,
                    })
                });
                const data = await res.json();
                this.saving = false;
                if (res.ok && data.success && data.customization_id) {
                    this.customizationId = data.customization_id;
                    if (!silentSuccess && typeof window.showToast === 'function') {
                        window.showToast('success', data.message || '3D design saved!');
                    }
                    return data;
                }
                if (data.redirect) {
                    window.location.href = data.redirect;
                    return null;
                }
                if (typeof window.showToast === 'function') {
                    window.showToast('error', data.message || ('Save failed (HTTP ' + res.status + ')'));
                }
                return null;
            } catch (err) {
                this.saving = false;
                console.error('3D save error:', err);
                if (typeof window.showToast === 'function') {
                    window.showToast('error', 'Could not save 3D design: ' + (err.message || 'Network error'));
                }
                return null;
            }
        },

        async openIn2DStudio() {
            if (typeof window.showToast === 'function') {
                window.showToast('info', 'Transferring full 3D design to 2D Studio...');
            }
            const data = await this.saveCurrentDesignToServer(true);
            if (data && data.customization_id) {
                window.location.href = "{{ route('editor.index') }}?customization_id=" + encodeURIComponent(data.customization_id);
            }
        },

        downloadSnapshot() {
            if (!this.engine) {
                if (typeof window.showToast === 'function') window.showToast('error', '3D engine is still loading.');
                return;
            }
            const url = this.engine.getSnapshotDataUrl();
            if (!url) {
                if (typeof window.showToast === 'function') window.showToast('error', 'Could not capture 3D PNG snapshot.');
                return;
            }
            const a = document.createElement('a');
            a.href = url;
            a.download = (this.designTitle.replace(/\s+/g, '_') || 'campusdrop_3d') + '_' + this.productType.toUpperCase() + '_3D.png';
            document.body.appendChild(a);
            a.click();
            a.remove();
            if (typeof window.showToast === 'function') {
                window.showToast('success', 'Downloaded 3D PNG snapshot!');
            }
        },

        async exportAiPrintFile() {
            if (!this.engine) {
                if (typeof window.showToast === 'function') window.showToast('error', '3D engine is still loading.');
                return;
            }
            try {
                const exportData = this.engine.getExportData(false);
                const res = await fetch("{{ route('editor.export-ai') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/pdf, application/postscript, application/json',
                    },
                    body: JSON.stringify({
                        title: this.designTitle || 'Campus Custom 3D Drop',
                        garment_type: this.productType === 'tote' ? 'bag' : this.productType,
                        garment_size: this.garmentSize,
                        fabric_name: this.selectedFabricName || 'Standard Campus Grade',
                        color_mode: this.colorMode,
                        product_color: this.currentColor,
                        product_color_secondary: this.secondaryColor,
                        gradient_angle: this.gradientAngle,
                        jersey_pattern: this.jerseyPattern,
                        jersey_accent_color: this.accentColor,
                        collar_style: this.collarStyle,
                        cuff_color: this.accentColor,
                        preview_front: exportData.preview_front_layer || null,
                        preview_back: exportData.preview_back_layer || null,
                        preview_left_sleeve: exportData.preview_left_sleeve_layer || null,
                        preview_right_sleeve: exportData.preview_right_sleeve_layer || null,
                    })
                });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const blob = await res.blob();
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = (this.designTitle.replace(/\s+/g, '_') || 'campusdrop_3d') + '_CMYK_PRINT.ai';
                document.body.appendChild(a);
                a.click();
                a.remove();
                setTimeout(() => URL.revokeObjectURL(url), 1500);
                if (typeof window.showToast === 'function') {
                    window.showToast('success', 'Downloaded Adobe Illustrator (.ai) CMYK Pack!');
                }
            } catch (err) {
                console.error('.AI export error:', err);
                if (typeof window.showToast === 'function') {
                    window.showToast('error', 'Failed to export .AI file: ' + (err.message || 'Unknown error'));
                }
            }
        },

        async saveCustomization() {
            await this.saveCurrentDesignToServer(false);
        },

        async proceedToOrder() {
            const data = await this.saveCurrentDesignToServer(true);
            if (data && data.customization_id) {
                const qty = Math.max(this.minOrderQty, parseInt(this.quantity, 10) || this.minOrderQty);
                window.location.href = "{{ route('checkout') }}?customization_id=" + data.customization_id +
                    "&product_id=" + this.productId +
                    "&size=" + encodeURIComponent(this.garmentSize) +
                    "&color=" + encodeURIComponent(this.currentColor) +
                    "&fabric=" + encodeURIComponent(this.selectedFabricName || '') +
                    "&print_method=" + encodeURIComponent(this.printMethod || 'dtf') +
                    "&print_locations=" + (parseInt(this.printLocations, 10) === 2 ? 2 : 1) +
                    "&quantity=" + qty;
            }
        }
    };
}
</script>
@endpush
@endsection
