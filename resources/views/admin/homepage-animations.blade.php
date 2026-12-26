@extends('layouts.admin')

@section('title', 'Homepage 3D Animations — Admin Command Center')
@section('page-title', 'Homepage Animations')

@section('content')
<div class="space-y-6" x-data="adminAnimationsPanel({
    enabled: {{ $config['enabled'] ? 'true' : 'false' }},
    selectedType: '{{ $config['type'] }}',
    intensity: '{{ $config['intensity'] }}',
    speed: '{{ $config['speed'] }}'
})">

    <form action="{{ route('admin.animations.update') }}" method="POST" class="space-y-6">
        @csrf
        <input type="hidden" name="home_animation_enabled" :value="enabled ? '1' : '0'">
        <input type="hidden" name="home_animation_type" :value="enabled ? selectedType : 'none'">
        <input type="hidden" name="home_animation_intensity" :value="intensity">
        <input type="hidden" name="home_animation_speed" :value="speed">

        <!-- Header & Master Toggle Card -->
        <div class="bg-white dark:bg-[#0D1320] rounded-3xl border border-slate-200 dark:border-slate-800/80 p-6 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-5">
            <div class="space-y-1.5">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider"
                     :class="enabled ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/30' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400 border border-slate-200 dark:border-slate-700'">
                    <span class="w-2 h-2 rounded-full" :class="enabled ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400'"></span>
                    <span x-text="enabled ? ('LIVE ON HOMEPAGE: ' + selectedType.replace(/_/g, ' ').toUpperCase()) : 'ANIMATION DISABLED (OFF)'"></span>
                </div>
                <h1 class="text-2xl font-black font-display text-slate-900 dark:text-white">Homepage 3D Atmospheric Animations</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 max-w-xl">
                    Choose from <strong>11 live full-page particle animations</strong> (Snow, Cyber Rain, Sakura, Aurora Orbs, Shooting Stars, Fireflies &amp; more) or turn animations <strong>completely OFF</strong>.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <!-- Master On/Off Switch -->
                <button type="button"
                        @click="toggleMaster()"
                        :class="enabled ? 'bg-emerald-500/15 border-emerald-400/50 text-emerald-700 dark:text-emerald-300' : 'bg-slate-100 dark:bg-slate-800 border-slate-300 dark:border-slate-700 text-slate-600 dark:text-slate-300'"
                        class="inline-flex items-center gap-2.5 px-4 py-2.5 rounded-2xl border font-bold text-xs transition cursor-pointer">
                    <span class="relative inline-flex h-5 w-9 items-center rounded-full transition"
                          :class="enabled ? 'bg-emerald-500' : 'bg-slate-400 dark:bg-slate-600'">
                        <span class="inline-block h-3.5 w-3.5 transform rounded-full bg-white transition"
                              :class="enabled ? 'translate-x-4' : 'translate-x-1'"></span>
                    </span>
                    <span x-text="enabled ? 'Enabled (ON)' : 'Disabled (OFF)'"></span>
                </button>

                <button type="submit"
                        class="cd-on-dark px-5 py-2.5 rounded-2xl bg-gradient-to-r from-violet-600 to-cyan-600 hover:from-violet-500 hover:to-cyan-500 text-white font-black text-xs shadow-lg shadow-violet-600/25 transition cursor-pointer">
                    Save Homepage Setting
                </button>

                <a href="{{ route('home') }}" target="_blank"
                   class="px-4 py-2.5 rounded-2xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-bold text-xs transition">
                    Preview Home ↗
                </a>
            </div>
        </div>

        <!-- Density & Speed Tuning Bar -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="bg-white dark:bg-[#0D1320] rounded-2xl border border-slate-200 dark:border-slate-800/80 p-5 shadow-xs space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black uppercase tracking-wider text-slate-600 dark:text-slate-400">Particle Density</span>
                    <span class="text-[11px] font-bold text-violet-600 dark:text-violet-400 uppercase" x-text="intensity"></span>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <template x-for="opt in ['low', 'medium', 'high']" :key="opt">
                        <button type="button"
                                @click="intensity = opt"
                                :class="intensity === opt ? 'bg-violet-600 text-white shadow-sm' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700'"
                                class="py-2 rounded-xl text-xs font-bold capitalize transition cursor-pointer"
                                x-text="opt"></button>
                    </template>
                </div>
            </div>

            <div class="bg-white dark:bg-[#0D1320] rounded-2xl border border-slate-200 dark:border-slate-800/80 p-5 shadow-xs space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black uppercase tracking-wider text-slate-600 dark:text-slate-400">Animation Speed</span>
                    <span class="text-[11px] font-bold text-cyan-600 dark:text-cyan-400 uppercase" x-text="speed"></span>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <template x-for="opt in ['slow', 'normal', 'fast']" :key="opt">
                        <button type="button"
                                @click="speed = opt"
                                :class="speed === opt ? 'bg-cyan-600 text-white shadow-sm' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700'"
                                class="py-2 rounded-xl text-xs font-bold capitalize transition cursor-pointer"
                                x-text="opt"></button>
                    </template>
                </div>
            </div>
        </div>

        <!-- 12 Live Preview Cards (Off + 11 Atmospheric Designs) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">

            <!-- Card 0: OFF / Disabled -->
            <button type="button"
                    @click="selectAnim('none')"
                    :class="!enabled || selectedType === 'none' ? 'ring-2 ring-rose-500 border-rose-500 shadow-lg' : 'border-slate-200 dark:border-slate-800 hover:border-slate-400'"
                    class="text-left bg-white dark:bg-[#0D1320] rounded-2xl border overflow-hidden shadow-xs transition group cursor-pointer flex flex-col">
                <div class="h-32 bg-slate-100 dark:bg-slate-900 relative flex items-center justify-center border-b border-slate-200 dark:border-slate-800">
                    <div class="text-center space-y-1">
                        <div class="text-3xl opacity-75">🚫</div>
                        <div class="text-[10px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">No Animation</div>
                    </div>
                    <span x-show="!enabled || selectedType === 'none'"
                          class="absolute top-2.5 right-2.5 px-2 py-0.5 rounded-full bg-rose-500 text-white text-[9px] font-black uppercase shadow">
                        Active
                    </span>
                </div>
                <div class="p-4 space-y-1 flex-1">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-black text-slate-900 dark:text-white">Turn Off (Disabled)</h3>
                        <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400">OFF</span>
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 leading-relaxed">Completely disables background particle effects on the homepage.</p>
                </div>
            </button>

            <!-- 11 Live Animated Design Cards -->
            @foreach($animations as $anim)
            <button type="button"
                    @click="selectAnim('{{ $anim['id'] }}')"
                    :class="enabled && selectedType === '{{ $anim['id'] }}' ? 'ring-2 ring-violet-500 border-violet-500 shadow-lg' : 'border-slate-200 dark:border-slate-800 hover:border-violet-400'"
                    class="text-left bg-white dark:bg-[#0D1320] rounded-2xl border overflow-hidden shadow-xs transition group cursor-pointer flex flex-col">
                <div class="h-32 bg-[#090d16] relative overflow-hidden border-b border-slate-200 dark:border-slate-800">
                    <canvas data-anim-preview="{{ $anim['id'] }}" class="w-full h-full block"></canvas>
                    <span class="absolute top-2.5 left-2.5 px-2 py-0.5 rounded-full bg-slate-900/75 text-white/90 text-[9px] font-bold backdrop-blur-xs border border-white/10">
                        {{ $anim['emoji'] }} {{ $anim['category'] }}
                    </span>
                    <span x-show="enabled && selectedType === '{{ $anim['id'] }}'"
                          class="absolute top-2.5 right-2.5 px-2 py-0.5 rounded-full bg-violet-600 text-white text-[9px] font-black uppercase shadow">
                        Active
                    </span>
                </div>
                <div class="p-4 space-y-1 flex-1">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-black text-slate-900 dark:text-white group-hover:text-violet-600 dark:group-hover:text-violet-300 transition">{{ $anim['name'] }}</h3>
                        <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $anim['accent'] }};"></span>
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 leading-relaxed">{{ $anim['tagline'] }}</p>
                </div>
            </button>
            @endforeach

        </div>

    </form>

