@extends('layouts.admin')

@section('title', 'Email Settings — Admin CampusDrop')
@section('page-title', 'Email Settings')

@section('content')
@php
    $selectedEventKey = request('event', $rules->first()?->event_key ?? 'admin.user_registered');
    $selectedLocale = in_array(request('locale'), ['en', 'bn'], true) ? request('locale') : 'en';
    $activeTemplate = $templates->first(fn ($t) => $t->event_key === $selectedEventKey && $t->locale === $selectedLocale)
        ?? $templates->first();
@endphp
<div class="space-y-6" x-data="emailSettingsApp({
    tab: @js($activeTab),
    previewUrl: @js(route('admin.email-settings.preview')),
    csrfToken: @js(csrf_token()),
    eventKey: @js($activeTemplate?->event_key ?? ''),
    subject: @js($activeTemplate?->subject ?? ''),
    heading: @js($activeTemplate?->heading ?? ''),
    body: @js($activeTemplate?->body ?? ''),
    buttonText: @js($activeTemplate?->button_text ?? ''),
    footer: @js($activeTemplate?->footer ?? ''),
})">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-display font-extrabold tracking-tight text-slate-900 dark:text-white">Email Notification System</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Manage event triggers, EN/BN templates, branding, encrypted SMTP/API credentials, queue delivery, and audit logs.</p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold border {{ $settings->global_enabled ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30' : 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30' }}">
                <span class="w-2 h-2 rounded-full {{ $settings->global_enabled ? 'bg-emerald-500 animate-pulse' : 'bg-rose-500' }}"></span>
                {{ $settings->global_enabled ? 'Emails Active' : 'Master Switch OFF' }}
            </span>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="flex flex-wrap gap-2 border-b border-slate-200 dark:border-slate-800 pb-3">
        @foreach([
            ['id' => 'overview', 'label' => '📊 Overview & Global'],
            ['id' => 'events', 'label' => '🔔 Events & Recipients'],
            ['id' => 'templates', 'label' => '✉️ Templates (EN / BN)'],
            ['id' => 'smtp', 'label' => '🔐 Branding & SMTP/API'],
            ['id' => 'logs', 'label' => '📋 Email Logs'],
        ] as $t)
            <a href="{{ route('admin.email-settings', ['tab' => $t['id']]) }}"
               @click.prevent="tab = '{{ $t['id'] }}'; window.history.replaceState({}, '', '?tab={{ $t['id'] }}')"
               :class="tab === '{{ $t['id'] }}' ? 'bg-violet-600 text-white shadow-sm' : 'bg-white dark:bg-[#111827] text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-800 hover:border-violet-400'"
               class="px-4 py-2 rounded-xl text-xs font-bold transition">
                {{ $t['label'] }}
            </a>
        @endforeach
    </div>

    <!-- ==================== TAB 1: OVERVIEW & GLOBAL ==================== -->
    <div x-show="tab === 'overview'" class="space-y-6">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="p-5 rounded-2xl bg-white dark:bg-[#111827] border border-slate-200 dark:border-slate-800">
                <div class="text-xs font-semibold text-slate-500">Sent Emails</div>
                <div class="text-3xl font-black text-emerald-600 dark:text-emerald-400 mt-1 font-mono">{{ number_format($stats['sent']) }}</div>
            </div>
            <div class="p-5 rounded-2xl bg-white dark:bg-[#111827] border border-slate-200 dark:border-slate-800">
                <div class="text-xs font-semibold text-slate-500">Pending / Queued</div>
                <div class="text-3xl font-black text-amber-600 dark:text-amber-400 mt-1 font-mono">{{ number_format($stats['pending']) }}</div>
                <div class="text-[11px] text-slate-400 mt-1">{{ $stats['queue_jobs'] }} jobs in queue table</div>
            </div>
            <div class="p-5 rounded-2xl bg-white dark:bg-[#111827] border border-slate-200 dark:border-slate-800">
                <div class="text-xs font-semibold text-slate-500">Failed Emails</div>
                <div class="text-3xl font-black text-rose-600 dark:text-rose-400 mt-1 font-mono">{{ number_format($stats['failed']) }}</div>
                <div class="text-[11px] text-slate-400 mt-1">{{ $stats['failed_jobs'] }} failed queue jobs</div>
            </div>
            <div class="p-5 rounded-2xl bg-white dark:bg-[#111827] border border-slate-200 dark:border-slate-800">
                <div class="text-xs font-semibold text-slate-500">Active Rules</div>
                <div class="text-3xl font-black text-violet-600 dark:text-violet-400 mt-1 font-mono">{{ $rules->where('is_enabled', true)->count() }}/{{ $rules->count() }}</div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <form action="{{ route('admin.email-settings.general') }}" method="POST" class="lg:col-span-2 bg-white dark:bg-[#111827] p-6 rounded-2xl border border-slate-200 dark:border-slate-800 space-y-5">
                @csrf
                <h2 class="text-base font-bold text-slate-900 dark:text-white border-b border-slate-200 dark:border-slate-800 pb-3">Global Email Controls</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <label class="flex items-start gap-3 p-4 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-800 cursor-pointer">
                        <input type="checkbox" name="global_enabled" value="1" {{ $settings->global_enabled ? 'checked' : '' }} class="mt-0.5 w-4 h-4 accent-violet-600">
                        <div>
                            <div class="text-xs font-bold text-slate-900 dark:text-white">Master Email Switch (ON/OFF)</div>
                            <div class="text-[11px] text-slate-500 mt-0.5">Disabling pauses all automated admin, supplier, and customer emails.</div>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 p-4 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-800 cursor-pointer">
                        <input type="checkbox" name="attach_invoice_pdf" value="1" {{ $settings->attach_invoice_pdf ? 'checked' : '' }} class="mt-0.5 w-4 h-4 accent-violet-600">
                        <div>
                            <div class="text-xs font-bold text-slate-900 dark:text-white">Allow PDF Invoice Attachments</div>
                            <div class="text-[11px] text-slate-500 mt-0.5">Attaches a clean PDF invoice where enabled per event rule.</div>
                        </div>
                    </label>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Default Email Language</label>
                        <select name="default_locale" class="w-full px-3 py-2.5 rounded-xl bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs font-bold">
                            <option value="en" {{ $settings->default_locale === 'en' ? 'selected' : '' }}>English (Default)</option>
                            <option value="bn" {{ $settings->default_locale === 'bn' ? 'selected' : '' }}>বাংলা (Bangla)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Admin Login Alert Mode</label>
                        <select name="login_alert_mode" class="w-full px-3 py-2.5 rounded-xl bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs font-bold">
                            <option value="every_login" {{ $settings->login_alert_mode === 'every_login' ? 'selected' : '' }}>Every Login</option>
                            <option value="new_device_ip" {{ $settings->login_alert_mode === 'new_device_ip' ? 'selected' : '' }}>New Device / IP Only</option>
                            <option value="daily_summary" {{ $settings->login_alert_mode === 'daily_summary' ? 'selected' : '' }}>Daily Summary Digest</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Login Alert Rate Limit (per user/IP/hour)</label>
                        <input type="number" name="rate_limit_login_per_hour" min="1" max="500" value="{{ $settings->rate_limit_login_per_hour }}" class="w-full px-3 py-2.5 rounded-xl bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs font-mono font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Signup Alert Rate Limit (per IP/hour)</label>
                        <input type="number" name="rate_limit_register_per_hour" min="1" max="500" value="{{ $settings->rate_limit_register_per_hour }}" class="w-full px-3 py-2.5 rounded-xl bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs font-mono font-bold">
                    </div>
                </div>

                <!-- Password Reset OTP Security Controls -->
                <div class="pt-4 border-t border-slate-200 dark:border-slate-800 space-y-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Forgot Password OTP Controls</h3>
                        <p class="text-[11px] text-slate-500">OTPs are always bcrypt-hashed and never stored in email logs.</p>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">OTP Expiry (min)</label>
                            <input type="number" name="reset_otp_expiry_minutes" min="1" max="60" value="{{ $settings->reset_otp_expiry_minutes ?? 5 }}" class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs font-mono font-bold">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">Resend Delay (sec)</label>
                            <input type="number" name="reset_otp_resend_delay_seconds" min="10" max="600" value="{{ $settings->reset_otp_resend_delay_seconds ?? 60 }}" class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs font-mono font-bold">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">Max Wrong Attempts</label>
                            <input type="number" name="reset_otp_max_attempts" min="1" max="20" value="{{ $settings->reset_otp_max_attempts ?? 5 }}" class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs font-mono font-bold">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">Max Requests / Email / Hr</label>
                            <input type="number" name="reset_otp_max_requests_per_hour" min="1" max="50" value="{{ $settings->reset_otp_max_requests_per_hour ?? 3 }}" class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs font-mono font-bold">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 mb-1">CAPTCHA After Attempts</label>
                            <input type="number" name="reset_otp_captcha_threshold" min="1" max="20" value="{{ $settings->reset_otp_captcha_threshold ?? 2 }}" class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs font-mono font-bold">
                        </div>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-500 text-white text-xs font-bold cursor-pointer">Save Global Settings</button>
                </div>
            </form>

            <!-- Quick Send Test Email Card -->
            <form action="{{ route('admin.email-settings.test') }}" method="POST" class="bg-white dark:bg-[#111827] p-6 rounded-2xl border border-slate-200 dark:border-slate-800 space-y-4">
                @csrf
                <h2 class="text-base font-bold text-slate-900 dark:text-white border-b border-slate-200 dark:border-slate-800 pb-3">Send Test Email</h2>
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Recipient Email</label>
                    <input type="email" name="test_email" required value="{{ auth()->user()->email }}" class="w-full px-3 py-2.5 rounded-xl bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Language</label>
                    <select name="locale" class="w-full px-3 py-2.5 rounded-xl bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs font-bold">
                        <option value="en">English</option>
                        <option value="bn">বাংলা</option>
                    </select>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-bold cursor-pointer">Queue Test Email</button>
                <p class="text-[11px] text-slate-500 leading-relaxed">
                    Uses background queue: run <code class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-900 text-[10px]">php artisan queue:work</code> so queued emails dispatch immediately.
                </p>
            </form>
        </div>
    </div>

    <!-- ==================== TAB 2: EVENTS & RECIPIENTS ==================== -->
    <form x-show="tab === 'events'" action="{{ route('admin.email-settings.events') }}" method="POST" class="space-y-4">
        @csrf
        <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden">
            <div class="p-5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Per-Event Toggles &amp; Admin Recipients</h2>
                    <p class="text-xs text-slate-500">Customer emails strictly hide supplier info; supplier emails show fulfillment data only.</p>
                </div>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-500 text-white text-xs font-bold cursor-pointer">Save Event Rules</button>
            </div>
            <div class="divide-y divide-slate-200 dark:divide-slate-800">
                @foreach($rules as $rule)
                    <div class="p-5 grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                        <div class="lg:col-span-5 space-y-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase {{ $rule->recipient_type === 'admin' ? 'bg-violet-100 text-violet-700 dark:bg-violet-500/20 dark:text-violet-300' : ($rule->recipient_type === 'supplier' ? 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300') }}">
                                    {{ $rule->recipient_type }}
                                </span>
                                <span class="text-sm font-bold text-slate-900 dark:text-white">{{ $rule->label }}</span>
                            </div>
                            <p class="text-xs text-slate-500">{{ $rule->description }}</p>
                            <code class="text-[10px] text-slate-400 font-mono">{{ $rule->event_key }}</code>
                        </div>

                        <div class="lg:col-span-3 flex flex-col gap-2 text-xs">
                            <label class="inline-flex items-center gap-2 font-bold text-slate-700 dark:text-slate-200 cursor-pointer">
                                <input type="checkbox" name="rules[{{ $rule->id }}][is_enabled]" value="1" {{ $rule->is_enabled ? 'checked' : '' }} class="w-4 h-4 accent-violet-600">
                                <span>Enabled</span>
                            </label>
                            @if(in_array($rule->event_key, ['admin.order_created', 'customer.order_confirmation', 'customer.order_delivered'], true))
                                <label class="inline-flex items-center gap-2 text-slate-600 dark:text-slate-300 cursor-pointer">
                                    <input type="checkbox" name="rules[{{ $rule->id }}][attach_invoice_pdf]" value="1" {{ $rule->attach_invoice_pdf ? 'checked' : '' }} class="w-4 h-4 accent-cyan-600">
                                    <span>Attach PDF Invoice</span>
                                </label>
                            @endif
                        </div>

                        <div class="lg:col-span-4 space-y-2">
                            @if($rule->recipient_type === 'admin')
                                <div class="text-[11px] font-bold text-slate-600 dark:text-slate-300">Select Admin Recipients:</div>
                                <div class="space-y-1 max-h-28 overflow-y-auto pr-1">
                                    @foreach($admins as $adm)
                                        @php $checked = in_array($adm->id, $rule->admin_recipient_ids ?? []); @endphp
                                        <label class="flex items-center gap-2 text-[11px] text-slate-600 dark:text-slate-300 cursor-pointer">
                                            <input type="checkbox" name="rules[{{ $rule->id }}][admin_recipient_ids][]" value="{{ $adm->id }}" {{ $checked ? 'checked' : '' }} class="accent-violet-600">
                                            <span class="truncate">{{ $adm->name }} ({{ $adm->email }})</span>
                                        </label>
                                    @endforeach
                                </div>
                                <input type="text" name="rules[{{ $rule->id }}][extra_recipient_emails]"
                                       value="{{ implode(', ', $rule->extra_recipient_emails ?? []) }}"
                                       placeholder="Extra emails (comma-separated)"
                                       class="w-full px-3 py-1.5 rounded-lg bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-[11px]">
                            @else
                                <div class="text-[11px] text-slate-400 italic">
                                    Sent automatically to the order's {{ $rule->recipient_type }}.
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </form>

    <!-- ==================== TAB 3: TEMPLATE EDITOR (EN / BN) ==================== -->
    <div x-show="tab === 'templates'" class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <!-- Left Selector -->
        <div class="xl:col-span-3 bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-slate-800 p-4 space-y-2 max-h-[760px] overflow-y-auto">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-400 px-2 pb-1">Select Template</div>
            @foreach($rules as $r)
                <div class="p-2.5 rounded-xl border {{ $selectedEventKey === $r->event_key ? 'border-violet-500 bg-violet-50 dark:bg-violet-500/15' : 'border-slate-200 dark:border-slate-800' }}">
                    <div class="text-xs font-bold text-slate-900 dark:text-white">{{ $r->label }}</div>
                    <div class="flex gap-1.5 mt-1.5">
                        <a href="{{ route('admin.email-settings', ['tab' => 'templates', 'event' => $r->event_key, 'locale' => 'en']) }}"
                           class="px-2 py-0.5 rounded text-[10px] font-bold {{ $selectedEventKey === $r->event_key && $selectedLocale === 'en' ? 'bg-violet-600 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300' }}">EN</a>
                        <a href="{{ route('admin.email-settings', ['tab' => 'templates', 'event' => $r->event_key, 'locale' => 'bn']) }}"
                           class="px-2 py-0.5 rounded text-[10px] font-bold {{ $selectedEventKey === $r->event_key && $selectedLocale === 'bn' ? 'bg-violet-600 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300' }}">BN</a>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Center Editor -->
        @if($activeTemplate)
        <div class="xl:col-span-5 space-y-4">
            <form action="{{ route('admin.email-settings.templates.update', $activeTemplate->id) }}" method="POST"
                  class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-slate-800 p-5 space-y-4">
                @csrf
                <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">{{ $activeTemplate->event_key }}</h3>
                        <span class="text-[10px] font-bold uppercase text-violet-600 dark:text-cyan-400">Locale: {{ strtoupper($activeTemplate->locale) }}</span>
                    </div>
                    <button type="button" @click="refreshPreview()" class="px-3 py-1.5 rounded-lg bg-cyan-50 dark:bg-cyan-500/15 text-cyan-700 dark:text-cyan-300 border border-cyan-200 dark:border-cyan-500/30 text-[11px] font-bold cursor-pointer">
                        Refresh Preview
                    </button>
                </div>

                <div>
                    <div class="text-[11px] font-bold text-slate-500 mb-1.5">Allowed Variables (click to insert into Body):</div>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($activeTemplate->allowed_variables ?? [] as $var)
                            <button type="button" @click="insertVar('{{ $var }}')" class="px-2 py-0.5 rounded-md bg-slate-100 hover:bg-violet-100 dark:bg-slate-800 dark:hover:bg-violet-500/20 text-[10px] font-mono font-bold text-violet-700 dark:text-violet-300 cursor-pointer">
                                {{ '{' . $var . '}' }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">Subject</label>
                    <input type="text" name="subject" x-model="subject" @input.debounce.400ms="refreshPreview()" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Heading</label>
                    <input type="text" name="heading" x-model="heading" @input.debounce.400ms="refreshPreview()" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Body (plain text + variables; auto-escaped for XSS safety)</label>
                    <textarea name="body" rows="8" x-model="body" @input.debounce.400ms="refreshPreview()" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs font-mono"></textarea>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">Button Text</label>
                        <input type="text" name="button_text" x-model="buttonText" @input.debounce.400ms="refreshPreview()" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Footer</label>
                        <input type="text" name="footer" x-model="footer" @input.debounce.400ms="refreshPreview()" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs">
                    </div>
                </div>
                <input type="text" name="change_note" placeholder="Optional version note (e.g. Updated Bangla greeting)" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs">

                <div class="flex flex-wrap gap-2 justify-between items-center pt-2">
                    <button type="submit" class="px-4 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-500 text-white text-xs font-bold cursor-pointer">Save Template</button>
                </div>
            </form>

            <form action="{{ route('admin.email-settings.templates.restore', $activeTemplate->id) }}" method="POST" class="flex justify-end">
                @csrf
                <button type="submit" onclick="return confirm('Restore factory default template?')" class="px-3.5 py-2 rounded-xl bg-amber-50 dark:bg-amber-500/15 text-amber-800 dark:text-amber-300 border border-amber-300 dark:border-amber-500/30 text-xs font-bold cursor-pointer">
                    Restore Default
                </button>
            </form>

            <!-- Version History -->
            <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-slate-800 p-4 space-y-2">
                <div class="text-xs font-bold text-slate-900 dark:text-white">Version History ({{ $activeTemplate->versions->count() }})</div>
                <div class="space-y-1.5 max-h-44 overflow-y-auto">
                    @foreach($activeTemplate->versions as $ver)
                        <div class="flex items-center justify-between gap-2 p-2 rounded-lg bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-800 text-[11px]">
                            <div class="min-w-0">
                                <span class="font-mono font-bold text-violet-600">v{{ $ver->version_number }}</span>
                                <span class="text-slate-600 dark:text-slate-300 ml-1">{{ $ver->change_note }}</span>
                                <div class="text-[10px] text-slate-400">{{ $ver->created_at?->format('M d, H:i') }}</div>
                            </div>
                            <form action="{{ route('admin.email-settings.templates.rollback', [$activeTemplate->id, $ver->id]) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-2 py-1 rounded bg-slate-200 dark:bg-slate-800 text-[10px] font-bold hover:bg-violet-600 hover:text-white transition cursor-pointer">Rollback</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Right Live Preview (Desktop & Mobile) -->
        <div class="xl:col-span-4 space-y-3">
            <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-slate-800 p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <div class="text-xs font-bold text-slate-900 dark:text-white">Live Preview</div>
                    <div class="inline-flex rounded-lg p-0.5 bg-slate-100 dark:bg-slate-800 text-[10px] font-bold">
                        <button type="button" @click="previewMode = 'desktop'" :class="previewMode === 'desktop' ? 'bg-violet-600 text-white' : 'text-slate-500'" class="px-2.5 py-1 rounded-md cursor-pointer">Desktop</button>
                        <button type="button" @click="previewMode = 'mobile'" :class="previewMode === 'mobile' ? 'bg-violet-600 text-white' : 'text-slate-500'" class="px-2.5 py-1 rounded-md cursor-pointer">Mobile</button>
                    </div>
                </div>
                <div class="text-[11px] text-slate-500 truncate"><strong>Subject:</strong> <span x-text="previewSubject || subject"></span></div>
                <div class="flex justify-center bg-slate-100 dark:bg-slate-950 rounded-xl p-2 border border-slate-200 dark:border-slate-800">
                    <iframe :style="previewMode === 'mobile' ? 'width:340px; height:520px;' : 'width:100%; height:520px;'"
                            :srcdoc="previewHtml"
                            class="bg-white rounded-lg border border-slate-200 transition-all duration-200"
                            sandbox=""></iframe>
                </div>
            </div>
        </div>
        @endif
    </div>

    <!-- ==================== TAB 4: BRANDING & ENCRYPTED SMTP/API ==================== -->
    <form x-show="tab === 'smtp'" action="{{ route('admin.email-settings.smtp') }}" method="POST" class="space-y-6">
        @csrf
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-slate-800 p-6 space-y-4">
                <h2 class="text-base font-bold text-slate-900 dark:text-white border-b border-slate-200 dark:border-slate-800 pb-3">Email Branding &amp; Sender</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">Brand Name</label>
                        <input type="text" name="brand_name" value="{{ $settings->brand_name }}" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Logo URL</label>
                        <input type="text" name="brand_logo_url" value="{{ $settings->brand_logo_url }}" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Primary Color</label>
                        <input type="color" name="brand_primary_color" value="{{ $settings->brand_primary_color }}" class="w-full h-9 rounded-lg border border-slate-300 dark:border-slate-700 cursor-pointer">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Accent Color</label>
                        <input type="color" name="brand_accent_color" value="{{ $settings->brand_accent_color }}" class="w-full h-9 rounded-lg border border-slate-300 dark:border-slate-700 cursor-pointer">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Sender Name</label>
                        <input type="text" name="sender_name" value="{{ $settings->sender_name }}" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Sender Email</label>
                        <input type="email" name="sender_email" value="{{ $settings->sender_email }}" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold mb-1">Reply-To Address</label>
                        <input type="email" name="reply_to_email" value="{{ $settings->reply_to_email }}" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold mb-1">Footer Text (EN)</label>
                        <input type="text" name="footer_text_en" value="{{ $settings->footer_text_en }}" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold mb-1">Footer Text (BN)</label>
                        <input type="text" name="footer_text_bn" value="{{ $settings->footer_text_bn }}" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs">
                    </div>
                </div>
            </div>

            <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-slate-800 p-6 space-y-4">
                <h2 class="text-base font-bold text-slate-900 dark:text-white border-b border-slate-200 dark:border-slate-800 pb-3">Encrypted SMTP / API Configuration</h2>

                <label class="flex items-start gap-2.5 p-3 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 text-xs cursor-pointer">
                    <input type="checkbox" name="use_db_mailer_override" value="1" {{ $settings->use_db_mailer_override ? 'checked' : '' }} class="mt-0.5 accent-violet-600">
                    <span><strong>Use these saved credentials instead of .env</strong> (all passwords &amp; API keys are encrypted with AES-256 via Laravel Crypt and never shown again).</span>
                </label>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">Driver</label>
                        <select name="mail_driver" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs font-bold">
                            @foreach(['smtp' => 'SMTP (Gmail / Custom)', 'brevo' => 'Brevo SMTP Relay', 'ses' => 'Amazon SES', 'resend' => 'Resend API', 'log' => 'Log (Testing)'] as $drv => $lbl)
                                <option value="{{ $drv }}" {{ $settings->mail_driver === $drv ? 'selected' : '' }}>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Encryption</label>
                        <select name="smtp_encryption" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs font-bold">
                            <option value="tls" {{ $settings->smtp_encryption === 'tls' ? 'selected' : '' }}>TLS (Port 587)</option>
                            <option value="ssl" {{ $settings->smtp_encryption === 'ssl' ? 'selected' : '' }}>SSL (Port 465)</option>
                            <option value="none" {{ $settings->smtp_encryption === 'none' ? 'selected' : '' }}>None</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">SMTP Host</label>
                        <input type="text" name="smtp_host" value="{{ $settings->smtp_host }}" placeholder="smtp.gmail.com" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">SMTP Port</label>
                        <input type="number" name="smtp_port" value="{{ $settings->smtp_port }}" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs font-mono">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold mb-1">SMTP Username <span class="text-[10px] text-emerald-600">(leave blank to keep existing)</span></label>
                        <input type="password" name="smtp_username" autocomplete="new-password" placeholder="Enter new username to update" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs font-mono">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold mb-1">
                            SMTP Password / App Password
                            @if($settings->hasSmtpPassword()) <span class="text-[10px] text-emerald-600 font-bold">● Encrypted &amp; Saved</span> @endif
                        </label>
                        <input type="password" name="smtp_password" autocomplete="new-password" placeholder="Leave blank to keep saved encrypted password" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs font-mono">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold mb-1">
                            API Key (Brevo / Resend)
                            @if($settings->hasApiKey()) <span class="text-[10px] text-emerald-600 font-bold">● Encrypted &amp; Saved</span> @endif
                        </label>
                        <input type="password" name="api_key" autocomplete="new-password" placeholder="Leave blank to keep saved key" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs font-mono">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold mb-1">AWS SES Region (optional)</label>
                        <input type="text" name="ses_region" value="{{ $settings->ses_region }}" placeholder="us-east-1" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs font-mono">
                    </div>
                </div>
            </div>
        </div>
        <div class="flex justify-end">
            <button type="submit" class="px-6 py-3 rounded-xl bg-violet-600 hover:bg-violet-500 text-white text-xs font-bold cursor-pointer">Save Branding &amp; Encrypted Credentials</button>
        </div>
    </form>

    <!-- ==================== TAB 5: EMAIL LOGS ==================== -->
    <div x-show="tab === 'logs'" class="space-y-4">
        <form method="GET" action="{{ route('admin.email-settings') }}" class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-slate-800 p-4 flex flex-wrap gap-3 items-end">
            <input type="hidden" name="tab" value="logs">
            <div class="flex-1 min-w-[180px]">
                <label class="block text-[10px] font-bold text-slate-500 mb-1">Search</label>
                <input type="text" name="log_search" value="{{ request('log_search') }}" placeholder="Recipient, subject, event, error..." class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-500 mb-1">Status</label>
                <select name="log_status" class="px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs font-bold">
                    <option value="all">All</option>
                    @foreach(['sent', 'pending', 'failed', 'skipped'] as $st)
                        <option value="{{ $st }}" {{ request('log_status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-500 mb-1">Recipient</label>
                <select name="log_recipient_type" class="px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-xs font-bold">
                    <option value="all">All</option>
                    @foreach(['admin', 'supplier', 'customer', 'test'] as $rt)
                        <option value="{{ $rt }}" {{ request('log_recipient_type') === $rt ? 'selected' : '' }}>{{ ucfirst($rt) }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl bg-violet-600 text-white text-xs font-bold cursor-pointer">Filter</button>
        </form>

        <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-slate-800 overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 dark:bg-slate-900/70 border-b border-slate-200 dark:border-slate-800 text-[10px] uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Time</th>
                        <th class="px-4 py-3">Event</th>
                        <th class="px-4 py-3">Recipient</th>
                        <th class="px-4 py-3">Subject</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Error</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                    @forelse($logs as $log)
                        <tr>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-500">{{ $log->created_at?->format('M d, H:i') }}</td>
                            <td class="px-4 py-3 font-mono text-[11px]">{{ $log->event_key }}</td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900 dark:text-white">{{ $log->recipient_email }}</div>
                                <span class="text-[10px] uppercase text-slate-400">{{ $log->recipient_type }} • {{ strtoupper($log->locale) }}</span>
                            </td>
                            <td class="px-4 py-3 max-w-xs truncate">{{ $log->subject }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $log->status === 'sent' ? 'bg-emerald-100 text-emerald-700' : ($log->status === 'failed' ? 'bg-rose-100 text-rose-700' : ($log->status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-slate-200 text-slate-600')) }}">
                                    {{ $log->status }} ({{ $log->attempts }})
                                </span>
                            </td>
                            <td class="px-4 py-3 max-w-[200px] truncate text-rose-600 text-[11px]" title="{{ $log->error_message }}">{{ $log->error_message ?: '—' }}</td>
                            <td class="px-4 py-3 text-right">
                                @if($log->event_key === 'auth.password_reset_otp')
                                    <span class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-[10px] font-bold text-slate-400" title="OTP codes are never stored for security">OTP Redacted</span>
                                @else
                                    <form action="{{ route('admin.email-settings.logs.resend', $log->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-violet-600 dark:bg-slate-800 hover:text-white text-[11px] font-bold transition cursor-pointer">Resend</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">No email logs recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4 border-t border-slate-200 dark:border-slate-800">{{ $logs->links() }}</div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function emailSettingsApp(cfg) {
    return {
        tab: cfg.tab || 'overview',
        previewUrl: cfg.previewUrl,
        csrfToken: cfg.csrfToken,
        eventKey: cfg.eventKey,
        subject: cfg.subject,
        heading: cfg.heading,
        body: cfg.body,
        buttonText: cfg.buttonText,
        footer: cfg.footer,
        previewMode: 'desktop',
        previewSubject: '',
        previewHtml: '',

        init() {
            if (this.eventKey) {
                this.refreshPreview();
            }
        },

        insertVar(v) {
            this.body = (this.body || '') + '{' + v + '}';
            this.refreshPreview();
        },

        async refreshPreview() {
            if (!this.eventKey) return;
            try {
                const res = await fetch(this.previewUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        event_key: this.eventKey,
                        subject: this.subject,
                        heading: this.heading,
                        body: this.body,
                        button_text: this.buttonText,
                        footer: this.footer,
                    }),
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.previewSubject = data.subject;
                    this.previewHtml = data.html;
                }
            } catch (err) {
                console.warn('Preview error:', err);
            }
        },
    };
}
</script>
@endpush
@endsection
