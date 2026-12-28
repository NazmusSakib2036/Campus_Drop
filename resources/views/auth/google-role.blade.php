@extends('layouts.app')

@section('title', 'Choose Your Account Role — CampusDrop')

@section('content')
<div class="min-h-[calc(100vh-180px)] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8 relative">
    <div class="absolute w-96 h-96 bg-violet-600/10 rounded-full blur-3xl pointer-events-none top-1/4 left-1/4"></div>

    <div class="max-w-lg w-full space-y-6 bg-white/90 dark:bg-slate-900/85 backdrop-blur-xl p-8 sm:p-10 rounded-3xl relative z-10 border border-slate-200 dark:border-slate-800/80 shadow-2xl">

        <div class="text-center space-y-2">
            <div class="inline-flex items-center gap-3 px-4 py-2 rounded-2xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 shadow-xs">
                @if(!empty($pending['avatar']))
                    <img src="{{ $pending['avatar'] }}" alt="{{ $pending['name'] }}" class="w-9 h-9 rounded-full object-cover ring-2 ring-violet-500/40">
                @else
                    <div class="w-9 h-9 rounded-full bg-violet-600 text-white font-black text-sm flex items-center justify-center">
                        {{ strtoupper(substr($pending['name'] ?? 'U', 0, 1)) }}
                    </div>
                @endif
                <div class="text-left">
                    <div class="text-sm font-bold text-slate-900 dark:text-white leading-tight">{{ $pending['name'] }}</div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400">{{ $pending['email'] }}</div>
                </div>
            </div>

            <h2 class="text-2xl font-black tracking-tight text-slate-900 dark:text-white font-display pt-2">
                Choose Your Account Role
            </h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Almost done! Select how you want to use CampusDrop to complete your Google sign-up.
            </p>
        </div>

        @if($errors->any())
            <div class="p-3 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-700 dark:text-rose-300 text-xs">
                {{ $errors->first() }}
            </div>
        @endif

        @php $selectedRole = old('role', 'customer') === 'supplier' ? 'supplier' : 'customer'; @endphp

        <form action="{{ route('auth.google.role.store') }}" method="POST" class="space-y-5" id="google-role-form">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <!-- Customer / Student Card -->
                <label data-role-card="customer"
                       class="role-card cursor-pointer rounded-2xl border-2 p-4 transition duration-150 flex flex-col gap-2 select-none {{ $selectedRole === 'customer' ? 'border-violet-600 bg-violet-50/90 dark:bg-violet-500/15 shadow-md shadow-violet-600/15' : 'border-slate-200 dark:border-slate-700 bg-slate-50/60 dark:bg-slate-800/40 hover:border-violet-400 dark:hover:border-violet-500/60' }}">
                    <input type="radio" name="role" value="customer" class="sr-only" {{ $selectedRole === 'customer' ? 'checked' : '' }}>
                    <div class="flex items-center justify-between">
                        <span class="w-10 h-10 rounded-xl bg-violet-600/15 text-violet-600 dark:text-violet-300 flex items-center justify-center text-lg">🎓</span>
                        <span data-role-dot
                              class="w-5 h-5 rounded-full border-2 flex items-center justify-center transition {{ $selectedRole === 'customer' ? 'border-violet-600 bg-violet-600' : 'border-slate-300 dark:border-slate-600 bg-transparent' }}">
                            <svg data-role-check class="w-3 h-3 text-white {{ $selectedRole === 'customer' ? '' : 'hidden' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                        </span>
                    </div>
                    <div>
                        <div class="font-bold text-sm text-slate-900 dark:text-white">Customer / Student</div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 leading-snug">
                            Design custom merch in 2D/3D, use AI Studio &amp; place campus orders.
                        </p>
                    </div>
                </label>

                <!-- Supplier / Manufacturer Card -->
                <label data-role-card="supplier"
                       class="role-card cursor-pointer rounded-2xl border-2 p-4 transition duration-150 flex flex-col gap-2 select-none {{ $selectedRole === 'supplier' ? 'border-emerald-600 bg-emerald-50/90 dark:bg-emerald-500/15 shadow-md shadow-emerald-600/15' : 'border-slate-200 dark:border-slate-700 bg-slate-50/60 dark:bg-slate-800/40 hover:border-emerald-400 dark:hover:border-emerald-500/60' }}">
                    <input type="radio" name="role" value="supplier" class="sr-only" {{ $selectedRole === 'supplier' ? 'checked' : '' }}>
                    <div class="flex items-center justify-between">
                        <span class="w-10 h-10 rounded-xl bg-emerald-600/15 text-emerald-600 dark:text-emerald-300 flex items-center justify-center text-lg">🏭</span>
                        <span data-role-dot
                              class="w-5 h-5 rounded-full border-2 flex items-center justify-center transition {{ $selectedRole === 'supplier' ? 'border-emerald-600 bg-emerald-600' : 'border-slate-300 dark:border-slate-600 bg-transparent' }}">
                            <svg data-role-check class="w-3 h-3 text-white {{ $selectedRole === 'supplier' ? '' : 'hidden' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                        </span>
                    </div>
                    <div>
                        <div class="font-bold text-sm text-slate-900 dark:text-white">Supplier / Manufacturer</div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 leading-snug">
                            Access the Supplier Portal, quote bulk orders &amp; manage production.
                        </p>
                    </div>
                </label>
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

            <button type="submit"
                    class="w-full py-3 px-4 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-500 hover:to-indigo-500 shadow-lg shadow-violet-600/30 transition duration-200 cursor-pointer">
                Continue to CampusDrop &rarr;
            </button>
        </form>

        <script>
            (function () {
                const form = document.getElementById('google-role-form');
                if (!form) return;
                const cards = form.querySelectorAll('[data-role-card]');
                const styles = {
                    customer: {
                        activeCard: ['border-violet-600', 'bg-violet-50/90', 'dark:bg-violet-500/15', 'shadow-md', 'shadow-violet-600/15'],
                        idleCard: ['border-slate-200', 'dark:border-slate-700', 'bg-slate-50/60', 'dark:bg-slate-800/40', 'hover:border-violet-400', 'dark:hover:border-violet-500/60'],
                        activeDot: ['border-violet-600', 'bg-violet-600'],
                    },
                    supplier: {
                        activeCard: ['border-emerald-600', 'bg-emerald-50/90', 'dark:bg-emerald-500/15', 'shadow-md', 'shadow-emerald-600/15'],
                        idleCard: ['border-slate-200', 'dark:border-slate-700', 'bg-slate-50/60', 'dark:bg-slate-800/40', 'hover:border-emerald-400', 'dark:hover:border-emerald-500/60'],
                        activeDot: ['border-emerald-600', 'bg-emerald-600'],
                    },
                };
                const sync = () => {
                    const checked = form.querySelector('input[name="role"]:checked');
                    const val = checked ? checked.value : 'customer';
                    cards.forEach((card) => {
                        const key = card.getAttribute('data-role-card');
                        const cfg = styles[key];
                        const isActive = key === val;
                        const dot = card.querySelector('[data-role-dot]');
                        const check = card.querySelector('[data-role-check]');
                        cfg.activeCard.forEach((c) => card.classList.toggle(c, isActive));
                        cfg.idleCard.forEach((c) => card.classList.toggle(c, !isActive));
                        if (dot) {
                            cfg.activeDot.forEach((c) => dot.classList.toggle(c, isActive));
                            ['border-slate-300', 'dark:border-slate-600', 'bg-transparent'].forEach((c) => dot.classList.toggle(c, !isActive));
                        }
                        if (check) {
                            check.classList.toggle('hidden', !isActive);
                        }
                    });
                };
                cards.forEach((card) => {
                    card.addEventListener('click', () => {
                        const input = card.querySelector('input[name="role"]');
                        if (input) {
                            input.checked = true;
                            sync();
                        }
                    });
                });
                form.addEventListener('change', sync);
                sync();
            })();
        </script>

        <div class="text-center text-xs text-slate-500 dark:text-slate-400">
            Not you?
            <a href="{{ route('login') }}" class="font-bold text-violet-600 dark:text-violet-400 hover:underline ml-1">
                Back to Sign In
            </a>
        </div>
    </div>
</div>
@endsection
