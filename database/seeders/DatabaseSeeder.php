<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Product::query()->create([
            'name' => 'Product A',
            'price' => 50.00,
            'stock' => 10,
        ]);

        Product::query()->create([
            'name' => 'Product B',
            'price' => 75.50,
            'stock' => 5,
        ]);

        Product::query()->create([
            'name' => 'Product C',
            'price' => 120.00,
            'stock' => 3,
        ]);

        Product::query()->create([
            'name' => 'Product D',
            'price' => 20.00,
            'stock' => 0,
        ]);
    }
}
