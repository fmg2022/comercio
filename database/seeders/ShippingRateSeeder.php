<?php

namespace Database\Seeders;

use App\Models\ShippingRate;
use Illuminate\Database\Seeder;

class ShippingRateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $shippingRates = [
            [
                'name' => 'Tarifa #1',
                'min_distance' => 0,
                'max_distance' => 0.5,
                'cost' => 0,
                'valid_from' => now()->subMonths(7),
            ],
            [
                'name' => 'Tarifa #2',
                'min_distance' => 0.5,
                'max_distance' => 2,
                'cost' => 1000,
                'valid_from' => now()->subMonths(7),
            ],
            [
                'name' => 'Tarifa #3',
                'min_distance' => 2,
                'max_distance' => 4.1,
                'cost' => 1500,
                'valid_from' => now()->subMonths(7),
            ],
            [
                'name' => 'Tarifa #4',
                'min_distance' => 4.1,
                'max_distance' => 6,
                'cost' => 2000,
                'valid_from' => now()->subMonths(7),
            ],
            [
                'name' => 'Tarifa #5',
                'min_distance' => 6,
                'max_distance' => 7.75,
                'cost' => 3000,
                'valid_from' => now()->subMonths(7),
            ],
            [
                'name' => 'Tarifa #6',
                'min_distance' => 7.75,
                'max_distance' => 10,
                'cost' => 3500,
                'valid_from' => now()->subMonths(7),
            ],
        ];

        foreach ($shippingRates as $shippingRate) {
            ShippingRate::create($shippingRate);
        }
    }
}
