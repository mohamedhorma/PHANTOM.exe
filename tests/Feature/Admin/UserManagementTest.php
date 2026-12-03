<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));
    }

    public function test_regular_users_are_forbidden(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.users.store'), [])->assertForbidden();
    }

    public function test_admin_sees_paginated_users_and_stats(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory(14)->create();

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/users/index')
                ->has('users.data', 10)
                ->where('users.total', 15)
                ->where('stats.admins', 1)
                ->has('users.data.0', fn (Assert $row) => $row
                    ->hasAll(['id', 'name', 'email', 'role', 'verified', 'created_at'])
                    ->missing('password')
                )
            );
    }

    public function test_admin_can_search_filter_and_sort(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Zed Admin']);
        User::factory()->create(['name' => 'Alice Martin']);
        User::factory()->unverified()->create(['name' => 'Bob Martin']);

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['search' => 'martin', 'sort' => 'name', 'direction' => 'asc']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('users.total', 2)
                ->where('users.data.0.name', 'Alice Martin')
                ->where('query.search', 'martin')
            );

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['filter' => ['verified' => '0']]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('users.total', 1)
                ->where('users.data.0.name', 'Bob Martin')
            );

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['filter' => ['role' => 'admin']]))
            ->assertInertia(fn (Assert $page) => $page->where('users.total', 1));
    }

    public function test_invalid_sort_column_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['sort' => 'password']))
            ->assertSessionHasErrors('sort');
    }

    public function test_admin_can_create_a_user(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'New Admin',
                'email' => 'new@example.com',
                'role' => 'admin',
                'password' => 'password-123',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $created = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertSame(Role::Admin, $created->role);
    }

    public function test_create_validates_input(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), ['name' => '', 'email' => 'not-an-email', 'role' => 'owner'])
            ->assertSessionHasErrors(['name', 'email', 'role', 'password']);
    }

    public function test_admin_can_update_without_changing_password(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        $hash = $user->password;

        $this->actingAs($admin)
            ->put(route('admin.users.update', $user), [
                'name' => 'Renamed',
                'email' => $user->email,
                'role' => 'admin',
                'password' => '',
            ])
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('Renamed', $user->name);
        $this->assertSame(Role::Admin, $user->role);
        $this->assertSame($hash, $user->password);
    }

    public function test_admin_cannot_remove_their_own_admin_role(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('admin.users.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => 'user',
            ])
            ->assertSessionHasErrors('role');

        $this->assertTrue($admin->fresh()->isAdmin());
    }

    public function test_admin_can_delete_others_but_not_themselves(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $this->actingAs($admin)->delete(route('admin.users.destroy', $user))->assertSessionHas('success');
        $this->assertModelMissing($user);

        $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))->assertSessionHas('error');
        $this->assertModelExists($admin);
    }

    public function test_registration_cannot_assign_a_role(): void
    {
        $this->post(route('register'), [
            'name' => 'Sneaky',
            'email' => 'sneaky@example.com',
            'role' => 'admin',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertSame(Role::User, User::where('email', 'sneaky@example.com')->firstOrFail()->fresh()->role);
    }
}
