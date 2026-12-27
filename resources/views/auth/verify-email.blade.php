@extends('layouts.app')

@section('title', 'Verify Your Email — CampusDrop')

@section('content')
<div class="min-h-[calc(100vh-180px)] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8 relative">
    <div class="absolute w-96 h-96 bg-violet-600/10 rounded-full blur-3xl pointer-events-none top-1/4 left-1/4"></div>
    <div class="absolute w-96 h-96 bg-cyan-600/10 rounded-full blur-3xl pointer-events-none bottom-1/4 right-1/4"></div>

    <div class="max-w-md w-full space-y-6 bg-white/90 dark:bg-slate-900/85 backdrop-blur-xl p-8 sm:p-10 rounded-3xl relative z-10 border border-slate-200 dark:border-slate-800/80 shadow-2xl"
         x-data="{ cooldown: {{ (int) ($cooldownSeconds ?? 0) }}, init() { if (this.cooldown > 0) { const t = setInterval(() => { this.cooldown--; if (this.cooldown <= 0) clearInterval(t); }, 1000); } } }">
        <div class="text-center">
            <div class="mx-auto w-14 h-14 rounded-2xl bg-violet-500/10 border border-violet-500/30 flex items-center justify-center mb-4">
                <svg class="w-7 h-7 text-violet-600 dark:text-violet-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
            </div>
            <h2 class="text-2xl font-black tracking-tight text-slate-900 dark:text-white font-display">
                Verify your email
            </h2>
            <p class="mt-2 text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                We sent a 6-digit verification code to <strong class="text-slate-900 dark:text-white">{{ Auth::user()->email }}</strong>.
                It expires in 10 minutes and allows up to 5 attempts.
            </p>
        </div>

        @if($errors->any())
            <div class="p-3 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-700 dark:text-rose-300 text-xs">
                {{ $errors->first() }}
            </div>
        @endif

        @if(session('success'))
            <div class="p-3 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-700 dark:text-emerald-300 text-xs">
                {{ session('success') }}
            </div>
        @endif

        @if(session('warning'))
            <div class="p-3 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-800 dark:text-amber-300 text-xs">
                {{ session('warning') }}
            </div>
        @endif

        <form action="{{ route('verification.code.verify') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="code" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5 text-center">Enter 6-digit code</label>
                <input id="code"
                       name="code"
                       type="text"
                       inputmode="numeric"
                       pattern="[0-9]{6}"
                       maxlength="6"
                       required
                       autofocus
                       autocomplete="one-time-code"
                       placeholder="000000"
                       class="w-full px-4 py-3.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white placeholder-slate-300 dark:placeholder-slate-600 focus:outline-none focus:border-violet-500 focus:ring-2 focus:ring-violet-500/30 text-center text-2xl font-mono font-bold tracking-[0.5em]">
            </div>

            <button type="submit"
                    class="w-full py-3 px-4 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-500 hover:to-indigo-500 shadow-lg shadow-violet-600/30 transition duration-200">
                Verify Email &amp; Continue
            </button>
        </form>

        <div class="flex flex-col items-center gap-3 pt-2 border-t border-slate-200 dark:border-slate-800">
            <form action="{{ route('verification.code.resend') }}" method="POST">
                @csrf
                <button type="submit"
                        :disabled="cooldown > 0"
                        class="text-xs font-semibold transition disabled:opacity-50 disabled:cursor-not-allowed text-violet-600 dark:text-violet-400 hover:text-violet-500 dark:hover:text-violet-300">
                    <span x-show="cooldown <= 0">Resend 6-digit code</span>
                    <span x-show="cooldown > 0" x-cloak>Resend code in <span x-text="cooldown"></span>s</span>
                </button>
            </form>

            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="text-xs text-slate-500 dark:text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 transition">
                    Sign out and use another account
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
