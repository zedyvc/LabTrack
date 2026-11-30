<?php

namespace Database\Seeders;

use App\Support\Permissions;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * php artisan migrate --seed            → roles/permissions + demo data
     * php artisan db:seed --class=ProductionSeeder → roles/permissions + one admin only
     */
    public function run(): void
    {
        Permissions::seedDefaults();

        $this->call(DemoSeeder::class);
    }
}
