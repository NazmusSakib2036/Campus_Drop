@extends('layouts.app')

@section('title', 'Forgot Password — CampusDrop')

@section('content')
<div class="min-h-[calc(100vh-180px)] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8 relative">
    <div class="absolute w-96 h-96 bg-violet-600/10 rounded-full blur-3xl pointer-events-none top-1/4 left-1/4"></div>
    <div class="absolute w-96 h-96 bg-cyan-600/10 rounded-full blur-3xl pointer-events-none bottom-1/4 right-1/4"></div>

    <div class="max-w-md w-full space-y-6 bg-white/90 dark:bg-slate-900/85 backdrop-blur-xl p-8 sm:p-10 rounded-3xl relative z-10 border border-slate-200 dark:border-slate-800/80 shadow-2xl">
        <div class="text-center">
            <div class="inline-flex p-1.5 rounded-2xl bg-black border border-amber-500/40 shadow-xl shadow-amber-500/10 mb-4 overflow-hidden">
                <img src="{{ asset('images/logo-full.jpg') }}" alt="CampusDrop" class="h-16 w-auto object-contain rounded-xl">
            </div>
            <h2 class="text-2xl font-black tracking-tight text-slate-900 dark:text-white font-display">
                Forgot Your Password?
            </h2>
            <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">
                Enter your registered email address and we'll send you a 6-digit one-time verification code (OTP).
            </p>
        </div>

        @if($errors->any())
            <div class="p-3 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-700 dark:text-rose-300 text-xs font-medium">
                {{ $errors->first() }}
            </div>
        @endif

        @if(session('status'))
            <div class="p-3 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-700 dark:text-emerald-300 text-xs font-medium">
                {{ session('status') }}
            </div>
        @endif

        <form class="space-y-4" action="{{ route('password.email') }}" method="POST">
            @csrf

            <div>
                <label for="email" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Registered Email Address</label>
                <input id="email" name="email" type="email" required autocomplete="email" value="{{ old('email') }}" placeholder="you@university.edu"
                       class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900/90 border border-slate-300 dark:border-slate-700/80 text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:border-violet-500 focus:ring-1 focus:ring-violet-500 text-sm">
            </div>

            @if(!empty($showCaptcha))
                <div>
                    <label for="captcha" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Security Check (CAPTCHA)</label>
                    <div class="flex items-center gap-2 mb-2">
                        <img id="forgot-captcha-img"
                             src="{{ route('captcha.image') }}?t={{ now()->timestamp }}"
                             alt="CAPTCHA image"
                             class="h-11 rounded-xl border border-slate-300 dark:border-slate-700 bg-white select-none object-cover">
                        <button type="button"
                                onclick="const img = document.getElementById('forgot-captcha-img'); img.src='{{ route('captcha.image') }}?t=' + Date.now();"
                                class="h-11 px-3 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-semibold transition shrink-0">
                            Refresh
                        </button>
                    </div>
                    <input id="captcha" name="captcha" type="text" required autocomplete="off" spellcheck="false"
                           placeholder="Type the characters shown above"
                           class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900/90 border border-slate-300 dark:border-slate-700/80 text-slate-900 dark:text-white text-sm tracking-widest uppercase">
                </div>
            @endif

            <button type="submit" class="w-full py-3 px-4 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-500 hover:to-indigo-500 shadow-lg shadow-violet-600/30 transition duration-200 cursor-pointer">
                Send OTP
            </button>
        </form>

        <div class="text-center text-xs text-slate-500 dark:text-slate-400">
            Remembered your password?
            <a href="{{ route('login') }}" class="font-bold text-violet-600 dark:text-violet-400 hover:text-violet-500 ml-1">
                Back to Sign In
            </a>
        </div>
    </div>
</div>
@endsection
