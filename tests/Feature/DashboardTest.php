<?php

use App\Models\Supply;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 12, 10)->setTime(12, 0));

    (new AdminSeeder)->run();
    $this->actingAs(User::where('email', 'admin@gmail.com')->first());
});

function addSupply($test, string $date, string $driver, string $weight = '200'): Supply
{
    $test->postJson('/admin/supplies', [
        'supply_date' => $date, 'driver_name' => $driver, 'supply_rate' => '300',
        'supply_weight' => $weight, 'farmer_name' => 'Rashid Farms', 'farmer_rate' => '250',
    ]);

    return Supply::latest('id')->first();
}

it('lists only today\'s supplies in the order they were added', function () {
    addSupply($this, '2026-12-10', 'Imran');
    addSupply($this, '2026-12-09', 'Yesterday Driver');
    $second = addSupply($this, '2026-12-10', 'Saleem', '12500');

    $response = $this->get('/admin/dashboard')->assertOk();

    expect($response->viewData('todaySupplies')->pluck('driver_name')->all())->toBe(['Imran', 'Saleem']);

    $response->assertSee("Today's supply", false)
        ->assertSeeInOrder(['Imran', 'Saleem'])
        ->assertDontSee('Yesterday Driver')
        ->assertSee('12.5 Ton')
        ->assertSee(route('admin.supplies.show', $second));
});

it('shows how much of today\'s supply is given out', function () {
    $supply = addSupply($this, '2026-12-10', 'Imran');

    $this->postJson('/admin/customers', ['name' => 'Ahmed Khan', 'phone' => '0300 1234567', 'remaining_payment' => '0']);
    $customerId = \App\Models\Customer::first()->id;
    $this->postJson("/admin/supplies/{$supply->id}/items", ['customer_id' => $customerId, 'weight' => '150', 'less_amount' => '0']);
    $this->putJson("/admin/supplies/{$supply->id}/expire", ['expired_weight' => '20']);

    $this->get('/admin/dashboard')
        ->assertSee('Customers')
        ->assertSee('30 kg left');

    $this->putJson("/admin/supplies/{$supply->id}/expire", ['expired_weight' => '50']);

    $this->get('/admin/dashboard')->assertSee('All given out');
});

it('shows an empty state when nothing came in today', function () {
    addSupply($this, '2026-12-09', 'Imran');

    $response = $this->get('/admin/dashboard')->assertSee('No supply added today yet');

    expect($response->viewData('todaySupplies'))->toBeEmpty();
});
