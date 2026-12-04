<?php

namespace Database\Seeders;

use App\Models\Asset;
use Illuminate\Database\Seeder;

class AssetSeeder extends Seeder
{
    public function run(): void
    {
        $assets = [
            [
                'name' => 'Laptop Macbook Air M1 2020',
                'brand' => 'Apple',
                'image_url' => 'https://placehold.co/400x400?text=Macbook',
                'is_under_warranty' => true,
                'purchase_date' => '2024-01-15',
            ],
            [
                'name' => 'Laptop ThinkPad T14',
                'brand' => 'Lenovo',
                'image_url' => 'https://placehold.co/400x400?text=ThinkPad',
                'is_under_warranty' => true,
                'purchase_date' => '2024-03-20',
            ],
            [
                'name' => 'Dell 24" Monitor',
                'brand' => 'Dell',
                'image_url' => 'https://placehold.co/400x400?text=Monitor',
                'is_under_warranty' => false,
                'purchase_date' => '2022-03-10',
            ],
            [
                'name' => 'Logitech MX Master 3 Mouse',
                'brand' => 'Logitech',
                'image_url' => 'https://placehold.co/400x400?text=Mouse',
                'is_under_warranty' => true,
                'purchase_date' => '2024-05-02',
            ],
            [
                'name' => 'Mechanical Keyboard K2',
                'brand' => 'Keychron',
                'image_url' => 'https://placehold.co/400x400?text=Keyboard',
                'is_under_warranty' => false,
                'purchase_date' => '2021-11-30',
            ],
        ];

        foreach ($assets as $asset) {
            Asset::firstOrCreate(
                ['name' => $asset['name'], 'brand' => $asset['brand']],
                $asset
            );
        }
    }
}

