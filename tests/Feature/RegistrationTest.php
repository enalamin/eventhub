<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_sign_up_page_is_available_to_guests(): void
    {
        Organisation::factory()->create(['name' => 'Brightwave Events']);

        $this->get('/signup')->assertOk()->assertSee('Create your customer account');
    }

    public function test_visitors_can_register_and_are_created_as_customers(): void
    {
        $organisation = Organisation::factory()->create(['name' => 'Brightwave Events']);

        $response = $this->post('/signup', [
            'name' => 'Ethan Carter',
            'email' => 'ethan@example.com',
            'phone' => '+1 555 0100',
            'organisation_id' => $organisation->id,
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ]);

        $response->assertRedirect(route('customer.dashboard'));

        $user = User::query()->where('email', 'ethan@example.com')->firstOrFail();

        $this->assertSame(UserRole::Customer, $user->role);
        $this->assertSame($organisation->id, $user->organisation_id);
        $this->assertTrue($user->isActive());
        $this->assertAuthenticatedAs($user);
    }

    public function test_visitors_cannot_register_themselves_as_admin_or_organiser(): void
    {
        $organisation = Organisation::factory()->create();

        $this->post('/signup', [
            'name' => 'Sneaky Person',
            'email' => 'sneaky@example.com',
            'organisation_id' => $organisation->id,
            'role' => 'super_admin',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ]);

        $user = User::query()->where('email', 'sneaky@example.com')->firstOrFail();

        $this->assertSame(UserRole::Customer, $user->role);
    }

    public function test_visitors_can_create_a_new_organisation_while_signing_up(): void
    {
        $response = $this->post('/signup', [
            'name' => 'Mei Tanaka',
            'email' => 'mei@example.com',
            'organisation_id' => 'new',
            'new_organisation' => 'Harbour & Pine Weddings',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ]);

        $response->assertRedirect(route('customer.dashboard'));

        $organisation = Organisation::query()->where('name', 'Harbour & Pine Weddings')->firstOrFail();
        $user = User::query()->where('email', 'mei@example.com')->firstOrFail();

        $this->assertSame($organisation->id, $user->organisation_id);
        $this->assertSame('harbour-pine-weddings', $organisation->slug);
    }

    public function test_the_organisation_is_required_when_signing_up(): void
    {
        $this->post('/signup', [
            'name' => 'No Organisation',
            'email' => 'none@example.com',
            'organisation_id' => '',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])->assertSessionHasErrors('organisation_id');

        $this->assertGuest();
    }

    public function test_duplicate_emails_are_rejected(): void
    {
        $organisation = Organisation::factory()->create();
        User::factory()->customer()->create(['email' => 'taken@example.com']);

        $this->post('/signup', [
            'name' => 'Duplicate',
            'email' => 'taken@example.com',
            'organisation_id' => $organisation->id,
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])->assertSessionHasErrors('email');

        $this->assertSame(1, User::query()->where('email', 'taken@example.com')->count());
    }

    public function test_the_password_must_be_confirmed(): void
    {
        $organisation = Organisation::factory()->create();

        $this->post('/signup', [
            'name' => 'Mismatch',
            'email' => 'mismatch@example.com',
            'organisation_id' => $organisation->id,
            'password' => 'secret-password',
            'password_confirmation' => 'different-password',
        ])->assertSessionHasErrors('password');
    }
}