</div>

@push('scripts')
<script>
window.adminAnimationsPanel = function(initial) {
    return {
        enabled: Boolean(initial.enabled),
        selectedType: initial.selectedType || 'snow',
        intensity: initial.intensity || 'medium',
        speed: initial.speed || 'normal',
        cleanups: [],
        init() {
            const tryBoot = () => {
                if (typeof window.initHomeSnow3D === 'function') {
                    this.bootPreviews();
                } else {
                    setTimeout(tryBoot, 80);
                }
            };
            this.$nextTick(tryBoot);
            window.addEventListener('load', () => this.bootPreviews(), { once: true });
            this.$watch('intensity', () => this.bootPreviews());
            this.$watch('speed', () => this.bootPreviews());
        },
        selectAnim(id) {
            if (id === 'none') {
                this.selectedType = 'none';
                this.enabled = false;
            } else {
                this.selectedType = id;
                this.enabled = true;
            }
        },
        toggleMaster() {
            this.enabled = !this.enabled;
            if (this.enabled && this.selectedType === 'none') {
                this.selectedType = 'snow';
            }
        },
        bootPreviews() {
            this.cleanups.forEach((fn) => { try { fn(); } catch (e) {} });
            this.cleanups = [];
            if (typeof window.initHomeSnow3D !== 'function') return;
            document.querySelectorAll('[data-anim-preview]').forEach((el) => {
                const type = el.getAttribute('data-anim-preview');
                const fn = window.initHomeSnow3D(el, {
                    type,
                    intensity: this.intensity,
                    speed: this.speed,
                    preview: true,
                    forceDark: true,
                });
                if (typeof fn === 'function') this.cleanups.push(fn);
            });
        }
    };
};
</script>
@endpush
@endsection
