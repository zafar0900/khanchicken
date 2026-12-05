<?php

use App\Models\Supply;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    (new AdminSeeder)->run();
    $this->admin = User::where('email', 'admin@gmail.com')->first();
});

function supplyData(array $overrides = []): array
{
    return array_merge([
        'supply_date' => '2026-12-04',
        'driver_name' => 'Imran',
        'supply_rate' => '450',
        'supply_weight' => '1200.5',
        'farmer_name' => 'Rashid Farms',
        'farmer_rate' => '420',
    ], $overrides);
}

function seedSupplies($test): void
{
    $test->actingAs($test->admin);
    $test->postJson('/admin/supplies', supplyData(['supply_date' => '2026-11-01', 'driver_name' => 'Imran', 'farmer_name' => 'Rashid Farms']));
    $test->postJson('/admin/supplies', supplyData(['supply_date' => '2026-11-15', 'driver_name' => 'Saleem', 'farmer_name' => 'Green Valley']));
    $test->postJson('/admin/supplies', supplyData(['supply_date' => '2026-12-02', 'driver_name' => 'Kashif', 'farmer_name' => 'Rashid Farms']));
}

function driversOn($response): array
{
    return $response->viewData('supplies')->pluck('driver_name')->all();
}

it('shows the supply page to admins only', function () {
    $this->get('/admin/supplies')->assertRedirect(route('login'));

    $this->actingAs($this->admin)->get('/admin/supplies')
        ->assertOk()
        ->assertSee('Add new supply')
        ->assertSee('No supplies yet');
});

it('keeps customers out of the supply page', function () {
    $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

    $this->actingAs($customer)->get('/admin/supplies')->assertRedirect(route('login'));
    $this->actingAs($customer)->postJson('/admin/supplies', supplyData());

    expect(Supply::count())->toBe(0);
});

it('adds a supply and lists it in the table', function () {
    $this->actingAs($this->admin)
        ->postJson('/admin/supplies', supplyData())
        ->assertOk()
        ->assertJson(['success' => true, 'redirect_url' => route('admin.supplies.index')]);

    $supply = Supply::first();

    expect($supply->supply_date->format('Y-m-d'))->toBe('2026-12-04')
        ->and($supply->supply_weight)->toBe('1200.50')
        ->and($supply->farmer_name)->toBe('Rashid Farms');

    $this->get('/admin/supplies')
        ->assertSee('4 Dec 2026')
        ->assertSee('Imran')
        ->assertSee('1,200.50 kg')
        ->assertSee('Rs 450.00')
        ->assertSee('Rs 420.00');
});

it('validates the supply fields', function () {
    $this->actingAs($this->admin)
        ->postJson('/admin/supplies', [
            'supply_date' => '04/12/2026',
            'driver_name' => '',
            'supply_rate' => '-1',
            'supply_weight' => '0',
            'farmer_name' => '',
            'farmer_rate' => 'abc',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['supply_date', 'driver_name', 'supply_rate', 'supply_weight', 'farmer_name', 'farmer_rate']);

    expect(Supply::count())->toBe(0);
});

it('shows a supply with its amounts', function () {
    $this->actingAs($this->admin)->postJson('/admin/supplies', supplyData(['supply_weight' => '100']));

    $this->get('/admin/supplies/'.Supply::first()->id)
        ->assertOk()
        ->assertSee('Rs 45,000.00')
        ->assertSee('Rs 42,000.00')
        ->assertSee('Rs 3,000.00')
        ->assertDontSee('data-action', false);
});

it('updates a supply', function () {
    $this->actingAs($this->admin)->postJson('/admin/supplies', supplyData());
    $supply = Supply::first();

    $this->putJson("/admin/supplies/{$supply->id}", supplyData(['supply_date' => '2026-12-01', 'driver_name' => 'Saleem', 'farmer_rate' => '430']))
        ->assertOk()
        ->assertJson(['success' => true]);

    $supply->refresh();

    expect($supply->supply_date->format('Y-m-d'))->toBe('2026-12-01')
        ->and($supply->driver_name)->toBe('Saleem')
        ->and($supply->farmer_rate)->toBe('430.00');
});

it('deletes a supply', function () {
    $this->actingAs($this->admin)->postJson('/admin/supplies', supplyData());

    $this->deleteJson('/admin/supplies/'.Supply::first()->id)
        ->assertOk()
        ->assertJson(['success' => true, 'redirect_url' => route('admin.supplies.index')]);

    expect(Supply::count())->toBe(0);
});

it('lists the newest supply date first', function () {
    seedSupplies($this);

    expect(driversOn($this->get('/admin/supplies')))->toBe(['Kashif', 'Saleem', 'Imran']);
});

it('searches supplies by driver or farmer name', function () {
    seedSupplies($this);

    expect(driversOn($this->get('/admin/supplies?search=saleem')))->toBe(['Saleem'])
        ->and(driversOn($this->get('/admin/supplies?search=rashid')))->toBe(['Kashif', 'Imran'])
        ->and(driversOn($this->get('/admin/supplies?search=%25')))->toBe([]);
});

it('filters supplies by date range', function () {
    seedSupplies($this);

    expect(driversOn($this->get('/admin/supplies?from=2026-11-10')))->toBe(['Kashif', 'Saleem'])
        ->and(driversOn($this->get('/admin/supplies?to=2026-11-15')))->toBe(['Saleem', 'Imran'])
        ->and(driversOn($this->get('/admin/supplies?from=2026-11-10&to=2026-11-30')))->toBe(['Saleem'])
        ->and(driversOn($this->get('/admin/supplies?from=2026-11-30&to=2026-11-10')))->toBe(['Saleem'])
        ->and(driversOn($this->get('/admin/supplies?from=2026-11-10&search=rashid')))->toBe(['Kashif']);
});

it('ignores dates in the wrong format', function () {
    seedSupplies($this);

    expect(driversOn($this->get('/admin/supplies?from=yesterday&to=2026-02-31')))->toHaveCount(3);
});

it('shows a no match message when filters find nothing', function () {
    seedSupplies($this);

    $this->get('/admin/supplies?search=nobody')
        ->assertOk()
        ->assertSee('No supplies match')
        ->assertDontSee('No supplies yet');
});

it('shows the supply totals in the cards', function () {
    seedSupplies($this);

    $this->get('/admin/supplies')
        ->assertSee('3,601.50 kg')
        ->assertSee('Rs 1,620,675.00');
});

it('has a supply tab in the admin menu', function () {
    $this->actingAs($this->admin)->get('/admin/dashboard')
        ->assertSee(route('admin.supplies.index'));
});
