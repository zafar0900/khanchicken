<?php

use App\Models\Customer;
use App\Models\Supply;
use App\Models\SupplyItem;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    (new AdminSeeder)->run();
    $this->admin = User::where('email', 'admin@gmail.com')->first();
    $this->actingAs($this->admin);

    $this->postJson('/admin/supplies', [
        'supply_date' => '2026-12-04',
        'driver_name' => 'Usman',
        'supply_rate' => '300',
        'supply_weight' => '200',
        'farmer_name' => 'Ghulam Rasool',
        'farmer_rate' => '250',
    ]);
    $this->supply = Supply::first();

    $this->postJson('/admin/customers', ['name' => 'Ahmed Khan', 'phone' => '0300 1234567', 'remaining_payment' => '0', 'less_amount' => '10']);
    $this->postJson('/admin/customers', ['name' => 'Bilal Hussain', 'phone' => '0311 7654321', 'remaining_payment' => '0']);
    $this->ahmed = Customer::where('phone', '0300 1234567')->first();
    $this->bilal = Customer::where('phone', '0311 7654321')->first();
});

function itemsUrl(Supply $supply): string
{
    return "/admin/supplies/{$supply->id}/items";
}

it('finds customers with their less for the panel', function () {
    $this->getJson("/admin/supplies/{$this->supply->id}/customers?search=ahmed")
        ->assertOk()
        ->assertJsonCount(1, 'customers')
        ->assertJsonPath('customers.0.name', 'Ahmed Khan')
        ->assertJsonPath('customers.0.less', '10.00')
        ->assertJsonPath('customers.0.item_id', null);

    $this->getJson("/admin/supplies/{$this->supply->id}/customers?search=")
        ->assertJsonCount(0, 'customers');
});

it('marks customers already in the supply', function () {
    $this->postJson(itemsUrl($this->supply), ['customer_id' => $this->ahmed->id, 'weight' => '50', 'less_amount' => '10']);

    $this->getJson("/admin/supplies/{$this->supply->id}/customers?search=ahmed")
        ->assertJsonPath('customers.0.item_id', SupplyItem::first()->id);
});

it('adds a customer to the supply and returns the new table', function () {
    $response = $this->postJson(itemsUrl($this->supply), ['customer_id' => $this->ahmed->id, 'weight' => '50', 'less_amount' => '10'])
        ->assertOk()
        ->assertJson(['success' => true, 'remaining_weight' => 150]);

    // 50 kg at 300 - 10 = 290 a kg
    expect($response->json('html'))->toContain('Ahmed Khan')
        ->toContain('50.00 kg')
        ->toContain('Rs 14,500.00');

    $item = SupplyItem::first();

    expect($item->customer_id)->toBe($this->ahmed->id)
        ->and($item->rate())->toEqual(290)
        ->and($item->payment())->toEqual(14500);
});

it('shows the customers table and the panel on the supply page', function () {
    $this->postJson(itemsUrl($this->supply), ['customer_id' => $this->ahmed->id, 'weight' => '50', 'less_amount' => '10']);
    $this->postJson(itemsUrl($this->supply), ['customer_id' => $this->bilal->id, 'weight' => '20.5', 'less_amount' => '0']);

    $this->get("/admin/supplies/{$this->supply->id}")
        ->assertOk()
        ->assertSee('Customers in this supply')
        ->assertSee('Ahmed Khan')
        ->assertSee('Bilal Hussain')
        ->assertSee('Rs 14,500.00')
        ->assertSee('Rs 6,150.00')
        ->assertSee('70.50 kg')
        ->assertSee('Rs 20,650.00')
        ->assertSee('129.50');
});

