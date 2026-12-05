<?php

use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function admin(): User
{
    (new AdminSeeder)->run();

    return User::where('email', 'admin@gmail.com')->first();
}

it('seeds the admin account without resetting a changed password', function () {
    $admin = admin();

    expect($admin->isAdmin())->toBeTrue()
        ->and(Hash::check('123123123', $admin->password))->toBeTrue();

    $admin->password = Hash::make('a-new-password');
    $admin->save();
    (new AdminSeeder)->run();

    expect(Hash::check('a-new-password', $admin->fresh()->password))->toBeTrue();
});

it('lets the admin log in and sends them to the dashboard', function () {
    admin();

    $this->postJson('/login', ['email' => 'admin@gmail.com', 'password' => '123123123'])
        ->assertOk()
        ->assertJson(['success' => true, 'redirect_url' => route('admin.dashboard')]);

    $this->assertAuthenticated();
});

it('rejects a wrong password', function () {
    admin();

    $this->postJson('/login', ['email' => 'admin@gmail.com', 'password' => 'wrong-password'])
        ->assertStatus(422)
        ->assertJson(['success' => false]);

    $this->assertGuest();
});

it('does not let customers log in', function () {
    User::factory()->create(['email' => 'customer@example.com']);

    $this->postJson('/login', ['email' => 'customer@example.com', 'password' => 'password'])
        ->assertStatus(422);

    $this->assertGuest();
});

it('sends guests from the dashboard to the login page', function () {
    $this->get('/admin/dashboard')->assertRedirect(route('login'));
});

it('keeps logged in customers out of the admin panel', function () {
    $customer = User::factory()->create();

    $this->actingAs($customer)->get('/admin/dashboard')->assertRedirect(route('login'));
    $this->assertGuest();
});

it('shows the dashboard with only the welcome and the four totals', function () {
    $this->actingAs(admin())
        ->get('/admin/dashboard')
        ->assertOk()
        ->assertSee('Welcome back, Admin')
        ->assertSeeInOrder(['Total supply', 'Total customers', 'Total current remaining', 'Total payments'])
        ->assertDontSee('You are still using the default password')
        ->assertDontSee('Admins');
});

it('redirects a logged in admin away from the login page', function () {
    $this->actingAs(admin())->get('/login')->assertRedirect(route('admin.dashboard'));
});

it('changes the admin password', function () {
    $admin = admin();

    $this->actingAs($admin)
        ->put('/admin/change-password', [
            'current_password' => '123123123',
            'new_password' => 'khan-secure-pass',
            'new_password_confirmation' => 'khan-secure-pass',
        ])
        ->assertRedirect(route('admin.dashboard'))
        ->assertSessionHas('success');

    expect(Hash::check('khan-secure-pass', $admin->fresh()->password))->toBeTrue();
});

it('refuses a password change with the wrong current password', function () {
    $admin = admin();

    $this->actingAs($admin)
        ->from('/admin/change-password')
        ->put('/admin/change-password', [
            'current_password' => 'not-my-password',
            'new_password' => 'khan-secure-pass',
            'new_password_confirmation' => 'khan-secure-pass',
        ])
        ->assertRedirect('/admin/change-password')
        ->assertSessionHasErrors('current_password');

    expect(Hash::check('123123123', $admin->fresh()->password))->toBeTrue();
});

it('logs the admin out', function () {
    $this->actingAs(admin())->post('/logout')->assertRedirect(route('login'));

    $this->assertGuest();
});
