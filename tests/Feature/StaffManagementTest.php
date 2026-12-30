<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_super_admin_can_create_an_admin(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $response = $this->actingAs($superAdmin)->post('/admin/staff', [
            'name' => 'Priya Nair',
            'email' => 'priya@example.com',
            'role' => 'admin',
            'organisation_id' => '',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ]);

        $response->assertRedirect();

        $created = User::query()->where('email', 'priya@example.com')->firstOrFail();

        $this->assertSame(UserRole::Admin, $created->role);
        $this->assertNull($created->organisation_id);
        $this->assertSame('active', $created->status);
    }

    public function test_a_super_admin_can_create_an_organiser_for_an_organisation(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $organisation = Organisation::factory()->create();

        $this->actingAs($superAdmin)->post('/admin/staff', [
            'name' => 'Amara Okafor',
            'email' => 'amara@example.com',
            'role' => 'organiser',
            'organisation_id' => $organisation->id,
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])->assertRedirect();

        $created = User::query()->where('email', 'amara@example.com')->firstOrFail();

        $this->assertSame(UserRole::Organiser, $created->role);
        $this->assertSame($organisation->id, $created->organisation_id);
    }

    public function test_an_organiser_must_be_linked_to_an_organisation(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin)->post('/admin/staff', [
            'name' => 'No Organisation',
            'email' => 'noorg@example.com',
            'role' => 'organiser',
            'organisation_id' => '',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])->assertSessionHasErrors('organisation_id');

        $this->assertDatabaseMissing('users', ['email' => 'noorg@example.com']);
    }

    public function test_a_super_admin_cannot_be_created_through_the_staff_form(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin)->post('/admin/staff', [
            'name' => 'Another Super Admin',
            'email' => 'another@example.com',
            'role' => 'super_admin',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'another@example.com']);
    }

    public function test_a_customer_cannot_be_created_through_the_staff_form(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin)->post('/admin/staff', [
            'name' => 'Customer Attempt',
            'email' => 'customer-attempt@example.com',
            'role' => 'customer',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'customer-attempt@example.com']);
    }

    public function test_a_regular_admin_can_create_staff_inside_their_own_organisation(): void
    {
        $organisation = Organisation::factory()->create();
        $admin = User::factory()->admin()->create(['organisation_id' => $organisation->id]);

        $this->actingAs($admin)->post('/admin/staff', [
            'name' => 'Local Organiser',
            'email' => 'local@example.com',
            'role' => 'organiser',
            'organisation_id' => $organisation->id,
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])->assertRedirect();

        $created = User::query()->where('email', 'local@example.com')->firstOrFail();

        $this->assertSame(UserRole::Organiser, $created->role);
        $this->assertSame($organisation->id, $created->organisation_id);
    }

    public function test_a_regular_admin_cannot_manage_staff_of_another_organisation(): void
    {
        $ownOrganisation = Organisation::factory()->create();
        $otherOrganisation = Organisation::factory()->create();

        $admin = User::factory()->admin()->create(['organisation_id' => $ownOrganisation->id]);
        $foreignOrganiser = User::factory()->organiser()->create(['organisation_id' => $otherOrganisation->id]);

        $this->actingAs($admin)->get('/admin/staff')->assertOk()->assertDontSee($foreignOrganiser->name);

        $this->actingAs($admin)->get('/admin/staff/'.$foreignOrganiser->id)->assertForbidden();
        $this->actingAs($admin)->get('/admin/staff/'.$foreignOrganiser->id.'/edit')->assertForbidden();

        $this->actingAs($admin)
            ->patch('/admin/staff/'.$foreignOrganiser->id, [
                'name' => 'Hijacked',
                'email' => $foreignOrganiser->email,
                'role' => 'organiser',
            ])
            ->assertForbidden();

        $this->assertNotSame('Hijacked', $foreignOrganiser->fresh()->name);
    }

    public function test_a_super_admin_can_manage_staff_of_any_organisation(): void
    {
        $organisation = Organisation::factory()->create();
        $superAdmin = User::factory()->superAdmin()->create();
        $organiser = User::factory()->organiser()->create(['organisation_id' => $organisation->id]);

        $this->actingAs($superAdmin)->get('/admin/staff/'.$organiser->id)->assertOk();
        $this->actingAs($superAdmin)->get('/admin/staff/'.$organiser->id.'/edit')->assertOk();
    }

    public function test_the_staff_list_only_shows_manageable_accounts(): void
    {
        $ownOrganisation = Organisation::factory()->create();
        $otherOrganisation = Organisation::factory()->create();

        $admin = User::factory()->admin()->create(['organisation_id' => $ownOrganisation->id]);

        User::factory()->organiser()->create(['organisation_id' => $ownOrganisation->id, 'name' => 'Visible Organiser']);
        User::factory()->organiser()->create(['organisation_id' => $otherOrganisation->id, 'name' => 'Hidden Organiser']);
        User::factory()->customer()->create(['organisation_id' => $ownOrganisation->id, 'name' => 'Hidden Customer']);

        $this->actingAs($admin)->get('/admin/staff')
            ->assertOk()
            ->assertSee('Visible Organiser')
            ->assertDontSee('Hidden Organiser')
            ->assertDontSee('Hidden Customer');
    }

    public function test_a_super_admin_never_sees_the_super_admin_account_in_the_staff_list(): void
    {
        $superAdmin = User::factory()->superAdmin()->create(['name' => 'Root Admin']);

        $response = $this->actingAs($superAdmin)->get('/admin/staff');

        $response->assertOk();

        // The staff table only ever contains admins and organisers.
        $this->assertSame(0, $response->viewData('staff')->total());
        $this->assertSame(0, $response->viewData('counts')['all']);
    }

    public function test_an_admin_can_suspend_a_manageable_account(): void
    {
        $organisation = Organisation::factory()->create();
        $admin = User::factory()->admin()->create(['organisation_id' => $organisation->id]);
        $organiser = User::factory()->organiser()->create([
            'organisation_id' => $organisation->id,
            'status' => 'active',
        ]);

        $this->actingAs($admin)->patch('/admin/staff/'.$organiser->id.'/status')->assertRedirect();

        $this->assertSame('suspended', $organiser->fresh()->status);
    }

    public function test_an_admin_cannot_suspend_themselves(): void
    {
        $organisation = Organisation::factory()->create();
        $admin = User::factory()->admin()->create(['organisation_id' => $organisation->id]);

        $this->actingAs($admin)->patch('/admin/staff/'.$admin->id.'/status')->assertRedirect();

        $this->assertSame('active', $admin->fresh()->status);
    }

    public function test_an_admin_cannot_delete_a_manageable_account_of_another_organisation(): void
    {
        $otherOrganisation = Organisation::factory()->create();
        $admin = User::factory()->admin()->create();
        $foreignOrganiser = User::factory()->organiser()->create(['organisation_id' => $otherOrganisation->id]);

        $this->actingAs($admin)->delete('/admin/staff/'.$foreignOrganiser->id)->assertForbidden();

        $this->assertModelExists($foreignOrganiser);
    }

    public function test_the_last_organiser_of_an_organisation_cannot_be_deleted(): void
    {
        $organisation = Organisation::factory()->create();
        $superAdmin = User::factory()->superAdmin()->create();
        $onlyOrganiser = User::factory()->organiser()->create(['organisation_id' => $organisation->id]);

        $this->actingAs($superAdmin)->delete('/admin/staff/'.$onlyOrganiser->id)->assertRedirect();

        $this->assertModelExists($onlyOrganiser);
    }

    public function test_a_manageable_organiser_can_be_deleted(): void
    {
        $organisation = Organisation::factory()->create();
        $superAdmin = User::factory()->superAdmin()->create();

        User::factory()->organiser()->create(['organisation_id' => $organisation->id]);
        $organiser = User::factory()->organiser()->create(['organisation_id' => $organisation->id]);

        $this->actingAs($superAdmin)->delete('/admin/staff/'.$organiser->id)->assertRedirect(route('admin.staff.index'));

        $this->assertModelMissing($organiser);
    }
}
