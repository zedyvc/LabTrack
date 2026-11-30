<?php

namespace Database\Factories;

use App\Models\Equipment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Equipment>
 */
class EquipmentFactory extends Factory
{
    protected $model = Equipment::class;

    public function definition(): array
    {
        $n = fake()->unique()->numberBetween(100, 9999);

        return [
            'property_no' => 'PC-'.$n,
            'name' => 'Desktop PC',
            'type' => 'Computer',
            'brand_model' => 'Dell OptiPlex 3080',
            'serial_no' => 'SN'.$n,
            'date_acquired' => '2024-06-10',
            'location' => 'Station '.$n,
            'status' => 'Working',
        ];
    }

    public function status(string $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
