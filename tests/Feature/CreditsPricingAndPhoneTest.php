<?php

namespace Tests\Feature;

use App\Models\AiCredit;
use App\Models\Product;
use App\Models\User;
use App\Rules\BangladeshPhone;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class CreditsPricingAndPhoneTest extends TestCase
{
    public function test_user_cannot_generate_more_than_two_times_with_default_credits(): void
    {
        $user = User::factory()->create([
            'role' => 'customer',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $credit = AiCredit::create([
            'user_id' => $user->id,
            'balance' => AiCredit::DEFAULT_CREDITS,
            'total_used' => 0,
            'tier' => 'standard',
        ]);

        $this->assertEquals(2, $credit->balance);

        // 1st generation succeeds
        $r1 = $this->actingAs($user)->postJson('/api/ai-studio/generate', [
            'prompt' => 'NUB CSE Day 2026 emblem',
            'category' => 'jersey',
        ]);
        $r1->assertOk()->assertJson(['success' => true, 'remaining_credits' => 1]);

        // 2nd generation succeeds
        $r2 = $this->actingAs($user)->postJson('/api/ai-studio/generate', [
            'prompt' => 'NUB Robotics Club crest',
            'category' => 'hoodie',
        ]);
        $r2->assertOk()->assertJson(['success' => true, 'remaining_credits' => 0]);

        // 3rd generation is blocked
        $r3 = $this->actingAs($user)->postJson('/api/ai-studio/generate', [
            'prompt' => 'Third attempt should fail',
            'category' => 'tshirt',
        ]);
        $r3->assertOk()
            ->assertJson([
                'success' => false,
                'limit_reached' => true,
                'remaining_credits' => 0,
            ]);
        $this->assertStringContainsString('nazmuss024@gmail.com', (string) $r3->json('message'));
        $this->assertStringContainsString('01313186576', (string) $r3->json('message'));
    }

    public function test_pricing_page_shows_admin_contact_and_blocks_direct_purchase(): void
    {
        $user = User::where('role', 'customer')->first();

        $page = $this->actingAs($user)->get(route('pricing'));
        $page->assertOk()
            ->assertSee('Contact the Administrator', false)
            ->assertSee('nazmuss024@gmail.com', false)
            ->assertSee('01313186576', false)
            ->assertDontSee(route('credits.purchase'), false);

        // Direct POST purchase blocked (JSON)
        $jsonRes = $this->actingAs($user)->postJson(route('credits.purchase'), [
            'pack' => 'starter',
            'provider' => 'bkash',
        ]);
        $jsonRes->assertStatus(403)
            ->assertJson(['success' => false])
            ->assertJsonFragment(['admin_email' => 'nazmuss024@gmail.com']);

        // Direct POST purchase blocked (web form)
        $webRes = $this->actingAs($user)->post(route('credits.purchase'), [
            'pack' => 'pro',
            'provider' => 'nagad',
        ]);
        $webRes->assertRedirect(route('pricing'));
        $webRes->assertSessionHas('warning');
    }

    public function test_bangladesh_phone_rule_formats(): void
    {
        $valid = ['01313186576', '01712345678', '+8801313186576', '+8801912345678', '01712 345678'];
        foreach ($valid as $num) {
            $v = Validator::make(['phone' => $num], ['phone' => ['required', new BangladeshPhone()]]);
            $this->assertTrue($v->passes(), "Expected valid phone: {$num}");
        }

        $invalid = [
            '017123456',        // 9 digits
            '0171234567',       // 10 digits
            '017123456789',     // 12 digits
            '+88017123456',     // short +8801
            '+88017123456789',  // long +8801
            '02123456789',      // not mobile 01
            '01212345678',      // invalid operator digit 2
            '8801712345678',    // missing +
            'abc12345678',      // letters
        ];
        foreach ($invalid as $num) {
            $v = Validator::make(['phone' => $num], ['phone' => ['required', new BangladeshPhone()]]);
            $this->assertTrue($v->fails(), "Expected invalid phone: {$num}");
        }
    }

    public function test_order_endpoint_rejects_invalid_phone_numbers(): void
    {
        $user = User::where('role', 'customer')->first();
        $product = Product::where('is_active', true)->first();
        $this->assertNotNull($user);
        $this->assertNotNull($product);

        $badOrder = $this->actingAs($user)->post(route('orders.store'), [
            'product_id' => $product->id,
            'size' => 'L',
            'color' => '#111827',
            'quantity' => 20,
            'payment_method' => 'cod',
            'delivery_zone' => 'campus',
            'full_name' => 'Test Student',
            'phone' => '0171234', // invalid length
            'hall_or_hostel' => 'Hall 1',
            'city' => 'Dhaka',
        ]);
        $badOrder->assertSessionHasErrors('phone');

        $badPlusOrder = $this->actingAs($user)->post(route('orders.store'), [
            'product_id' => $product->id,
            'size' => 'L',
            'color' => '#111827',
            'quantity' => 20,
            'payment_method' => 'cod',
            'delivery_zone' => 'campus',
            'full_name' => 'Test Student',
            'phone' => '+88017123456789', // too long
            'hall_or_hostel' => 'Hall 1',
            'city' => 'Dhaka',
        ]);
        $badPlusOrder->assertSessionHasErrors('phone');
    }
}