it('validates the entry', function () {
    $this->postJson(itemsUrl($this->supply), ['customer_id' => '', 'weight' => '0', 'less_amount' => '-1'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['customer_id', 'weight', 'less_amount']);

    $this->postJson(itemsUrl($this->supply), ['customer_id' => 999, 'weight' => '5', 'less_amount' => '301'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['customer_id', 'less_amount']);

    expect(SupplyItem::count())->toBe(0);
});

it('does not add the same customer twice', function () {
    $this->postJson(itemsUrl($this->supply), ['customer_id' => $this->ahmed->id, 'weight' => '50', 'less_amount' => '10']);

    $this->postJson(itemsUrl($this->supply), ['customer_id' => $this->ahmed->id, 'weight' => '10', 'less_amount' => '10'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('customer_id');
});

it('does not give out more weight than the supply has', function () {
    $this->postJson(itemsUrl($this->supply), ['customer_id' => $this->ahmed->id, 'weight' => '150', 'less_amount' => '0']);

    $this->postJson(itemsUrl($this->supply), ['customer_id' => $this->bilal->id, 'weight' => '50.01', 'less_amount' => '0'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['weight' => 'Only 50.00 kg is left']);

    $this->postJson(itemsUrl($this->supply), ['customer_id' => $this->bilal->id, 'weight' => '50', 'less_amount' => '0'])
        ->assertOk()
        ->assertJson(['remaining_weight' => 0]);
});

it('updates an entry and counts its own weight as available', function () {
    $this->postJson(itemsUrl($this->supply), ['customer_id' => $this->ahmed->id, 'weight' => '150', 'less_amount' => '10']);
    $item = SupplyItem::first();

    $this->putJson(itemsUrl($this->supply)."/{$item->id}", ['weight' => '200', 'less_amount' => '5'])
        ->assertOk()
        ->assertJson(['success' => true, 'remaining_weight' => 0]);

    expect($item->fresh()->weight)->toBe('200.00')
        ->and($item->fresh()->less_amount)->toBe('5.00')
        ->and($item->fresh()->customer_id)->toBe($this->ahmed->id);

    $this->putJson(itemsUrl($this->supply)."/{$item->id}", ['weight' => '200.01', 'less_amount' => '5'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('weight');
});

it('removes an entry', function () {
    $this->postJson(itemsUrl($this->supply), ['customer_id' => $this->ahmed->id, 'weight' => '50', 'less_amount' => '10']);

    $this->deleteJson(itemsUrl($this->supply).'/'.SupplyItem::first()->id)
        ->assertOk()
        ->assertJson(['success' => true, 'remaining_weight' => 200]);

    expect(SupplyItem::count())->toBe(0);
});

it('does not touch an entry through another supply', function () {
    $this->postJson(itemsUrl($this->supply), ['customer_id' => $this->ahmed->id, 'weight' => '50', 'less_amount' => '10']);
    $item = SupplyItem::first();

    $this->postJson('/admin/supplies', [
        'supply_date' => '2026-12-05', 'driver_name' => 'Imran', 'supply_rate' => '300',
        'supply_weight' => '100', 'farmer_name' => 'Rashid', 'farmer_rate' => '250',
    ]);
    $other = Supply::latest('id')->first();

    $this->putJson(itemsUrl($other)."/{$item->id}", ['weight' => '1', 'less_amount' => '0'])->assertNotFound();
    $this->deleteJson(itemsUrl($other)."/{$item->id}")->assertNotFound();

    expect($item->fresh()->weight)->toBe('50.00');
});

it('keeps supply edits from going below what customers already have', function () {
    $this->postJson(itemsUrl($this->supply), ['customer_id' => $this->ahmed->id, 'weight' => '150', 'less_amount' => '20']);

    $supply = [
        'supply_date' => '2026-12-04', 'driver_name' => 'Usman', 'farmer_name' => 'Ghulam Rasool', 'farmer_rate' => '250',
    ];

    $this->putJson("/admin/supplies/{$this->supply->id}", [...$supply, 'supply_rate' => '300', 'supply_weight' => '149'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('supply_weight');

    $this->putJson("/admin/supplies/{$this->supply->id}", [...$supply, 'supply_rate' => '19', 'supply_weight' => '200'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('supply_rate');

    $this->putJson("/admin/supplies/{$this->supply->id}", [...$supply, 'supply_rate' => '320', 'supply_weight' => '150'])
        ->assertOk();

    // A new supply rate flows through to the customer's payment
    expect(SupplyItem::first()->payment())->toEqual(150 * 300);
});

it('removes the entries when the supply or the customer is deleted', function () {
    $this->postJson(itemsUrl($this->supply), ['customer_id' => $this->ahmed->id, 'weight' => '50', 'less_amount' => '10']);
    $this->postJson(itemsUrl($this->supply), ['customer_id' => $this->bilal->id, 'weight' => '50', 'less_amount' => '0']);

    $this->deleteJson("/admin/customers/{$this->ahmed->customer_code}");
    expect(SupplyItem::count())->toBe(1);

    $this->deleteJson("/admin/supplies/{$this->supply->id}");
    expect(SupplyItem::count())->toBe(0);
});

it('sets the expired weight and shows it in red on the top card', function () {
    $this->get("/admin/supplies/{$this->supply->id}")->assertSee('Expire')->assertDontSee('Expired supply');

    $response = $this->putJson("/admin/supplies/{$this->supply->id}/expire", ['expired_weight' => '12.5'])
        ->assertOk()
        ->assertJson(['success' => true, 'expired_weight' => 12.5, 'remaining_weight' => 187.5]);

    // The red block comes back ready to drop in, so the page doesn't reload
    expect($response->json('html'))->toContain('Expired supply')->toContain('12.5 kg')->toContain('Rs 3,750')
        ->and(session('success'))->toBeNull();

    expect($this->supply->fresh()->expired_weight)->toBe('12.50');

    $this->get("/admin/supplies/{$this->supply->id}")
        ->assertSee('Expired supply')
        ->assertSee('12.5 kg')
        ->assertSee('187.50')
        ->assertSee('Rs 3,750');
});

it('marks a supply as complete once every kg is given out or expired', function () {
    addAhmedItem($this);

    $complete = fn () => $this->get('/admin/supplies')->viewData('supplies')->first()->isComplete();

    expect($complete())->toBeFalse();
    $this->get('/admin/supplies')->assertDontSee('All weight given out or expired');

    // 200 kg: 50 to Ahmed, 140 to Bilal, 10 expired
    $this->postJson(itemsUrl($this->supply), ['customer_id' => $this->bilal->id, 'weight' => '140', 'less_amount' => '0']);
    expect($complete())->toBeFalse();

    $this->putJson("/admin/supplies/{$this->supply->id}/expire", ['expired_weight' => '10']);
    expect($complete())->toBeTrue();
    $this->get('/admin/supplies')->assertSee('All weight given out or expired');
});

it('takes expired weight out of what customers can get', function () {
    $this->putJson("/admin/supplies/{$this->supply->id}/expire", ['expired_weight' => '50']);

    $this->postJson(itemsUrl($this->supply), ['customer_id' => $this->ahmed->id, 'weight' => '150.01', 'less_amount' => '0'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('weight');

    $this->postJson(itemsUrl($this->supply), ['customer_id' => $this->ahmed->id, 'weight' => '150', 'less_amount' => '0'])
        ->assertOk()
        ->assertJson(['remaining_weight' => 0]);
});

it('does not expire weight customers already have', function () {
    $this->postJson(itemsUrl($this->supply), ['customer_id' => $this->ahmed->id, 'weight' => '180', 'less_amount' => '0']);

    $this->putJson("/admin/supplies/{$this->supply->id}/expire", ['expired_weight' => '20.01'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['expired_weight' => 'Only 20.00 kg']);

    $this->putJson("/admin/supplies/{$this->supply->id}/expire", ['expired_weight' => '-1'])
        ->assertStatus(422);

    $this->putJson("/admin/supplies/{$this->supply->id}/expire", ['expired_weight' => '20'])->assertOk();

    // Editing keeps its own amount available
    $this->putJson("/admin/supplies/{$this->supply->id}/expire", ['expired_weight' => '15'])->assertOk();
    expect($this->supply->fresh()->remainingWeight())->toEqual(5);
});

it('clears the expired weight with 0', function () {
    $this->putJson("/admin/supplies/{$this->supply->id}/expire", ['expired_weight' => '10']);
    $this->putJson("/admin/supplies/{$this->supply->id}/expire", ['expired_weight' => '0'])->assertOk();

    $this->get("/admin/supplies/{$this->supply->id}")->assertDontSee('Expired supply');
});

it('keeps the supply weight above given out and expired weight', function () {
    $this->postJson(itemsUrl($this->supply), ['customer_id' => $this->ahmed->id, 'weight' => '100', 'less_amount' => '0']);
    $this->putJson("/admin/supplies/{$this->supply->id}/expire", ['expired_weight' => '30']);

    $this->putJson("/admin/supplies/{$this->supply->id}", [
        'supply_date' => '2026-12-04', 'driver_name' => 'Usman', 'supply_rate' => '300',
        'supply_weight' => '129.99', 'farmer_name' => 'Ghulam Rasool', 'farmer_rate' => '250',
    ])->assertStatus(422)->assertJsonValidationErrors('supply_weight');
});

it('shows the supplies given to a customer on their page', function () {
    $this->postJson(itemsUrl($this->supply), ['customer_id' => $this->ahmed->id, 'weight' => '50', 'less_amount' => '10']);

    $this->postJson('/admin/supplies', [
        'supply_date' => '2026-12-06', 'driver_name' => 'Imran', 'supply_rate' => '320',
        'supply_weight' => '100', 'farmer_name' => 'Rashid', 'farmer_rate' => '280',
    ]);
    $later = Supply::latest('id')->first();
    $this->postJson(itemsUrl($later), ['customer_id' => $this->ahmed->id, 'weight' => '20', 'less_amount' => '0']);
    $this->postJson(itemsUrl($later), ['customer_id' => $this->bilal->id, 'weight' => '30', 'less_amount' => '0']);

    $response = $this->get("/admin/customers/{$this->ahmed->customer_code}")
        ->assertOk()
        ->assertSee('Other payments')
        ->assertSeeInOrder(['6 Dec 2026', '20.00 kg', 'Rs 6,400.00', '4 Dec 2026', '50.00 kg', 'Rs 290.00', 'Rs 14,500.00'])
        ->assertSee('70.00 kg')
        ->assertSee('Rs 20,900.00')
        ->assertSee(route('admin.supplies.show', $later));

    expect($response->viewData('items'))->toHaveCount(2);

    $this->get("/admin/customers/{$this->bilal->customer_code}")
        ->assertSee('30.00 kg')
        ->assertDontSee('4 Dec 2026');
});

it('shows an empty supplies table for a new customer', function () {
    $this->get("/admin/customers/{$this->bilal->customer_code}")
        ->assertOk()
        ->assertSee('No supplies yet')
        ->assertSee($this->bilal->user->email)
        ->assertSee($this->bilal->login_password);
});

function addAhmedItem($test, array $data = []): SupplyItem
{
    // 50 kg at 300 - 10 = Rs 14,500
    $test->postJson(itemsUrl($test->supply), [
        'customer_id' => $test->ahmed->id, 'weight' => '50', 'less_amount' => '10', ...$data,
    ]);

    return SupplyItem::latest('id')->first();
}

it('starts a supply entry as unpaid', function () {
    $item = addAhmedItem($this);

    expect($item->status())->toBe(SupplyItem::STATUS_UNPAID)
        ->and($item->remaining())->toEqual(14500);

    $this->get("/admin/customers/{$this->ahmed->customer_code}")
        ->assertSee('Unpaid')
        ->assertSee('Mark as paid');
});

it('marks a supply entry as paid with the tick', function () {
    $item = addAhmedItem($this);

    $this->putJson("/admin/supply-items/{$item->id}/mark-paid")
        ->assertOk()
        ->assertJson(['success' => true, 'redirect_url' => route('admin.customers.show', $this->ahmed)]);

    $item->refresh();

    expect($item->paid_amount)->toBe('14500.00')
        ->and($item->status())->toBe(SupplyItem::STATUS_PAID);

    $this->get("/admin/customers/{$this->ahmed->customer_code}")
        ->assertDontSee('Mark as paid')
        ->assertSee('Fully paid');
});

it('saves a part payment as pending with the rest remaining', function () {
    $item = addAhmedItem($this);

    $this->putJson("/admin/supply-items/{$item->id}/paid", ['paid_amount' => '5000'])->assertOk();

    $item->refresh();

    expect($item->status())->toBe(SupplyItem::STATUS_PENDING)
        ->and($item->remaining())->toEqual(9500);

    $this->get("/admin/customers/{$this->ahmed->customer_code}")
        ->assertSee('Pending')
        ->assertSee('Rs 9,500.00')
        ->assertSee('Payment pending');

    $this->putJson("/admin/supply-items/{$item->id}/paid", ['paid_amount' => '14500'])->assertOk();
    expect($item->fresh()->status())->toBe(SupplyItem::STATUS_PAID);

    $this->putJson("/admin/supply-items/{$item->id}/paid", ['paid_amount' => '0'])->assertOk();
    expect($item->fresh()->status())->toBe(SupplyItem::STATUS_UNPAID);
});

it('does not take more than the payment', function () {
    $item = addAhmedItem($this);

    $this->putJson("/admin/supply-items/{$item->id}/paid", ['paid_amount' => '14500.01'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['paid_amount' => 'Rs 14,500.00']);

    $this->putJson("/admin/supply-items/{$item->id}/paid", ['paid_amount' => '-1'])->assertStatus(422);
    $this->putJson("/admin/supply-items/{$item->id}/paid", ['paid_amount' => 'abc'])->assertStatus(422);

    expect($item->fresh()->paid_amount)->toBe('0.00');
});

it('lists unpaid entries before paid ones', function () {
    $this->postJson('/admin/supplies', [
        'supply_date' => '2026-12-06', 'driver_name' => 'Imran', 'supply_rate' => '320',
        'supply_weight' => '100', 'farmer_name' => 'Rashid', 'farmer_rate' => '280',
    ]);
    $later = Supply::latest('id')->first();

    $older = addAhmedItem($this);
    $this->postJson(itemsUrl($later), ['customer_id' => $this->ahmed->id, 'weight' => '20', 'less_amount' => '0']);
    $newer = SupplyItem::latest('id')->first();

    $ids = fn () => $this->get("/admin/customers/{$this->ahmed->customer_code}")->viewData('items')->pluck('id')->all();

    expect($ids())->toBe([$newer->id, $older->id]);

    $this->putJson("/admin/supply-items/{$newer->id}/mark-paid");
    expect($ids())->toBe([$older->id, $newer->id]);
});

it('shows supply, payment, remaining and paid totals in the top card', function () {
    $item = addAhmedItem($this);
    $this->putJson("/admin/supply-items/{$item->id}/paid", ['paid_amount' => '5000']);

    $this->get("/admin/customers/{$this->ahmed->customer_code}")
        ->assertSeeInOrder(['Total supply', '50.00 kg', 'Total payment', 'Rs 14,500.00', 'Current remaining', 'Rs 9,500.00', 'Total paid', 'Rs 5,000.00'])
        ->assertDontSee('Customer since');
});

it('protects recorded payments when the supply changes', function () {
    $item = addAhmedItem($this);
    $this->putJson("/admin/supply-items/{$item->id}/paid", ['paid_amount' => '14000']);

    // 48 kg at 290 = 13,920, less than what was paid
    $this->putJson(itemsUrl($this->supply)."/{$item->id}", ['weight' => '48', 'less_amount' => '10'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('weight');

    $this->deleteJson(itemsUrl($this->supply)."/{$item->id}")->assertStatus(422);

    $this->putJson("/admin/supplies/{$this->supply->id}", [
        'supply_date' => '2026-12-04', 'driver_name' => 'Usman', 'supply_rate' => '289',
        'supply_weight' => '200', 'farmer_name' => 'Ghulam Rasool', 'farmer_rate' => '250',
    ])->assertStatus(422)->assertJsonValidationErrors('supply_rate');

    $this->deleteJson("/admin/supplies/{$this->supply->id}")->assertStatus(422);

    expect(SupplyItem::count())->toBe(1)->and(Supply::count())->toBe(1);
});

it('adds a payment that lowers only the total remaining', function () {
    $item = addAhmedItem($this);
    $this->putJson("/admin/supply-items/{$item->id}/paid", ['paid_amount' => '9500']);

    // 14,500 payment - 9,500 paid on the row = 5,000 remaining
    expect($this->ahmed->supplyTotals()['remaining'])->toEqual(5000);

    $this->postJson("/admin/customers/{$this->ahmed->customer_code}/payments", ['amount' => '1000'])
        ->assertOk()
        ->assertJson(['success' => true, 'redirect_url' => route('admin.customers.show', [$this->ahmed, 'tab' => 'payments'])]);

    expect($this->ahmed->supplyTotals())->toMatchArray(['paid' => 10500.0, 'remaining' => 4000.0])
        ->and($item->fresh()->paid_amount)->toBe('9500.00')
        ->and($item->fresh()->status())->toBe(SupplyItem::STATUS_PENDING);

    $this->get("/admin/customers/{$this->ahmed->customer_code}")
        ->assertSeeInOrder(['Current remaining', 'Rs 4,000.00', 'Total paid', 'Rs 10,500.00'])
        ->assertSee('Add payment');
});

it('lists other payments in their own tab', function () {
    $item = addAhmedItem($this);
    $this->putJson("/admin/supply-items/{$item->id}/paid", ['paid_amount' => '3000']);

    $this->travelTo(now()->subDay());
    $this->postJson("/admin/customers/{$this->ahmed->customer_code}/payments", ['amount' => '1000']);
    $this->travelBack();
    $this->postJson("/admin/customers/{$this->ahmed->customer_code}/payments", ['amount' => '2500']);

    $page = "/admin/customers/{$this->ahmed->customer_code}";

    $this->get($page)
        ->assertSee('Other payments')
        ->assertSee(route('admin.customers.show', [$this->ahmed, 'tab' => 'payments']))
        ->assertDontSee('No other payments yet');

    // Only the payments added against the total, newest first, not the 3,000 marked on the supply
    $response = $this->get($page.'?tab=payments')->assertOk()->assertSee('Rs 3,500.00 received');

    expect($response->viewData('tab'))->toBe('payments')
        ->and($response->viewData('payments')->pluck('amount')->all())->toBe(['2500.00', '1000.00']);

    $response->assertSeeInOrder(['Rs 2,500.00', 'Rs 1,000.00'])->assertDontSee('Mark supply on');
});

it('shows an empty other payments tab', function () {
    addAhmedItem($this);

    $this->get("/admin/customers/{$this->ahmed->customer_code}?tab=payments")->assertSee('No other payments yet');
});

it('does not add a payment over the total remaining', function () {
    $item = addAhmedItem($this);
    $this->putJson("/admin/supply-items/{$item->id}/paid", ['paid_amount' => '9500']);

    $url = "/admin/customers/{$this->ahmed->customer_code}/payments";

    $this->postJson($url, ['amount' => '5000.01'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['amount' => 'Rs 5,000.00']);

    $this->postJson($url, ['amount' => '0'])->assertStatus(422);
    $this->postJson($url, ['amount' => 'abc'])->assertStatus(422);

    $this->postJson($url, ['amount' => '5000'])->assertOk();
    expect($this->ahmed->supplyTotals()['remaining'])->toEqual(0);

    $this->postJson($url, ['amount' => '1'])->assertStatus(422);

    $this->get("/admin/customers/{$this->ahmed->customer_code}")->assertSee('Fully paid');
});

it('hides driver from the supplies table and drops edit and delete', function () {
    addAhmedItem($this);

    $this->get("/admin/customers/{$this->ahmed->customer_code}")
        ->assertDontSee('>Driver</th>', false)
        ->assertDontSee('Usman')
        ->assertDontSee('data-action="edit"', false)
        ->assertDontSee('data-action="delete"', false);
});

it('shows the less taken off each supply and adds them up on the card', function () {
    addAhmedItem($this);

    $this->postJson('/admin/supplies', [
        'supply_date' => '2026-12-03', 'driver_name' => 'Saleem', 'supply_rate' => '280',
        'supply_weight' => '100', 'farmer_name' => 'Rashid', 'farmer_rate' => '250',
    ]);
    $this->postJson(itemsUrl(Supply::latest('id')->first()), ['customer_id' => $this->ahmed->id, 'weight' => '20', 'less_amount' => '5']);

    // 50 kg x 10 = 500 and 20 kg x 5 = 100
    expect($this->ahmed->supplyTotals()['less'])->toEqual(600);

    $this->get("/admin/customers/{$this->ahmed->customer_code}")
        ->assertSee('>Less</th>', false)
        ->assertSeeInOrder(['Total less', 'Rs 600.00'])
        ->assertSee('Rs 500.00')
        ->assertSee('Rs 100.00');
});

it('adds up supply, customers, remaining and payments on the dashboard', function () {
    $ahmedItem = addAhmedItem($this);
    $this->postJson(itemsUrl($this->supply), ['customer_id' => $this->bilal->id, 'weight' => '30', 'less_amount' => '0']);

    // Ahmed owes 14,500 and Bilal 9,000
    $this->putJson("/admin/supply-items/{$ahmedItem->id}/paid", ['paid_amount' => '4500']);
    $this->postJson("/admin/customers/{$this->bilal->customer_code}/payments", ['amount' => '1000']);

    // The opening amount saved on the customer is not part of what they owe for supplies
    $this->ahmed->forceFill(['remaining_payment' => 50000])->save();

    $response = $this->get('/admin/dashboard')->assertOk();

    // Ahmed still owes 10,000 and Bilal 8,000, the same as on their own pages
    expect($this->ahmed->supplyTotals()['remaining'] + $this->bilal->supplyTotals()['remaining'])->toEqual(18000);


    expect($response->viewData('totalSupply'))->toEqual(200)
        ->and($response->viewData('customerCount'))->toBe(2)
        ->and($response->viewData('totalPaid'))->toEqual(5500)
        ->and($response->viewData('totalRemaining'))->toEqual(18000);

    $response->assertSee('200 kg')->assertSee('Rs 18,000')->assertDontSee('Rs 18,000.00')->assertSee('Rs 5,500');
});
