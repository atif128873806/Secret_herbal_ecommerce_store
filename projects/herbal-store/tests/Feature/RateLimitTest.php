<?php

namespace Tests\Feature;

use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_cart_activity_does_not_use_up_the_login_or_checkout_limits(): void
    {
        $this->seed(ProductSeeder::class);
        $product = \App\Models\Product::query()->active()->firstOrFail();

        for ($i = 0; $i < 20; $i++) {
            $this->post(route('cart.store', $product))->assertRedirect();
        }

        $this->post(route('login.submit'), ['email' => 'a@example.test', 'password' => 'wrong'])->assertRedirect();
        $this->post(route('admin.login.submit'), ['email' => 'a@example.test', 'password' => 'wrong'])->assertRedirect();
        $this->post(route('checkout.store'))->assertRedirect();
    }

    public function test_each_form_still_blocks_repeated_requests(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post(route('admin.login.submit'), ['email' => "user{$i}@example.test", 'password' => 'wrong'])->assertRedirect();
        }

        $this->post(route('admin.login.submit'), ['email' => 'other@example.test', 'password' => 'wrong'])->assertStatus(429);
    }
}
