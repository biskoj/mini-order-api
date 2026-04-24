<?php

namespace App\Repositories;

use App\Models\Order;

class OrderRepository
{
    public function create(array $data): Order
    {
        return Order::query()->create($data);
    }

    public function findWithItems(int $id): ?Order
    {
        return Order::query()
            ->with('items.product')
            ->find($id);
    }

    public function findOrFailWithItems(int $id): Order
    {
        return Order::query()
            ->with('items.product')
            ->findOrFail($id);
    }

    public function updateStatus(Order $order, string $status): Order
    {
        $order->update([
            'status' => $status,
        ]);

        return $order->load('items.product');
    }
}
