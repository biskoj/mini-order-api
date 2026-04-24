<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Repositories\OrderRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        private readonly OrderRepository $orders
    ) {
    }

    public function create(array $data): Order
    {
        return DB::transaction(function () use ($data) {
            $items = collect($data['items'])->map(fn (array $item) => [
                'product_id' => (int) $item['product_id'],
                'quantity' => (int) $item['quantity'],
            ]);

            $products = Product::query()
                ->whereIn('id', $items->pluck('product_id')->all())
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($items as $item) {
                $product = $products->get($item['product_id']);

                if ($product->stock < $item['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => "Not enough stock for product {$product->name}. Available: {$product->stock}, requested: {$item['quantity']}.",
                    ]);
                }
            }

            $totalAmount = $items->reduce(function (float $total, array $item) use ($products) {
                $product = $products->get($item['product_id']);

                return $total + ((float) $product->price * $item['quantity']);
            }, 0);

            $order = $this->orders->create([
                'status' => 'pending',
                'total_amount' => $totalAmount,
            ]);

            foreach ($items as $item) {
                $product = $products->get($item['product_id']);

                $order->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'price_at_order' => $product->price,
                ]);

                $product->decrement('stock', $item['quantity']);
            }

            return $order->load('items.product');
        });
    }

    public function find(int $id): Order
    {
        return $this->orders->findOrFailWithItems($id);
    }

    public function updateStatus(int $id, string $newStatus): Order
    {
        $order = $this->orders->findOrFailWithItems($id);

        if (! $this->canChangeStatus($order->status, $newStatus)) {
            throw ValidationException::withMessages([
                'status' => "Can't change order status from {$order->status} to {$newStatus}.",
            ]);
        }

        return $this->orders->updateStatus($order, $newStatus);
    }

    private function canChangeStatus(string $currentStatus, string $newStatus): bool
    {
        $allowedTransitions = [
            'pending' => ['processing', 'cancelled'],
            'processing' => ['completed'],
        ];

        return in_array($newStatus, $allowedTransitions[$currentStatus] ?? [], true);
    }
}
