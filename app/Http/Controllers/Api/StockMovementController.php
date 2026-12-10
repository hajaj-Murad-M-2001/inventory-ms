<?php

namespace App\Http\Controllers\Api;

use App\Enums\MovementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStockMovementRequest;
use App\Http\Resources\StockMovementResource;
use App\Models\Product;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class StockMovementController extends Controller
{
    public function index(Product $product): AnonymousResourceCollection
    {
        $this->authorize('view', $product);

        return StockMovementResource::collection(
            $product->movements()->latest()->latest('id')->paginate(20)
        );
    }

    public function store(StoreStockMovementRequest $request, Product $product, StockService $stock): JsonResponse
    {
        $this->authorize('update', $product);

        $movement = $stock->move(
            $request->user(),
            $product,
            MovementType::from($request->validated('type')),
            (int) $request->validated('quantity'),
            $request->validated('reason'),
        );

        return (new StockMovementResource($movement))
            ->response()
            ->setStatusCode(201);
    }
}