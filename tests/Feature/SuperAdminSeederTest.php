<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_exactly_one_super_admin(): void
    {
        $this->seed(SuperAdminSeeder::class);

        $superAdmins = User::query()->where('role', UserRole::SuperAdmin->value)->get();

        $this->assertCount(1, $superAdmins);
        $this->assertSame(config('bootstrap.super_admin.email'), $superAdmins->first()->email);
        $this->assertTrue(Hash::check(config('bootstrap.super_admin.password'), $superAdmins->first()->password));
        $this->assertNull($superAdmins->first()->organisation_id);
    }

    public function test_running_the_seeder_twice_does_not_duplicate_the_account(): void
    {
        $this->seed(SuperAdminSeeder::class);
        $this->seed(SuperAdminSeeder::class);

        $this->assertSame(1, User::query()->where('role', UserRole::SuperAdmin->value)->count());
    }

    public function test_the_seeded_super_admin_can_sign_in(): void
    {
        $this->seed(SuperAdminSeeder::class);

        $this->post('/login', [
            'email' => config('bootstrap.super_admin.email'),
            'password' => config('bootstrap.super_admin.password'),
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated();
    }

    public function test_the_seeded_super_admin_is_not_listed_as_manageable_staff(): void
    {
        $this->seed(SuperAdminSeeder::class);

        $superAdmin = User::query()->where('role', UserRole::SuperAdmin->value)->firstOrFail();

        $this->assertFalse($superAdmin->isManageableBy($superAdmin));
        $this->assertSame(0, User::query()->manageableBy($superAdmin)->count());
    }
}
