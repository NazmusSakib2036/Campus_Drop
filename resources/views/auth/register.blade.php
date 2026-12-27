@extends('layouts.app')

@section('title', 'Create Account — CampusDrop')

@section('content')
<div class="min-h-[calc(100vh-180px)] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8 relative">
    <div class="absolute w-96 h-96 bg-violet-600/10 rounded-full blur-3xl pointer-events-none top-1/4 right-1/4"></div>

    <div class="max-w-xl w-full space-y-5 bg-white/90 dark:bg-slate-900/85 backdrop-blur-xl p-8 sm:p-10 rounded-3xl relative z-10 border border-slate-200 dark:border-slate-800/80 shadow-2xl">
        <div class="text-center">
            <div class="inline-flex p-1.5 rounded-2xl bg-black border border-amber-500/40 shadow-xl shadow-amber-500/10 mb-3 overflow-hidden">
                <img src="{{ asset('images/logo-full.jpg') }}" alt="CampusDrop Customize Cloth Store" class="h-16 w-auto object-contain rounded-xl">
            </div>
            <h2 class="text-2xl font-black tracking-tight text-slate-900 dark:text-white font-display">
                Join CampusDrop Today
            </h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Unlock the 3D Customizer, AI Design Studio &amp; Bulk Ordering. (Get 25 free credits)
            </p>
        </div>

        @if($errors->any())
            <div class="p-3 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-700 dark:text-rose-300 text-xs">
                {{ $errors->first() }}
            </div>
        @endif

        <!-- Continue with Google (No CAPTCHA / No Email Code) -->
        <a href="{{ route('auth.google') }}"
           class="w-full py-2.5 px-4 rounded-xl text-sm font-semibold text-slate-700 dark:text-slate-100 bg-white dark:bg-slate-800/90 hover:bg-slate-50 dark:hover:bg-slate-800 border border-slate-300 dark:border-slate-700 shadow-sm transition flex items-center justify-center gap-2.5">
            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
            </svg>
            <span>Continue with Google</span>
        </a>

        <div class="relative flex items-center py-0.5">
            <div class="flex-grow border-t border-slate-200 dark:border-slate-700/80"></div>
            <span class="shrink mx-3 text-[11px] font-medium uppercase tracking-wider text-slate-400 dark:text-slate-500">or register with email</span>
            <div class="flex-grow border-t border-slate-200 dark:border-slate-700/80"></div>
        </div>

        <form class="space-y-4" action="{{ route('register.post') }}" method="POST">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Full Name</label>
                    <input name="name" type="text" required value="{{ old('name') }}" placeholder="e.g. Shakib Al Hasan"
                           class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:border-violet-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Email Address</label>
                    <input name="email" type="email" required value="{{ old('email') }}" placeholder="you@university.edu"
                           class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:border-violet-500 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">I am registering as</label>
                    <select name="role" required class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white text-sm focus:border-violet-500 focus:outline-none">
                        <option value="customer" @selected(old('role') === 'customer')>Student / Customer</option>
                        <option value="club_rep" @selected(old('role') === 'club_rep')>Club / Department Representative</option>
                        <option value="designer" @selected(old('role') === 'designer')>Campus Designer / Artist</option>
                        <option value="supplier" @selected(old('role') === 'supplier')>Apparel Manufacturer / Supplier</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">University (Optional)</label>
                    <select name="university_id" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white text-sm focus:border-violet-500 focus:outline-none">
                        <option value="">Select University</option>
                        @foreach($universities as $uni)
                            <option value="{{ $uni->id }}" @selected((string) old('university_id') === (string) $uni->id)>{{ $uni->code }} — {{ $uni->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Student / Registration ID</label>
                    <input name="student_id" type="text" value="{{ old('student_id') }}" placeholder="e.g. 2105021"
                           class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:border-violet-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Phone Number</label>
                    <input name="phone" type="text" value="{{ old('phone') }}" placeholder="+8801700000000"
                           class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:border-violet-500 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Password</label>
                    <input name="password" type="password" required placeholder="Min. 8 characters"
                           class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:border-violet-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Confirm Password</label>
                    <input name="password_confirmation" type="password" required placeholder="Re-enter password"
                           class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:border-violet-500 focus:outline-none">
                </div>
            </div>

            <!-- Image CAPTCHA -->
            <div>
                <label for="register-captcha" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Security Check (CAPTCHA)</label>
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    <img id="register-captcha-img"
                         src="{{ route('captcha.image') }}?t={{ now()->timestamp }}"
                         alt="CAPTCHA image"
                         class="h-11 rounded-xl border border-slate-300 dark:border-slate-700 bg-white select-none object-cover">
                    <button type="button"
                            onclick="const img = document.getElementById('register-captcha-img'); img.src='{{ route('captcha.image') }}?t=' + Date.now();"
                            title="Refresh CAPTCHA"
                            class="h-11 px-3 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-semibold flex items-center gap-1.5 transition shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        <span>Refresh</span>
                    </button>
                </div>
                <input id="register-captcha" name="captcha" type="text" required autocomplete="off" spellcheck="false"
                       placeholder="Type the characters shown above"
                       class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:border-violet-500 focus:ring-1 focus:ring-violet-500 text-sm tracking-widest uppercase">
            </div>

            <button type="submit" class="w-full py-3 px-4 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-500 hover:to-indigo-500 shadow-lg shadow-violet-600/30 transition duration-200">
                Complete Registration
            </button>
        </form>

        <div class="text-center text-xs text-slate-500 dark:text-slate-400">
            Already have an account?
            <a href="{{ route('login') }}" class="font-bold text-violet-600 dark:text-violet-400 hover:text-violet-500 dark:hover:text-violet-300 ml-1">
                Sign In Instead
            </a>
        </div>
    </div>
</div>
@endsection
