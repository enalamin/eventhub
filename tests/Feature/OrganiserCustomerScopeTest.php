<?php

namespace Tests\Feature;

use App\Models\Organisation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganiserCustomerScopeTest extends TestCase
{
    use RefreshDatabase;

    private Organisation $brightwave;

    private Organisation $northstar;

    protected function setUp(): void
    {
        parent::setUp();

        $this->brightwave = Organisation::factory()->create(['name' => 'Brightwave Events']);
        $this->northstar = Organisation::factory()->create(['name' => 'Northstar Conferences']);
    }

    public function test_an_organiser_only_sees_customers_of_their_own_organisation(): void
    {
        $organiser = User::factory()->organiser()->create(['organisation_id' => $this->brightwave->id]);

        User::factory()->customer()->create([
            'name' => 'Own Customer',
            'organisation_id' => $this->brightwave->id,
        ]);

        User::factory()->customer()->create([
            'name' => 'Foreign Customer',
            'organisation_id' => $this->northstar->id,
        ]);

        $response = $this->actingAs($organiser)->get('/organiser/customers');

        $response->assertOk();
        $response->assertSee('Own Customer');
        $response->assertDontSee('Foreign Customer');
    }

    public function test_the_customer_count_only_covers_the_own_organisation(): void
    {
        $organiser = User::factory()->organiser()->create(['organisation_id' => $this->brightwave->id]);

        User::factory()->count(3)->customer()->create(['organisation_id' => $this->brightwave->id]);
        User::factory()->count(5)->customer()->create(['organisation_id' => $this->northstar->id]);

        $response = $this->actingAs($organiser)->get('/organiser/customers');

        $response->assertOk();

        // The counters and the list are scoped to the organiser's own organisation.
        $this->assertSame(3, $response->viewData('stats')['total']);
        $this->assertSame(3, $response->viewData('customers')->total());
        $this->assertCount(3, $response->viewData('customers')->items());
    }

    public function test_an_organiser_cannot_open_a_customer_of_another_organisation(): void
    {
        $organiser = User::factory()->organiser()->create(['organisation_id' => $this->brightwave->id]);

        $foreignCustomer = User::factory()->customer()->create([
            'organisation_id' => $this->northstar->id,
        ]);

        $this->actingAs($organiser)
            ->get('/organiser/customers/'.$foreignCustomer->id)
            ->assertNotFound();
    }

    public function test_an_organiser_cannot_change_the_status_of_a_foreign_customer(): void
    {
        $organiser = User::factory()->organiser()->create(['organisation_id' => $this->brightwave->id]);

        $foreignCustomer = User::factory()->customer()->create([
            'organisation_id' => $this->northstar->id,
            'status' => 'active',
        ]);

        $this->actingAs($organiser)
            ->patch('/organiser/customers/'.$foreignCustomer->id.'/status')
            ->assertNotFound();

        $this->assertSame('active', $foreignCustomer->fresh()->status);
    }

    public function test_an_organiser_can_suspend_a_customer_of_their_own_organisation(): void
    {
        $organiser = User::factory()->organiser()->create(['organisation_id' => $this->brightwave->id]);

        $customer = User::factory()->customer()->create([
            'organisation_id' => $this->brightwave->id,
            'status' => 'active',
        ]);

        $this->actingAs($organiser)
            ->patch('/organiser/customers/'.$customer->id.'/status')
            ->assertRedirect();

        $this->assertSame('suspended', $customer->fresh()->status);
    }

    public function test_the_search_only_matches_customers_of_the_own_organisation(): void
    {
        $organiser = User::factory()->organiser()->create(['organisation_id' => $this->brightwave->id]);

        User::factory()->customer()->create([
            'name' => 'Zoe Foreign',
            'organisation_id' => $this->northstar->id,
        ]);

        User::factory()->customer()->create([
            'name' => 'Zoe Local',
            'organisation_id' => $this->brightwave->id,
        ]);

        $response = $this->actingAs($organiser)->get('/organiser/customers?search=Zoe');

        $response->assertOk();
        $response->assertSee('Zoe Local');
        $response->assertDontSee('Zoe Foreign');
    }

    public function test_an_organiser_without_an_organisation_sees_an_empty_list(): void
    {
        $organiser = User::factory()->organiser()->create(['organisation_id' => null]);

        User::factory()->customer()->create(['organisation_id' => $this->brightwave->id]);

        $response = $this->actingAs($organiser)->get('/organiser/customers');

        $response->assertOk();
        $response->assertDontSee('Own Customer');
    }
}
