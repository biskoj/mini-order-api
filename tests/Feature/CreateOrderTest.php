<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_order_successfully(): void
    {
        $productA = Product::query()->create([
            'name' => 'Product A',
            'price' => 50.00,
            'stock' => 10,
        ]);

        $productB = Product::query()->create([
            'name' => 'Product B',
            'price' => 120.00,
            'stock' => 5,
        ]);

        $response = $this->postJson('/api/orders', [
            'items' => [
                [
                    'product_id' => $productA->id,
                    'quantity' => 2,
                ],
                [
                    'product_id' => $productB->id,
                    'quantity' => 1,
                ],
            ]
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.total_amount', '220.00')
            ->assertJsonPath('data.items.0.product_id', $productA->id)
            ->assertJsonPath('data.items.0.quantity', 2)
            ->assertJsonPath('data.items.0.price_at_order', '50.00')
            ->assertJsonPath('data.items.1.product_id', $productB->id)
            ->assertJsonPath('data.items.1.quantity', 1)
            ->assertJsonPath('data.items.1.price_at_order', '120.00');

        $this->assertDatabaseHas('orders', [
            'status' => 'Pending',
            'total_amount' => 220.00,
        ]);

        $this->assertDatabaseHas('order_items', [
            'product_id' => $productA->id,
            'quantity' => 2,
            'price_at_order' => 50.00,
        ]);

        $this->assertDatabaseHas('order_items', [
            'product_id' => $productB->id,
            'quantity' => 1,
            'price_at_order' => 120.00,
        ]);

        $this->assertDatabaseHas('products', [
            'id' => $productA->id,
            'stock' => 8,
        ]);

        $this->assertDatabaseHas('products', [
            'id' => $productB->id,
            'stock' => 4,
        ]);
    }

    public function test_it_returns_validation_error_when_product_stock_is_not_enough(): void
    {
        $product = Product::query()->create([
            'name' => 'Limited Product',
            'price' => 99.00,
            'stock' => 1,
        ]);

        $response = $this->postJson('/api/orders', [
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 3,
                ],
            ],
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items']);

        $this->assertDatabaseCount('orders', 0);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 1,
        ]);
    }
}
