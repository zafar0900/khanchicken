<?php

use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Supply;
use App\Models\SupplyItem;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 12, 10)->setTime(12, 0));

    (new AdminSeeder)->run();
    $this->actingAs(User::where('email', 'admin@gmail.com')->first());

    $this->postJson('/admin/customers', ['name' => 'Ahmed Khan', 'phone' => '0300 1234567', 'remaining_payment' => '7000']);
    $this->ahmed = Customer::first();
});

// 500 kg at 300 from a farmer at 250, of which the customer takes $weight
function overallSupply($test, string $date, float $weight, float $expired = 0): Supply
{
    $test->postJson('/admin/supplies', [
        'supply_date' => $date, 'driver_name' => 'Usman', 'supply_rate' => '300',
        'supply_weight' => '500', 'farmer_name' => 'Rashid', 'farmer_rate' => '250',
    ]);
    $supply = Supply::latest('id')->first();
    $test->postJson("/admin/supplies/{$supply->id}/items", ['customer_id' => $test->ahmed->id, 'weight' => $weight, 'less_amount' => '0']);

    if ($expired > 0) {
        $test->putJson("/admin/supplies/{$supply->id}/expire", ['expired_weight' => $expired]);
    }

    return $supply;
}

function overallAnalytics($test, array $query = []): array
{
    return $test->getJson('/admin/analytics?'.http_build_query($query))->assertOk()->json();
}

it('shows the analytics tab with its filters', function () {
    $this->get('/admin/dashboard')->assertSee(route('admin.analytics'));

    $this->get('/admin/analytics')
        ->assertOk()
        ->assertSee('Weekly')
        ->assertSee('Monthly')
        ->assertSee('Yearly')
        ->assertSee('Date wise')
        ->assertSee('name="from"', false)
        ->assertSee('name="to"', false);
});

it('keeps non admins out', function () {
    auth()->logout();

    $this->get('/admin/analytics')->assertRedirect(route('login'));
});

it('adds up the week across every customer and supply', function () {
    overallSupply($this, '2026-12-08', 10, 20);
    overallSupply($this, '2026-12-01', 50);

    $this->postJson("/admin/customers/{$this->ahmed->customer_code}/payments", ['amount' => '1000']);

    $data = overallAnalytics($this);
    $days = collect($data['buckets'])->keyBy('title');

    expect($data['range'])->toBe('week')
        ->and($data['from'])->toBe('2026-12-04')
        ->and($data['to'])->toBe('2026-12-10')
        ->and($data['buckets'])->toHaveCount(7)
        ->and($days['Tuesday, 8 Dec 2026'])->toMatchArray(['weight' => 500, 'supply_amount' => 150000, 'expired' => 20, 'expired_amount' => 6000, 'less' => 0, 'sales' => 3000, 'paid' => 0])
        ->and($days['Thursday, 10 Dec 2026']['paid'])->toEqual(1000)
        ->and($data['totals'])->toMatchArray(['weight' => 500, 'sales' => 3000, 'paid' => 1000])
        ->and($data['remaining'])->toEqual(3000 + 15000 - 1000)
        ->and($data['total_remaining'])->toEqual(7000 + 3000 + 15000 - 1000);
});

it('adds up the supply amount and the less given to customers', function () {
    $supply = overallSupply($this, '2026-12-09', 10);

    $this->postJson('/admin/customers', ['name' => 'Bilal', 'phone' => '0311 7654321', 'remaining_payment' => '0']);
    $this->postJson("/admin/supplies/{$supply->id}/items", ['customer_id' => Customer::latest('id')->first()->id, 'weight' => '40', 'less_amount' => '5']);
    overallSupply($this, '2026-12-10', 0.5);

    $data = overallAnalytics($this);
    $days = collect($data['buckets'])->keyBy('title');

    // 40 kg with Rs 5 less a kg = 200 off, Ahmed's supplies had no less
    expect($days['Wednesday, 9 Dec 2026'])->toMatchArray(['supply_amount' => 150000, 'less' => 200, 'sales' => 3000 + 11800])
        ->and($data['totals'])->toMatchArray(['supply_amount' => 300000, 'less' => 200]);

    $this->get('/admin/analytics')->assertSee('Total supply amount')->assertSee('Total less');
});

it('switches to date wise when both dates are given', function () {
    overallSupply($this, '2026-11-02', 10);
    overallSupply($this, '2026-11-20', 5);
    overallSupply($this, '2026-11-25', 7);

    $data = overallAnalytics($this, ['range' => 'week', 'from' => '2026-11-01', 'to' => '2026-11-20']);

    expect($data['range'])->toBe('custom')
        ->and($data['buckets'])->toHaveCount(20)
        ->and($data['period'])->toBe('1 Nov 2026 to 20 Nov 2026')
        ->and($data['totals']['sales'])->toEqual(4500);
});

it('groups a long date range by month', function () {
    overallSupply($this, '2026-02-14', 10);
    overallSupply($this, '2026-06-01', 4);

    $data = overallAnalytics($this, ['from' => '2026-01-15', 'to' => '2026-06-30']);
    $months = collect($data['buckets'])->keyBy('title');

    expect($data['buckets'])->toHaveCount(6)
        ->and($months['February 2026']['sales'])->toEqual(3000)
        ->and($months['June 2026']['weight'])->toEqual(500);
});

it('covers 30 days for monthly and 12 months for yearly', function () {
    overallSupply($this, '2026-11-15', 10);
    overallSupply($this, '2026-03-02', 4);

    expect(overallAnalytics($this, ['range' => 'month'])['buckets'])->toHaveCount(30)
        ->and(overallAnalytics($this, ['range' => 'year'])['totals']['sales'])->toEqual(4200);
});

it('rejects a to date before the from date', function () {
    $this->getJson('/admin/analytics?from=2026-12-10&to=2026-12-01')
        ->assertStatus(422)
        ->assertJsonValidationErrors('to');
});

it('deletes every customer, supply and payment but keeps the admin', function () {
    overallSupply($this, '2026-12-08', 10, 20);
    $this->postJson("/admin/customers/{$this->ahmed->customer_code}/payments", ['amount' => '1000']);

    $this->deleteJson('/admin/data', ['confirm' => 'DELETE'])
        ->assertOk()
        ->assertJson(['success' => true]);

    expect(Customer::count())->toBe(0)
        ->and(Supply::count())->toBe(0)
        ->and(SupplyItem::count())->toBe(0)
        ->and(CustomerPayment::count())->toBe(0)
        ->and(User::pluck('email')->all())->toBe(['admin@gmail.com']);

    $this->get('/admin/analytics')->assertOk()->assertSee('Delete all data');
});

it('keeps the data unless DELETE is typed', function () {
    $this->deleteJson('/admin/data', ['confirm' => 'delete'])->assertStatus(422)->assertJsonValidationErrors('confirm');
    $this->deleteJson('/admin/data')->assertStatus(422);

    expect(Customer::count())->toBe(1);
});

it('lets only admins delete the data', function () {
    auth()->logout();

    $this->deleteJson('/admin/data', ['confirm' => 'DELETE'])->assertUnauthorized();
    expect(Customer::count())->toBe(1);
});
