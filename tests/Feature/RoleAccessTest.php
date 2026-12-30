<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_customer_cannot_open_the_admin_area(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer)->get('/admin/dashboard')->assertRedirect(route('customer.dashboard'));
        $this->actingAs($customer)->get('/admin/staff')->assertRedirect(route('customer.dashboard'));
    }

    public function test_a_customer_cannot_open_the_organiser_area(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer)->get('/organiser/dashboard')->assertRedirect(route('customer.dashboard'));
        $this->actingAs($customer)->get('/organiser/customers')->assertRedirect(route('customer.dashboard'));
    }

    public function test_an_organiser_cannot_open_the_admin_area(): void
    {
        $organiser = User::factory()->organiser()->create();

        $this->actingAs($organiser)->get('/admin/dashboard')->assertRedirect(route('organiser.dashboard'));
        $this->actingAs($organiser)->get('/admin/staff/create')->assertRedirect(route('organiser.dashboard'));
    }

    public function test_an_admin_cannot_open_the_organiser_or_customer_area(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/organiser/dashboard')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($admin)->get('/account/dashboard')->assertRedirect(route('admin.dashboard'));
    }

    public function test_admins_and_super_admins_reach_the_admin_dashboard(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/dashboard')->assertOk();

        $this->actingAs(User::factory()->superAdmin()->create())
            ->get('/admin/dashboard')->assertOk();
    }

    public function test_organisers_reach_their_workspace(): void
    {
        $this->actingAs(User::factory()->organiser()->create())
            ->get('/organiser/dashboard')->assertOk();

        $this->actingAs(User::factory()->organiser()->create())
            ->get('/organiser/customers')->assertOk();
    }

    public function test_customers_reach_their_dashboard(): void
    {
        $this->actingAs(User::factory()->customer()->create())
            ->get('/account/dashboard')->assertOk();
    }

    public function test_a_suspended_user_is_signed_out_when_hitting_a_protected_page(): void
    {
        $organiser = User::factory()->organiser()->suspended()->create();

        $response = $this->actingAs($organiser)->get('/organiser/dashboard');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }
}
