<?php

namespace Tests\Feature;

use App\Models\BulkPersonalizationRoster;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Tests\TestCase;

class BulkPersonalizationTest extends TestCase
{
    private function twentySampleRows(): array
    {
        return [
            ['sl' => '1',  'name' => 'NAZMUS SAKIB',                             'number' => '07', 'size' => 'L'],
            ['sl' => '2',  'name' => 'FATEMA JANNAT',                            'number' => '10', 'size' => 'M'],
            ['sl' => '3',  'name' => 'মোঃ আব্দুল্লাহ আল মামুন',                  'number' => '09', 'size' => 'XL'],
            ['sl' => '4',  'name' => 'ALEXANDER CHRISTOPHER MONTGOMERY-JHONSON', 'number' => '99', 'size' => 'XXL'],
            ['sl' => '5',  'name' => 'প্রান্তিক চক্রবর্তী',                        'number' => '11', 'size' => 'L'],
            ['sl' => '6',  'name' => 'TANVIR AHMED',                             'number' => '01', 'size' => 'M'],
            ['sl' => '7',  'name' => 'তানভীর আহম্মেদ শুভ্র',                      'number' => '07', 'size' => 'L'],
            ['sl' => '8',  'name' => 'RAFIQUL ISLAM',                            'number' => '14', 'size' => 'XL'],
            ['sl' => '9',  'name' => 'নুসরাত জাহান তিশা',                        'number' => '03', 'size' => 'S'],
            ['sl' => '10', 'name' => 'FARHAN KABIR',                             'number' => '18', 'size' => 'L'],
            ['sl' => '11', 'name' => 'সাব্বির হোসেন',                             'number' => '22', 'size' => 'M'],
            ['sl' => '12', 'name' => 'MEHEDI HASAN',                             'number' => '05', 'size' => 'XL'],
            ['sl' => '13', 'name' => 'সাদিয়া আফরিন',                              'number' => '08', 'size' => 'S'],
            ['sl' => '14', 'name' => 'KAMRUL HASAN SHUVO',                       'number' => '24', 'size' => 'XXL'],
            ['sl' => '15', 'name' => 'রাকিবুল ইসলাম',                             'number' => '16', 'size' => 'L'],
            ['sl' => '16', 'name' => 'TAHMID CHOWDHURY',                         'number' => '30', 'size' => 'M'],
            ['sl' => '17', 'name' => 'আরিফুল হক',                                 'number' => '12', 'size' => 'L'],
            ['sl' => '18', 'name' => 'SAMIA SULTANA',                            'number' => '21', 'size' => 'M'],
            ['sl' => '19', 'name' => 'মাহমুদুল হাসান রনি',                        'number' => '15', 'size' => 'XL'],
            ['sl' => '20', 'name' => 'IMRAN HOSSAIN',                            'number' => '04', 'size' => 'L'],
        ];
    }

    public function test_bulk_customize_page_loads_successfully(): void
    {
        $redirect = $this->get(route('bulk-customize.index'));
        $redirect->assertRedirect(route('editor.index', ['bulk' => 1]));

        $customer = User::where('role', 'customer')->first();
        $this->assertNotNull($customer);

        $res = $this->actingAs($customer)->get(route('editor.index', ['bulk' => 1]));
        $res->assertOk()
            ->assertSee('Bulk Name &amp; Number Roster', false)
            ->assertSee('+ Add {NAME}', false)
            ->assertSee('+ Add {00}', false)
            ->assertSee('Select Delivery Area', false)
            ->assertSee('Recipient &amp; Dispatch Address', false)
            ->assertSee('Promotional Coupon Code', false)
            ->assertSee('Confirm Order &amp; Proceed', false)
            ->assertSee('Noto Sans Bengali', false);
    }

    public function test_roster_validation_flags_errors_and_warns_on_duplicate_numbers(): void
    {
        $badRows = [
            ['sl' => '1', 'name' => '', 'number' => '07', 'size' => 'L'],
            ['sl' => '2', 'name' => 'Valid Player', 'number' => '07', 'size' => 'HUGE'],
        ];
        $check = BulkPersonalizationRoster::validateRows($badRows);
        $this->assertCount(2, $check['errors']);
        $this->assertStringContainsString('Row 1', $check['errors'][0]);
        $this->assertStringContainsString('Row 2', $check['errors'][1]);
        $this->assertCount(1, $check['warnings']); // duplicate "07" warning
        $this->assertSame('07', $check['rows'][0]['number']);
    }

