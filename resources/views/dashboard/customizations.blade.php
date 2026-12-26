@extends('layouts.customer')

@section('title', 'My Saved Designs & Customizations — CampusDrop')
@section('page-title', 'Saved Designs')

@section('content')
<div class="space-y-6">

    <!-- Page Header Card -->
    <div class="bg-white dark:bg-[#0D1320] rounded-2xl border border-slate-200 dark:border-slate-800/80 p-6 shadow-xs flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-violet-100 dark:bg-violet-500/15 border border-violet-200 dark:border-violet-500/30 text-[10px] font-black uppercase tracking-wider text-violet-700 dark:text-violet-300 mb-2">
                <span>👕</span> Cloud Studio Vault
            </div>
            <h1 class="text-2xl font-black font-display text-slate-900 dark:text-white">My Saved Designs &amp; Customizations</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Review, re-edit, modify typography &amp; graphics, or order personalized apparel directly.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('editor.index') }}" class="px-4 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-500 text-white font-bold text-xs shadow-sm transition flex items-center gap-2">
                <span class="px-1.5 py-0.5 rounded bg-white/20 text-[10px] font-black">2D</span>
                <span>New 2D Design</span>
            </a>
            <a href="{{ route('customizer.studio') }}" class="px-4 py-2.5 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white font-bold text-xs shadow-sm transition flex items-center gap-2">
                <span class="px-1.5 py-0.5 rounded bg-white/20 text-[10px] font-black">3D</span>
                <span>New 3D Model</span>
            </a>
        </div>
    </div>

    <!-- Saved Designs Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
        @forelse($customizations as $cust)
        @php
            $is2d = $cust->is2D();
            $editUrl = $cust->getEditUrl();
        @endphp
        <div class="bg-white dark:bg-[#0D1320] rounded-2xl p-4 border border-slate-200 dark:border-slate-800/80 shadow-xs hover:shadow-md hover:border-violet-400/60 transition-all duration-200 flex flex-col justify-between gap-3 group">
            <div>
                <div class="relative aspect-square rounded-xl bg-slate-50 dark:bg-slate-950 overflow-hidden mb-3 border border-slate-200/80 dark:border-slate-800 flex items-center justify-center">
                    <img src="{{ $cust->preview_front_url ?? ($cust->preview_front ? (request()->getBaseUrl() . '/' . ltrim($cust->preview_front, '/')) : ($cust->product?->featured_image_url ?? $cust->product?->featured_image)) }}"
                         class="w-full h-full object-contain p-2 group-hover:scale-105 transition duration-300"
                         alt="{{ $cust->title }}"
                         onerror="this.onerror=null; this.src='{{ $cust->product?->featured_image_url ?? $cust->product?->featured_image }}';">

                    <div class="absolute top-2.5 left-2.5">
                        @if($is2d)
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-black bg-violet-600 text-white shadow-sm flex items-center gap-1">
                                <span>🎨</span> 2D Studio
                            </span>
                        @else
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-black bg-cyan-600 text-white shadow-sm flex items-center gap-1">
                                <span>⚡</span> 3D Customizer
                            </span>
                        @endif
                    </div>

                    <a href="{{ $editUrl }}" class="absolute inset-0 bg-slate-950/60 opacity-0 group-hover:opacity-100 transition flex items-center justify-center p-3">
                        <span class="px-3 py-1.5 rounded-xl bg-white text-slate-950 font-bold text-xs shadow-lg transform -translate-y-2 group-hover:translate-y-0 transition">
                            Open in Studio &rarr;
                        </span>
                    </a>
                </div>

                <div class="space-y-1">
                    <div class="flex items-center justify-between text-[11px]">
                        <span class="font-bold text-violet-600 dark:text-violet-400 uppercase tracking-wider truncate max-w-[140px]">
                            {{ $cust->product?->name ?? 'Custom Garment' }}
                        </span>
                        <span class="text-slate-400 dark:text-slate-500 text-[10px]">
                            {{ $cust->created_at->diffForHumans() }}
                        </span>
                    </div>
                    <h4 class="font-bold text-slate-900 dark:text-white text-sm truncate" title="{{ $cust->title }}">
                        {{ $cust->title }}
                    </h4>
                    @if(!empty($cust->config_json['fabric_name']))
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                            🧵 {{ $cust->config_json['fabric_name'] }}
                        </p>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                <a href="{{ $editUrl }}" class="py-2 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold text-xs text-center transition flex items-center justify-center gap-1">
                    <span>✏️</span>
                    <span>Re-Edit</span>
                </a>
                <a href="{{ route('checkout') }}?customization_id={{ $cust->id }}" class="py-2 px-3 rounded-xl bg-violet-600 hover:bg-violet-500 text-white font-bold text-xs text-center shadow-sm transition flex items-center justify-center gap-1">
                    <span>Order</span>
                    <span>&rarr;</span>
                </a>
            </div>
        </div>
        @empty
        <div class="col-span-full bg-white dark:bg-[#0D1320] p-16 text-center rounded-3xl text-sm border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
            <div class="w-16 h-16 mx-auto rounded-3xl bg-violet-100 dark:bg-violet-500/15 text-violet-600 dark:text-violet-400 flex items-center justify-center text-3xl">
                🎨
            </div>
            <div class="space-y-1">
                <h3 class="text-lg font-bold text-slate-900 dark:text-white">No Saved Customizations Yet</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto">Create custom merchandise using our 2D Fabric.js canvas or 3D real-time model viewer, and save them to your account.</p>
            </div>
            <div class="flex justify-center gap-3 pt-2">
                <a href="{{ route('editor.index') }}" class="px-5 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-500 text-white font-bold text-xs transition">
                    Launch 2D Design Studio
                </a>
                <a href="{{ route('customizer.studio') }}" class="px-5 py-2.5 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white font-bold text-xs transition">
                    Launch 3D Customizer
                </a>
            </div>
        </div>
        @endforelse
    </div>

    @if($customizations->hasPages())
    <div class="pt-4">
        {{ $customizations->links() }}
    </div>
    @endif
</div>
@endsection
