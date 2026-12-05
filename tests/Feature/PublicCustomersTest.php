<?php

use App\Models\Customer;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    (new AdminSeeder)->run();
    $this->actingAs(User::where('email', 'admin@gmail.com')->first());

    $this->postJson('/admin/customers', ['name' => 'Ahmed Khan', 'phone' => '0300 1234567', 'remaining_payment' => '5000']);
    $this->postJson('/admin/customers', ['name' => 'Bilal Hussain', 'phone' => '0311 7654321', 'remaining_payment' => '0']);

    auth()->logout();
});

it('links to the customers page from the footer', function () {
    $this->get('/')->assertOk()->assertSee(route('customers'));
});

it('lists every customer to visitors without private details', function () {
    $ahmed = Customer::first();

    $this->get('/customers')
        ->assertOk()
        ->assertSeeInOrder(['Ahmed Khan', '100001', 'Bilal Hussain', '100002'])
        ->assertDontSee('0300 1234567')
        ->assertDontSee($ahmed->user->email)
        ->assertDontSee($ahmed->login_password)
        ->assertDontSee('Rs 5,000');
});

it('searches by name or customer id but not by phone', function () {
    $names = fn ($url) => $this->get($url)->viewData('customers')->getCollection()->map(fn ($c) => $c->user->name)->all();

    expect($names('/customers?search=bilal'))->toBe(['Bilal Hussain'])
        ->and($names('/customers?search=100001'))->toBe(['Ahmed Khan'])
        ->and($names('/customers?search=0300'))->toBe([]);

    $this->get('/customers?search=zzz')->assertSee('No customers match');
});
