<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminOrderPrintPackTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_can_download_png_zip_and_bulk_manage_orders(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $product = Product::firstOrFail();

        $order = Order::create([
            'order_number' => 'CD-TEST-' . uniqid(),
            'user_id' => $customer->id,
            'subtotal' => 1000,
            'discount' => 0,
            'shipping_cost' => 60,
            'total' => 1060,
            'payment_method' => 'cod',
            'payment_status' => 'pending',
            'status' => 'pending_confirmation',
            'shipping_address' => ['full_name' => 'Test Buyer', 'phone' => '01700000000', 'city' => 'Dhaka'],
        ]);

        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 500,
            'total_price' => 1000,
            'size' => 'L',
            'color' => '#0F172A',
            'fabric_name' => 'Mesh (165 GSM)',
        ]);

        // 1. Customer forbidden
        $this->actingAs($customer)
            ->get(route('admin.orders.items.png-download', ['order' => $order->id, 'item' => $item->id]))
            ->assertStatus(403);

        // 2. Admin orders page renders new Files, PNG, and bulk controls
        $this->actingAs($admin)
            ->get(route('admin.orders'))
            ->assertStatus(200)
            ->assertSee('Files', false)
            ->assertSee('.PNG', false)
            ->assertSee('Bulk .ZIP', false);

        // 3. PNG download returns real PNG binary
        $pngRes = $this->actingAs($admin)
            ->get(route('admin.orders.items.png-download', ['order' => $order->id, 'item' => $item->id, 'side' => 'front']));
        $pngRes->assertStatus(200)->assertHeader('Content-Type', 'image/png');
        $this->assertStringStartsWith("\x89PNG", $pngRes->getContent());

        // 4. Single-order ZIP print pack contains .ai, .svg, .png, and PRODUCTION_SPEC.txt
        $zipRes = $this->actingAs($admin)->get(route('admin.orders.print-pack', $order->id));
        $zipRes->assertStatus(200);
        $this->assertStringContainsString('application/zip', (string) $zipRes->headers->get('Content-Type'));
        $zipPath = $zipRes->getFile()->getPathname();
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($zipPath) === true);
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = $zip->getNameIndex($i);
        }
        $zip->close();
        $this->assertTrue(collect($names)->contains(fn ($n) => str_ends_with($n, '.ai')));
        $this->assertTrue(collect($names)->contains(fn ($n) => str_ends_with($n, '.png')));
        $this->assertTrue(collect($names)->contains(fn ($n) => str_ends_with($n, '.svg')));
        $this->assertContains('PRODUCTION_SPEC.txt', $names);

        // 5. Bulk ZIP download returns archive with BATCH_SUMMARY.csv
        $bulkZipRes = $this->actingAs($admin)->post(route('admin.orders.bulk-print-pack'), [
            'order_ids' => [$order->id],
        ]);
        $bulkZipRes->assertStatus(200);
        $bz = new \ZipArchive();
        $this->assertTrue($bz->open($bulkZipRes->getFile()->getPathname()) === true);
        $this->assertNotFalse($bz->locateName('BATCH_SUMMARY.csv'));
        $bz->close();

        // 6. Bulk status update updates order and logs activity
        $this->actingAs($admin)->post(route('admin.orders.bulk-status'), [
            'order_ids' => [$order->id],
            'status' => 'quality_check',
        ])->assertSessionHas('success');
        $this->assertEquals('quality_check', $order->fresh()->status);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'admin.orders_bulk_status',
            'user_id' => $admin->id,
        ]);
    }
}