    public function test_twenty_row_bulk_order_saves_with_bangla_long_name_and_leading_zeros_and_admin_view(): void
    {
        $customer = User::where('role', 'customer')->first();
        $admin = User::where('role', 'admin')->first();
        $product = Product::where('default_model_type', 'tshirt')->first() ?? Product::first();
        $this->assertNotNull($customer);
        $this->assertNotNull($admin);
        $this->assertNotNull($product);

        $rows = $this->twentySampleRows();
        $design = [
            'mode' => 'editor_2d_bulk',
            'productType' => $product->default_model_type ?: 'tshirt',
            'printWidthIn' => 12,
            'printHeightIn' => 16,
            'canvasWidth' => 300,
            'canvasHeight' => 440,
            'fabricFrontJson' => ['version' => '5.3.0', 'objects' => [['type' => 'rect', 'left' => 80, 'top' => 80, 'width' => 60, 'height' => 60, 'fill' => '#06B6D4']]],
            'fabricBackJson' => ['version' => '5.3.0', 'objects' => [['type' => 'i-text', 'text' => '{NAME}', 'left' => 150, 'top' => 100], ['type' => 'i-text', 'text' => '{NUMBER}', 'left' => 150, 'top' => 240]]],
            'staticLayers' => [],
        ];

        // Reject invalid phone first
        $badPhone = $this->actingAs($customer)->postJson(route('bulk-customize.order'), [
            'product_id' => $product->id,
            'title' => 'NUB CSE 2026',
            'color' => '#0F172A',
            'design_json' => json_encode($design),
            'rows' => $rows,
            'full_name' => 'Nazmus Sakib',
            'phone' => '01712',
            'hall_or_hostel' => 'NUB Campus',
            'city' => 'Dhaka',
        ]);
        $badPhone->assertStatus(422)->assertJsonValidationErrors('phone');

        // Submit valid 20-row order (including duplicate "07" warning which MUST NOT block)
        $res = $this->actingAs($customer)->postJson(route('bulk-customize.order'), [
            'product_id' => $product->id,
            'title' => 'NUB CSE Batch 64 Back Roster',
            'color' => '#0F172A',
            'print_width_in' => 12,
            'print_height_in' => 16,
            'design_json' => json_encode($design),
            'rows' => $rows,
            'full_name' => 'Nazmus Sakib',
            'phone' => '01313186576',
            'university' => 'Northern University Bangladesh',
            'hall_or_hostel' => 'Ashkona Permanent Campus',
            'city' => 'Dhaka',
            'delivery_zone' => 'campus',
        ]);

        $res->assertOk()->assertJson(['success' => true]);
        $this->assertNotEmpty($res->json('warnings'));

        $orderId = $res->json('order_id');
        $order = Order::with('bulkRosters')->findOrFail($orderId);
        $this->assertEquals(1, $order->bulkRosters->count());

        $roster = $order->bulkRosters->first();
        $this->assertEquals(20, $roster->total_quantity);
        $this->assertEquals(1, $roster->warning_count);
        $this->assertSame('07', $roster->rows_json[0]['number']);
        $this->assertSame('মোঃ আব্দুল্লাহ আল মামুন', $roster->rows_json[2]['name']);
        $this->assertSame('ALEXANDER CHRISTOPHER MONTGOMERY-JHONSON', $roster->rows_json[3]['name']);
        $this->assertEquals(['S' => 2, 'M' => 5, 'L' => 7, 'XL' => 4, 'XXL' => 2], $roster->size_breakdown_json);

        // Customer blocked from admin bulk roster export
        $this->actingAs($customer)->get(route('admin.orders.bulk-roster', $order->id))->assertStatus(403);

        // Verify QR code generated (fixes broken Order QR image)
        $this->assertNotEmpty($order->qr_code_url);

        // Verify AiPrintFileGenerator uses bulk item's OWN color (never leaks unrelated old Customization!)
        $item = $order->items()->firstOrFail();
        $this->assertSame(2, $item->customization_data['print_locations']);
        $spec = \App\Services\AiPrintFileGenerator::specFromOrderItem($item);
        $this->assertSame('#0F172A', strtoupper($spec['product_color']));
        $this->assertSame('solid', $spec['jersey_pattern']);

        // Admin sees bulk .AI + PNG ZIP actions on order detail & full roster export page
        $this->actingAs($admin)->get(route('admin.orders.show', $order->id))
            ->assertOk()
            ->assertSee('Download All Individual .AI Files (.ZIP)', false)
            ->assertSee('All .AI + 300 DPI PNG + Excel (.ZIP)', false);

        $this->actingAs($admin)->get(route('admin.orders.bulk-roster', $order->id))
            ->assertOk()
            ->assertSee('All .AI Files (.ZIP)', false)
            ->assertSee('All .AI + 300 DPI PNG + Excel (.ZIP)', false)
            ->assertSee('Full PNG', false)
            ->assertSee(trim(json_encode('মোঃ আব্দুল্লাহ আল মামুন'), '"'), false);

        // Cap and Bag (Tote) MUST be rejected for bulk orders
        $disallowedProducts = Product::whereIn('default_model_type', ['cap', 'tote', 'bag'])->get();
        foreach ($disallowedProducts as $dp) {
            $this->actingAs($customer)->postJson(route('bulk-customize.order'), [
                'product_id' => $dp->id,
                'title' => 'Disallowed Bulk',
                'color' => '#0F172A',
                'design_json' => json_encode($design),
                'rows' => $rows,
                'full_name' => 'Nazmus Sakib',
                'phone' => '01313186576',
                'hall_or_hostel' => 'Ashkona Campus',
                'city' => 'Dhaka',
            ])->assertStatus(422)->assertJson([
                'success' => false,
                'message' => 'Bulk Name & Number orders are only available for Jersey, Hoodie, and T-Shirt.',
            ]);
        }
    }
}
