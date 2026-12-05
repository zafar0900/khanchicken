<?php

use App\Models\Customer;
use App\Models\Supply;
use App\Models\SupplyItem;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 12, 10)->setTime(12, 0));

    (new AdminSeeder)->run();
    $this->admin = User::where('email', 'admin@gmail.com')->first();
    $this->actingAs($this->admin);

    $this->postJson('/admin/customers', ['name' => 'Ahmed Khan', 'phone' => '0300 1234567', 'remaining_payment' => '1000']);
    $this->ahmed = Customer::first();
    $this->email = $this->ahmed->user->email;
    $this->password = $this->ahmed->login_password;
});

// A supply at Rs 300 a kg on $date with $weight kg going to Ahmed
function apiSupply($test, string $date, float $weight, float $less = 0): SupplyItem
{
    $test->actingAs($test->admin)->postJson('/admin/supplies', [
        'supply_date' => $date, 'driver_name' => 'Usman', 'supply_rate' => '300',
        'supply_weight' => '500', 'farmer_name' => 'Rashid', 'farmer_rate' => '250',
    ]);
    $supply = Supply::latest('id')->first();
    $test->postJson("/admin/supplies/{$supply->id}/items", ['customer_id' => $test->ahmed->id, 'weight' => $weight, 'less_amount' => $less]);

    return SupplyItem::latest('id')->first();
}

function apiToken($test): string
{
    return $test->postJson('/api/login', ['email' => $test->email, 'password' => $test->password])->json('token');
}

function api($test, string $method, string $uri, array $data = [])
{
    $token = $test->token ??= apiToken($test);
    auth()->forgetGuards();

    return $test->withToken($token)->json($method, $uri, $data);
}

it('logs a customer in and hands back a token', function () {
    $this->postJson('/api/login', ['email' => strtoupper($this->email), 'password' => $this->password])
        ->assertOk()
        ->assertJsonStructure(['token', 'customer' => ['id', 'name', 'email', 'phone']])
        ->assertJsonPath('customer.id', $this->ahmed->customer_code)
        ->assertJsonMissingPath('customer.password');
});

it('turns away a wrong password and an admin', function () {
    $this->postJson('/api/login', ['email' => $this->email, 'password' => 'wrong-password'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('email');

    $this->postJson('/api/login', ['email' => 'admin@gmail.com', 'password' => '123123123'])
        ->assertStatus(422);
});

it('needs a token for everything else', function () {
    auth()->forgetGuards();

    $this->getJson('/api/home')->assertUnauthorized();
    $this->getJson('/api/supplies')->assertUnauthorized();
});

it('keeps admin tokens out of the customer app', function () {
    $token = $this->admin->createToken('test')->plainTextToken;
    auth()->forgetGuards();

    $this->withToken($token)->getJson('/api/home')->assertForbidden();
});

it('shows today on the home screen', function () {
    apiSupply($this, '2026-12-10', 20, 10);
    apiSupply($this, '2026-12-09', 5);

    api($this, 'GET', '/api/home')
        ->assertOk()
        ->assertJsonPath('date', '2026-12-10')
        ->assertJsonCount(1, 'today.items')
        ->assertJsonPath('today.items.0.rate', 290)
        ->assertJsonPath('today.payment', 5800)
        ->assertJsonPath('totals.remaining', 5800 + 1500)
        ->assertJsonPath('totals.total_remaining', 5800 + 1500 + 1000);
});

it('adds up every total for the remaining screen', function () {
    $item = apiSupply($this, '2026-12-08', 10, 5);
    apiSupply($this, '2026-12-09', 4);
    $this->actingAs($this->admin)->putJson("/admin/supply-items/{$item->id}/paid", ['paid_amount' => 2000]);

    $totals = api($this, 'GET', '/api/summary')->assertOk()->json('totals');

    expect($totals)->toMatchArray([
        'weight' => 14,
        'payment' => 2950 + 1200,
        'less' => 50,
        'paid' => 2000,
        'remaining' => 950 + 1200,
        'total_remaining' => 950 + 1200 + 1000,
    ]);
});

it('lists supplies ten a page with the unpaid ones first', function () {
    foreach (range(1, 11) as $day) {
        apiSupply($this, sprintf('2026-11-%02d', $day), 1);
    }
    $paid = SupplyItem::oldest('id')->first();
    $this->actingAs($this->admin)->putJson("/admin/supply-items/{$paid->id}/paid", ['paid_amount' => 300]);

    $first = api($this, 'GET', '/api/supplies')->assertOk();

    $first->assertJsonCount(10, 'data')
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonPath('meta.total', 11)
        ->assertJsonPath('unpaid.count', 10)
        ->assertJsonPath('unpaid.amount', 3000)
        ->assertJsonPath('data.0.date', '2026-11-11');

    api($this, 'GET', '/api/supplies?page=2')
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.status', 'paid');
});

it('only shows the customer their own supplies', function () {
    apiSupply($this, '2026-12-10', 3);

    $this->actingAs($this->admin)->postJson('/admin/customers', ['name' => 'Bilal', 'phone' => '0311 7654321', 'remaining_payment' => '0']);
    $bilal = Customer::latest('id')->first();

    $this->token = $this->postJson('/api/login', ['email' => $bilal->user->email, 'password' => $bilal->login_password])->json('token');

    api($this, 'GET', '/api/supplies')->assertJsonCount(0, 'data');
    api($this, 'GET', '/api/home')->assertJsonCount(0, 'today.items');
});

it('changes the password and logs out the other phones', function () {
    $other = apiToken($this);

    api($this, 'PUT', '/api/password', [
        'current_password' => $this->password,
        'password' => 'new-secret-123',
        'password_confirmation' => 'new-secret-123',
    ])->assertOk();

    $user = $this->ahmed->user->fresh();
    expect(Hash::check('new-secret-123', $user->password))->toBeTrue()
        ->and($this->ahmed->fresh()->login_password)->toBe('new-secret-123')
        ->and($user->tokens()->count())->toBe(1);

    auth()->forgetGuards();
    $this->withToken($other)->getJson('/api/home')->assertUnauthorized();
});

it('checks the current password and the confirmation', function () {
    api($this, 'PUT', '/api/password', [
        'current_password' => 'not-it-at-all',
        'password' => 'new-secret-123',
        'password_confirmation' => 'something-else',
    ])->assertStatus(422)->assertJsonValidationErrors(['current_password', 'password']);
});

it('logs out by dropping the token', function () {
    api($this, 'POST', '/api/logout')->assertOk();

    expect($this->ahmed->user->tokens()->count())->toBe(0);
});
