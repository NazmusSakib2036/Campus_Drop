<?php

namespace App\Http\Controllers;

use App\Models\BulkPersonalizationRoster;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Rules\BangladeshPhone;
use App\Services\ActivityLogger;
use App\Services\CustomOrderPricing;
use App\Services\Email\EmailNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BulkPersonalizationController extends Controller
{
    public function index(Request $request)
    {
        return redirect()->route('editor.index', array_merge(['bulk' => 1], $request->query()));
    }

    public function storeOrder(Request $request)
    {
        if (!Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'Please sign in to confirm your bulk group order.',
                'redirect' => route('login'),
            ], 401);
        }

        $rules = CustomOrderPricing::liveRules();
        $minQty = max(1, (int) ($rules['min_order_quantity'] ?? 20));

        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'fabric_id' => 'nullable|integer',
            'print_locations' => 'nullable|integer|in:1,2',
            'title' => 'required|string|max:160',
            'color' => ['required', 'string', 'max:32', 'regex:/^#[0-9a-fA-F]{3,6}$/'],
            'design_json' => 'required|string',
            'artwork_preview' => 'nullable|string',
            'front_preview' => 'nullable|string',
            'front_art_png' => 'nullable|string',
            'back_art_png' => 'nullable|string',
            'print_width_in' => 'nullable|numeric|min:4|max:24',
            'print_height_in' => 'nullable|numeric|min:4|max:30',
            'rows' => 'required|array|min:1|max:500',
            'rows.*.sl' => 'nullable',
            'rows.*.name' => 'nullable|string|max:80',
            'rows.*.number' => 'nullable',
            'rows.*.size' => 'nullable|string|max:10',
            'full_name' => 'required|string|max:255',
            'phone' => ['required', 'string', 'max:20', new BangladeshPhone()],
            'university' => 'nullable|string|max:255',
            'hall_or_hostel' => 'required|string|max:255',
            'city' => 'required|string|max:100',
            'delivery_zone' => 'nullable|in:campus,inside_dhaka,outside_dhaka',
            'coupon_code' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:1000',
        ]);

        $rosterCheck = BulkPersonalizationRoster::validateRows($validated['rows']);

        if (!empty($rosterCheck['errors'])) {
            return response()->json([
                'success' => false,
                'message' => 'Please fix roster errors before placing the order.',
                'errors' => $rosterCheck['errors'],
                'warnings' => $rosterCheck['warnings'],
            ], 422);
        }

        $totalQty = $rosterCheck['total_quantity'];
        if ($totalQty < $minQty) {
            return response()->json([
                'success' => false,
                'message' => "Minimum group order quantity is {$minQty} pcs (currently {$totalQty} rows).",
            ], 422);
        }

        $designDecoded = json_decode($validated['design_json'], true);
        if (!is_array($designDecoded)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid design payload.',
            ], 422);
        }

        $product = Product::findOrFail($validated['product_id']);
        $prodType = strtolower((string) ($product->default_model_type ?: ''));
        $slugLower = strtolower((string) ($product->slug ?: ''));
        $isAllowedBulk = in_array($prodType, ['jersey', 'tshirt', 'hoodie'], true)
            || ($prodType === '' && (str_contains($slugLower, 'jersey') || str_contains($slugLower, 'tshirt') || str_contains($slugLower, 'tee') || str_contains($slugLower, 'hoodie')));
        if (!$isAllowedBulk) {
            return response()->json([
                'success' => false,
                'message' => 'Bulk Name & Number orders are only available for Jersey, Hoodie, and T-Shirt.',
            ], 422);
        }
        $selectedMaterial = !empty($validated['fabric_id'])
            ? \App\Models\ProductMaterial::where('product_id', $product->id)->find($validated['fabric_id'])
            : null;
        $hasFrontArt = !empty($designDecoded['fabricFrontJson']['objects'])
            || !empty($designDecoded['frontStaticLayers'])
            || (!empty($designDecoded['frontPattern']) && $designDecoded['frontPattern'] !== 'none');
        $printLocations = $hasFrontArt ? 2 : 1;
        $pricing = CustomOrderPricing::calculate($product, $totalQty, 'dtf', $printLocations, $selectedMaterial, true);

        $unitPrice = (float) $pricing['unit_price'];
        $subtotal = (float) $pricing['subtotal_before_delivery'];
        $zone = $validated['delivery_zone'] ?? 'campus';

        // Apply promotional coupon if valid (exact match with OrderController::store)
        $discount = 0.00;
        if (!empty($validated['coupon_code'])) {
            $coupon = \App\Models\Coupon::where('code', strtoupper(trim($validated['coupon_code'])))->first();
            if ($coupon && $coupon->isValid() && $subtotal >= (float) ($coupon->min_order_amount ?? 0)) {
                $discount = $coupon->type === 'percentage'
                    ? min($coupon->max_discount ?? $subtotal, ($subtotal * ($coupon->value / 100)))
                    : min($subtotal, (float) $coupon->value);
                $coupon->increment('times_used');
            }
        }

        $checkBase = (float) ($pricing['subtotal_before_platform'] ?? $subtotal);
        $shippingFee = ($rules['free_shipping_enabled'] || $checkBase >= $rules['free_shipping_threshold'])
            ? 0.00
            : match ($zone) {
                'campus' => (float) $rules['shipping_campus_dhaka'],
                'outside_dhaka' => (float) $rules['shipping_outside_dhaka'],
                default => (float) $rules['shipping_inside_dhaka'],
            };

        $total = max(0, $subtotal - $discount + $shippingFee);
        $netMerchBase = max(0, $subtotal - $discount);
        $commissionRate = (float) \App\Models\Setting::get('platform_commission_percent', 15.0);
        $platformCommission = round($netMerchBase * ($commissionRate / 100), 2);
        $supplierPayout = max(0, round($netMerchBase - $platformCommission, 2));

        $sizeSummary = collect($rosterCheck['size_breakdown'])
            ->map(fn ($cnt, $sz) => "{$sz}:{$cnt}")
            ->implode(', ');

        $order = DB::transaction(function () use (
            $validated, $rosterCheck, $product, $unitPrice, $subtotal, $discount,
            $shippingFee, $total, $platformCommission, $supplierPayout,
            $totalQty, $zone, $sizeSummary, $printLocations, $selectedMaterial
        ) {
            $orderNumber = 'CD-BLK-' . date('ymd') . '-' . strtoupper(Str::random(4));
            $verificationCode = strtoupper(Str::random(12));
            $qrUrl = app(\App\Services\QrCodeService::class)->generateForOrder($orderNumber, $verificationCode);

            $order = Order::create([
                'order_number' => $orderNumber,
                'user_id' => Auth::id(),
                'order_type' => 'group',
                'status' => 'pending_confirmation',
                'subtotal' => $subtotal,
                'discount' => $discount,
                'shipping_fee' => $shippingFee,
                'tax' => 0.00,
                'total' => $total,
                'platform_commission' => $platformCommission,
                'creator_royalty' => 0.00,
                'supplier_payout' => $supplierPayout,
                'payment_status' => 'pending',
                'payment_method' => 'cod',
                'qr_code_url' => $qrUrl,
                'shipping_address' => [
                    'full_name' => $validated['full_name'],
                    'phone' => BangladeshPhone::normalize($validated['phone']),
                    'university' => $validated['university'] ?? null,
                    'hall_or_hostel' => $validated['hall_or_hostel'],
                    'city' => $validated['city'],
                    'delivery_zone' => $zone,
                ],
                'notes' => trim(($validated['notes'] ?? '') . "\nBulk Name & Number Roster: {$totalQty} pcs ({$sizeSummary})"),
            ]);

            $item = OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'size' => 'MIXED',
                'color' => $validated['color'],
                'quantity' => $totalQty,
                'unit_price' => $unitPrice,
                'total_price' => $subtotal,
                'customization_data' => [
                    'type' => 'bulk_name_number',
                    'title' => $validated['title'],
                    'color' => $validated['color'],
                    'product_color' => $validated['color'],
                    'product_color_secondary' => $validated['color'],
                    'jersey_accent_color' => $validated['color'],
                    'jersey_pattern' => 'solid',
                    'color_mode' => 'solid',
                    'fabric_name' => $selectedMaterial?->name,
                    'print_method' => 'dtf',
                    'print_locations' => $printLocations,
                    'size_breakdown' => $rosterCheck['size_breakdown'],
                    // Display mockups (full single garment thumbnails — NOT pasted inside another shirt!)
                    'mockup_front' => $validated['front_preview'] ?? null,
                    'mockup_back' => $validated['artwork_preview'] ?? null,
                    // Transparent print-area overlays ONLY (for .AI print sheets)
                    'preview_front_transparent' => $validated['front_art_png'] ?? null,
                    'preview_back_transparent' => $validated['back_art_png'] ?? null,
                    'preview_front' => $validated['front_art_png'] ?? ($validated['front_preview'] ?? null),
                    'preview_back' => $validated['back_art_png'] ?? ($validated['artwork_preview'] ?? null),
                ],
            ]);

            BulkPersonalizationRoster::create([
                'order_id' => $order->id,
                'order_item_id' => $item->id,
                'user_id' => Auth::id(),
                'product_id' => $product->id,
                'title' => $validated['title'],
                'color' => $validated['color'],
                'print_width_in' => (float) ($validated['print_width_in'] ?? 12.0),
                'print_height_in' => (float) ($validated['print_height_in'] ?? 16.0),
                'design_json' => $validated['design_json'],
                'artwork_preview' => $validated['artwork_preview'] ?? null,
                'rows_json' => $rosterCheck['rows'],
                'size_breakdown_json' => $rosterCheck['size_breakdown'],
                'total_quantity' => $totalQty,
                'warning_count' => count($rosterCheck['warnings']),
            ]);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status' => 'pending_confirmation',
                'comment' => "Bulk Name & Number order created ({$totalQty} pcs: {$sizeSummary}).",
                'user_id' => Auth::id(),
            ]);

            return $order;
        });

        ActivityLogger::log(
            'order',
            'order.bulk_roster_created',
            "Bulk Name & Number order {$order->order_number} placed ({$totalQty} pcs).",
            'success',
            Auth::id(),
            ['order_id' => $order->id, 'total_qty' => $totalQty, 'warnings' => count($rosterCheck['warnings'])]
        );

        try {
            app(EmailNotificationService::class)->notifyOrderPlaced($order);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Bulk order email failed: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'warnings' => $rosterCheck['warnings'],
            'message' => "Bulk order {$order->order_number} placed for {$totalQty} personalized pieces!",
            'redirect' => route('orders.show', $order->id),
        ]);
    }

    public function adminRosterView(Order $order)
    {
        $order->load(['user', 'bulkRosters.product']);
        $roster = $order->bulkRosters->first();

        abort_if(!$roster, 404, 'No bulk name & number roster attached to this order.');

        $productType = strtolower((string) ($roster->product?->default_model_type ?: 'tshirt'));
        $backMockup = $productType === 'hoodie' ? '/images/hero/hoodie_back.png' : '/images/hero/tshirt_back.png';
        $frontMockup = $productType === 'hoodie' ? '/images/hero/hoodie.png' : '/images/hero/tshirt.png';

        return view('admin.bulk-roster', compact('order', 'roster', 'backMockup', 'frontMockup'));
    }
}
