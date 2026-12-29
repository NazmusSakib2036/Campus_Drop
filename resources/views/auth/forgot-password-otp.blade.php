@extends('layouts.app')

@section('title', 'Verify Reset OTP — CampusDrop')

@section('content')
<div class="min-h-[calc(100vh-180px)] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8 relative"
     x-data="{
         countdown: {{ (int) ($cooldown ?? 0) }},
         init() {
             if (this.countdown > 0) {
                 const timer = setInterval(() => {
                     this.countdown = Math.max(0, this.countdown - 1);
                     if (this.countdown === 0) clearInterval(timer);
                 }, 1000);
             }
         }
     }">
    <div class="absolute w-96 h-96 bg-violet-600/10 rounded-full blur-3xl pointer-events-none top-1/4 left-1/4"></div>
    <div class="absolute w-96 h-96 bg-cyan-600/10 rounded-full blur-3xl pointer-events-none bottom-1/4 right-1/4"></div>

    <div class="max-w-md w-full space-y-6 bg-white/90 dark:bg-slate-900/85 backdrop-blur-xl p-8 sm:p-10 rounded-3xl relative z-10 border border-slate-200 dark:border-slate-800/80 shadow-2xl">
        <div class="text-center">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-violet-100 dark:bg-violet-500/20 border border-violet-200 dark:border-violet-500/30 flex items-center justify-center text-2xl mb-4">
                🔐
            </div>
            <h2 class="text-2xl font-black tracking-tight text-slate-900 dark:text-white font-display">
                Enter Verification OTP
            </h2>
            <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">
                We sent a 6-digit code to <strong class="text-slate-800 dark:text-slate-200">{{ $email }}</strong>.<br>
                The code expires in <strong>{{ $expiryMinutes }} minutes</strong> and can only be used once.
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

        <form class="space-y-4" action="{{ route('password.otp.verify') }}" method="POST">
            @csrf

            <div>
                <label for="otp" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1 text-center">6-Digit OTP Code</label>
                <input id="otp" name="otp" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus autocomplete="one-time-code"
                       placeholder="000000"
                       class="w-full px-4 py-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/90 border border-slate-300 dark:border-slate-700/80 text-slate-900 dark:text-white text-center text-2xl font-black font-mono tracking-[0.5em] focus:outline-none focus:border-violet-500 focus:ring-2 focus:ring-violet-500/20">
            </div>

            <button type="submit" class="w-full py-3 px-4 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-500 hover:to-indigo-500 shadow-lg shadow-violet-600/30 transition duration-200 cursor-pointer">
                Verify OTP &amp; Continue
            </button>
        </form>

        <div class="pt-2 border-t border-slate-200 dark:border-slate-800 flex flex-col items-center gap-2 text-xs">
            <form action="{{ route('password.otp.resend') }}" method="POST">
                @csrf
                <button type="submit"
                        :disabled="countdown > 0"
                        class="font-bold text-violet-600 dark:text-violet-400 hover:text-violet-500 disabled:text-slate-400 disabled:cursor-not-allowed transition cursor-pointer">
                    <span x-show="countdown > 0">Resend OTP in <span x-text="countdown"></span>s</span>
                    <span x-show="countdown === 0">Resend OTP</span>
                </button>
            </form>
            <a href="{{ route('password.request') }}" class="text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200">
                Use a different email address
            </a>
        </div>
    </div>
</div>
@endsection
