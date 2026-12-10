<?php

use App\Models\Product;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->user = User::factory()->create();
    Sanctum::actingAs($this->user);
    $this->product = Product::factory()->create(['user_id' => $this->user->id]);
});

it('adds stock and records a movement', function () {
    $this->postJson("/api/products/{$this->product->id}/movements", ['type' => 'in', 'quantity' => 10])
        ->assertCreated()
        ->assertJsonPath('data.balance_after', 10);

    expect($this->product->fresh()->quantity)->toBe(10);
    $this->assertDatabaseHas('stock_movements', ['product_id' => $this->product->id, 'quantity' => 10]);
});

it('removes stock', function () {
    $this->postJson("/api/products/{$this->product->id}/movements", ['type' => 'in', 'quantity' => 10]);

    $this->postJson("/api/products/{$this->product->id}/movements", ['type' => 'out', 'quantity' => 3])
        ->assertCreated()
        ->assertJsonPath('data.balance_after', 7)
        ->assertJsonPath('data.quantity', -3);
});

it('never lets stock go below zero', function () {
    $this->postJson("/api/products/{$this->product->id}/movements", ['type' => 'in', 'quantity' => 5]);

    $this->postJson("/api/products/{$this->product->id}/movements", ['type' => 'out', 'quantity' => 6])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['quantity']);

    expect($this->product->fresh()->quantity)->toBe(5);
    $this->assertDatabaseCount('stock_movements', 1);
});

it('sets the quantity with an adjustment', function () {
    $this->postJson("/api/products/{$this->product->id}/movements", ['type' => 'in', 'quantity' => 10]);

    $this->postJson("/api/products/{$this->product->id}/movements", ['type' => 'adjustment', 'quantity' => 4])
        ->assertCreated()
        ->assertJsonPath('data.balance_after', 4)
        ->assertJsonPath('data.quantity', -6);
});

it('forbids moving stock of another user product', function () {
    $other = Product::factory()->create();

    $this->postJson("/api/products/{$other->id}/movements", ['type' => 'in', 'quantity' => 1])
        ->assertForbidden();
});

it('rejects an invalid movement type', function () {
    $this->postJson("/api/products/{$this->product->id}/movements", ['type' => 'steal', 'quantity' => 1])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['type']);
});

it('lists the movement history of a product', function () {
    $this->postJson("/api/products/{$this->product->id}/movements", ['type' => 'in', 'quantity' => 10]);
    $this->postJson("/api/products/{$this->product->id}/movements", ['type' => 'out', 'quantity' => 2]);

    $this->getJson("/api/products/{$this->product->id}/movements")
        ->assertOk()
        ->assertJsonCount(2, 'data');
});