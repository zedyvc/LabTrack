<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Permissions;
use Illuminate\Database\Seeder;

/**
 * Clean start for actual use at the school: default permissions and a single
 * administrator account (the system asks for a new password at the first sign-in).
 */
class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        Permissions::seedDefaults();

        User::firstOrCreate(['username' => 'admin'], [
            'name' => 'System Administrator',
            'password' => 'ChangeMe123!',
            'role' => 'admin',
            'is_active' => true,
            // The default password must be replaced at the first sign-in.
            'must_change_password' => true,
        ]);
    }
}
