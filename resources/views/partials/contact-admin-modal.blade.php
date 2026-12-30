@php
    $adminEmail = \App\Http\Controllers\CommercialController::ADMIN_CONTACT_EMAIL;
    $adminPhone = \App\Http\Controllers\CommercialController::ADMIN_CONTACT_PHONE;
@endphp

<!-- Reusable Contact Administrator Modal (expects Alpine boolean `contactAdminModal`, optional `selectedPack`) -->
<div x-show="contactAdminModal"
     x-cloak
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     @keydown.escape.window="contactAdminModal = false"
     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm"
     role="dialog"
     aria-modal="true"
     aria-labelledby="contact-admin-modal-title">

    <div @click.outside="contactAdminModal = false"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95 translate-y-2"
         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
         class="relative w-full max-w-md rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-2xl overflow-hidden">

        <!-- Top Accent Bar -->
        <div class="h-1.5 w-full bg-gradient-to-r from-violet-600 via-indigo-500 to-cyan-500"></div>

        <div class="p-6 sm:p-7 space-y-5">
            <!-- Header -->
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-2xl bg-violet-100 dark:bg-violet-500/15 border border-violet-200 dark:border-violet-500/30 flex items-center justify-center text-xl shrink-0">
                        🛡️
                    </div>
                    <div>
                        <h3 id="contact-admin-modal-title" class="text-lg font-display font-black text-slate-900 dark:text-white leading-tight">
                            Contact the Administrator
                        </h3>
                        <p class="text-[11px] font-semibold text-amber-600 dark:text-amber-400 mt-0.5">
                            Direct online purchase is currently disabled
                        </p>
                    </div>
                </div>
                <button type="button"
                        @click="contactAdminModal = false"
                        class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-500 dark:text-slate-300 flex items-center justify-center text-lg leading-none transition cursor-pointer"
                        aria-label="Close modal">&times;</button>
            </div>

            <!-- Context Message -->
            <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                To add more AI Studio generation credits or activate a package, please contact the CampusDrop administrator directly using the details below.
            </p>

            <!-- Selected Package Summary (if triggered from a pack card) -->
            <template x-if="selectedPack && selectedPack.name">
                <div class="p-3.5 rounded-2xl bg-violet-50 dark:bg-violet-500/10 border border-violet-200 dark:border-violet-500/30 flex items-center justify-between gap-3 text-xs">
                    <div>
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-violet-600 dark:text-violet-300">Requested Package</div>
                        <div class="font-bold text-slate-900 dark:text-white mt-0.5" x-text="selectedPack.name + ' (+' + selectedPack.credits + ' Credits)'"></div>
                    </div>
                    <div class="font-display font-black text-violet-700 dark:text-violet-300 text-sm shrink-0" x-text="'৳' + selectedPack.price"></div>
                </div>
            </template>

            <!-- Contact Cards -->
            <div class="space-y-3">
                <!-- Email -->
                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-400">Administrator Email</div>
                        <a href="mailto:{{ $adminEmail }}" class="text-sm font-bold text-violet-700 dark:text-violet-300 hover:underline truncate block mt-0.5">
                            {{ $adminEmail }}
                        </a>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button"
                                @click="navigator.clipboard?.writeText('{{ $adminEmail }}'); window.showToast?.('success', 'Email copied to clipboard!')"
                                class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 border border-slate-300 dark:border-slate-700 text-[11px] font-bold text-slate-700 dark:text-slate-200 transition cursor-pointer">
                            Copy
                        </button>
                        <a href="mailto:{{ $adminEmail }}?subject=CampusDrop%20AI%20Credits%20Request"
                           class="px-2.5 py-1.5 rounded-lg bg-violet-600 hover:bg-violet-500 text-white text-[11px] font-bold transition">
                            Email
                        </a>
                    </div>
                </div>

                <!-- Phone -->
                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-400">Phone / WhatsApp</div>
                        <a href="tel:{{ $adminPhone }}" class="text-sm font-mono font-bold text-emerald-700 dark:text-emerald-400 hover:underline block mt-0.5">
                            {{ $adminPhone }}
                        </a>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button"
                                @click="navigator.clipboard?.writeText('{{ $adminPhone }}'); window.showToast?.('success', 'Phone number copied to clipboard!')"
                                class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 border border-slate-300 dark:border-slate-700 text-[11px] font-bold text-slate-700 dark:text-slate-200 transition cursor-pointer">
                            Copy
                        </button>
                        <a href="tel:{{ $adminPhone }}"
                           class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-[11px] font-bold transition">
                            Call
                        </a>
                    </div>
                </div>
            </div>

            @auth
                <div class="p-3 rounded-xl bg-slate-100 dark:bg-slate-800/70 text-[11px] text-slate-600 dark:text-slate-300 leading-relaxed">
                    Please mention your account email: <strong class="font-mono text-slate-900 dark:text-white">{{ Auth::user()->email }}</strong>
                </div>
            @endauth

            <!-- Footer -->
            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                @auth
                    <a href="{{ route('support.index') }}" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold transition">
                        Support Center
                    </a>
                @endauth
                <button type="button" @click="contactAdminModal = false"
                        class="px-5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 dark:bg-violet-600 dark:hover:bg-violet-500 text-white text-xs font-bold transition cursor-pointer">
                    Got It
                </button>
            </div>
        </div>
    </div>
</div>
