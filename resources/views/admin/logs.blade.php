@extends('layouts.admin')

@section('title', 'Activity & Audit Logs — Super Admin')
@section('page_title', 'Activity & Audit Logs')

@section('content')
<div class="space-y-6" x-data="{ showClearModal: false, selectedLog: null }">

    <!-- Header & Quick Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900 dark:text-white tracking-tight">System Activity &amp; Audit Logs</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                Real-time trail of logins, registrations, Google OAuth, OTP emails, orders, payments, designs, AI usage, and admin changes.
            </p>
        </div>
        <div class="flex items-center gap-2.5 shrink-0">
            <a href="{{ route('admin.logs.export', request()->only(['category', 'level'])) }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 shadow-sm transition">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                <span>Export CSV</span>
            </a>
            <button type="button" @click="showClearModal = true"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/30 text-rose-700 dark:text-rose-300 transition">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
                <span>Clear Logs</span>
            </button>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Logged Events</div>
            <div class="text-2xl font-black text-slate-900 dark:text-white mt-1">{{ number_format($stats['total']) }}</div>
        </div>
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Events Today</div>
            <div class="text-2xl font-black text-violet-600 dark:text-violet-400 mt-1">{{ number_format($stats['today']) }}</div>
        </div>
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Auth &amp; OTP Events</div>
            <div class="text-2xl font-black text-cyan-600 dark:text-cyan-400 mt-1">{{ number_format($stats['auth_otp']) }}</div>
        </div>
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Warnings &amp; Errors</div>
            <div class="text-2xl font-black text-rose-600 dark:text-rose-400 mt-1">{{ number_format($stats['warnings']) }}</div>
        </div>
    </div>

    <!-- Filters Bar -->
    @php
        $activeCat = request('category', 'all');
        $activeLevel = request('level', 'all');
        $cats = [
            'all' => 'All',
            'auth' => 'Auth',
            'otp' => 'OTP',
            'order' => 'Orders',
            'payment' => 'Payments',
            'design' => 'Designs',
            'ai' => 'AI Studio',
            'admin' => 'Admin',
        ];
    @endphp
    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 shadow-sm space-y-3">
        <!-- Category Pills -->
        <div class="flex flex-wrap items-center gap-2">
            @foreach($cats as $key => $label)
                @php
                    $cnt = $key === 'all' ? $stats['total'] : ($categoryCounts[$key] ?? 0);
                @endphp
                <a href="{{ route('admin.logs', array_merge(request()->only(['level', 'search']), ['category' => $key])) }}"
                   class="px-3 py-1.5 rounded-full text-xs font-bold transition flex items-center gap-1.5 {{ $activeCat === $key ? 'bg-violet-600 text-white shadow-sm' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700' }}">
                    <span>{{ $label }}</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $activeCat === $key ? 'bg-white/20 text-white' : 'bg-white dark:bg-slate-900 text-slate-500 dark:text-slate-400' }}">{{ $cnt }}</span>
                </a>
            @endforeach
        </div>

        <!-- Search & Severity -->
        <form method="GET" action="{{ route('admin.logs') }}" class="flex flex-col sm:flex-row gap-2.5">
            <input type="hidden" name="category" value="{{ $activeCat }}">
            <input type="text" name="search" value="{{ request('search') }}"
                   placeholder="Search by action, description, user email, or IP address..."
                   class="flex-1 px-4 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 text-sm text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:border-violet-500">
            <select name="level"
                    class="px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 text-sm text-slate-900 dark:text-white focus:outline-none focus:border-violet-500">
                <option value="all" @selected($activeLevel === 'all')>All Levels</option>
                <option value="info" @selected($activeLevel === 'info')>Info</option>
                <option value="success" @selected($activeLevel === 'success')>Success</option>
                <option value="warning" @selected($activeLevel === 'warning')>Warning</option>
                <option value="danger" @selected($activeLevel === 'danger')>Danger / Error</option>
            </select>
            <button type="submit" class="px-5 py-2 rounded-xl bg-violet-600 hover:bg-violet-500 text-white text-xs font-bold shadow-sm transition">
                Filter
            </button>
            @if(request()->hasAny(['search', 'level', 'category']))
                <a href="{{ route('admin.logs') }}" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs font-bold flex items-center justify-center hover:bg-slate-200 dark:hover:bg-slate-700 transition">
                    Reset
                </a>
            @endif
        </form>
    </div>

    <!-- Logs Table -->
    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-slate-50 dark:bg-slate-950/70 border-b border-slate-200 dark:border-slate-800 text-[10px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3 font-bold">Time</th>
                        <th class="px-4 py-3 font-bold">User</th>
                        <th class="px-4 py-3 font-bold">Category</th>
                        <th class="px-4 py-3 font-bold">Action</th>
                        <th class="px-4 py-3 font-bold">Description</th>
                        <th class="px-4 py-3 font-bold">IP Address</th>
                        <th class="px-4 py-3 font-bold text-right">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/70">
                    @forelse($logs as $log)
                        @php
                            $levelClasses = match($log->level) {
                                'success' => 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border-emerald-500/25',
                                'warning' => 'bg-amber-500/10 text-amber-800 dark:text-amber-300 border-amber-500/25',
                                'danger'  => 'bg-rose-500/10 text-rose-700 dark:text-rose-300 border-rose-500/25',
                                default   => 'bg-sky-500/10 text-sky-700 dark:text-sky-300 border-sky-500/25',
                            };
                            $catClasses = match($log->category) {
                                'auth'    => 'bg-violet-500/10 text-violet-700 dark:text-violet-300',
                                'otp'     => 'bg-cyan-500/10 text-cyan-700 dark:text-cyan-300',
                                'order'   => 'bg-indigo-500/10 text-indigo-700 dark:text-indigo-300',
                                'payment' => 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
                                'design'  => 'bg-fuchsia-500/10 text-fuchsia-700 dark:text-fuchsia-300',
                                'ai'      => 'bg-purple-500/10 text-purple-700 dark:text-purple-300',
                                'admin'   => 'bg-amber-500/10 text-amber-800 dark:text-amber-300',
                                default   => 'bg-slate-200 dark:bg-slate-800 text-slate-600 dark:text-slate-300',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition">
                            <td class="px-4 py-3 whitespace-nowrap text-slate-600 dark:text-slate-300">
                                <div class="font-semibold">{{ $log->created_at?->format('M d, H:i:s') }}</div>
                                <div class="text-[10px] text-slate-400">{{ $log->created_at?->diffForHumans() }}</div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if($log->user)
                                    <div class="font-bold text-slate-900 dark:text-white">{{ $log->user->name }}</div>
                                    <div class="text-[10px] text-slate-400">{{ $log->user->email }}</div>
                                @else
                                    <span class="text-slate-400 italic">Guest / System</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $catClasses }}">
                                    {{ $log->category }}
                                </span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-md border text-[10px] font-mono font-semibold {{ $levelClasses }}">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-slate-700 dark:text-slate-300 max-w-sm">
                                <div class="line-clamp-2">{{ $log->description }}</div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap font-mono text-[11px] text-slate-500 dark:text-slate-400">
                                {{ $log->ip_address ?? '-' }}
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <button type="button"
                                        data-log="{{ json_encode(['id' => $log->id, 'action' => $log->action, 'category' => $log->category, 'level' => $log->level, 'description' => $log->description, 'ip' => $log->ip_address, 'ua' => $log->user_agent, 'time' => $log->created_at?->toDateTimeString(), 'meta' => $log->meta]) }}"
                                        @click="selectedLog = JSON.parse($el.dataset.log)"
                                        class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-violet-100 dark:bg-slate-800 dark:hover:bg-violet-500/20 text-slate-700 dark:text-slate-300 font-semibold text-[11px] transition">
                                    View
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-slate-400">
                                No activity logs found for the selected filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">
                {{ $logs->links() }}
            </div>
        @endif
    </div>

    <!-- Detail Modal -->
    <div x-show="selectedLog" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm"
         @click.self="selectedLog = null">
        <div class="w-full max-w-lg rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-2xl p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-black text-slate-900 dark:text-white">Log Entry #<span x-text="selectedLog?.id"></span></h3>
                <button type="button" @click="selectedLog = null" class="text-slate-400 hover:text-slate-700 dark:hover:text-white">&times;</button>
            </div>
            <div class="space-y-2 text-xs text-slate-600 dark:text-slate-300">
                <div><strong class="text-slate-900 dark:text-white">Action:</strong> <code class="font-mono" x-text="selectedLog?.action"></code></div>
                <div><strong class="text-slate-900 dark:text-white">Category / Level:</strong> <span x-text="selectedLog?.category"></span> / <span x-text="selectedLog?.level"></span></div>
                <div><strong class="text-slate-900 dark:text-white">Timestamp:</strong> <span x-text="selectedLog?.time"></span></div>
                <div><strong class="text-slate-900 dark:text-white">IP Address:</strong> <code class="font-mono" x-text="selectedLog?.ip || '-'"></code></div>
                <div><strong class="text-slate-900 dark:text-white">Description:</strong> <p class="mt-0.5 text-slate-700 dark:text-slate-200" x-text="selectedLog?.description"></p></div>
                <div><strong class="text-slate-900 dark:text-white">User Agent:</strong> <p class="mt-0.5 font-mono text-[10px] break-all text-slate-500" x-text="selectedLog?.ua || '-'"></p></div>
                <template x-if="selectedLog?.meta">
                    <div>
                        <strong class="text-slate-900 dark:text-white">Metadata (redacted):</strong>
                        <pre class="mt-1 p-3 rounded-xl bg-slate-100 dark:bg-slate-950 font-mono text-[11px] overflow-x-auto" x-text="JSON.stringify(selectedLog?.meta, null, 2)"></pre>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <!-- Clear Logs Modal -->
    <div x-show="showClearModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm"
         @click.self="showClearModal = false">
        <div class="w-full max-w-md rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-2xl p-6 space-y-4">
            <h3 class="text-base font-black text-slate-900 dark:text-white">Clear Activity Logs</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">Choose how far back to prune old logs. This action cannot be undone.</p>
            <form method="POST" action="{{ route('admin.logs.clear') }}" class="space-y-4">
                @csrf
                @method('DELETE')
                <select name="older_than_days" class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 text-sm text-slate-900 dark:text-white">
                    <option value="30">Older than 30 days</option>
                    <option value="7">Older than 7 days</option>
                    <option value="1">Older than 1 day</option>
                    <option value="0">Delete ALL logs</option>
                </select>
                <div class="flex items-center justify-end gap-2">
                    <button type="button" @click="showClearModal = false" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-bold">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold">Confirm Clear</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
