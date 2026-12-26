@extends('layouts.customer')

@section('title', 'My Orders — CampusDrop')
@section('page-title', 'My Orders & Shipments')

@section('content')
<div class="space-y-6">

    <!-- Page Header Card -->
    <div class="bg-white dark:bg-[#0D1320] rounded-2xl border border-slate-200 dark:border-slate-800/80 p-6 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black font-display text-slate-900 dark:text-white">My Orders &amp; Shipments</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Track garment production stages, verify delivery status, and download invoices.</p>
        </div>
        <a href="{{ route('products.index') }}" class="px-4 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-500 text-white font-bold text-xs shadow-sm transition inline-flex items-center gap-1.5 self-start sm:self-auto">
            <span>+ Order New Merch</span>
        </a>
    </div>

    <!-- Orders Table -->
    <div class="bg-white dark:bg-[#0D1320] rounded-2xl border border-slate-200 dark:border-slate-800/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400 bg-slate-50 dark:bg-slate-900/70 border-b border-slate-200 dark:border-slate-800">
                    <tr>
                        <th class="p-4 font-bold">Order Ref</th>
                        <th class="p-4 font-bold">Date</th>
                        <th class="p-4 font-bold">Items</th>
                        <th class="p-4 font-bold">Total (BDT)</th>
                        <th class="p-4 font-bold">Payment</th>
                        <th class="p-4 font-bold">Production Status</th>
                        <th class="p-4 font-bold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                    @forelse($orders as $ord)
                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/30 transition">
                        <td class="p-4 font-mono font-bold text-cyan-700 dark:text-cyan-400">
                            <a href="{{ route('orders.show', $ord->id) }}" class="hover:underline">{{ $ord->order_number }}</a>
                        </td>
                        <td class="p-4 text-slate-500 dark:text-slate-400 whitespace-nowrap">{{ $ord->created_at->format('M d, Y') }}</td>
                        <td class="p-4 text-slate-900 dark:text-white font-medium">
                            @foreach($ord->items as $it)
                                <div>{{ $it->display_title }} ({{ $it->size }}) &times; {{ $it->quantity }}</div>
                            @endforeach
                        </td>
                        <td class="p-4 font-black text-slate-900 dark:text-white whitespace-nowrap">৳{{ number_format($ord->total) }}</td>
                        <td class="p-4">
                            <span class="capitalize text-slate-700 dark:text-slate-300 font-semibold">{{ $ord->payment_method ?? 'COD' }}</span>
                            <span class="block text-[10px] font-bold {{ $ord->payment_status === 'paid' ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">({{ strtoupper($ord->payment_status) }})</span>
                        </td>
                        <td class="p-4">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $ord->status_color }}">
                                {{ $ord->formatted_status }}
                            </span>
                        </td>
                        <td class="p-4 text-right space-x-2 whitespace-nowrap">
                            <a href="{{ route('orders.show', $ord->id) }}" class="px-3 py-1.5 rounded-lg bg-violet-600 hover:bg-violet-500 text-white font-bold text-[11px] transition">
                                Track
                            </a>
                            <a href="{{ route('orders.invoice', $ord->id) }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-semibold text-[11px] transition">
                                Invoice
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="p-12 text-center">
                            <div class="space-y-2">
                                <div class="text-2xl">📦</div>
                                <div class="text-sm font-bold text-slate-800 dark:text-slate-200">No orders found</div>
                                <p class="text-xs text-slate-500 dark:text-slate-400">Your placed custom orders and bulk shipments will appear here.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($orders->hasPages())
    <div class="pt-2">
        {{ $orders->links() }}
    </div>
    @endif
</div>
@endsection
