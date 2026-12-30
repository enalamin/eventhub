<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * The super admin is always seeded. Demo organisations and users are only
     * seeded when DEMO_DATA=true (the default in local .env files).
     */
    public function run(): void
    {
        $this->call(SuperAdminSeeder::class);

        if (filter_var(env('DEMO_DATA', false), FILTER_VALIDATE_BOOLEAN)) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
