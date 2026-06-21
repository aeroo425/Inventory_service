<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class InventorySeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            ['id' => 1,  'stock' => 50,  'min' => 10],
            ['id' => 2,  'stock' => 40,  'min' => 10],
            ['id' => 3,  'stock' => 30,  'min' => 5],
            ['id' => 4,  'stock' => 100, 'min' => 20],
            ['id' => 5,  'stock' => 60,  'min' => 15],
            ['id' => 6,  'stock' => 25,  'min' => 5],
            ['id' => 7,  'stock' => 80,  'min' => 15],
            ['id' => 8,  'stock' => 50,  'min' => 10],
            ['id' => 9,  'stock' => 20,  'min' => 5],
            ['id' => 10, 'stock' => 70,  'min' => 15],
            ['id' => 11, 'stock' => 45,  'min' => 10],
            ['id' => 12, 'stock' => 40,  'min' => 10],
            ['id' => 13, 'stock' => 200, 'min' => 50],
            ['id' => 14, 'stock' => 150, 'min' => 50],
            ['id' => 15, 'stock' => 60,  'min' => 15],
            ['id' => 16, 'stock' => 30,  'min' => 10],
            ['id' => 17, 'stock' => 15,  'min' => 5],
            ['id' => 18, 'stock' => 80,  'min' => 20],
            ['id' => 19, 'stock' => 50,  'min' => 10],
            ['id' => 20, 'stock' => 45,  'min' => 10],
            ['id' => 21, 'stock' => 35,  'min' => 10],
            ['id' => 22, 'stock' => 200, 'min' => 50],
            ['id' => 23, 'stock' => 100, 'min' => 30],
            ['id' => 24, 'stock' => 60,  'min' => 15],
            ['id' => 25, 'stock' => 5,   'min' => 20], // low stock
            ['id' => 26, 'stock' => 8,   'min' => 20], // low stock
            ['id' => 27, 'stock' => 40,  'min' => 10],
            ['id' => 28, 'stock' => 30,  'min' => 10],
        ];

        foreach ($products as $p) {
            // Insert inventory
            $inventoryId = DB::table('inventories')->insertGetId([
                'product_id'    => $p['id'],
                'stock'         => $p['stock'],
                'minimum_stock' => $p['min'],
                'status' => $p['stock'] <= 0
    ? 'out_of_stock'
    : ($p['stock'] <= $p['min']
        ? 'low_stock'
        : 'available'),
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);

            // Insert movement log
            DB::table('stock_movements')->insert([
                'inventory_id' => $inventoryId,
                'product_id'   => $p['id'],
                'type'         => 'IN',
                'quantity'     => $p['stock'],
                'stock_before' => 0,
                'stock_after'  => $p['stock'],
                'reference'    => 'initial',
                'note'         => 'Stok awal',
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);
        }

        $this->command->info('Inventory seeded! 28 produk + movement log.');
    }
}
