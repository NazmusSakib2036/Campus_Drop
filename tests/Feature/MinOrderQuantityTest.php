<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MinOrderQuantityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_default_min_order_quantity_is_20_and_blocks_smaller_orders(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $product = Product::firstOrFail();

        $this->assertSame(20, (int) Setting::get('min_order_quantity', 20));

        // 1. Checkout clamps query quantity < 20 up to 20 and shows notice
        $this->actingAs($user)
            ->get(route('checkout', ['product_id' => $product->id, 'quantity' => 5]))
            ->assertStatus(200)
            ->assertSee('Minimum order:', false)
            ->assertSee('20 pcs', false)
            ->assertSee('automatically adjusted from 5 to 20', false);

        // 2. Direct POST /orders with quantity 5 is rejected server-side
        $this->actingAs($user)
            ->post(route('orders.store'), [
                'product_id' => $product->id,
                'size' => 'L',
                'color' => '#0F172A',
                'quantity' => 5,
                'payment_method' => 'cod',
                'full_name' => 'Test User',
                'phone' => '01700000000',
                'hall_or_hostel' => 'Main Hall',
                'city' => 'Dhaka',
            ])
            ->assertSessionHasErrors('quantity');
    }

    public function test_admin_can_control_min_order_quantity_from_settings(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $user = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $product = Product::firstOrFail();

        // Admin settings page displays Minimum Order Quantity (MOQ)
        $this->actingAs($admin)
            ->get(route('admin.settings'))
            ->assertStatus(200)
            ->assertSee('Minimum Order Quantity (MOQ)', false)
            ->assertSee('name="min_order_quantity"', false);

        // Admin updates MOQ to 30
        $this->actingAs($admin)
            ->post(route('admin.settings.update'), [
                'min_order_quantity' => 30,
            ])
            ->assertSessionHas('success');

        $this->assertSame(30, (int) Setting::get('min_order_quantity'));

        // Order of 25 is now rejected because admin raised MOQ to 30
        $this->actingAs($user)
            ->post(route('orders.store'), [
                'product_id' => $product->id,
                'size' => 'L',
                'color' => '#0F172A',
                'quantity' => 25,
                'payment_method' => 'cod',
                'full_name' => 'Test User',
                'phone' => '01700000000',
                'hall_or_hostel' => 'Main Hall',
                'city' => 'Dhaka',
            ])
            ->assertSessionHasErrors('quantity');

        // Checkout with quantity 25 clamps to 30
        $this->actingAs($user)
            ->get(route('checkout', ['product_id' => $product->id, 'quantity' => 25]))
            ->assertStatus(200)
            ->assertSee('30 pcs', false)
            ->assertSee('automatically adjusted from 25 to 30', false);
    }
}
