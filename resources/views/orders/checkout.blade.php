@extends('layouts.app')

@section('title', 'Complete Your Order — CampusDrop')

@section('content')
<div class="min-h-screen bg-slate-50 dark:bg-[#090D16] text-slate-900 dark:text-slate-100 py-8 sm:py-12 transition-colors duration-200" x-data="checkoutApp(window.__cdCheckoutConfig)">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-200 dark:border-slate-800/80 pb-6">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-violet-100 dark:bg-violet-500/15 border border-violet-200 dark:border-violet-500/30 text-[11px] font-bold uppercase tracking-wider text-violet-700 dark:text-violet-300 mb-2">
                    <span class="w-2 h-2 rounded-full bg-violet-500 animate-pulse"></span>
                    <span>Order Finalization</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black font-display text-slate-900 dark:text-white">
                    Checkout &amp; Production Dispatch
                </h1>
            </div>
            <div class="flex items-center gap-2">
                <span class="px-3 py-1.5 rounded-full bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 text-emerald-700 dark:text-emerald-300 text-xs font-bold flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                    Direct Production Queue
                </span>
            </div>
        </div>

        <form action="{{ route('orders.store') }}" method="POST" @submit="validateBeforeSubmit($event)" class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            @csrf

            <!-- Hidden Inputs for Product / Customization -->
            <input type="hidden" name="product_id" value="{{ $product->id }}">
            <input type="hidden" name="size" value="{{ $selectedSize }}">
            <input type="hidden" name="color" value="{{ $selectedColor }}">
            <input type="hidden" name="quantity" :value="quantity" value="{{ old('quantity', $quantity) }}">
            <input type="hidden" name="delivery_zone" :value="deliveryZone" value="{{ old('delivery_zone', 'campus') }}">
            <input type="hidden" name="payment_method" value="cod">
            <input type="hidden" name="print_method" value="{{ $printMethod }}">
            <input type="hidden" name="print_locations" value="{{ $printLocations }}">

            @if($customization)
                <input type="hidden" name="customization_id" value="{{ $customization->id }}">
            @endif
            @if($design)
                <input type="hidden" name="design_id" value="{{ $design->id }}">
            @endif

            <!-- Left Form: Shipping Details & Payment Option -->
            <div class="lg:col-span-7 space-y-6">

                <!-- 1. Delivery Area Selector -->
                <div class="bg-white dark:bg-[#0D1320] p-6 sm:p-7 rounded-3xl border border-slate-200 dark:border-slate-800 space-y-4 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 dark:border-slate-800/80 pb-3">
                        <div>
                            <h3 class="font-bold text-slate-900 dark:text-white text-base flex items-center gap-2">
                                <span class="w-7 h-7 rounded-lg bg-violet-100 dark:bg-violet-500/20 text-violet-600 dark:text-violet-300 flex items-center justify-center text-xs font-black">1</span>
                                Select Delivery Area
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Delivery fee is calculated automatically based on your destination.</p>
                        </div>
                        <template x-if="isFreeShipping">
                            <span class="px-2.5 py-1 rounded-full bg-emerald-100 dark:bg-emerald-500/15 border border-emerald-200 dark:border-emerald-500/30 text-emerald-700 dark:text-emerald-300 font-bold text-[11px]">
                                Free Delivery Unlocked
                            </span>
                        </template>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <!-- Option 1: Campus Delivery -->
                        <label @click="setDeliveryZone('campus')"
                               :class="deliveryZone === 'campus' ? 'border-violet-500 bg-violet-50 dark:bg-violet-950/30 ring-2 ring-violet-500/20' : 'border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/60 hover:border-slate-300 dark:hover:border-slate-700'"
                               class="p-4 rounded-2xl border cursor-pointer flex flex-col justify-between transition-all duration-200">
                            <div class="flex items-start justify-between gap-2">
                                <div class="w-9 h-9 rounded-xl bg-violet-100 dark:bg-violet-600/20 border border-violet-200 dark:border-violet-500/30 flex items-center justify-center text-sm shrink-0">
                                    🎓
                                </div>
                                <span class="text-xs font-black font-mono" :class="isFreeShipping ? 'text-emerald-600 dark:text-emerald-400' : 'text-violet-700 dark:text-violet-300'">
                                    <span x-show="isFreeShipping">FREE</span>
                                    <span x-show="!isFreeShipping">৳<span x-text="shippingCampus.toFixed(2)"></span></span>
                                </span>
                            </div>
                            <div class="mt-3">
                                <span class="block font-bold text-slate-900 dark:text-white text-xs">Campus Delivery</span>
                                <span class="block text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Inside Dhaka Campus / Hall</span>
                            </div>
                        </label>

                        <!-- Option 2: Inside Dhaka -->
                        <label @click="setDeliveryZone('inside_dhaka')"
                               :class="deliveryZone === 'inside_dhaka' ? 'border-violet-500 bg-violet-50 dark:bg-violet-950/30 ring-2 ring-violet-500/20' : 'border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/60 hover:border-slate-300 dark:hover:border-slate-700'"
                               class="p-4 rounded-2xl border cursor-pointer flex flex-col justify-between transition-all duration-200">
                            <div class="flex items-start justify-between gap-2">
                                <div class="w-9 h-9 rounded-xl bg-indigo-100 dark:bg-indigo-600/20 border border-indigo-200 dark:border-indigo-500/30 flex items-center justify-center text-sm shrink-0">
                                    🏠
                                </div>
                                <span class="text-xs font-black font-mono" :class="isFreeShipping ? 'text-emerald-600 dark:text-emerald-400' : 'text-indigo-700 dark:text-indigo-300'">
                                    <span x-show="isFreeShipping">FREE</span>
                                    <span x-show="!isFreeShipping">৳<span x-text="shippingInside.toFixed(2)"></span></span>
                                </span>
                            </div>
                            <div class="mt-3">
                                <span class="block font-bold text-slate-900 dark:text-white text-xs">Inside Dhaka</span>
                                <span class="block text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Home / Hostel Delivery</span>
                            </div>
                        </label>

                        <!-- Option 3: Outside Dhaka -->
                        <label @click="setDeliveryZone('outside_dhaka')"
                               :class="deliveryZone === 'outside_dhaka' ? 'border-violet-500 bg-violet-50 dark:bg-violet-950/30 ring-2 ring-violet-500/20' : 'border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/60 hover:border-slate-300 dark:hover:border-slate-700'"
                               class="p-4 rounded-2xl border cursor-pointer flex flex-col justify-between transition-all duration-200">
                            <div class="flex items-start justify-between gap-2">
                                <div class="w-9 h-9 rounded-xl bg-cyan-100 dark:bg-cyan-600/20 border border-cyan-200 dark:border-cyan-500/30 flex items-center justify-center text-sm shrink-0">
                                    🚚
                                </div>
                                <span class="text-xs font-black font-mono" :class="isFreeShipping ? 'text-emerald-600 dark:text-emerald-400' : 'text-cyan-700 dark:text-cyan-300'">
                                    <span x-show="isFreeShipping">FREE</span>
                                    <span x-show="!isFreeShipping">৳<span x-text="shippingOutside.toFixed(2)"></span></span>
                                </span>
                            </div>
                            <div class="mt-3">
                                <span class="block font-bold text-slate-900 dark:text-white text-xs">Outside Dhaka</span>
                                <span class="block text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">All 64 Districts Courier</span>
                            </div>
                        </label>
                    </div>

                    <template x-if="isFreeShipping">
                        <div class="p-3 rounded-2xl bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 text-emerald-700 dark:text-emerald-300 text-xs flex items-center gap-2">
                            <span>🎉</span>
                            <span><strong>Free Delivery Applied:</strong> You qualify for 100% free delivery on this order!</span>
                        </div>
                    </template>
                </div>

                <!-- 2. Delivery Address -->
                <div class="bg-white dark:bg-[#0D1320] p-6 sm:p-7 rounded-3xl border border-slate-200 dark:border-slate-800 space-y-4 shadow-sm">
                    <div class="flex items-center justify-between gap-2 border-b border-slate-100 dark:border-slate-800/80 pb-3">
                        <h3 class="font-bold text-slate-900 dark:text-white text-base flex items-center gap-2">
                            <span class="w-7 h-7 rounded-lg bg-cyan-100 dark:bg-cyan-500/20 text-cyan-700 dark:text-cyan-300 flex items-center justify-center text-xs font-black">2</span>
                            Recipient &amp; Dispatch Address
                        </h3>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400 font-medium">
                            <span class="text-rose-500 font-bold">*</span> Required fields
                        </span>
                    </div>

                    @if($errors->any())
                        <div class="p-3 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-700 dark:text-rose-300 text-xs">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <div>
                        @php
                            $cleanName = trim(preg_replace('/\s*\([^)]*\)/', '', $user->name));
                            $userRole = str_replace('_', ' ', $user->role ?? 'Customer');
                        @endphp
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Recipient Full Name <span class="text-rose-500 font-bold">*</span></label>
                        <input type="text" name="full_name" required value="{{ old('full_name', $cleanName) }}" placeholder="e.g. Farhan Kabir"
                               class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:border-violet-500 focus:ring-2 focus:ring-violet-500/20 focus:outline-none transition">

                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1.5 flex items-center gap-1.5 select-none pointer-events-none">
                            <span class="inline-block w-2 h-2 rounded-full bg-violet-500"></span>
                            <span>Account Role:</span>
                            <span class="px-2 py-0.5 rounded-md bg-violet-100 dark:bg-violet-500/15 border border-violet-200 dark:border-violet-500/30 text-violet-700 dark:text-violet-300 font-bold uppercase tracking-wider text-[10px]">
                                {{ $userRole }}
                            </span>
                            <span class="text-slate-400 dark:text-slate-500 text-[10px]">(Verified Account)</span>
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Phone Number <span class="text-rose-500 font-bold">*</span></label>
                            <input type="tel" name="phone" required x-model="phone" @input="phoneTouched = true"
                                   maxlength="14"
                                   pattern="(01[3-9][0-9]{8}|\+8801[3-9][0-9]{8})"
                                   placeholder="01XXXXXXXXX or +8801XXXXXXXXX"
                                   :class="phoneTouched && phoneError ? 'border-rose-500 focus:border-rose-500 focus:ring-rose-500/20' : (phone.length > 0 && !phoneError ? 'border-emerald-500 focus:border-emerald-500 focus:ring-emerald-500/20' : 'border-slate-300 dark:border-slate-700 focus:border-violet-500 focus:ring-violet-500/20')"
                                   class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:ring-2 focus:outline-none transition font-mono">
                            <p x-show="phoneTouched && phoneError" x-cloak class="mt-1 text-[11px] font-semibold text-rose-600 dark:text-rose-400" x-text="phoneError"></p>
                            <p x-show="phone.length > 0 && !phoneError" x-cloak class="mt-1 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">✓ Valid Bangladesh mobile number</p>
                            <p x-show="!phoneTouched && !phoneError" class="mt-1 text-[10px] text-slate-400">Format: 01XXXXXXXXX (11 digits) or +8801XXXXXXXXX (14 chars)</p>
                            @error('phone')
                                <p class="mt-1 text-[11px] font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">University Campus <span class="text-slate-400 font-normal">(Optional)</span></label>
                            <input type="text" name="university" value="{{ old('university', $user->university?->name ?? 'Northern University Bangladesh (NUB)') }}" placeholder="e.g. NUB, DU, BUET, NSU"
                                   class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:border-violet-500 focus:ring-2 focus:ring-violet-500/20 focus:outline-none transition">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Hall / Hostel / Street Address <span class="text-rose-500 font-bold">*</span></label>
                            <input type="text" name="hall_or_hostel" required value="{{ old('hall_or_hostel') }}" placeholder="e.g. Shahidullah Hall Room 312 or House 45, Road 7"
                                   class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:border-violet-500 focus:ring-2 focus:ring-violet-500/20 focus:outline-none transition">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">City / District <span class="text-rose-500 font-bold">*</span></label>
                            <input type="text" name="city" required x-model="city" placeholder="e.g. Dhaka"
                                   class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:border-violet-500 focus:ring-2 focus:ring-violet-500/20 focus:outline-none transition">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Special Delivery Instructions (Optional)</label>
                        <textarea name="notes" rows="2" placeholder="e.g. Call before delivery, deliver after 4 PM, leave at reception..."
                                  class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-xs focus:border-violet-500 focus:ring-2 focus:ring-violet-500/20 focus:outline-none transition"></textarea>
                    </div>
                </div>

                <!-- 3. Payment Method Options -->
                <div class="bg-white dark:bg-[#0D1320] p-6 sm:p-7 rounded-3xl border border-slate-200 dark:border-slate-800 space-y-4 shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800/80 pb-3">
                        <div>
                            <h3 class="font-bold text-slate-900 dark:text-white text-base flex items-center gap-2">
                                <span class="w-7 h-7 rounded-lg bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 flex items-center justify-center text-xs font-black">3</span>
                                Select Payment Method
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Cash on Delivery is active. Online gateways are launching soon.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <!-- Cash on Delivery (Active) -->
                        <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/25 border-2 border-emerald-500/80 ring-1 ring-emerald-500/30 relative shadow-xs">
                            <div class="flex items-center justify-between">
                                <span class="font-black text-emerald-700 dark:text-emerald-400 text-sm flex items-center gap-1.5">
                                    <span>💵</span> Cash on Delivery
                                </span>
                                <span class="w-5 h-5 rounded-full bg-emerald-500 flex items-center justify-center text-white text-xs font-black">
                                    ✓
                                </span>
                            </div>
                            <span class="text-slate-600 dark:text-slate-300 text-[11px] block mt-2 font-medium">
                                Pay securely upon campus delivery or courier receipt
                            </span>
                            <div class="mt-2.5 flex items-center gap-1.5 text-[10px] text-emerald-700 dark:text-emerald-400 font-bold uppercase tracking-wider">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                                Active &amp; Recommended
                            </div>
                        </div>

                        <!-- bKash -->
                        <div @click="showComingSoon('bKash')"
                             class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-800 hover:border-pink-400 dark:hover:border-pink-500/40 cursor-pointer flex flex-col justify-between transition group opacity-80 hover:opacity-100">
                            <div class="flex items-center justify-between">
                                <span class="font-black text-pink-600 dark:text-pink-400 text-sm">bKash</span>
                                <span class="px-2 py-0.5 rounded-full bg-pink-100 dark:bg-pink-500/10 border border-pink-200 dark:border-pink-500/30 text-pink-700 dark:text-pink-300 font-bold text-[10px] uppercase tracking-wider">
                                    Coming Soon
                                </span>
                            </div>
                            <span class="text-slate-500 dark:text-slate-400 text-[10px] mt-2">Instant Merchant Verification</span>
                            <span class="text-pink-600 dark:text-pink-400 text-[10px] font-semibold mt-1 group-hover:underline">Click for details &rarr;</span>
                        </div>

                        <!-- Nagad -->
                        <div @click="showComingSoon('Nagad')"
                             class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-800 hover:border-orange-400 dark:hover:border-orange-500/40 cursor-pointer flex flex-col justify-between transition group opacity-80 hover:opacity-100">
                            <div class="flex items-center justify-between">
                                <span class="font-black text-orange-600 dark:text-orange-400 text-sm">Nagad</span>
                                <span class="px-2 py-0.5 rounded-full bg-orange-100 dark:bg-orange-500/10 border border-orange-200 dark:border-orange-500/30 text-orange-700 dark:text-orange-300 font-bold text-[10px] uppercase tracking-wider">
                                    Coming Soon
                                </span>
                            </div>
                            <span class="text-slate-500 dark:text-slate-400 text-[10px] mt-2">Secure Mobile Banking</span>
                            <span class="text-orange-600 dark:text-orange-400 text-[10px] font-semibold mt-1 group-hover:underline">Click for details &rarr;</span>
                        </div>

                        <!-- SSLCommerz -->
                        <div @click="showComingSoon('SSLCommerz (Cards & Net Banking)')"
                             class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-800 hover:border-blue-400 dark:hover:border-blue-500/40 cursor-pointer flex flex-col justify-between transition group opacity-80 hover:opacity-100">
                            <div class="flex items-center justify-between">
                                <span class="font-black text-blue-600 dark:text-blue-400 text-sm">SSLCommerz</span>
                                <span class="px-2 py-0.5 rounded-full bg-blue-100 dark:bg-blue-500/10 border border-blue-200 dark:border-blue-500/30 text-blue-700 dark:text-blue-300 font-bold text-[10px] uppercase tracking-wider">
                                    Coming Soon
                                </span>
                            </div>
                            <span class="text-slate-500 dark:text-slate-400 text-[10px] mt-2">Visa / Mastercard / AMEX / Net Banking</span>
                            <span class="text-blue-600 dark:text-blue-400 text-[10px] font-semibold mt-1 group-hover:underline">Click for details &rarr;</span>
                        </div>
                    </div>

                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-800 text-[11px] text-slate-600 dark:text-slate-400 flex items-center gap-2">
                        <span class="text-emerald-600 dark:text-emerald-400 text-sm">🛡️</span>
                        <span>Zero upfront risk. Inspect your custom apparel upon delivery before paying.</span>
                    </div>
                </div>

            </div>

            <!-- Right Column: Order Summary & Coupon -->
            <div class="lg:col-span-5 space-y-6">
                <div class="bg-white dark:bg-[#0D1320] p-6 sm:p-7 rounded-3xl border border-slate-200 dark:border-slate-800 space-y-6 sticky top-24 shadow-lg dark:shadow-2xl">
                    <h3 class="font-bold text-slate-900 dark:text-white text-base flex items-center justify-between">
                        <span>Order Summary</span>
                        <span class="text-xs px-2.5 py-0.5 rounded-full bg-violet-100 dark:bg-violet-600/20 text-violet-700 dark:text-violet-300 border border-violet-200 dark:border-violet-500/30 font-bold font-mono">
                            <span x-text="quantity">{{ $quantity }}</span> <span x-text="quantity > 1 ? 'Items' : 'Item'">{{ $quantity > 1 ? 'Items' : 'Item' }}</span>
                        </span>
                    </h3>

                    @if(!empty($qtyClampedFrom))
                        <div class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 text-amber-800 dark:text-amber-300 text-[11px] font-medium">
                            Minimum order quantity is <strong>{{ $minOrderQty }} pcs</strong>. Your quantity was automatically adjusted from {{ $qtyClampedFrom }} to {{ $minOrderQty }}.
                        </div>
                    @endif

                    @php
                        $previewUrl = $customization
                            ? $customization->front_mockup_url
                            : ($product->featured_image_url ?? $product->featured_image);
                    @endphp
                    <div class="flex items-center gap-4 pb-4 border-b border-slate-200 dark:border-slate-800/80">
                        <div class="w-24 h-24 rounded-2xl overflow-hidden bg-slate-100 dark:bg-slate-950/90 shrink-0 border-2 border-violet-500/40 shadow-sm relative group flex items-center justify-center">
                            <img src="{{ $previewUrl }}"
                                 alt="Custom Front Design"
                                 class="w-full h-full object-contain p-1.5 group-hover:scale-105 transition duration-300"
                                 onerror="this.onerror=null; this.src='{{ $product->featured_image_url ?? $product->featured_image ?? 'https://placehold.co/400x400/f1f5f9/6366f1?text=Merch+Preview' }}';">
                            <div class="cd-on-dark absolute bottom-0 inset-x-0 bg-slate-900/75 py-0.5 text-center text-[9px] text-white font-bold uppercase tracking-wider">
                                Front View
                            </div>
                        </div>

                        <div class="flex-1 min-w-0">
                            <h4 class="font-bold text-slate-900 dark:text-white text-sm truncate">{{ $customization?->title ?? $product->name }}</h4>
                            <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 flex flex-wrap items-center gap-x-2 gap-y-1">
                                <span>Size: <strong class="text-slate-900 dark:text-white">{{ $selectedSize }}</strong></span>
                                <span>&bull;</span>
                                <span class="flex items-center gap-1">
                                    Color:
                                    <span class="inline-block w-2.5 h-2.5 rounded-full border border-slate-400 dark:border-slate-600" style="background-color: {{ \App\Services\ColorConverter::resolveHex($selectedColor) }}"></span>
                                    <strong class="text-slate-900 dark:text-white font-mono">{{ \App\Services\ColorConverter::formatCmyk($selectedColor) }}</strong>
                                </span>
                            </div>
                            @if(!empty($selectedFabric))
                                <div class="text-[10px] text-cyan-800 dark:text-cyan-300 font-semibold mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-cyan-50 dark:bg-cyan-950/40 border border-cyan-200 dark:border-cyan-800/40">
                                    <span>🧵</span> {{ $selectedFabric }}
                                </div>
                            @endif
                            <div class="text-xs text-violet-700 dark:text-cyan-400 font-bold mt-1.5 font-mono">
                                <span x-text="quantity">{{ $quantity }}</span> &times; BDT <span x-text="computedPricing.unitPrice.toFixed(2)">{{ number_format($unitPrice, 2) }}</span>
                                <span class="text-[10px] font-semibold ml-1 px-1.5 py-0.5 rounded {{ $isCustomOrder ? 'bg-violet-100 text-violet-700 dark:bg-violet-500/20 dark:text-violet-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' }}">
                                    {{ $isCustomOrder ? 'Custom Edited' : 'Plain Garment' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Live Order Quantity Stepper (Admin-Controlled MOQ) -->
                    <div class="flex items-center justify-between gap-3 p-3 rounded-2xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800">
                        <div>
                            <div class="text-xs font-bold text-slate-800 dark:text-slate-200">Order Quantity <span class="text-rose-500 font-bold">*</span></div>
                            <div class="text-[10px] text-slate-500 dark:text-slate-400">Minimum order: <strong class="text-violet-600 dark:text-violet-300">{{ $minOrderQty }} pcs</strong></div>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button"
                                    @click="decrementQty()"
                                    :disabled="quantity <= minOrderQty"
                                    class="w-8 h-8 rounded-lg bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-black text-sm hover:bg-slate-100 dark:hover:bg-slate-700 disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer">&minus;</button>
                            <input type="number"
                                   :min="minOrderQty"
                                   max="500"
                                   x-model.number="quantity"
                                   @change="clampQty()"
                                   @blur="clampQty()"
                                   class="w-16 h-8 px-2 rounded-lg bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white text-xs text-center font-mono font-bold focus:border-violet-500 focus:outline-none">
                            <button type="button"
                                    @click="incrementQty()"
                                    :disabled="quantity >= 500"
                                    class="w-8 h-8 rounded-lg bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-black text-sm hover:bg-slate-100 dark:hover:bg-slate-700 disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer">+</button>
                        </div>
                    </div>

                    <!-- Promotional Coupon -->
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">
                            Promotional Coupon Code
                        </label>
                        <div class="flex gap-2">
                            <input type="text"
                                   name="coupon_code"
                                   x-model="couponCode"
                                   @keydown.enter.prevent="applyCoupon()"
                                   :disabled="couponApplied"
                                   placeholder="Enter coupon code"
                                   class="flex-1 px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-xs uppercase font-mono tracking-wider focus:border-violet-500 focus:outline-none disabled:opacity-50 transition">

                            <template x-if="!couponApplied">
                                <button type="button"
                                        @click="applyCoupon()"
                                        :disabled="loadingCoupon || !couponCode.trim()"
                                        class="px-4 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-500 disabled:opacity-40 text-white font-bold text-xs shadow-sm transition flex items-center gap-1.5 cursor-pointer">
                                    <span x-show="loadingCoupon" class="w-3 h-3 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                                    <span>Apply</span>
                                </button>
                            </template>

                            <template x-if="couponApplied">
                                <button type="button"
                                        @click="removeCoupon()"
                                        class="px-3.5 py-2.5 rounded-xl bg-rose-100 hover:bg-rose-200 dark:bg-rose-950/60 dark:hover:bg-rose-900 text-rose-700 dark:text-rose-300 font-bold text-xs border border-rose-200 dark:border-rose-800/40 transition cursor-pointer">
                                    Remove
                                </button>
                            </template>
                        </div>

                        <div x-show="couponMessage"
                             x-text="couponMessage"
                             :class="couponApplied ? 'text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-500/10 border-emerald-200 dark:border-emerald-500/30' : 'text-rose-700 dark:text-rose-400 bg-rose-50 dark:bg-rose-500/10 border-rose-200 dark:border-rose-500/30'"
                             class="text-xs p-2.5 rounded-xl border font-medium mt-1">
                        </div>
                    </div>

                    <!-- Price Calculations Breakdown -->
                    <div class="space-y-2 text-xs pt-3 border-t border-slate-200 dark:border-slate-800/80">
                        <div class="flex items-center justify-between text-slate-600 dark:text-slate-400">
                            <span>Plain Fabric Base:</span>
                            <span class="font-bold text-slate-900 dark:text-white font-mono">BDT <span x-text="computedPricing.basePlain.toFixed(2)"></span> / pc</span>
                        </div>

                        <div x-show="computedPricing.fabricAddon > 0" class="flex items-center justify-between text-slate-600 dark:text-slate-400">
                            <span>Fabric Add-on:</span>
                            <span class="font-bold text-slate-900 dark:text-white font-mono">+BDT <span x-text="computedPricing.fabricAddon.toFixed(2)"></span> / pc</span>
                        </div>

                        <template x-if="isCustomOrder">
                            <div class="space-y-1.5 py-2 my-1 border-y border-dashed border-slate-200 dark:border-slate-800/80">
                                <div x-show="computedPricing.discountPct > 0" class="flex items-center justify-between text-violet-700 dark:text-violet-400 font-semibold">
                                    <span>Bulk Discount (<span x-text="computedPricing.discountPct"></span>% off base):</span>
                                    <span class="font-mono font-bold">BDT <span x-text="computedPricing.discountedGarment.toFixed(2)"></span> / pc</span>
                                </div>
                                <div class="flex items-center justify-between text-slate-600 dark:text-slate-400">
                                    <span>Print Fee (<span x-text="printLocations === 2 ? 'Front + Back' : 'One Side'"></span>):</span>
                                    <span class="font-bold text-slate-900 dark:text-white font-mono">+BDT <span x-text="computedPricing.printUnit.toFixed(2)"></span> / pc</span>
                                </div>
                                <div class="flex items-center justify-between text-slate-600 dark:text-slate-400">
                                    <span>Handling / Extra Charge:</span>
                                    <span class="font-bold text-slate-900 dark:text-white font-mono">+BDT <span x-text="computedPricing.handlingUnit.toFixed(2)"></span> / pc</span>
                                </div>
                                <div class="flex items-center justify-between text-slate-600 dark:text-slate-400">
                                    <span>Platform Fee (<span x-text="computedPricing.platformPct"></span>%):</span>
                                    <span class="font-bold text-slate-900 dark:text-white font-mono">+BDT <span x-text="computedPricing.platformFee.toFixed(2)"></span></span>
                                </div>
                            </div>
                        </template>

                        <div class="flex items-center justify-between text-slate-600 dark:text-slate-400">
                            <span>Subtotal (<span x-text="quantity">{{ $quantity }}</span> <span x-text="quantity > 1 ? 'items' : 'item'">{{ $quantity > 1 ? 'items' : 'item' }}</span>):</span>
                            <span class="font-bold text-slate-900 dark:text-white font-mono">BDT <span x-text="subtotal.toFixed(2)"></span></span>
                        </div>

                        <div x-show="discount > 0" class="flex items-center justify-between text-emerald-700 dark:text-emerald-400 font-semibold">
                            <span class="flex items-center gap-1">
                                <span>🏷️</span> Coupon Discount:
                            </span>
                            <span class="font-mono font-bold">-BDT <span x-text="discount.toFixed(2)"></span></span>
                        </div>

                        <div class="flex items-center justify-between text-slate-600 dark:text-slate-400">
                            <span class="flex items-center gap-1">
                                <span>🚚</span> Delivery Charge:
                                <span class="text-[10px] text-slate-400 dark:text-slate-500" x-text="'(' + zoneLabel + ')'"></span>
                            </span>
                            <span class="font-mono font-bold" :class="effectiveDeliveryFee === 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-900 dark:text-white'">
                                <span x-show="effectiveDeliveryFee === 0">FREE</span>
                                <span x-show="effectiveDeliveryFee > 0">BDT <span x-text="effectiveDeliveryFee.toFixed(2)"></span></span>
                            </span>
                        </div>

                        <div class="flex items-center justify-between pt-3 border-t border-slate-200 dark:border-slate-800/80">
                            <div>
                                <span class="text-xs font-bold text-slate-900 dark:text-white block">Estimated Total:</span>
                                <span class="text-[10px] text-slate-500 dark:text-slate-400">VAT Included &bull; Pay on Delivery</span>
                            </div>
                            <span class="text-2xl font-black text-violet-700 dark:text-cyan-300 font-mono tracking-tight">
                                BDT <span x-text="total.toFixed(2)"></span>
                            </span>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="cd-on-dark w-full py-4 rounded-2xl bg-gradient-to-r from-violet-600 via-indigo-600 to-cyan-500 hover:from-violet-500 hover:to-cyan-400 font-black text-white text-sm shadow-xl shadow-violet-600/25 transition transform hover:-translate-y-0.5 active:translate-y-0 cursor-pointer">
                        Confirm Order &amp; Proceed &rarr;
                    </button>

                    <p class="text-center text-[10px] text-slate-500 dark:text-slate-400">
                        By placing this order, you agree to CampusDrop production &amp; delivery terms.
                    </p>
                </div>
            </div>

        </form>

    </div>
</div>

@push('scripts')
<script>
window.__cdCheckoutConfig = {
    unitPrice: {{ (float) $unitPrice }},
    basePlainUnit: {{ (float) ($pricingBreakdown['garment_base_raw'] ?? $product->base_price) }},
    fabricAddonUnit: {{ (float) ($pricingBreakdown['fabric_surcharge'] ?? 0) }},
    isCustomOrder: {{ $isCustomOrder ? 'true' : 'false' }},
    printMethod: @json($printMethod),
    printLocations: {{ (int) $printLocations }},
    pricingRules: @json($pricingRules ?? []),
    quantity: {{ (int) old('quantity', $quantity) }},
    minOrderQty: {{ (int) $minOrderQty }},
    shippingCampus: {{ (float) $shippingCampus }},
    shippingInside: {{ (float) $shippingInside }},
    shippingOutside: {{ (float) $shippingOutside }},
    freeShippingEnabled: {{ $freeShippingEnabled ? 'true' : 'false' }},
    freeShippingThreshold: {{ (float) $freeShippingThreshold }},
    validateCouponUrl: @json(route('orders.validate-coupon')),
    csrfToken: @json(csrf_token()),
    initialDeliveryZone: @json(old('delivery_zone', 'campus')),
    initialCity: @json(old('city', 'Dhaka')),
    initialPhone: @json(old('phone', $user->phone ?? '')),
};

function checkoutApp(config) {
    return {
        unitPrice: config.unitPrice || 0,
        basePlainUnit: config.basePlainUnit || 0,
        fabricAddonUnit: config.fabricAddonUnit || 0,
        isCustomOrder: !!config.isCustomOrder,
        printMethod: config.printMethod || 'dtf',
        printLocations: parseInt(config.printLocations, 10) === 2 ? 2 : 1,
        pricingRules: config.pricingRules || {},
        minOrderQty: config.minOrderQty || 20,
        quantity: Math.max(config.minOrderQty || 20, config.quantity || 20),
        shippingCampus: config.shippingCampus || 50,
        shippingInside: config.shippingInside || 75,
        shippingOutside: config.shippingOutside || 150,
        freeShippingEnabled: config.freeShippingEnabled || false,
        freeShippingThreshold: config.freeShippingThreshold || 3000,
        validateCouponUrl: config.validateCouponUrl,
        csrfToken: config.csrfToken,

        city: config.initialCity || 'Dhaka',
        phone: config.initialPhone || '',
        phoneTouched: false,
        deliveryZone: config.initialDeliveryZone || 'campus',

        get normalizedPhone() {
            return (this.phone || '').trim().replace(/[\s\-]+/g, '');
        },

        get phoneError() {
            const p = this.normalizedPhone;
            if (!p) return 'Phone number is required.';
            if (p.startsWith('+8801')) {
                return /^\+8801[3-9]\d{8}$/.test(p) ? '' : `Numbers starting with +8801 must be 14 characters (currently ${p.length}).`;
            }
            if (p.startsWith('01')) {
                return /^01[3-9]\d{8}$/.test(p) ? '' : `Numbers starting with 01 must be exactly 11 digits (currently ${p.length}).`;
            }
            return 'Enter a valid BD number: 01XXXXXXXXX (11 digits) or +8801XXXXXXXXX (14 chars).';
        },

        validateBeforeSubmit(event) {
            this.phoneTouched = true;
            if (this.phoneError) {
                event.preventDefault();
                window.showToast?.('error', this.phoneError);
                const input = event.target.querySelector('input[name="phone"]');
                if (input) input.focus();
                return false;
            }
            this.phone = this.normalizedPhone;
            return true;
        },
        couponCode: '',
        couponApplied: false,
        couponMessage: '',
        discount: 0,
        loadingCoupon: false,

        get computedPricing() {
            const qty = Math.max(1, parseInt(this.quantity, 10) || this.minOrderQty);
            const basePlain = parseFloat(this.basePlainUnit || 0);
            const fabricAddon = parseFloat(this.fabricAddonUnit || 0);
            const baseUnit = basePlain + fabricAddon;
            if (!this.isCustomOrder) {
                const subtotal = baseUnit * qty;
                return { basePlain, fabricAddon, discountPct: 0, discountedGarment: baseUnit, printUnit: 0, handlingUnit: 0, platformPct: 0, platformFee: 0, subtotalBeforePlatform: subtotal, subtotal, unitPrice: baseUnit };
            }
            const r = this.pricingRules || {};
            const tiers = Array.isArray(r.bulk_tiers) ? [...r.bulk_tiers].sort((a, b) => b.min - a.min) : [];
            let discountPct = 0;
            for (const t of tiers) {
                if (t.min > 0 && qty >= t.min) { discountPct = Math.max(0, Math.min(80, parseFloat(t.discount || 0))); break; }
            }
            const discountedGarment = baseUnit * (1 - discountPct / 100);
            const frontFee = parseFloat(r.front_print_fee ?? 80);
            const backFee = parseFloat(r.back_print_fee ?? 60);
            const locFee = this.printLocations === 2 ? (frontFee + backFee) : frontFee;
            let printUnit = locFee;
            if (this.printMethod === 'screen') {
                printUnit = Math.round(locFee * 0.65 * 100) / 100 + ((qty >= 50 ? 300 : 600) / qty);
            } else if (this.printMethod === 'dtg') {
                printUnit = Math.round(locFee * 1.25 * 100) / 100;
            } else if (this.printMethod === 'sublimation') {
                printUnit = Math.round(locFee * 0.90 * 100) / 100;
            } else if (this.printMethod === 'embroidery') {
                printUnit = Math.round(locFee * 1.50 * 100) / 100 + (800 / qty);
            }
            const handlingUnit = parseFloat(r.handling_fee ?? 25);
            const platformPct = parseFloat(r.platform_fee_percent ?? 5);
            const subtotalBeforePlatform = (discountedGarment + printUnit + handlingUnit) * qty;
            const platformFee = subtotalBeforePlatform * (platformPct / 100);
            const subtotal = subtotalBeforePlatform + platformFee;
            const unitPrice = subtotal / qty;
            return { basePlain, fabricAddon, discountPct, discountedGarment, printUnit, handlingUnit, platformPct, platformFee, subtotalBeforePlatform, subtotal, unitPrice };
        },

        get subtotal() {
            return this.computedPricing.subtotal;
        },

        get isFreeShipping() {
            const checkBase = this.isCustomOrder ? this.computedPricing.subtotalBeforePlatform : this.subtotal;
            return this.freeShippingEnabled || (checkBase >= this.freeShippingThreshold);
        },

        get effectiveDeliveryFee() {
            if (this.isFreeShipping) return 0;
            if (this.deliveryZone === 'campus') return this.shippingCampus;
            if (this.deliveryZone === 'outside_dhaka') return this.shippingOutside;
            return this.shippingInside;
        },

        get zoneLabel() {
            if (this.deliveryZone === 'campus') return 'Campus Delivery';
            if (this.deliveryZone === 'outside_dhaka') return 'Outside Dhaka';
            return 'Inside Dhaka';
        },

        get total() {
            const raw = this.subtotal - this.discount + this.effectiveDeliveryFee;
            return Math.max(0, raw);
        },

        setDeliveryZone(zone) {
            this.deliveryZone = zone;
        },

        clampQty() {
            const parsed = parseInt(this.quantity, 10);
            if (isNaN(parsed) || parsed < this.minOrderQty) {
                this.quantity = this.minOrderQty;
                if (window.showToast) {
                    window.showToast('warning', `Minimum order quantity is ${this.minOrderQty} pcs.`);
                }
            } else if (parsed > 500) {
                this.quantity = 500;
            } else {
                this.quantity = parsed;
            }
        },

        incrementQty() {
            this.quantity = Math.min(500, (parseInt(this.quantity, 10) || this.minOrderQty) + 1);
        },

        decrementQty() {
            const next = (parseInt(this.quantity, 10) || this.minOrderQty) - 1;
            if (next < this.minOrderQty) {
                this.quantity = this.minOrderQty;
                if (window.showToast) {
                    window.showToast('warning', `Minimum order quantity is ${this.minOrderQty} pcs.`);
                }
                return;
            }
            this.quantity = next;
        },

        showComingSoon(provider) {
            if (window.showToast) {
                window.showToast('info', `${provider} online gateway integration is coming soon! Please proceed with Cash on Delivery.`);
            } else {
                alert(`${provider} payment gateway is coming soon! Currently Cash on Delivery is active for campus orders.`);
            }
        },

        async applyCoupon() {
            const code = this.couponCode.trim();
            if (!code) {
                this.couponMessage = 'Please enter a coupon code.';
                return;
            }

            this.loadingCoupon = true;
            this.couponMessage = '';

            try {
                const response = await fetch(this.validateCouponUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        code: code,
                        subtotal: this.subtotal
                    })
                });

                const data = await response.json();

                if (response.ok && data.valid) {
                    this.couponApplied = true;
                    this.discount = data.discount || 0;
                    this.couponMessage = data.message || 'Coupon applied successfully!';
                    if (window.showToast) {
                        window.showToast('success', this.couponMessage);
                    }
                } else {
                    this.couponApplied = false;
                    this.discount = 0;
                    this.couponMessage = data.message || 'Invalid or expired coupon code.';
                    if (window.showToast) {
                        window.showToast('error', this.couponMessage);
                    }
                }
            } catch (err) {
                this.couponMessage = 'Could not validate coupon. Please check connection.';
            } finally {
                this.loadingCoupon = false;
            }
        },

        removeCoupon() {
            this.couponCode = '';
            this.couponApplied = false;
            this.discount = 0;
            this.couponMessage = '';
        }
    };
}
</script>
@endpush
@endsection
