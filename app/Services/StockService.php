<?php

namespace App\Services;

use App\Enums\MovementType;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    public function move(User $user, Product $product, MovementType $type, int $quantity, ?string $reason = null): StockMovement
    {
        return DB::transaction(function () use ($user, $product, $type, $quantity, $reason) {
            $locked = Product::whereKey($product->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->firstOrFail();

            $delta = match ($type) {
                MovementType::In => $quantity,
                MovementType::Out => -$quantity,
                MovementType::Adjustment => $quantity - $locked->quantity,
            };

            $newBalance = $locked->quantity + $delta;

            if ($newBalance < 0) {
                throw ValidationException::withMessages([
                    'quantity' => "Insufficient stock. Available: {$locked->quantity}.",
                ]);
            }

            $locked->quantity = $newBalance;
            $locked->save();

            return $locked->movements()->create([
                'user_id' => $user->id,
                'type' => $type,
                'quantity' => $delta,
                'balance_after' => $newBalance,
                'reason' => $reason,
            ]);
        });
    }
}