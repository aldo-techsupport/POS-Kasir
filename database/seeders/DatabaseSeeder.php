<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\Store;
use App\Models\Branch;
use App\Models\User;
use App\Models\Product;
use App\Models\Stock;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. SUPERADMIN
        User::create([
            'name'      => 'Super Admin',
            'email'     => 'super@raffi.test',
            'password'  => Hash::make('password123'),
            'role'      => 'SUPERADMIN',
            'store_id'  => null,
            'branch_id' => null,
        ]);

        // 2. Toko
        $store = Store::create([
            'name'    => 'Toko Raffi',
            'address' => 'Jl. Contoh No. 1, Jakarta',
        ]);

        // 3. ADMIN
        $admin = User::create([
            'name'      => 'Admin Raffi',
            'email'     => 'admin@raffi.test',
            'password'  => Hash::make('password123'),
            'role'      => 'ADMIN',
            'store_id'  => $store->id,
            'branch_id' => null,
        ]);

        // 4. Cabang
        $branch = Branch::create([
            'name'     => 'Cabang Utama',
            'address'  => 'Jl. Contoh No. 1A, Jakarta',
            'store_id' => $store->id,
        ]);

        // 5. KASIR
        $kasir = User::create([
            'name'      => 'Kasir Satu',
            'email'     => 'kasir@raffi.test',
            'password'  => Hash::make('password123'),
            'role'      => 'KASIR',
            'store_id'  => $store->id,
            'branch_id' => $branch->id,
        ]);

        // 6. CEK HARGA
        User::create([
            'name'      => 'Cek Harga',
            'email'     => 'cekharga@raffi.test',
            'password'  => Hash::make('password123'),
            'role'      => 'CEKHARGA',
            'store_id'  => $store->id,
            'branch_id' => $branch->id,
        ]);

        // 7. Produk + Stok
        $products = [
            ['name' => 'Es Teh Manis', 'sku' => 'ETM-001', 'price' => 5000],
            ['name' => 'Es Jeruk', 'sku' => 'EJ-001', 'price' => 7000],
            ['name' => 'Nasi Goreng', 'sku' => 'NG-001', 'price' => 25000],
            ['name' => 'Mie Goreng', 'sku' => 'MG-001', 'price' => 20000],
            ['name' => 'Ayam Goreng', 'sku' => 'AG-001', 'price' => 18000],
            ['name' => 'Air Mineral 600ml', 'sku' => 'AM-001', 'price' => 3000],
        ];

        foreach ($products as $pData) {
            $product = Product::create([
                'name'     => $pData['name'],
                'sku'      => $pData['sku'],
                'price'    => $pData['price'],
                'store_id' => $store->id,
            ]);

            Stock::create([
                'product_id' => $product->id,
                'branch_id'  => $branch->id,
                'quantity'   => 50,
            ]);
        }
    }
}
