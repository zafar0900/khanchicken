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

    $this->postJson('/admin/customers', ['name' => 'Ahmed Khan', 'phone' => '0300 1234567', 'remaining_payment' => '0']);
    $this->ahmed = Customer::first();
});

function supplyOn(string $date, float $weight, $test): SupplyItem
{
    $test->postJson('/admin/supplies', [
        'supply_date' => $date, 'driver_name' => 'Usman', 'supply_rate' => '300',
        'supply_weight' => '500', 'farmer_name' => 'Rashid', 'farmer_rate' => '250',
    ]);
    $supply = Supply::latest('id')->first();
    $test->postJson("/admin/supplies/{$supply->id}/items", ['customer_id' => $test->ahmed->id, 'weight' => $weight, 'less_amount' => '0']);

    return SupplyItem::latest('id')->first();
}

function analyticsFor($test, string $range = 'week'): array
{
    return $test->getJson("/admin/customers/{$test->ahmed->customer_code}/analytics?range={$range}")->assertOk()->json();
}

it('shows the analytics page with a range dropdown', function () {
    $this->get("/admin/customers/{$this->ahmed->customer_code}/analytics")
        ->assertOk()
        ->assertSee('Ahmed Khan analytics')
        ->assertSee('Weekly')
        ->assertSee('Monthly')
        ->assertSee('Yearly')
        ->assertSee('Show as table');
});

it('links to analytics from the customer page', function () {
    $this->get("/admin/customers/{$this->ahmed->customer_code}")
        ->assertSee(route('admin.customers.analytics', $this->ahmed))
        ->assertSee('Analytics');
});

it('keeps non admins out of analytics', function () {
    auth()->logout();

    $this->get("/admin/customers/{$this->ahmed->customer_code}/analytics")->assertRedirect(route('login'));
});

it('groups supply and payments by day for the week', function () {
    $item = supplyOn('2026-12-08', 10, $this);
    supplyOn('2026-12-10', 5, $this);
    supplyOn('2026-12-01', 20, $this);

    $this->putJson("/admin/supply-items/{$item->id}/paid", ['paid_amount' => '1000']);
    $this->postJson("/admin/customers/{$this->ahmed->customer_code}/payments", ['amount' => '500']);

    $data = analyticsFor($this);
    $days = collect($data['buckets'])->keyBy('title');

    expect($data['buckets'])->toHaveCount(7)
        ->and($data['buckets'][0]['title'])->toBe('Friday, 4 Dec 2026')
        ->and($days['Tuesday, 8 Dec 2026'])->toMatchArray(['weight' => 10, 'supply' => 3000, 'paid' => 0])
        ->and($days['Thursday, 10 Dec 2026'])->toMatchArray(['weight' => 5, 'supply' => 1500, 'paid' => 1500])
        ->and($data['totals'])->toMatchArray(['weight' => 15, 'supply' => 4500, 'paid' => 1500])
        ->and($data['remaining'])->toEqual(10500 - 1500);
});

it('covers 30 days for monthly and 12 months for yearly', function () {
    supplyOn('2026-11-15', 10, $this);
    supplyOn('2026-03-02', 4, $this);
    supplyOn('2025-11-30', 50, $this);

    $month = analyticsFor($this, 'month');
    expect($month['buckets'])->toHaveCount(30)
        ->and($month['totals']['weight'])->toEqual(10);

    $year = analyticsFor($this, 'year');
    $months = collect($year['buckets'])->keyBy('title');

    expect($year['buckets'])->toHaveCount(12)
        ->and($year['buckets'][0]['title'])->toBe('January 2026')
        ->and($months['November 2026']['weight'])->toEqual(10)
        ->and($months['March 2026']['supply'])->toEqual(1200)
        ->and($year['totals']['weight'])->toEqual(14);
});

it('falls back to weekly for an unknown range', function () {
    expect(analyticsFor($this, 'decade')['range'])->toBe('week');
});

it('logs the change each time a supply row payment moves', function () {
    $item = supplyOn('2026-12-10', 10, $this);

    $this->putJson("/admin/supply-items/{$item->id}/paid", ['paid_amount' => '1000']);
    $this->putJson("/admin/supply-items/{$item->id}/mark-paid");
    $this->putJson("/admin/supply-items/{$item->id}/paid", ['paid_amount' => '2500']);

    expect(CustomerPayment::where('supply_item_id', $item->id)->pluck('amount')->all())->toBe(['1000.00', '2000.00', '-500.00'])
        ->and($this->ahmed->supplyTotals()['paid'])->toEqual(2500);
});

it('pages the customer supplies table after 10 rows', function () {
    foreach (range(1, 11) as $day) {
        supplyOn('2026-11-'.str_pad($day, 2, '0', STR_PAD_LEFT), 1, $this);
    }

    $page = $this->get("/admin/customers/{$this->ahmed->customer_code}");

    expect($page->viewData('items'))->toHaveCount(10)
        ->and($page->viewData('items')->total())->toBe(11);

    expect($this->get("/admin/customers/{$this->ahmed->customer_code}?page=2")->viewData('items'))->toHaveCount(1);
});
