@extends('layouts.app')

@section('title', 'Track Order #' . $order->order_number . ' — CampusDrop')

@section('content')
@php
    $steps = [
        'pending_confirmation' => 'Order Received',
        'payment_confirmed' => 'Confirmed',
        'supplier_assigned' => 'Production Assigned',
        'production_started' => 'Processing',
        'quality_check' => 'Quality Check',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
    ];
    $statusOrder = array_keys($steps);
    $currentIdx = array_search($order->status, $statusOrder, true);
    if ($currentIdx === false) {
        $currentIdx = match ($order->status) {
            'in_production', 'fabric_sourcing' => 3,
            'ready_for_dispatch' => 4,
            default => 0,
        };
    }
    $isCancelled = $order->status === 'cancelled';
    $addr = is_array($order->shipping_address) ? $order->shipping_address : [];
@endphp
<div class="min-h-screen bg-slate-50 dark:bg-[#090D16] py-10 px-4">
    <div class="max-w-3xl mx-auto space-y-6">
        <div class="bg-white dark:bg-[#0D1320] rounded-3xl border border-slate-200 dark:border-slate-800 p-6 sm:p-8 shadow-sm space-y-6">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 dark:border-slate-800 pb-5">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-violet-600 dark:text-violet-400">Live Order Tracking</div>
                    <h1 class="text-2xl font-black text-slate-900 dark:text-white font-mono mt-1">#{{ $order->order_number }}</h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Placed on {{ $order->created_at?->format('M d, Y h:i A') }}</p>
                </div>
                <span class="px-3.5 py-1.5 rounded-full text-xs font-bold border {{ $order->status_color }}">
                    {{ $order->formatted_status }}
                </span>
            </div>

            @if($isCancelled)
                <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/30 text-sm text-rose-700 dark:text-rose-300 font-semibold">
                    This order has been cancelled. Contact support if you have any questions.
                </div>
            @else
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    @foreach(['Order Received', 'Assigned', 'Processing', 'Shipped / Delivered'] as $i => $stageLabel)
                        @php
                            $done = match ($i) {
                                0 => $currentIdx >= 0,
                                1 => $currentIdx >= 2,
                                2 => $currentIdx >= 3,
                                3 => $currentIdx >= 5,
                            };
                        @endphp
                        <div class="p-3 rounded-2xl border text-center {{ $done ? 'bg-violet-50 border-violet-300 text-violet-800 dark:bg-violet-500/15 dark:border-violet-500/40 dark:text-violet-200' : 'bg-slate-50 border-slate-200 text-slate-400 dark:bg-slate-900/50 dark:border-slate-800' }}">
                            <div class="text-xs font-black">{{ $done ? '✓' : '○' }} Step {{ $i + 1 }}</div>
                            <div class="text-[11px] font-semibold mt-0.5">{{ $stageLabel }}</div>
                        </div>
                    @endforeach
                </div>
            @endif

            <!-- Order Items (ZERO supplier data exposed) -->
            <div class="space-y-3">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Ordered Items</h2>
                <div class="divide-y divide-slate-200 dark:divide-slate-800 border border-slate-200 dark:border-slate-800 rounded-2xl overflow-hidden">
                    @foreach($order->items as $item)
                        <div class="p-4 flex items-center justify-between gap-4 bg-white dark:bg-[#0D1320]">
                            <div>
                                <div class="text-sm font-bold text-slate-900 dark:text-white">{{ $item->product?->name ?? 'Custom Merchandise' }}</div>
                                <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                    Qty: {{ $item->quantity }} pcs
                                    @if($item->size) &bull; Size: {{ $item->size }} @endif
                                </div>
                            </div>
                            <div class="text-sm font-mono font-bold text-slate-900 dark:text-white">
                                BDT {{ number_format((float) $item->total_price, 2) }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Totals & Masked Delivery Summary -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-800 text-xs space-y-1">
                    <div class="font-bold text-slate-900 dark:text-white mb-1.5">Delivery Summary</div>
                    <div class="text-slate-600 dark:text-slate-300">{{ $addr['city'] ?? 'Dhaka' }}</div>
                    @if(!empty($addr['delivery_zone']))
                        <div class="text-slate-500 dark:text-slate-400">{{ $addr['delivery_zone'] }}</div>
                    @endif
                    @if($order->shipment?->tracking_number)
                        <div class="mt-2 pt-2 border-t border-slate-200 dark:border-slate-800 font-mono text-violet-700 dark:text-cyan-400">
                            Courier: {{ $order->shipment->courier_name }}<br>
                            Tracking #: {{ $order->shipment->tracking_number }}
                        </div>
                    @endif
                </div>
                <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-800 text-xs space-y-1.5">
                    <div class="flex justify-between"><span class="text-slate-500">Subtotal</span><span class="font-mono font-semibold">BDT {{ number_format((float) $order->subtotal, 2) }}</span></div>
                    @if((float) $order->discount > 0)
                        <div class="flex justify-between text-emerald-600"><span>Discount</span><span class="font-mono font-semibold">-BDT {{ number_format((float) $order->discount, 2) }}</span></div>
                    @endif
                    <div class="flex justify-between"><span class="text-slate-500">Delivery</span><span class="font-mono font-semibold">{{ (float) $order->shipping_fee > 0 ? 'BDT ' . number_format((float) $order->shipping_fee, 2) : 'FREE' }}</span></div>
                    <div class="flex justify-between pt-2 border-t border-slate-200 dark:border-slate-800 text-sm font-black text-slate-900 dark:text-white">
                        <span>Total</span>
                        <span class="font-mono text-violet-700 dark:text-cyan-300">BDT {{ number_format((float) $order->total, 2) }}</span>
                    </div>
                </div>
            </div>

            <!-- Customer-Safe Status Timeline (no supplier name leaked) -->
            <div class="space-y-3 pt-2">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Order Timeline</h2>
                <div class="space-y-2.5">
                    @foreach($order->statusHistories as $hist)
                        @php
                            $safeComment = preg_replace('/\b(Assigned to manufacturer|production status updated by supplier).*$/i', 'Production update recorded by CampusDrop.', (string) $hist->comment);
                        @endphp
                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 flex items-start justify-between gap-3 text-xs">
                            <div>
                                <div class="font-bold text-slate-900 dark:text-white">{{ ucwords(str_replace('_', ' ', $hist->status)) }}</div>
                                <div class="text-slate-500 dark:text-slate-400 mt-0.5">{{ $safeComment }}</div>
                            </div>
                            <div class="text-[11px] text-slate-400 whitespace-nowrap">{{ $hist->created_at?->format('M d, h:i A') }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
