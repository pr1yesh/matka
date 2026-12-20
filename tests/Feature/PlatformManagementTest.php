<?php

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('Admin');
    Role::findOrCreate('User');
});

function managementAdmin(): User
{
    $user = User::factory()->create();
    $user->assignRole('Admin');

    return $user;
}

test('dashboard renders for authenticated users', function () {
    $user = User::factory()->create();
    $user->assignRole('User');

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk();
});

test('reports are restricted to administrators', function () {
    $user = User::factory()->create();
    $user->assignRole('User');

    $this->actingAs($user)
        ->get(route('reports.index'))
        ->assertForbidden();

    $this->actingAs(managementAdmin())
        ->get(route('reports.index'))
        ->assertOk();
});

test('admin can change a user role', function () {
    $user = User::factory()->create();
    $user->assignRole('User');

    Livewire::actingAs(managementAdmin())
        ->test('admin.users')
        ->call('setRole', $user, 'Admin');

    expect($user->fresh()->hasRole('Admin'))->toBeTrue();
});

test('role seeder creates operational permissions', function () {
    $this->seed(RoleSeeder::class);

    $admin = managementAdmin();

    expect($admin->hasPermissionTo('manage users'))->toBeTrue()
        ->and($admin->hasPermissionTo('view reports'))->toBeTrue();
});
