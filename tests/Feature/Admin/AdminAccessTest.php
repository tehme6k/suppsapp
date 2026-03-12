<?php

use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->withoutVite();
});

test('guests are redirected away from the admin dashboard', function () {
    $response = $this->get('/admin');

    $response->assertRedirect('/login');
});

test('admins can view the admin dashboard', function () {
    $adminRole = Role::findOrCreate('admin');

    $user = User::factory()->create();
    $user->assignRole($adminRole);

    $response = $this
        ->actingAs($user)
        ->get('/admin');

    $response->assertOk();
});

test('non admins can not view the admin dashboard', function () {
    Role::findOrCreate('user');

    $user = User::factory()->create();
    $user->assignRole('user');

    $response = $this
        ->actingAs($user)
        ->get('/admin');

    $response->assertForbidden();
});
