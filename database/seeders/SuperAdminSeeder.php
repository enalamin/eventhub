<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Creates the single preseeded super admin account.
 *
 * Credentials live in config/bootstrap.php and can be overridden from the
 * environment (SUPER_ADMIN_NAME, SUPER_ADMIN_EMAIL, SUPER_ADMIN_PASSWORD).
 */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $name = (string) config('bootstrap.super_admin.name');
        $email = (string) config('bootstrap.super_admin.email');
        $password = (string) config('bootstrap.super_admin.password');

        $superAdmin = User::query()->where('email', $email)->first();

        if ($superAdmin) {
            // Never overwrite a password an administrator has already changed.
            $superAdmin->forceFill([
                'role' => 'super_admin',
                'status' => 'active',
                'organisation_id' => null,
            ])->save();

            return;
        }

        $superAdmin = new User;
        $superAdmin->forceFill([
            'name' => $name,
            'email' => $email,
            'password' => $password, // hashed by the model's "hashed" cast
            'role' => 'super_admin',
            'status' => 'active',
            'organisation_id' => null,
            'email_verified_at' => now(),
        ])->save();
    }
}
