<?php

namespace Database\Seeders;

use App\Models\Inventory;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Starter accounts. Change these passwords after your first login.
        User::updateOrCreate(['email' => 'admin@waterstation.test'], [
            'name' => 'Station Admin',
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
            'password' => 'password',
        ]);

        User::updateOrCreate(['email' => 'employee@waterstation.test'], [
            'name' => 'Station Employee',
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
            'password' => 'password',
        ]);

        // Starting products. Edit prices and stock in the app once Batch B and C are in.
        $products = [
            ['5-Gallon Water Refill', 'Refill for your own 5-gallon container.', 25.00, 50],
            ['Mineral Water', 'Bottled mineral water.', 20.00, 40],
            ['Purified Water', 'Purified drinking water.', 15.00, 40],
            ['Alkaline Water', 'Alkaline drinking water.', 35.00, 30],
        ];

        foreach ($products as [$name, $description, $price, $qty]) {
            $product = Product::firstOrCreate(
                ['name' => $name],
                ['description' => $description, 'price' => $price, 'is_active' => true]
            );

            Inventory::firstOrCreate(
                ['product_id' => $product->id, 'type' => 'filled'],
                ['name' => $name.' (filled stock)', 'quantity' => $qty, 'low_stock_threshold' => 10]
            );
        }

        Inventory::firstOrCreate(
            ['product_id' => null, 'type' => 'empty'],
            ['name' => 'Empty 5-gallon containers', 'quantity' => 30, 'low_stock_threshold' => 10]
        );
    }
}
