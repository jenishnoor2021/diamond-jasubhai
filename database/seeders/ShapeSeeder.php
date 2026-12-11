<?php

namespace Database\Seeders;

use App\Models\Dimond;
use App\Models\Shape;
use Illuminate\Database\Seeder;

class ShapeSeeder extends Seeder
{
    /**
     * Default diamond shapes matching the legacy hardcoded dropdown options.
     *
     * @return void
     */
    public function run()
    {
        $defaultShapes = [
            ['name' => 'Modifiy', 'label' => 'Modifiy'],
            ['name' => 'Round', 'label' => 'Round'],
            ['name' => 'Oval', 'label' => 'Oval'],
            ['name' => 'Pear', 'label' => 'Pear'],
            ['name' => 'Cush Mod', 'label' => 'Cush Mod'],
            ['name' => 'Cush Brill', 'label' => 'Cush Brill'],
            ['name' => 'Emeraid', 'label' => 'Emeraid'],
            ['name' => 'Radiant', 'label' => 'Radiant'],
            ['name' => 'Princess', 'label' => 'Princess'],
            ['name' => 'Asscher', 'label' => 'Asscher'],
            ['name' => 'Square', 'label' => 'Square'],
            ['name' => 'Marquise', 'label' => 'Marquise'],
            ['name' => 'Dutch_Marquis', 'label' => 'Dutch Marquis'],
            ['name' => 'Step_Marquis', 'label' => 'Step Marquis'],
            ['name' => 'Heart', 'label' => 'Heart'],
            ['name' => 'Trilliant', 'label' => 'Trilliant'],
            ['name' => 'Euro Cut', 'label' => 'Euro Cut'],
            ['name' => 'Old Miner', 'label' => 'Old Miner'],
            ['name' => 'Briolette', 'label' => 'Briolette'],
        ];

        foreach ($defaultShapes as $shape) {
            Shape::firstOrCreate(
                ['name' => $shape['name']],
                ['label' => $shape['label'], 'is_active' => 1]
            );
        }

        // Also seed any existing distinct shapes already stored on dimonds.
        $existingShapes = Dimond::whereNotNull('shape')
            ->where('shape', '!=', '')
            ->distinct()
            ->pluck('shape');

        foreach ($existingShapes as $shapeName) {
            $trimmed = trim($shapeName);
            if ($trimmed !== '') {
                Shape::firstOrCreate(
                    ['name' => $trimmed],
                    ['label' => $trimmed, 'is_active' => 1]
                );
            }
        }
    }
}
