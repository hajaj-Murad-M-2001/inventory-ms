<?php

use App\Models\Product;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->user = User::factory()->create();
    Sanctum::actingAs($this->user);
});

it('creates a product with zero quantity', function () {
    $this->postJson('/api/products', ['sku' => 'SKU-1', 'name' => 'Keyboard', 'price' => 29.99])
        ->assertCreated()
        ->assertJsonPath('data.quantity', 0);
});

it('rejects a duplicate sku for the same user', function () {
    Product::factory()->create(['user_id' => $this->user->id, 'sku' => 'SKU-1']);

    $this->postJson('/api/products', ['sku' => 'SKU-1', 'name' => 'Other'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['sku']);
});

it('lists only my products', function () {
    Product::factory()->count(2)->create(['user_id' => $this->user->id]);
    Product::factory()->count(3)->create();

    $this->getJson('/api/products')->assertOk()->assertJsonCount(2, 'data');
});

it('forbids viewing another user product', function () {
    $other = Product::factory()->create();

    $this->getJson("/api/products/{$other->id}")->assertForbidden();
});

it('does not allow changing quantity through update', function () {
    $product = Product::factory()->create(['user_id' => $this->user->id]);

    $this->patchJson("/api/products/{$product->id}", ['name' => 'New', 'quantity' => 999])
        ->assertOk();

    expect($product->fresh()->quantity)->toBe(0);
});