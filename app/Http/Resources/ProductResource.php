<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'name' => $this->name,
            'quantity' => $this->quantity,
            'reorder_level' => $this->reorder_level,
            'low_stock' => $this->quantity <= $this->reorder_level,
            'price' => $this->price,
            'supplier_id' => $this->supplier_id,
        ];
    }
}