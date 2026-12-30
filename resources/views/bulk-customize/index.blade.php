@extends('layouts.app')

@section('title', 'Bulk Name & Number 2D Studio — CampusDrop')

@section('content')
<div class="min-h-screen bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 py-5 sm:py-7"
     x-data="bulkStudioApp()"
     x-init="init()">
    <div class="max-w-[1440px] mx-auto px-3 sm:px-5 lg:px-6 space-y-5">

        <!-- Hero Header -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm p-4 sm:p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-1.5 max-w-2xl">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-500/15 border border-emerald-200 dark:border-emerald-500/30 text-[10px] font-black uppercase tracking-wider text-emerald-700 dark:text-emerald-300">
                        2D Studio Pro + Bulk Roster
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full bg-violet-50 dark:bg-violet-500/15 border border-violet-200 dark:border-violet-500/30 text-[10px] font-bold text-violet-700 dark:text-violet-300">
                        Front &amp; Back • বাংলা + EN • 300 DPI ZIP
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black border"
                          :class="printLocations === 2 ? 'bg-amber-50 dark:bg-amber-500/15 border-amber-200 dark:border-amber-500/30 text-amber-700 dark:text-amber-300' : 'bg-cyan-50 dark:bg-cyan-500/15 border-cyan-200 dark:border-cyan-500/30 text-cyan-700 dark:text-cyan-300'"
                          x-text="printLocations === 2 ? 'Auto: Both Sides (Front + Back)' : 'Auto: 1 Side (Back Only)'"></span>
                </div>
                <h1 class="text-xl sm:text-3xl font-display font-black tracking-tight text-slate-900 dark:text-white">
                    Bulk Name &amp; Number Customization
                </h1>
                <p class="text-xs text-slate-600 dark:text-slate-400">
                    Full 2D editor for <strong>Front &amp; Back</strong> (art, shapes, patterns, layers, undo/redo) + dynamic <code class="font-mono font-bold text-violet-600 dark:text-violet-300">{NAME}</code> &amp; <code class="font-mono font-bold text-violet-600 dark:text-violet-300">{NUMBER}</code> Excel roster.
                </p>
            </div>

            <!-- Live Totals Pill -->
            <div class="bg-slate-50 dark:bg-slate-800/70 px-4 py-3 rounded-2xl border border-slate-200 dark:border-slate-700 flex items-center gap-4 shrink-0 self-start lg:self-auto">
                <div>
                    <div class="text-[10px] uppercase font-extrabold text-slate-500 dark:text-slate-400">Total Qty</div>
                    <div class="text-2xl font-display font-black text-slate-900 dark:text-white" x-text="rows.length"></div>
                </div>
                <div class="h-8 w-px bg-slate-200 dark:bg-slate-700"></div>
                <div>
                    <div class="text-[10px] uppercase font-extrabold text-slate-500 dark:text-slate-400">Est. Unit</div>
                    <div class="text-xl font-display font-black text-emerald-600 dark:text-emerald-400" x-text="'৳' + computedPricing.unitPrice.toFixed(0)"></div>
                </div>
                <div class="h-8 w-px bg-slate-200 dark:bg-slate-700 hidden sm:block"></div>
                <div class="hidden sm:block">
                    <div class="text-[10px] uppercase font-extrabold text-slate-500 dark:text-slate-400">Print Area</div>
                    <div class="text-xs font-mono font-bold text-violet-700 dark:text-violet-300">12"×16" @ 300 DPI</div>
                </div>
            </div>
        </div>

        <!-- Step Navigation -->
        <div class="flex items-center gap-2 overflow-x-auto pb-1">
            <template x-for="tab in tabs" :key="tab.id">
                <button type="button"
                        @click="switchStep(tab.id)"
                        :class="step === tab.id ? 'bg-violet-600 text-white shadow-md shadow-violet-600/25 border-violet-600' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800 hover:border-violet-300'"
                        class="px-4 py-2.5 rounded-2xl border text-xs font-bold whitespace-nowrap flex items-center gap-2 transition cursor-pointer shrink-0">
                    <span class="w-5 h-5 rounded-full text-[10px] font-black flex items-center justify-center"
                          :class="step === tab.id ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300'"
                          x-text="tab.num"></span>
                    <span x-text="tab.label"></span>
                    <span x-show="tab.id === 'roster' && validation.errors.length > 0"
                          class="px-1.5 py-0.5 rounded-full bg-rose-500 text-white text-[9px] font-black"
                          x-text="validation.errors.length"></span>
                    <span x-show="tab.id === 'roster' && validation.errors.length === 0 && validation.warnings.length > 0"
                          class="px-1.5 py-0.5 rounded-full bg-amber-500 text-white text-[9px] font-black"
                          x-text="validation.warnings.length"></span>
                </button>
            </template>
        </div>

        <!-- ================================================================ -->
        <!-- STEP 1: FULL 2D DESIGN STUDIO (FRONT + BACK)                     -->
        <!-- ================================================================ -->
        <div x-show="step === 'design'" class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">

            <!-- Left 2D Tool Suite (Rail + Panel) -->
            <div class="lg:col-span-5 bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden order-2 lg:order-1 flex flex-col sm:flex-row min-h-[580px]">

                <!-- Vertical Tool Rail -->
                <div class="flex sm:flex-col gap-1 p-2 bg-slate-50 dark:bg-slate-950 border-b sm:border-b-0 sm:border-r border-slate-200 dark:border-slate-800 overflow-x-auto sm:w-[76px] shrink-0">
                    <template x-for="tl in toolTabs" :key="tl.id">
                        <button type="button" @click="activeTool = tl.id"
                                :class="activeTool === tl.id ? 'bg-violet-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-200/70 dark:hover:bg-slate-800'"
                                class="flex flex-col items-center justify-center gap-1 py-2.5 px-2.5 rounded-2xl text-[10px] font-bold transition cursor-pointer shrink-0 min-w-[58px]">
                            <span class="text-base leading-none" x-text="tl.icon"></span>
                            <span x-text="tl.label"></span>
                        </button>
                    </template>
                </div>

                <!-- Tool Panel Content -->
                <div class="flex-1 p-4 sm:p-5 space-y-4 overflow-y-auto max-h-[680px] text-xs">

                    <!-- Side Indicator Pill inside panel -->
                    <div class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-slate-800">
                        <span class="font-black text-slate-900 dark:text-white uppercase text-[11px] tracking-wider"
                              x-text="activeToolLabel() + ' — ' + (activeSide === 'front' ? 'FRONT' : 'BACK')"></span>
                        <div class="inline-flex rounded-lg bg-slate-100 dark:bg-slate-800 p-0.5 text-[10px] font-bold">
                            <button type="button" @click="switchSide('front')"
                                    :class="activeSide === 'front' ? 'bg-white dark:bg-slate-900 text-violet-700 dark:text-violet-300 shadow-xs' : 'text-slate-500'"
                                    class="px-2 py-0.5 rounded-md cursor-pointer">Front</button>
                            <button type="button" @click="switchSide('back')"
                                    :class="activeSide === 'back' ? 'bg-white dark:bg-slate-900 text-violet-700 dark:text-violet-300 shadow-xs' : 'text-slate-500'"
                                    class="px-2 py-0.5 rounded-md cursor-pointer">Back</button>
                        </div>
                    </div>

                    <!-- TOOL: PRODUCT, FABRIC & COLOR -->
                    <div x-show="activeTool === 'product'" class="space-y-4">
                        <div class="grid grid-cols-2 gap-2">
                            <template x-for="p in products" :key="p.id">
                                <button type="button" @click="selectProduct(p.id)"
                                        :class="selectedProductId === p.id ? 'border-violet-500 bg-violet-50 dark:bg-violet-500/15 ring-2 ring-violet-500/20' : 'border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950'"
                                        class="p-2.5 rounded-2xl border text-left transition cursor-pointer">
                                    <div class="font-black text-slate-900 dark:text-white" x-text="p.type === 'hoodie' ? 'Hoodie' : 'T-Shirt'"></div>
                                    <div class="text-[10px] text-slate-500 truncate" x-text="p.name"></div>
                                    <div class="text-[10px] font-mono font-bold text-emerald-600 mt-1" x-text="'Base ৳' + p.base_price"></div>
                                </button>
                            </template>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Batch / Design Title</label>
                            <input type="text" x-model="designTitle" placeholder="e.g. NUB CSE Batch 64 Jersey"
                                   class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 font-semibold">
                        </div>

                        <div x-show="activeProduct?.materials?.length > 0">
                            <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Fabric Material</label>
                            <select x-model.number="selectedFabricId"
                                    class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 font-semibold">
                                <option :value="null">Standard Plain Fabric (+৳0)</option>
                                <template x-for="m in (activeProduct?.materials || [])" :key="'fab-' + m.id">
                                    <option :value="m.id" x-text="m.name + (m.additional_cost > 0 ? ' (+৳' + m.additional_cost + '/pc)' : '')"></option>
                                </template>
                            </select>
                        </div>

                        <div>
                            <div class="flex justify-between font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                <span>Garment Color</span>
                                <span class="font-mono text-slate-500" x-text="color.toUpperCase()"></span>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                @foreach($colorPresets as $preset)
                                    <button type="button" @click="setColor('{{ $preset['hex'] }}')" title="{{ $preset['name'] }}"
                                            :class="color.toLowerCase() === '{{ strtolower($preset['hex']) }}' ? 'ring-2 ring-violet-500 ring-offset-2 dark:ring-offset-slate-900 scale-110' : ''"
                                            class="w-7 h-7 rounded-full border border-slate-300 dark:border-slate-600 transition cursor-pointer"
                                            style="background-color: {{ $preset['hex'] }}"></button>
                                @endforeach
                                <input type="color" x-model="color" @input="renderStage()" class="w-8 h-8 rounded-full border border-slate-300 cursor-pointer bg-transparent">
                            </div>
                        </div>
                    </div>

                    <!-- TOOL: UPLOAD & BUILT-IN CAMPUS GRAPHICS -->
                    <div x-show="activeTool === 'upload'" class="space-y-4">
                        <label class="block w-full py-5 px-4 rounded-2xl border-2 border-dashed border-violet-300 dark:border-violet-500/40 bg-violet-50/50 dark:bg-violet-500/10 hover:bg-violet-50 text-center cursor-pointer transition">
                            <input type="file" accept="image/*" class="hidden" @change="uploadArtwork($event)">
                            <div class="text-2xl mb-1">⬆</div>
                            <div class="font-black text-violet-700 dark:text-violet-300" x-text="'Upload Artwork to ' + (activeSide === 'front' ? 'Front' : 'Back')"></div>
                            <div class="text-[10px] text-slate-500 mt-0.5">PNG, JPG or SVG • Transparent recommended</div>
                        </label>

                        <div>
                            <div class="font-black text-slate-800 dark:text-slate-200 mb-2">Sample Campus Vector Graphics (1-Click)</div>
                            <div class="grid grid-cols-2 gap-2">
                                <template x-for="g in builtinGraphics" :key="g.label">
                                    <button type="button" @click="insertGraphic(g)"
                                            class="p-2 rounded-xl bg-slate-50 hover:bg-violet-50 dark:bg-slate-950 dark:hover:bg-violet-500/10 border border-slate-200 hover:border-violet-300 dark:border-slate-800 flex items-center gap-2 text-left transition cursor-pointer">
                                        <img :src="g.dataUrl" :alt="g.label" class="w-9 h-9 object-contain shrink-0">
                                        <span class="text-[10px] font-bold leading-tight" x-text="g.label"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- TOOL: TEXT + DYNAMIC {NAME} & {NUMBER} -->
                    <div x-show="activeTool === 'text'" class="space-y-4">
                        <div class="flex gap-2">
                            <input type="text" x-model="newStaticText" placeholder="Static text (e.g. NUB CSE 2026)"
                                   class="flex-1 px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 font-semibold">
                            <button type="button" @click="addStaticText()"
                                    class="px-3.5 py-2 rounded-xl bg-violet-600 hover:bg-violet-500 text-white font-bold cursor-pointer shrink-0">+ Add</button>
                        </div>

                        <!-- Dynamic Placeholders (Back) -->
                        <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="font-black text-slate-900 dark:text-white">Back Dynamic Placeholders</span>
                                <div class="inline-flex p-0.5 rounded-lg bg-slate-200/80 dark:bg-slate-800 text-[10px] font-bold">
                                    <button type="button" @click="editTarget = 'name'" :class="editTarget === 'name' ? 'bg-violet-600 text-white' : 'text-slate-600 dark:text-slate-300'" class="px-2.5 py-1 rounded-md cursor-pointer">{NAME}</button>
                                    <button type="button" @click="editTarget = 'number'" :class="editTarget === 'number' ? 'bg-violet-600 text-white' : 'text-slate-600 dark:text-slate-300'" class="px-2.5 py-1 rounded-md cursor-pointer">{NUMBER}</button>
                                </div>
                            </div>

                            <!-- {NAME} -->
                            <div x-show="editTarget === 'name'" class="space-y-2.5">
                                <select x-model="nameCfg.fontFamily" @change="renderStage()" class="w-full px-2.5 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 font-semibold">
                                    <template x-for="f in fonts" :key="f.value"><option :value="f.value" x-text="f.label"></option></template>
                                </select>
                                <div class="grid grid-cols-2 gap-2.5">
                                    <div><div class="flex justify-between font-bold mb-0.5"><span>Size</span><span x-text="nameCfg.fontSize+'px'"></span></div><input type="range" min="16" max="72" x-model.number="nameCfg.fontSize" @input="renderStage()" class="w-full accent-violet-600"></div>
                                    <div><div class="flex justify-between font-bold mb-0.5"><span>Outline</span><span x-text="nameCfg.outlineWidth+'px'"></span></div><input type="range" min="0" max="8" step="0.5" x-model.number="nameCfg.outlineWidth" @input="renderStage()" class="w-full accent-violet-600"></div>
                                </div>
                                <div class="grid grid-cols-2 gap-2.5">
                                    <div><label class="block font-bold mb-0.5">Text Color</label><input type="color" x-model="nameCfg.color" @input="renderStage()" class="w-full h-8 rounded-lg cursor-pointer"></div>
                                    <div><label class="block font-bold mb-0.5">Outline Color</label><input type="color" x-model="nameCfg.outlineColor" @input="renderStage()" class="w-full h-8 rounded-lg cursor-pointer"></div>
                                </div>
                                <div>
                                    <div class="flex justify-between font-bold mb-0.5"><span>Straight / Arched</span><span x-text="nameCfg.arch === 0 ? 'Straight' : (nameCfg.arch > 0 ? 'Arch +' + nameCfg.arch : 'Smile ' + nameCfg.arch)"></span></div>
                                    <input type="range" min="-80" max="80" step="2" x-model.number="nameCfg.arch" @input="renderStage()" class="w-full accent-violet-600">
                                </div>
                                <div class="grid grid-cols-2 gap-2.5">
                                    <div><div class="flex justify-between font-bold mb-0.5"><span>Pos Y</span><span x-text="Math.round(nameCfg.y)"></span></div><input type="range" min="40" max="420" x-model.number="nameCfg.y" @input="renderStage()" class="w-full accent-violet-600"></div>
                                    <div><div class="flex justify-between font-bold mb-0.5"><span>Max Width</span><span x-text="Math.round(nameCfg.maxWidth)"></span></div><input type="range" min="160" max="340" x-model.number="nameCfg.maxWidth" @input="renderStage()" class="w-full accent-violet-600"></div>
                                </div>
                                <label class="flex items-center gap-2 font-semibold cursor-pointer"><input type="checkbox" x-model="nameCfg.uppercase" @change="renderStage()"><span>Auto-uppercase English names</span></label>
                            </div>

                            <!-- {NUMBER} -->
                            <div x-show="editTarget === 'number'" class="space-y-2.5">
                                <select x-model="numberCfg.fontFamily" @change="renderStage()" class="w-full px-2.5 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 font-semibold">
                                    <template x-for="f in fonts" :key="f.value"><option :value="f.value" x-text="f.label"></option></template>
                                </select>
                                <div class="grid grid-cols-2 gap-2.5">
                                    <div><div class="flex justify-between font-bold mb-0.5"><span>Size</span><span x-text="numberCfg.fontSize+'px'"></span></div><input type="range" min="48" max="200" x-model.number="numberCfg.fontSize" @input="renderStage()" class="w-full accent-violet-600"></div>
                                    <div><div class="flex justify-between font-bold mb-0.5"><span>Outline</span><span x-text="numberCfg.outlineWidth+'px'"></span></div><input type="range" min="0" max="10" step="0.5" x-model.number="numberCfg.outlineWidth" @input="renderStage()" class="w-full accent-violet-600"></div>
                                </div>
                                <div class="grid grid-cols-2 gap-2.5">
                                    <div><label class="block font-bold mb-0.5">Text Color</label><input type="color" x-model="numberCfg.color" @input="renderStage()" class="w-full h-8 rounded-lg cursor-pointer"></div>
                                    <div><label class="block font-bold mb-0.5">Outline Color</label><input type="color" x-model="numberCfg.outlineColor" @input="renderStage()" class="w-full h-8 rounded-lg cursor-pointer"></div>
                                </div>
                                <div class="grid grid-cols-2 gap-2.5">
                                    <div><div class="flex justify-between font-bold mb-0.5"><span>Pos X</span><span x-text="Math.round(numberCfg.x)"></span></div><input type="range" min="60" max="300" x-model.number="numberCfg.x" @input="renderStage()" class="w-full accent-violet-600"></div>
                                    <div><div class="flex justify-between font-bold mb-0.5"><span>Pos Y</span><span x-text="Math.round(numberCfg.y)"></span></div><input type="range" min="100" max="430" x-model.number="numberCfg.y" @input="renderStage()" class="w-full accent-violet-600"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TOOL: SHAPES -->
                    <div x-show="activeTool === 'shapes'" class="space-y-3">
                        <div class="grid grid-cols-2 gap-2">
                            <div><label class="block font-bold mb-0.5">Shape Fill</label><input type="color" x-model="shapeFill" class="w-full h-8 rounded-lg cursor-pointer"></div>
                            <div><label class="block font-bold mb-0.5">Stroke Color</label><input type="color" x-model="shapeStroke" class="w-full h-8 rounded-lg cursor-pointer"></div>
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <template x-for="sh in shapeList" :key="sh.kind">
                                <button type="button" @click="addShape(sh.kind)"
                                        class="py-3 px-2 rounded-xl bg-slate-50 hover:bg-violet-50 dark:bg-slate-950 dark:hover:bg-violet-500/15 border border-slate-200 hover:border-violet-300 dark:border-slate-800 flex flex-col items-center gap-1 cursor-pointer transition">
                                    <span class="text-lg" x-text="sh.icon"></span>
                                    <span class="text-[10px] font-bold" x-text="sh.label"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- TOOL: THEMES / TEMPLATES (From 2D Studio) -->
                    <div x-show="activeTool === 'themes'" class="space-y-3">
                        <div class="text-[11px] text-slate-500">1-click apply CampusDrop ready-made themes to <strong x-text="activeSide === 'front' ? 'Front' : 'Back'"></strong> (keeps your roster intact).</div>
                        <div class="grid grid-cols-1 gap-2 max-h-[440px] overflow-y-auto pr-1">
                            <template x-for="th in readyThemesList" :key="th.id">
                                <button type="button" @click="applyReadyTheme(th)"
                                        class="p-2.5 rounded-2xl bg-slate-50 hover:bg-violet-50 dark:bg-slate-950 dark:hover:bg-violet-500/15 border border-slate-200 hover:border-violet-400 dark:border-slate-800 flex items-center gap-3 text-left transition cursor-pointer">
                                    <span class="w-10 h-10 rounded-xl border border-slate-300 dark:border-slate-700 shrink-0 overflow-hidden flex items-center justify-center"
                                          :style="`background: linear-gradient(135deg, ${th.color || '#0F172A'}, ${th.secondaryColor || th.accentColor || '#4F46E5'})`">
                                        <img x-show="th.graphicSvg" :src="th.graphicSvg" alt="" class="w-8 h-8 object-contain">
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <div class="font-bold text-slate-900 dark:text-white truncate text-xs" x-text="th.name"></div>
                                        <div class="text-[10px] text-slate-500 truncate" x-text="th.subtitle || 'Campus Theme'"></div>
                                    </div>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- TOOL: PATTERNS & GRADIENTS -->
                    <div x-show="activeTool === 'patterns'" class="space-y-3">
                        <div>
                            <div class="flex justify-between font-bold mb-1">
                                <span>Pattern Opacity</span>
                                <span x-text="Math.round((activeSide === 'front' ? frontPatternOpacity : backPatternOpacity) * 100) + '%'"></span>
                            </div>
                            <input type="range" min="0.1" max="1" step="0.05"
                                   :value="activeSide === 'front' ? frontPatternOpacity : backPatternOpacity"
                                   @input="setActivePatternOpacity(parseFloat($event.target.value))"
                                   class="w-full accent-violet-600">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <template x-for="pat in patternPresets" :key="pat.id">
                                <button type="button" @click="setActivePattern(pat.id)"
                                        :class="(activeSide === 'front' ? frontPattern : backPattern) === pat.id ? 'border-violet-500 ring-2 ring-violet-500/20 bg-violet-50 dark:bg-violet-500/15' : 'border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950'"
                                        class="p-2.5 rounded-xl border text-left transition cursor-pointer">
                                    <div class="h-8 rounded-lg mb-1.5 border border-slate-300/60 dark:border-slate-700"
                                         :style="pat.type === 'gradient' ? `background: linear-gradient(135deg, ${pat.c1}, ${pat.c2})` : 'background: #1E293B'"></div>
                                    <div class="text-[10px] font-bold truncate" x-text="pat.name"></div>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- TOOL: LAYERS & SELECTED OBJECT INSPECTOR -->
                    <div x-show="activeTool === 'layers'" class="space-y-3">
                        <template x-if="selectedObjProps">
                            <div class="p-3 rounded-2xl bg-violet-50/70 dark:bg-violet-500/10 border border-violet-200 dark:border-violet-500/30 space-y-2.5">
                                <div class="font-black text-violet-800 dark:text-violet-200 flex items-center justify-between">
                                    <span>Selected Object</span>
                                    <div class="flex gap-1">
                                        <button type="button" @click="duplicateSelected()" class="px-2 py-0.5 rounded bg-white dark:bg-slate-800 text-[10px] font-bold cursor-pointer">Copy</button>
                                        <button type="button" @click="flipSelected('x')" class="px-2 py-0.5 rounded bg-white dark:bg-slate-800 text-[10px] font-bold cursor-pointer">Flip ↔</button>
                                        <button type="button" @click="deleteSelected()" class="px-2 py-0.5 rounded bg-rose-500 text-white text-[10px] font-bold cursor-pointer">Del</button>
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-2">
                                    <div><div class="flex justify-between font-bold"><span>Opacity</span><span x-text="Math.round(selectedObjProps.opacity*100)+'%'"></span></div><input type="range" min="0.1" max="1" step="0.05" :value="selectedObjProps.opacity" @input="updateSelectedProp('opacity', parseFloat($event.target.value))" class="w-full accent-violet-600"></div>
                                    <div><div class="flex justify-between font-bold"><span>Angle</span><span x-text="Math.round(selectedObjProps.angle)+'°'"></span></div><input type="range" min="-180" max="180" :value="selectedObjProps.angle" @input="updateSelectedProp('angle', parseFloat($event.target.value))" class="w-full accent-violet-600"></div>
                                </div>
                                <div class="grid grid-cols-2 gap-2" x-show="selectedObjProps.type !== 'image'">
                                    <div><label class="block font-bold mb-0.5">Fill</label><input type="color" :value="selectedObjProps.fill || '#FFFFFF'" @input="updateSelectedProp('fill', $event.target.value)" class="w-full h-7 rounded cursor-pointer"></div>
                                    <div><label class="block font-bold mb-0.5">Stroke</label><input type="color" :value="selectedObjProps.stroke || '#000000'" @input="updateSelectedProp('stroke', $event.target.value)" class="w-full h-7 rounded cursor-pointer"></div>
                                </div>
                            </div>
                        </template>

                        <div class="space-y-1.5">
                            <div class="font-bold text-slate-600 dark:text-slate-400" x-text="(activeSide === 'front' ? 'Front' : 'Back') + ' Layers (' + currentSideLayers().length + ')'"></div>
                            <template x-if="currentSideLayers().length === 0">
                                <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-950 border border-dashed border-slate-300 dark:border-slate-700 text-center text-slate-400">
                                    No custom layers on this side yet.
                                </div>
                            </template>
                            <template x-for="(layer, lIdx) in currentSideLayers()" :key="layer.id">
                                <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800">
                                    <button type="button" @click="selectLayerById(layer.id)" class="truncate font-semibold text-left flex-1 cursor-pointer"
                                            x-text="(layer.type === 'image' ? '🖼 ' : (layer.type === 'shape' ? '⬟ ' : 'T ')) + (layer.label || layer.text || layer.shapeKind || 'Layer')"></button>
                                    <div class="flex items-center gap-1 shrink-0">
                                        <button type="button" @click="moveLayer(layer.id, 'up')" title="Bring Forward" class="px-1.5 py-0.5 rounded bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[10px] cursor-pointer">↑</button>
                                        <button type="button" @click="moveLayer(layer.id, 'down')" title="Send Backward" class="px-1.5 py-0.5 rounded bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[10px] cursor-pointer">↓</button>
                                        <button type="button" @click="removeLayerById(layer.id)" class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-600 text-[10px] font-bold cursor-pointer">×</button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="pt-2 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" @click="switchStep('roster')"
                                class="w-full py-3 rounded-2xl bg-violet-600 hover:bg-violet-500 text-white font-bold shadow-lg shadow-violet-600/25 transition cursor-pointer">
                            Next: Upload Excel Roster &rarr;
                        </button>
                    </div>
                </div>
            </div>

            <!-- Right: Interactive Front / Back / Both Stage -->
            <div class="lg:col-span-7 order-1 lg:order-2 lg:sticky lg:top-20 space-y-3">
                <div class="bg-white dark:bg-slate-900 p-3.5 sm:p-5 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-3.5">

                    <!-- Top Stage Command Bar -->
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <!-- View Toggle: Front / Back / Both -->
                        <div class="inline-flex p-1 rounded-2xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-bold">
                            <button type="button" @click="switchSide('front')"
                                    :class="viewMode === 'front' ? 'bg-violet-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300'"
                                    class="px-3.5 py-1.5 rounded-xl transition cursor-pointer">Front View</button>
                            <button type="button" @click="switchSide('back')"
                                    :class="viewMode === 'back' ? 'bg-violet-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300'"
                                    class="px-3.5 py-1.5 rounded-xl transition cursor-pointer">Back View</button>
                            <button type="button" @click="viewMode = 'both'; $nextTick(() => renderBothPreview())"
                                    :class="viewMode === 'both' ? 'bg-violet-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300'"
                                    class="px-3.5 py-1.5 rounded-xl transition cursor-pointer">Both Sides</button>
                        </div>

                        <!-- Quick Actions (Undo/Redo/Export) -->
                        <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                            <button type="button" @click="undo()" :disabled="historyIdx <= 0" class="px-2.5 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 disabled:opacity-40 font-bold cursor-pointer" title="Undo">↩</button>
                            <button type="button" @click="redo()" :disabled="historyIdx >= history.length - 1" class="px-2.5 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 disabled:opacity-40 font-bold cursor-pointer" title="Redo">↪</button>
                            <button type="button" @click="centerSelectedOrPlaceholders()" class="px-2.5 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 font-bold cursor-pointer">Center</button>
                            <button type="button" @click="exportDualJpg()" class="px-2.5 py-1.5 rounded-lg bg-violet-50 dark:bg-violet-500/15 text-violet-700 dark:text-violet-300 border border-violet-200 dark:border-violet-500/30 font-bold cursor-pointer">⬇ JPG</button>
                            <button type="button" @click="downloadSamplePng()" class="px-2.5 py-1.5 rounded-lg bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/30 font-bold cursor-pointer">⬇ 300 DPI PNG</button>
                        </div>
                    </div>

                    <!-- Preview Row Selector + Zoom -->
                    <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]" x-show="viewMode !== 'front'">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="font-bold text-slate-500 shrink-0">Sample:</span>
                            <select x-model.number="previewRowIdx" @change="renderStage(); if(viewMode==='both') renderBothPreview();"
                                    class="px-2.5 py-1.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 font-semibold max-w-[230px] truncate">
                                <template x-for="(r, idx) in rows" :key="'pr-' + idx">
                                    <option :value="idx" x-text="'#' + r.sl + ' ' + (r.name || '(empty)') + ' (' + r.number + ', ' + r.size + ')'"></option>
                                </template>
                            </select>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button" @click="stageZoom = Math.max(0.65, stageZoom - 0.1)" class="px-2 py-1 rounded bg-slate-100 dark:bg-slate-800 font-bold cursor-pointer">−</button>
                            <span class="font-mono font-bold w-10 text-center" x-text="Math.round(stageZoom*100) + '%'"></span>
                            <button type="button" @click="stageZoom = Math.min(1.3, stageZoom + 0.1)" class="px-2 py-1 rounded bg-slate-100 dark:bg-slate-800 font-bold cursor-pointer">+</button>
                        </div>
                    </div>

                    <!-- SINGLE SIDE INTERACTIVE STAGE (FRONT OR BACK) -->
                    <div x-show="viewMode !== 'both'" class="flex justify-center overflow-auto py-1">
                        <div x-ref="stageBox"
                             class="relative w-full max-w-[440px] aspect-[4/5] rounded-2xl bg-slate-100 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 overflow-hidden select-none transition-transform origin-top"
                             :style="'transform: scale(' + stageZoom + ')'">
                            <canvas x-ref="stageCanvas" width="600" height="750" class="absolute inset-0 w-full h-full pointer-events-none"></canvas>
                            <!-- Fabric.js interactive print box: fixed 360x480 logical space scaled cleanly by CSS transform (1:1 accurate!) -->
                            <div class="absolute border-2 border-dashed border-violet-400/75 rounded-md overflow-hidden" :style="printOverlayStyle()">
                                <div :style="'width:360px;height:480px;transform-origin:top left;transform:scale(' + fabricScale + ')'">
                                    <canvas id="bulk-fabric-canvas" width="360" height="480"></canvas>
                                </div>
                            </div>
                            <span class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded-full bg-slate-900/80 text-white text-[10px] font-black uppercase tracking-wider"
                                  x-text="activeSide === 'front' ? 'Front Side' : 'Back Side ({NAME} + {NUMBER})'"></span>
                        </div>
                    </div>

                    <!-- BOTH SIDES DUAL PREVIEW -->
                    <div x-show="viewMode === 'both'" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="rounded-2xl bg-slate-100 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 p-2 text-center space-y-1.5">
                            <canvas x-ref="bothFrontCanvas" width="400" height="500" class="w-full aspect-[4/5] rounded-xl"></canvas>
                            <button type="button" @click="switchSide('front')" class="text-[11px] font-black text-violet-600 dark:text-violet-400 hover:underline cursor-pointer">Edit Front &rarr;</button>
                        </div>
                        <div class="rounded-2xl bg-slate-100 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 p-2 text-center space-y-1.5">
                            <canvas x-ref="bothBackCanvas" width="400" height="500" class="w-full aspect-[4/5] rounded-xl"></canvas>
                            <button type="button" @click="switchSide('back')" class="text-[11px] font-black text-violet-600 dark:text-violet-400 hover:underline cursor-pointer">Edit Back &rarr;</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ================================================================ -->
        <!-- STEP 2: EXCEL UPLOAD & EDITABLE ROSTER TABLE                     -->
        <!-- ================================================================ -->
        <div x-show="step === 'roster'" x-cloak class="space-y-5">
            <div class="bg-white dark:bg-slate-900 p-5 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-black text-slate-900 dark:text-white">Upload &amp; Manage Name/Number Roster</h2>
                        <p class="text-xs text-slate-500">Columns: <strong>SL, Name, Number, Size</strong>. Leading zeros like <code class="font-mono font-bold">"07"</code> stay text.</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" @click="downloadTemplate()" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer">⬇ Excel Template</button>
                        <label class="px-4 py-2 rounded-xl bg-violet-600 hover:bg-violet-500 text-white text-xs font-bold cursor-pointer shadow-sm">
                            <input type="file" accept=".xlsx,.csv" class="hidden" @change="handleExcelUpload($event)">
                            ⬆ Upload .xlsx / .csv
                        </label>
                        <button type="button" @click="load20SampleRows()" class="px-4 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/30 text-xs font-bold cursor-pointer">
                            🧪 Load 20 Sample Rows
                        </button>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                    <span class="px-3 py-1 rounded-full bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-xs font-black" x-text="'Total: ' + validation.totalQty + ' pcs'"></span>
                    <template x-for="sz in validSizes" :key="'sz-' + sz">
                        <span x-show="validation.sizeCounts[sz] > 0" class="px-3 py-1 rounded-full bg-violet-50 dark:bg-violet-500/15 border border-violet-200 dark:border-violet-500/30 text-violet-700 dark:text-violet-300 text-xs font-bold" x-text="sz + ': ' + validation.sizeCounts[sz]"></span>
                    </template>
                    <button type="button" @click="addRow()" class="ml-auto px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold cursor-pointer">+ Add Row</button>
                </div>

                <div x-show="validation.errors.length > 0" x-cloak class="p-3.5 rounded-2xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/30 text-xs text-rose-700 dark:text-rose-300 space-y-1">
                    <div class="font-black">❌ Errors (fix before ordering):</div>
                    <ul class="list-disc pl-5"><template x-for="(err, ei) in validation.errors" :key="'e-'+ei"><li x-text="err"></li></template></ul>
                </div>

                <div x-show="validation.warnings.length > 0" x-cloak class="p-3.5 rounded-2xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 text-xs text-amber-800 dark:text-amber-300 space-y-1">
                    <div class="font-black">⚠️ Warnings (duplicate numbers — allowed):</div>
                    <ul class="list-disc pl-5"><template x-for="(w, wi) in validation.warnings" :key="'w-'+wi"><li x-text="w"></li></template></ul>
                </div>
            </div>

            <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 dark:bg-slate-950 text-slate-600 dark:text-slate-400 uppercase font-extrabold text-[10px] border-b border-slate-200 dark:border-slate-800">
                            <tr>
                                <th class="py-3 px-3 w-12">Row</th>
                                <th class="py-3 px-3 w-20">SL</th>
                                <th class="py-3 px-3 min-w-[200px]">Name (EN / বাংলা)</th>
                                <th class="py-3 px-3 w-28">Number (Text)</th>
                                <th class="py-3 px-3 w-28">Size</th>
                                <th class="py-3 px-3 w-24 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <template x-for="(row, idx) in rows" :key="'row-' + idx">
                                <tr :class="validation.badRowIdx.has(idx) ? 'bg-rose-50/70 dark:bg-rose-500/10' : (validation.dupRowIdx.has(idx) ? 'bg-amber-50/60 dark:bg-amber-500/10' : '')">
                                    <td class="py-2 px-3 font-mono font-bold text-slate-500" x-text="idx + 1"></td>
                                    <td class="py-2 px-3"><input type="text" x-model="row.sl" @input="onRosterChanged()" class="w-16 px-2 py-1.5 rounded-lg bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 font-mono"></td>
                                    <td class="py-2 px-3"><input type="text" x-model="row.name" @input="onRosterChanged()" class="w-full px-2.5 py-1.5 rounded-lg bg-slate-50 dark:bg-slate-950 border font-semibold" :class="!String(row.name||'').trim() ? 'border-rose-500' : 'border-slate-300 dark:border-slate-700'"></td>
                                    <td class="py-2 px-3"><input type="text" x-model="row.number" @input="onRosterChanged()" class="w-20 px-2.5 py-1.5 rounded-lg bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 font-mono font-bold"></td>
                                    <td class="py-2 px-3"><select x-model="row.size" @change="onRosterChanged()" class="w-24 px-2 py-1.5 rounded-lg bg-slate-50 dark:bg-slate-950 border font-bold" :class="!validSizes.includes(String(row.size||'').toUpperCase()) ? 'border-rose-500' : 'border-slate-300 dark:border-slate-700'"><template x-for="s in validSizes" :key="'os-'+idx+'-'+s"><option :value="s" x-text="s"></option></template></select></td>
                                    <td class="py-2 px-3 text-right"><button type="button" @click="deleteRow(idx)" class="px-2.5 py-1.5 rounded-lg bg-rose-50 text-rose-600 font-bold text-[11px] cursor-pointer">Delete</button></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="flex justify-between gap-3">
                <button type="button" @click="switchStep('design')" class="px-5 py-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-xs font-bold cursor-pointer">&larr; Back to Studio</button>
                <button type="button" @click="switchStep('preview')" class="px-6 py-2.5 rounded-xl bg-violet-600 text-white text-xs font-bold cursor-pointer">View Front + Back Previews &rarr;</button>
            </div>
        </div>

        <!-- ================================================================ -->
        <!-- STEP 3: LIVE GRID PREVIEW (FRONT MASTER + EVERY BACK CARD)       -->
        <!-- ================================================================ -->
        <div x-show="step === 'preview'" x-cloak class="space-y-5">
            <div class="bg-white dark:bg-slate-900 p-4 sm:p-5 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-black text-slate-900 dark:text-white">Live Front &amp; Back Grid Previews</h2>
                    <p class="text-xs text-slate-500">One personalized back mockup per row + Front master preview.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" @click="exportDualJpg()" class="px-3.5 py-2 rounded-xl bg-violet-50 text-violet-700 border border-violet-200 text-xs font-bold cursor-pointer">⬇ Front+Back JPG</button>
                    <button type="button" @click="renderAllGridPreviews()" class="px-3.5 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-xs font-bold cursor-pointer">↻ Refresh</button>
                    <button type="button" @click="switchStep('checkout')" class="px-5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold cursor-pointer">Proceed to Order &rarr;</button>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4">
                <!-- Front Master Card -->
                <div class="bg-violet-50/70 dark:bg-violet-500/10 rounded-2xl border-2 border-violet-400/70 overflow-hidden shadow-xs">
                    <div class="aspect-[4/5] relative">
                        <canvas id="grid-front-master" width="280" height="350" class="w-full h-full object-contain"></canvas>
                        <span class="absolute top-2 left-2 px-2 py-0.5 rounded-md bg-violet-700 text-white text-[9px] font-black uppercase">FRONT</span>
                    </div>
                    <div class="p-2.5 text-center">
                        <div class="text-[11px] font-black text-violet-900 dark:text-violet-200">Front Master Design</div>
                        <div class="text-[10px] text-violet-600 dark:text-violet-300" x-text="hasFrontDesign() ? 'Included in Print ZIP' : 'Plain Front'"></div>
                    </div>
                </div>

                <!-- Per-person Back Mockups -->
                <template x-for="(row, idx) in rows" :key="'card-' + idx">
                    <div class="bg-white dark:bg-slate-900 rounded-2xl border overflow-hidden shadow-xs"
                         :class="validation.badRowIdx.has(idx) ? 'border-rose-400' : (validation.dupRowIdx.has(idx) ? 'border-amber-400' : 'border-slate-200 dark:border-slate-800')">
                        <div class="aspect-[4/5] bg-slate-100 dark:bg-slate-950 relative">
                            <canvas :id="'grid-prev-' + idx" width="280" height="350" class="w-full h-full object-contain"></canvas>
                            <span class="absolute top-2 left-2 px-2 py-0.5 rounded-md bg-slate-900/80 text-white font-mono text-[10px] font-bold" x-text="'#' + row.sl"></span>
                            <span class="absolute top-2 right-2 px-2 py-0.5 rounded-md bg-violet-600 text-white font-mono text-[10px] font-bold" x-text="row.size || '?'"></span>
                        </div>
                        <div class="p-2.5 text-center space-y-0.5">
                            <div class="text-[11px] font-bold truncate" x-text="row.name || '(Empty)'"></div>
                            <div class="text-[10px] font-mono text-slate-500" x-text="'No: ' + (row.number || '—') + (validation.dupRowIdx.has(idx) ? ' • Dup!' : '')"></div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- ================================================================ -->
        <!-- STEP 4: CONFIRM GROUP ORDER                                      -->
        <!-- ================================================================ -->
        <div x-show="step === 'checkout'" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-7 bg-white dark:bg-slate-900 p-6 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-4 text-xs">
                <h2 class="text-base font-black text-slate-900 dark:text-white border-b border-slate-100 dark:border-slate-800 pb-3">Delivery &amp; Contact Details</h2>
                @guest
                    <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 flex items-center justify-between gap-3">
                        <span class="font-semibold text-amber-800">Please sign in to confirm your bulk group order.</span>
                        <a href="{{ route('login') }}" class="px-4 py-2 rounded-xl bg-violet-600 text-white font-bold shrink-0">Sign In</a>
                    </div>
                @endguest
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div><label class="block font-bold mb-1">Full Name <span class="text-rose-500">*</span></label><input type="text" x-model="orderForm.full_name" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700"></div>
                    <div>
                        <label class="block font-bold mb-1">Phone (BD) <span class="text-rose-500">*</span></label>
                        <input type="tel" x-model="orderForm.phone" maxlength="14" placeholder="01XXXXXXXXX or +8801XXXXXXXXX" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 font-mono">
                        <p x-show="phoneError()" class="mt-1 text-[10px] font-bold text-rose-600" x-text="phoneError()"></p>
                    </div>
                    <div><label class="block font-bold mb-1">University / Club</label><input type="text" x-model="orderForm.university" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700"></div>
                    <div><label class="block font-bold mb-1">City <span class="text-rose-500">*</span></label><input type="text" x-model="orderForm.city" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700"></div>
                    <div class="sm:col-span-2"><label class="block font-bold mb-1">Hall / Hostel / Address <span class="text-rose-500">*</span></label><input type="text" x-model="orderForm.hall_or_hostel" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700"></div>
                    <div>
                        <label class="block font-bold mb-1">Delivery Zone</label>
                        <select x-model="orderForm.delivery_zone" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 font-semibold">
                            <option value="campus">Campus Delivery</option>
                            <option value="inside_dhaka">Inside Dhaka</option>
                            <option value="outside_dhaka">Outside Dhaka</option>
                        </select>
                    </div>
                    <div><label class="block font-bold mb-1">Notes</label><input type="text" x-model="orderForm.notes" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700"></div>
                </div>
            </div>

            <div class="lg:col-span-5 bg-white dark:bg-slate-900 p-6 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-4 text-xs">
                <h2 class="text-base font-black text-slate-900 dark:text-white border-b border-slate-100 dark:border-slate-800 pb-3">Group Order Summary</h2>
                <div class="space-y-2">
                    <div class="flex justify-between"><span class="text-slate-500">Product</span><strong x-text="activeProduct?.name"></strong></div>
                    <div class="flex justify-between"><span class="text-slate-500">Print Sides</span><strong x-text="printLocations === 2 ? 'Front + Back' : 'Back Only'"></strong></div>
                    <div class="flex justify-between"><span class="text-slate-500">Total Pieces</span><strong x-text="validation.totalQty + ' pcs (Min ' + minOrderQty + ')'"></strong></div>
                    <div class="flex justify-between"><span class="text-slate-500">Unit Rate</span><strong class="font-mono" x-text="'৳' + computedPricing.unitPrice.toFixed(2)"></strong></div>
                    <div class="flex justify-between"><span class="text-slate-500">Bulk Discount</span><strong class="text-emerald-600" x-text="computedPricing.discountPct + '%'"></strong></div>
                    <div class="flex justify-between"><span class="text-slate-500">Delivery</span><strong class="font-mono" x-text="computedPricing.deliveryFee === 0 ? 'FREE' : '৳' + computedPricing.deliveryFee.toFixed(2)"></strong></div>
                    <div class="flex justify-between pt-3 border-t border-slate-200 dark:border-slate-800 text-base font-black">
                        <span>Estimated Total</span>
                        <span class="text-violet-700 dark:text-violet-300 font-mono" x-text="'৳' + computedPricing.total.toFixed(2)"></span>
                    </div>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    <template x-for="sz in validSizes" :key="'sum-'+sz">
                        <span x-show="validation.sizeCounts[sz] > 0" class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 font-bold text-[11px]" x-text="sz + ' × ' + validation.sizeCounts[sz]"></span>
                    </template>
                </div>
                <button type="button" @click="submitBulkOrder()" :disabled="submitting || validation.errors.length > 0"
                        class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 disabled:opacity-60 text-white font-black text-sm shadow-lg cursor-pointer">
                    <span x-show="!submitting">✅ Confirm Group Order (Cash on Delivery)</span>
                    <span x-show="submitting">Saving Order &amp; Roster...</span>
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function bulkStudioApp() {
    const BP = window.BulkPersonalization;
    const products = @json($productsPayload);
    const pricingRules = @json($pricingRules);
    const validSizes = @json($validSizes);

    let fabricCanvas = null;
    const mockupCache = {};

    return {
        step: 'design',
        activeTool: 'product',
        activeSide: 'back',
        viewMode: 'back',
        stageZoom: 1.0,
        tabs: [
            { id: 'design', num: 1, label: '2D Studio (Front/Back)' },
            { id: 'roster', num: 2, label: 'Excel & Roster' },
            { id: 'preview', num: 3, label: 'Grid Previews' },
            { id: 'checkout', num: 4, label: 'Confirm Order' },
        ],
        toolTabs: [
            { id: 'product', icon: '👕', label: 'Product' },
            { id: 'themes', icon: '✨', label: 'Themes' },
            { id: 'upload', icon: '🎨', label: 'Art' },
            { id: 'text', icon: 'T', label: 'Text' },
            { id: 'shapes', icon: '⬟', label: 'Shapes' },
            { id: 'patterns', icon: '▦', label: 'Pattern' },
            { id: 'layers', icon: '📑', label: 'Layers' },
        ],
        readyThemesList: Object.values(window.READY_THEMES || {}),
        fabricScale: 0.52,
        shapeList: [
            { kind: 'rect', icon: '▭', label: 'Rect' },
            { kind: 'circle', icon: '●', label: 'Circle' },
            { kind: 'triangle', icon: '▲', label: 'Triangle' },
            { kind: 'star', icon: '★', label: 'Star' },
            { kind: 'diamond', icon: '◆', label: 'Diamond' },
            { kind: 'hexagon', icon: '⬡', label: 'Hexagon' },
            { kind: 'shield', icon: '🛡', label: 'Shield' },
            { kind: 'heart', icon: '♥', label: 'Heart' },
            { kind: 'line', icon: '—', label: 'Line' },
        ],
        builtinGraphics: BP.BUILTIN_VECTOR_GRAPHICS,
        patternPresets: BP.PATTERN_PRESETS,
        products,
        validSizes,
        fonts: BP.AVAILABLE_FONTS,
        pricingRules,
        minOrderQty: pricingRules.min_order_quantity || 20,

        selectedProductId: products[0]?.id || 4,
        selectedFabricId: null,
        designTitle: 'NUB CSE Batch 64 Roster',
        color: '#0F172A',
        editTarget: 'name',
        newStaticText: '',
        shapeFill: '#06B6D4',
        shapeStroke: '#FFFFFF',
        frontPattern: 'none',
        frontPatternOpacity: 0.55,
        backPattern: 'none',
        backPatternOpacity: 0.55,
        previewRowIdx: 2,
        submitting: false,
        selectedObjProps: null,

        nameCfg: {
            enabled: true, x: 180, y: 112, fontSize: 38, fontFamily: 'Noto Sans Bengali',
            color: '#FFFFFF', outlineColor: '#000000', outlineWidth: 2, maxWidth: 300, arch: 28, uppercase: true,
        },
        numberCfg: {
            enabled: true, x: 180, y: 282, fontSize: 132, fontFamily: 'Oswald',
            color: '#FFFFFF', outlineColor: '#000000', outlineWidth: 3, maxWidth: 280,
        },

        frontStaticLayers: [],
        staticLayers: [], // back static layers (backwards compatible)
        history: [],
        historyIdx: -1,

        rows: BP.SAMPLE_ROWS_20.map(r => ({ ...r })),
        validation: BP.validateRoster(BP.SAMPLE_ROWS_20),

        orderForm: {
            full_name: @json($user ? trim(preg_replace('/\s*\([^)]*\)/', '', $user->name)) : ''),
            phone: @json($user?->phone ?? ''),
            university: @json($user?->university?->name ?? 'Northern University Bangladesh (NUB)'),
            hall_or_hostel: '',
            city: 'Dhaka',
            delivery_zone: 'campus',
            notes: '',
        },

        get activeProduct() {
            return this.products.find(p => p.id === this.selectedProductId) || this.products[0];
        },
        get selectedFabricAddon() {
            const m = (this.activeProduct?.materials || []).find(f => f.id === this.selectedFabricId);
            return m ? parseFloat(m.additional_cost || 0) : 0;
        },
        hasFrontDesign() {
            return this.frontStaticLayers.length > 0 || (this.frontPattern && this.frontPattern !== 'none');
        },
        get printLocations() {
            return this.hasFrontDesign() ? 2 : 1;
        },
        get computedPricing() {
            const p = this.activeProduct || { base_price: 300 };
            const qty = Math.max(1, this.rows.length);
            const r = this.pricingRules || {};
            const tiers = Array.isArray(r.bulk_tiers) ? [...r.bulk_tiers].sort((a, b) => b.min - a.min) : [];
            let discountPct = 0;
            for (const t of tiers) { if (t.min > 0 && qty >= t.min) { discountPct = parseFloat(t.discount || 0); break; } }
            const base = (parseFloat(p.base_price) + this.selectedFabricAddon) * (1 - discountPct / 100);
            const printFee = this.printLocations === 2 ? (parseFloat(r.front_print_fee ?? 80) + parseFloat(r.back_print_fee ?? 60)) : parseFloat(r.front_print_fee ?? 80);
            const handling = parseFloat(r.handling_fee ?? 25);
            const platformPct = parseFloat(r.platform_fee_percent ?? 5);
            const subtotal = (base + printFee + handling) * qty * (1 + platformPct / 100);
            const unitPrice = subtotal / qty;
            const deliveryFee = (r.free_shipping_enabled || subtotal >= parseFloat(r.free_shipping_threshold ?? 3000)) ? 0
                : (this.orderForm.delivery_zone === 'campus' ? parseFloat(r.shipping_campus_dhaka ?? 50)
                    : (this.orderForm.delivery_zone === 'outside_dhaka' ? parseFloat(r.shipping_outside_dhaka ?? 150) : parseFloat(r.shipping_inside_dhaka ?? 75)));
            return { unitPrice, discountPct, subtotal, deliveryFee, total: subtotal + deliveryFee };
        },

        activeToolLabel() {
            return this.toolTabs.find(t => t.id === this.activeTool)?.label || 'Tools';
        },
        currentSideLayers() {
            return this.activeSide === 'front' ? this.frontStaticLayers : this.staticLayers;
        },
        printOverlayStyle() {
            const isHoodie = this.activeProduct?.type === 'hoodie';
            return {
                left: '28.5%',
                top: isHoodie ? (this.activeSide === 'front' ? '24%' : '30%') : (this.activeSide === 'front' ? '24%' : '22%'),
                width: '43%',
                height: '45.86%',
            };
        },

        updateFabricScale() {
            const box = this.$refs.stageBox;
            if (!box) return;
            const w = box.clientWidth || 440;
            this.fabricScale = Math.max(0.25, (w * 0.43) / 360);
        },

        applyReadyTheme(th) {
            if (!th) return;
            if (th.color) this.color = th.color;
            if (th.name) this.designTitle = th.name + ' Bulk Roster';
            if (th.textColor) this.nameCfg.color = th.textColor;
            if (th.graphicSvg) {
                this.insertDataUrlImage(th.graphicSvg, th.name || 'Theme Crest');
            }
            this.renderStage();
            if (this.viewMode === 'both') this.renderBothPreview();
            window.showToast?.('success', `Applied theme "${th.name}"!`);
        },

        async init() {
            await BP.ensureBulkFontsLoaded();
            this.validation = BP.validateRoster(this.rows);

            this.$nextTick(() => {
                this.updateFabricScale();
                window.addEventListener('resize', () => this.updateFabricScale());
                if (typeof ResizeObserver !== 'undefined' && this.$refs.stageBox) {
                    new ResizeObserver(() => this.updateFabricScale()).observe(this.$refs.stageBox);
                }

                fabricCanvas = new window.fabric.Canvas('bulk-fabric-canvas', {
                    width: 360, height: 480, preserveObjectStacking: true, backgroundColor: 'transparent',
                });
                const sync = () => {
                    this.captureFabricToActiveSide();
                    this.updateSelectedInspector();
                    this.pushHistory();
                    this.renderStage();
                };
                fabricCanvas.on('object:modified', sync);
                fabricCanvas.on('object:added', () => this.captureFabricToActiveSide());
                fabricCanvas.on('object:removed', () => this.captureFabricToActiveSide());
                fabricCanvas.on('object:moving', () => this.captureFabricToActiveSide());
                fabricCanvas.on('object:scaling', () => this.captureFabricToActiveSide());
                fabricCanvas.on('object:rotating', () => this.captureFabricToActiveSide());
                fabricCanvas.on('selection:created', () => this.updateSelectedInspector());
                fabricCanvas.on('selection:updated', () => this.updateSelectedInspector());
                fabricCanvas.on('selection:cleared', () => { this.selectedObjProps = null; });
                this.pushHistory();
                this.renderStage();
            });
        },

        pushHistory() {
            const snap = JSON.stringify({
                frontStaticLayers: this.frontStaticLayers,
                staticLayers: this.staticLayers,
                frontPattern: this.frontPattern,
                backPattern: this.backPattern,
            });
            if (this.history[this.historyIdx] === snap) return;
            this.history = this.history.slice(0, this.historyIdx + 1);
            this.history.push(snap);
            if (this.history.length > 30) this.history.shift();
            this.historyIdx = this.history.length - 1;
        },
        undo() {
            if (this.historyIdx <= 0) return;
            this.historyIdx--;
            this.restoreSnapshot(this.history[this.historyIdx]);
        },
        redo() {
            if (this.historyIdx >= this.history.length - 1) return;
            this.historyIdx++;
            this.restoreSnapshot(this.history[this.historyIdx]);
        },
        async restoreSnapshot(snapStr) {
            const s = JSON.parse(snapStr);
            this.frontStaticLayers = s.frontStaticLayers || [];
            this.staticLayers = s.staticLayers || [];
            this.frontPattern = s.frontPattern || 'none';
            this.backPattern = s.backPattern || 'none';
            await this.loadActiveSideIntoFabric();
            this.renderStage();
        },

        async switchSide(side) {
            if (this.activeSide !== side) {
                this.captureFabricToActiveSide();
                this.activeSide = side;
                await this.loadActiveSideIntoFabric();
            }
            this.viewMode = side;
            this.$nextTick(() => this.renderStage());
        },

        switchStep(next) {
            this.captureFabricToActiveSide();
            this.step = next;
            if (next === 'design') this.$nextTick(() => this.viewMode === 'both' ? this.renderBothPreview() : this.renderStage());
            if (next === 'preview') this.$nextTick(() => this.renderAllGridPreviews());
        },

        selectProduct(id) {
            this.selectedProductId = id;
            this.selectedFabricId = null;
            this.renderStage();
            if (this.viewMode === 'both') this.renderBothPreview();
        },
        setColor(hex) {
            this.color = hex;
            this.renderStage();
            if (this.viewMode === 'both') this.renderBothPreview();
        },
        setActivePattern(id) {
            if (this.activeSide === 'front') this.frontPattern = id;
            else this.backPattern = id;
            this.pushHistory();
            this.renderStage();
            if (this.viewMode === 'both') this.renderBothPreview();
        },
        setActivePatternOpacity(val) {
            if (this.activeSide === 'front') this.frontPatternOpacity = val;
            else this.backPatternOpacity = val;
            this.renderStage();
        },

        captureFabricToActiveSide() {
            if (!fabricCanvas) return;
            const list = fabricCanvas.getObjects().map((obj, idx) => {
                const base = {
                    id: obj.cdId || ('layer_' + idx + '_' + Date.now()),
                    label: obj.cdLabel || null,
                    left: obj.left, top: obj.top,
                    scaleX: obj.scaleX || 1, scaleY: obj.scaleY || 1,
                    angle: obj.angle || 0, opacity: obj.opacity ?? 1,
                    flipX: !!obj.flipX, flipY: !!obj.flipY,
                };
                if (obj.cdLayerType === 'shape') {
                    return { ...base, type: 'shape', shapeKind: obj.cdShapeKind, width: obj.cdBaseW || obj.width || 100, height: obj.cdBaseH || obj.height || 100, fill: obj.fill || 'transparent', stroke: obj.stroke || '#FFFFFF', strokeWidth: obj.strokeWidth || 0 };
                }
                if (obj.type === 'image') {
                    return { ...base, type: 'image', src: obj.cdSrc || obj._element?.src, width: obj.width, height: obj.height };
                }
                return { ...base, type: 'text', text: obj.text || '', fontSize: obj.fontSize || 24, fontFamily: obj.fontFamily || 'Oswald', fill: obj.fill || '#FFFFFF', stroke: obj.stroke || '#000000', strokeWidth: obj.strokeWidth || 0, maxWidth: 300 };
            });
            if (this.activeSide === 'front') this.frontStaticLayers = list;
            else this.staticLayers = list;
        },

        async loadActiveSideIntoFabric() {
            if (!fabricCanvas) return;
            fabricCanvas.clear();
            const list = this.currentSideLayers();
            for (const l of list) {
                if (l.type === 'image' && l.src) {
                    await new Promise((res) => {
                        window.fabric.Image.fromURL(l.src, (img) => {
                            img.set({ left: l.left, top: l.top, originX: 'center', originY: 'center', scaleX: l.scaleX || 1, scaleY: l.scaleY || 1, angle: l.angle || 0, opacity: l.opacity ?? 1, flipX: !!l.flipX, flipY: !!l.flipY });
                            img.cdId = l.id; img.cdLabel = l.label; img.cdSrc = l.src;
                            fabricCanvas.add(img); res();
                        });
                    });
                } else if (l.type === 'shape') {
                    const obj = this.makeFabricShape(l.shapeKind, l);
                    if (obj) fabricCanvas.add(obj);
                } else if (l.type === 'text') {
                    const t = new window.fabric.Text(l.text || '', { left: l.left, top: l.top, originX: 'center', originY: 'center', fontFamily: l.fontFamily || 'Oswald', fontSize: l.fontSize || 24, fontWeight: '700', fill: l.fill || '#FFFFFF', stroke: l.stroke || '#000000', strokeWidth: l.strokeWidth || 0, angle: l.angle || 0, opacity: l.opacity ?? 1, flipX: !!l.flipX, flipY: !!l.flipY });
                    t.cdId = l.id; t.cdLabel = l.label || l.text;
                    fabricCanvas.add(t);
                }
            }
            fabricCanvas.renderAll();
            this.selectedObjProps = null;
        },

        makeFabricShape(kind, opts = {}) {
            const common = {
                left: opts.left ?? 180, top: opts.top ?? 220, originX: 'center', originY: 'center',
                fill: opts.fill ?? this.shapeFill, stroke: opts.stroke ?? this.shapeStroke,
                strokeWidth: opts.strokeWidth ?? 3, scaleX: opts.scaleX ?? 1, scaleY: opts.scaleY ?? 1,
                angle: opts.angle ?? 0, opacity: opts.opacity ?? 1, flipX: !!opts.flipX, flipY: !!opts.flipY,
            };
            const w = opts.width ?? 110, h = opts.height ?? 110;
            let obj = null;
            if (kind === 'circle') obj = new window.fabric.Ellipse({ ...common, rx: w / 2, ry: h / 2 });
            else if (kind === 'triangle') obj = new window.fabric.Triangle({ ...common, width: w, height: h });
            else if (kind === 'line') obj = new window.fabric.Rect({ ...common, width: 180, height: 6, strokeWidth: 0 });
            else if (kind === 'diamond') obj = new window.fabric.Polygon([{ x: 0, y: -55 }, { x: 55, y: 0 }, { x: 0, y: 55 }, { x: -55, y: 0 }], common);
            else if (kind === 'hexagon') obj = new window.fabric.Polygon(Array.from({ length: 6 }, (_, i) => ({ x: Math.cos((Math.PI / 3) * i - Math.PI / 2) * 55, y: Math.sin((Math.PI / 3) * i - Math.PI / 2) * 55 })), common);
            else if (kind === 'star') obj = new window.fabric.Polygon(Array.from({ length: 10 }, (_, i) => { const r = i % 2 === 0 ? 55 : 24; const a = (Math.PI / 5) * i - Math.PI / 2; return { x: Math.cos(a) * r, y: Math.sin(a) * r }; }), common);
            else if (kind === 'shield') obj = new window.fabric.Polygon([{ x: 0, y: -58 }, { x: 52, y: -32 }, { x: 44, y: 24 }, { x: 0, y: 58 }, { x: -44, y: 24 }, { x: -52, y: -32 }], common);
            else if (kind === 'heart') obj = new window.fabric.Path('M 0 38 C -58 4 -62 -44 0 -14 C 62 -44 58 4 0 38 Z', common);
            else obj = new window.fabric.Rect({ ...common, width: w, height: h, rx: 8, ry: 8 });
            if (obj) {
                obj.cdId = opts.id || ('shp_' + Date.now());
                obj.cdLabel = kind.charAt(0).toUpperCase() + kind.slice(1);
                obj.cdLayerType = 'shape';
                obj.cdShapeKind = kind;
                obj.cdBaseW = kind === 'line' ? 180 : w;
                obj.cdBaseH = kind === 'line' ? 6 : h;
            }
            return obj;
        },

        addShape(kind) {
            if (!fabricCanvas) return;
            const obj = this.makeFabricShape(kind);
            if (!obj) return;
            fabricCanvas.add(obj);
            fabricCanvas.setActiveObject(obj);
            fabricCanvas.renderAll();
            this.captureFabricToActiveSide();
            this.updateSelectedInspector();
            this.pushHistory();
            this.renderStage();
        },

        uploadArtwork(event) {
            const file = event.target.files?.[0];
            if (!file || !fabricCanvas) return;
            const reader = new FileReader();
            reader.onload = (e) => {
                this.insertDataUrlImage(e.target.result, file.name.slice(0, 22));
            };
            reader.readAsDataURL(file);
            event.target.value = '';
        },

        insertGraphic(g) {
            this.insertDataUrlImage(g.dataUrl, g.label);
        },

        insertDataUrlImage(dataUrl, label) {
            if (!fabricCanvas) return;
            window.fabric.Image.fromURL(dataUrl, (img) => {
                const scale = Math.min(180 / img.width, 180 / img.height, 1);
                img.set({ left: 180, top: this.activeSide === 'front' ? 190 : 205, originX: 'center', originY: 'center', scaleX: scale, scaleY: scale });
                img.cdId = 'img_' + Date.now();
                img.cdLabel = label || 'Artwork';
                img.cdSrc = dataUrl;
                fabricCanvas.add(img);
                fabricCanvas.setActiveObject(img);
                fabricCanvas.renderAll();
                this.captureFabricToActiveSide();
                this.updateSelectedInspector();
                this.pushHistory();
                this.renderStage();
            });
        },

        addStaticText() {
            const val = (this.newStaticText || '').trim();
            if (!val || !fabricCanvas) { window.showToast?.('warning', 'Type some text first.'); return; }
            const t = new window.fabric.Text(val, {
                left: 180, top: this.activeSide === 'front' ? 300 : 410, originX: 'center', originY: 'center',
                fontFamily: BP.hasBanglaScript(val) ? 'Noto Sans Bengali' : 'Oswald',
                fontSize: 26, fontWeight: '700', fill: '#FFFFFF', stroke: '#000000', strokeWidth: 0,
            });
            t.cdId = 'txt_' + Date.now();
            t.cdLabel = val;
            fabricCanvas.add(t);
            fabricCanvas.setActiveObject(t);
            fabricCanvas.renderAll();
            this.newStaticText = '';
            this.captureFabricToActiveSide();
            this.updateSelectedInspector();
            this.pushHistory();
            this.renderStage();
        },

        updateSelectedInspector() {
            const obj = fabricCanvas?.getActiveObject();
            if (!obj) { this.selectedObjProps = null; return; }
            this.selectedObjProps = {
                type: obj.type, opacity: obj.opacity ?? 1, angle: obj.angle || 0,
                fill: typeof obj.fill === 'string' ? obj.fill : '#FFFFFF',
                stroke: typeof obj.stroke === 'string' ? obj.stroke : '#000000',
            };
        },
        updateSelectedProp(prop, val) {
            const obj = fabricCanvas?.getActiveObject();
            if (!obj) return;
            obj.set(prop, val);
            fabricCanvas.renderAll();
            this.captureFabricToActiveSide();
            this.updateSelectedInspector();
            this.renderStage();
        },
        duplicateSelected() {
            const obj = fabricCanvas?.getActiveObject();
            if (!obj) return;
            obj.clone((cloned) => {
                cloned.set({ left: obj.left + 18, top: obj.top + 18 });
                cloned.cdId = 'dup_' + Date.now();
                cloned.cdLabel = obj.cdLabel;
                cloned.cdSrc = obj.cdSrc;
                cloned.cdLayerType = obj.cdLayerType;
                cloned.cdShapeKind = obj.cdShapeKind;
                cloned.cdBaseW = obj.cdBaseW;
                cloned.cdBaseH = obj.cdBaseH;
                fabricCanvas.add(cloned);
                fabricCanvas.setActiveObject(cloned);
                fabricCanvas.renderAll();
                this.captureFabricToActiveSide();
                this.pushHistory();
            });
        },
        flipSelected(axis) {
            const obj = fabricCanvas?.getActiveObject();
            if (!obj) return;
            obj.set(axis === 'x' ? 'flipX' : 'flipY', !obj[axis === 'x' ? 'flipX' : 'flipY']);
            fabricCanvas.renderAll();
            this.captureFabricToActiveSide();
            this.pushHistory();
        },
        deleteSelected() {
            const obj = fabricCanvas?.getActiveObject();
            if (!obj) return;
            fabricCanvas.remove(obj);
            fabricCanvas.renderAll();
            this.selectedObjProps = null;
            this.captureFabricToActiveSide();
            this.pushHistory();
            this.renderStage();
        },
        selectLayerById(id) {
            const obj = fabricCanvas?.getObjects().find(o => o.cdId === id);
            if (obj) { fabricCanvas.setActiveObject(obj); fabricCanvas.renderAll(); this.updateSelectedInspector(); }
        },
        moveLayer(id, dir) {
            const obj = fabricCanvas?.getObjects().find(o => o.cdId === id);
            if (!obj) return;
            if (dir === 'up') fabricCanvas.bringForward(obj); else fabricCanvas.sendBackwards(obj);
            fabricCanvas.renderAll();
            this.captureFabricToActiveSide();
            this.pushHistory();
        },
        removeLayerById(id) {
            const obj = fabricCanvas?.getObjects().find(o => o.cdId === id);
            if (obj) fabricCanvas.remove(obj);
            fabricCanvas.renderAll();
            this.selectedObjProps = null;
            this.captureFabricToActiveSide();
            this.pushHistory();
            this.renderStage();
        },
        centerSelectedOrPlaceholders() {
            const obj = fabricCanvas?.getActiveObject();
            if (obj) { obj.set({ left: 180 }); obj.setCoords(); fabricCanvas.renderAll(); this.captureFabricToActiveSide(); }
            this.nameCfg.x = 180; this.numberCfg.x = 180;
            this.renderStage();
        },

        async loadMockup(url) {
            if (mockupCache[url]) return mockupCache[url];
            return new Promise((res) => { const img = new Image(); img.onload = () => { mockupCache[url] = img; res(img); }; img.onerror = () => res(null); img.src = url; });
        },

        buildDesignPayload() {
            return {
                productType: this.activeProduct?.type || 'tshirt',
                printWidthIn: 12, printHeightIn: 16, canvasWidth: 360, canvasHeight: 480,
                frontPattern: this.frontPattern, frontPatternOpacity: this.frontPatternOpacity,
                backPattern: this.backPattern, backPatternOpacity: this.backPatternOpacity,
                nameCfg: { ...this.nameCfg }, numberCfg: { ...this.numberCfg },
                frontStaticLayers: this.frontStaticLayers.map(l => ({ ...l })),
                staticLayers: this.staticLayers.map(l => ({ ...l })),
            };
        },

        async renderStage() {
            const canvas = this.$refs.stageCanvas;
            if (!canvas || !this.activeProduct) return;
            const url = this.activeSide === 'front' ? this.activeProduct.front_mockup : this.activeProduct.back_mockup;
            const mockup = await this.loadMockup(url);
            const row = this.rows[this.previewRowIdx] || this.rows[0] || { sl: '1', name: 'SAMPLE', number: '07', size: 'L' };
            const design = this.buildDesignPayload();
            // Static layers render live inside Fabric overlay on single-side interactive stage; draw pattern + dynamic placeholders underneath
            const stageOnly = { ...design, frontStaticLayers: [], staticLayers: [] };
            await BP.renderMockupPreview(canvas, mockup, this.color, stageOnly, row, {}, {
                side: this.activeSide, includeDynamic: this.activeSide === 'back',
            });
        },

        async renderBothPreview() {
            if (!this.activeProduct) return;
            this.captureFabricToActiveSide();
            const fImg = await this.loadMockup(this.activeProduct.front_mockup);
            const bImg = await this.loadMockup(this.activeProduct.back_mockup);
            const design = this.buildDesignPayload();
            const artCache = await BP.preloadArtworkCache(design);
            const row = this.rows[this.previewRowIdx] || this.rows[0];
            if (this.$refs.bothFrontCanvas) await BP.renderMockupPreview(this.$refs.bothFrontCanvas, fImg, this.color, design, row, artCache, { side: 'front', includeDynamic: false });
            if (this.$refs.bothBackCanvas) await BP.renderMockupPreview(this.$refs.bothBackCanvas, bImg, this.color, design, row, artCache, { side: 'back', includeDynamic: true });
        },

        async renderAllGridPreviews() {
            await BP.ensureBulkFontsLoaded();
            if (!this.activeProduct) return;
            const fImg = await this.loadMockup(this.activeProduct.front_mockup);
            const bImg = await this.loadMockup(this.activeProduct.back_mockup);
            const design = this.buildDesignPayload();
            const artCache = await BP.preloadArtworkCache(design);
            const fEl = document.getElementById('grid-front-master');
            if (fEl) await BP.renderMockupPreview(fEl, fImg, this.color, design, this.rows[0] || {}, artCache, { side: 'front', includeDynamic: false });
            for (let i = 0; i < this.rows.length; i++) {
                const el = document.getElementById('grid-prev-' + i);
                if (el) await BP.renderMockupPreview(el, bImg, this.color, design, this.rows[i], artCache, { side: 'back', includeDynamic: true });
            }
        },

        async exportDualJpg() {
            this.captureFabricToActiveSide();
            const fImg = await this.loadMockup(this.activeProduct.front_mockup);
            const bImg = await this.loadMockup(this.activeProduct.back_mockup);
            await BP.exportLightDualMockupJpg(fImg, bImg, this.color, this.buildDesignPayload(), this.rows[this.previewRowIdx] || this.rows[0], this.designTitle);
            window.showToast?.('success', 'Downloaded Light-theme Front & Back JPG!');
        },

        async downloadSamplePng() {
            this.captureFabricToActiveSide();
            const side = this.activeSide;
            const row = this.rows[this.previewRowIdx] || this.rows[0];
            window.showToast?.('info', `Rendering 300 DPI transparent ${side.toUpperCase()} PNG...`);
            const blob = await BP.renderPrintAreaPngBlob(this.buildDesignPayload(), row, 12, 16, 300, null, side);
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = side === 'front' ? '00_FRONT_MASTER_300DPI.png' : BP.makePrintFilename(row, this.previewRowIdx);
            document.body.appendChild(a); a.click(); document.body.removeChild(a);
            setTimeout(() => URL.revokeObjectURL(url), 4000);
            window.showToast?.('success', 'Downloaded ' + a.download);
        },

        onRosterChanged() {
            this.validation = BP.validateRoster(this.rows);
            if (this.previewRowIdx >= this.rows.length) this.previewRowIdx = Math.max(0, this.rows.length - 1);
            this.renderStage();
        },
        addRow() { this.rows.push({ sl: String(this.rows.length + 1), name: '', number: '', size: 'L' }); this.onRosterChanged(); },
        deleteRow(idx) { this.rows.splice(idx, 1); this.onRosterChanged(); },
        load20SampleRows() { this.rows = BP.SAMPLE_ROWS_20.map(r => ({ ...r })); this.previewRowIdx = 2; this.onRosterChanged(); window.showToast?.('success', 'Loaded 20 sample rows!'); },
        downloadTemplate() { BP.downloadExcelTemplate(null); },
        async handleExcelUpload(event) {
            const file = event.target.files?.[0]; if (!file) return;
            try {
                const parsed = await BP.parseRosterFile(file);
                if (!parsed.length) { window.showToast?.('warning', 'No valid rows found.'); return; }
                this.rows = parsed; this.previewRowIdx = 0; this.onRosterChanged();
                window.showToast?.('success', `Imported ${parsed.length} rows!`);
            } catch (e) { window.showToast?.('error', 'Failed to read Excel/CSV.'); } finally { event.target.value = ''; }
        },
        phoneError() {
            const p = (this.orderForm.phone || '').trim().replace(/[\s\-]+/g, '');
            if (!p) return '';
            if (p.startsWith('+8801')) return /^\+8801[3-9]\d{8}$/.test(p) ? '' : 'Must be 14 chars starting with +8801.';
            if (p.startsWith('01')) return /^01[3-9]\d{8}$/.test(p) ? '' : 'Must be 11 digits starting with 01.';
            return 'Enter valid BD number (01... or +8801...).';
        },
        async submitBulkOrder() {
            this.captureFabricToActiveSide();
            this.validation = BP.validateRoster(this.rows);
            if (this.validation.errors.length > 0) { this.step = 'roster'; window.showToast?.('error', 'Fix roster errors first.'); return; }
            if (this.rows.length < this.minOrderQty) { window.showToast?.('error', `Minimum order quantity is ${this.minOrderQty} pcs.`); return; }
            if (!this.orderForm.full_name || !this.orderForm.phone || !this.orderForm.hall_or_hostel || !this.orderForm.city || this.phoneError()) { window.showToast?.('error', this.phoneError() || 'Complete all required delivery fields.'); return; }

            this.submitting = true;
            try {
                const design = this.buildDesignPayload();
                const artCache = await BP.preloadArtworkCache(design);
                const fImg = await this.loadMockup(this.activeProduct.front_mockup);
                const bImg = await this.loadMockup(this.activeProduct.back_mockup);
                const cf = document.createElement('canvas'); cf.width = 400; cf.height = 500;
                const cb = document.createElement('canvas'); cb.width = 400; cb.height = 500;
                await BP.renderMockupPreview(cf, fImg, this.color, design, this.rows[0], artCache, { side: 'front', includeDynamic: false });
                await BP.renderMockupPreview(cb, bImg, this.color, design, this.rows[this.previewRowIdx] || this.rows[0], artCache, { side: 'back', includeDynamic: true });

                // Also export clean TRANSPARENT print-area overlays (NO shirt mockup inside!) for .AI sheets
                const frontArtPng = this.hasFrontDesign()
                    ? await BP.renderPrintAreaDataUrl(design, this.rows[0], 600, 800, 'front', artCache)
                    : null;
                const backArtPng = await BP.renderPrintAreaDataUrl(design, this.rows[this.previewRowIdx] || this.rows[0], 600, 800, 'back', artCache);

                const res = await fetch("{{ route('bulk-customize.order') }}", {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                    body: JSON.stringify({
                        product_id: this.selectedProductId, fabric_id: this.selectedFabricId,
                        print_locations: this.printLocations, title: this.designTitle || 'Bulk Name & Number Drop',
                        color: this.color, print_width_in: 12, print_height_in: 16,
                        design_json: JSON.stringify(design),
                        front_preview: cf.toDataURL('image/png'),
                        artwork_preview: cb.toDataURL('image/png'),
                        front_art_png: frontArtPng,
                        back_art_png: backArtPng,
                        rows: this.rows, ...this.orderForm,
                    }),
                });
                const data = await res.json();
                this.submitting = false;
                if (data.success) { window.showToast?.('success', data.message); if (data.redirect) window.location.href = data.redirect; }
                else if (data.redirect) window.location.href = data.redirect;
                else window.showToast?.('error', data.message || 'Order failed.');
            } catch (e) { this.submitting = false; window.showToast?.('error', 'Network error.'); }
        },
    };
}
</script>
@endpush
@endsection
