@extends('layouts.app')

@section('title', 'Create New Password — CampusDrop')

@section('content')
<div class="min-h-[calc(100vh-180px)] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8 relative">
    <div class="absolute w-96 h-96 bg-violet-600/10 rounded-full blur-3xl pointer-events-none top-1/4 left-1/4"></div>
    <div class="absolute w-96 h-96 bg-cyan-600/10 rounded-full blur-3xl pointer-events-none bottom-1/4 right-1/4"></div>

    <div class="max-w-md w-full space-y-6 bg-white/90 dark:bg-slate-900/85 backdrop-blur-xl p-8 sm:p-10 rounded-3xl relative z-10 border border-slate-200 dark:border-slate-800/80 shadow-2xl">
        <div class="text-center">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-emerald-100 dark:bg-emerald-500/20 border border-emerald-200 dark:border-emerald-500/30 flex items-center justify-center text-2xl mb-4">
                🔑
            </div>
            <h2 class="text-2xl font-black tracking-tight text-slate-900 dark:text-white font-display">
                Set New Password
            </h2>
            <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">
                OTP verified for <strong class="text-slate-800 dark:text-slate-200">{{ $email }}</strong>.<br>
                Choose a strong password (min 8 chars, uppercase, lowercase &amp; number).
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

        <form class="space-y-4" action="{{ route('password.reset.update') }}" method="POST">
            @csrf

            <div>
                <label for="password" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">New Password</label>
                <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"
                       placeholder="At least 8 characters"
                       class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900/90 border border-slate-300 dark:border-slate-700/80 text-slate-900 dark:text-white focus:outline-none focus:border-violet-500 focus:ring-1 focus:ring-violet-500 text-sm">
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Confirm New Password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password"
                       placeholder="Re-enter your new password"
                       class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900/90 border border-slate-300 dark:border-slate-700/80 text-slate-900 dark:text-white focus:outline-none focus:border-violet-500 focus:ring-1 focus:ring-violet-500 text-sm">
            </div>

            <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700/60 text-[11px] text-slate-600 dark:text-slate-400">
                For your security, resetting your password will sign out all other active sessions on your account.
            </div>

            <button type="submit" class="w-full py-3 px-4 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-500 hover:to-indigo-500 shadow-lg shadow-violet-600/30 transition duration-200 cursor-pointer">
                Reset Password
            </button>
        </form>
    </div>
</div>
@endsection
