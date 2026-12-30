<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_shown_the_login_page(): void
    {
        $this->get('/login')->assertOk()->assertSee('Welcome back');
    }

    public function test_guests_are_redirected_to_login_when_asking_for_a_protected_page(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/organiser/dashboard')->assertRedirect('/login');
        $this->get('/account/dashboard')->assertRedirect('/login');
    }

    public function test_users_can_sign_in_with_valid_credentials(): void
    {
        $organiser = User::factory()->organiser()->create([
            'email' => 'organiser@example.com',
            'password' => Hash::make('secret-password'),
        ]);

        $response = $this->post('/login', [
            'email' => 'organiser@example.com',
            'password' => 'secret-password',
        ]);

        $response->assertRedirect(route('organiser.dashboard'));
        $this->assertAuthenticatedAs($organiser);
    }

    public function test_sign_in_fails_with_invalid_credentials(): void
    {
        User::factory()->customer()->create([
            'email' => 'customer@example.com',
            'password' => Hash::make('secret-password'),
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'customer@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_suspended_accounts_cannot_sign_in(): void
    {
        User::factory()->customer()->suspended()->create([
            'email' => 'suspended@example.com',
            'password' => Hash::make('secret-password'),
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'suspended@example.com',
            'password' => 'secret-password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_sign_in_is_rate_limited_after_repeated_failures(): void
    {
        User::factory()->customer()->create([
            'email' => 'target@example.com',
            'password' => Hash::make('secret-password'),
        ]);

        foreach (range(1, 5) as $attempt) {
            $this->from('/login')->post('/login', [
                'email' => 'target@example.com',
                'password' => 'wrong-password',
            ])->assertRedirect('/login');
        }

        $response = $this->from('/login')->post('/login', [
            'email' => 'target@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_users_can_sign_out(): void
    {
        $customer = User::factory()->customer()->create();

        $response = $this->actingAs($customer)->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_each_role_is_redirected_to_its_own_dashboard_after_sign_in(): void
    {
        $cases = [
            [UserRole::SuperAdmin, route('admin.dashboard')],
            [UserRole::Admin, route('admin.dashboard')],
            [UserRole::Organiser, route('organiser.dashboard')],
            [UserRole::Customer, route('customer.dashboard')],
        ];

        foreach ($cases as [$role, $expected]) {
            $user = User::factory()->create(['role' => $role->value]);

            $response = $this->post('/login', [
                'email' => $user->email,
                'password' => 'password',
            ]);

            $response->assertRedirect($expected);
            $this->post('/logout');
        }
    }

    public function test_signed_in_users_are_redirected_away_from_guest_pages(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer)->get('/login')->assertRedirect(route('customer.dashboard'));
        $this->actingAs($customer)->get('/signup')->assertRedirect(route('customer.dashboard'));
    }
}
