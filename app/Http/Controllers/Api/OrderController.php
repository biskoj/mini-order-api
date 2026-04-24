<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orders
    ) {
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = $this->orders->create($request->validated());

        return (new OrderResource($order))
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): OrderResource
    {
        $order = $this->orders->find($id);

        return new OrderResource($order);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, int $id): OrderResource
    {
        $order = $this->orders->updateStatus(
            $id,
            $request->validated('status')
        );

        return new OrderResource($order);
    }
}
