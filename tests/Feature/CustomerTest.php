<?php

use App\Models\Customer;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    (new AdminSeeder)->run();
    $this->admin = User::where('email', 'admin@gmail.com')->first();
});

function customerData(array $overrides = []): array
{
    return array_merge([
        'name' => 'Ahmed Khan',
        'phone' => '0300 1234567',
        'remaining_payment' => '1500.50',
    ], $overrides);
}

it('shows the customers page to admins only', function () {
    $this->get('/admin/customers')->assertRedirect(route('login'));

    $this->actingAs($this->admin)->get('/admin/customers')
        ->assertOk()
        ->assertSee('Add customer')
        ->assertSee('No customers yet');
});

it('creates a customer with a generated numeric id, email and password', function () {
    $this->actingAs($this->admin)
        ->postJson('/admin/customers', customerData())
        ->assertOk()
        ->assertJson(['success' => true, 'redirect_url' => route('admin.customers.index')]);

    $customer = Customer::with('user')->first();

    expect($customer->customer_code)->toBe(Customer::FIRST_CODE)
        ->and($customer->phone)->toBe('0300 1234567')
        ->and($customer->remaining_payment)->toBe('1500.50')
        ->and($customer->user->name)->toBe('Ahmed Khan')
        ->and($customer->user->email)->toBe('ahmedkhan.100001@khanchicken.com')
        ->and($customer->user->role)->toBe(User::ROLE_CUSTOMER)
        ->and($customer->login_password)->toMatch('/^\d{8}$/')
        ->and(Hash::check($customer->login_password, $customer->user->password))->toBeTrue();
});

it('stores the visible password encrypted, not as plain text', function () {
    $this->actingAs($this->admin)->postJson('/admin/customers', customerData());

    $customer = Customer::first();
    $raw = \DB::table('customers')->value('login_password');

    expect($raw)->not->toBe($customer->login_password);
});

it('gives each new customer the next id', function () {
    $this->actingAs($this->admin);
    $this->postJson('/admin/customers', customerData());
    $this->postJson('/admin/customers', customerData(['name' => 'Bilal', 'phone' => '0311 7654321']));

    expect(Customer::orderBy('id')->pluck('customer_code')->all())->toBe([100001, 100002]);
});

it('validates the customer fields', function () {
    $this->actingAs($this->admin)
        ->postJson('/admin/customers', ['name' => '', 'phone' => 'abc', 'remaining_payment' => '-5'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['name', 'phone', 'remaining_payment']);

    expect(Customer::count())->toBe(0);
});

it('rejects a duplicate phone number', function () {
    $this->actingAs($this->admin);
    $this->postJson('/admin/customers', customerData());

    $this->postJson('/admin/customers', customerData(['name' => 'Someone else']))
        ->assertStatus(422)
        ->assertJsonValidationErrors('phone');
});

it('lists customers in the table', function () {
    $this->actingAs($this->admin)->postJson('/admin/customers', customerData());

    $this->get('/admin/customers')
        ->assertOk()
        ->assertSee('100001')
        ->assertSee('Ahmed Khan')
        ->assertSee('ahmedkhan.100001@khanchicken.com')
        ->assertDontSee('Rs 1,500.50');
});

it('does not let customers into the admin customers page', function () {
    $this->actingAs($this->admin)->postJson('/admin/customers', customerData());
    $customerUser = Customer::first()->user;
    auth()->logout();

    $this->actingAs($customerUser)->post('/admin/customers', customerData(['phone' => '0322 0000000']))
        ->assertRedirect(route('login'));

    expect(Customer::count())->toBe(1);
});

it('falls back to a plain email name when the name has no usable letters', function () {
    $this->actingAs($this->admin)->postJson('/admin/customers', customerData(['name' => '!!!']));

    expect(Customer::first()->user->email)->toBe('customer.100001@khanchicken.com');
});

it('shows the password and summary cards on the customers page', function () {
    $this->actingAs($this->admin);
    $this->postJson('/admin/customers', customerData());
    $this->postJson('/admin/customers', customerData(['name' => 'Bilal', 'phone' => '0311 7654321', 'remaining_payment' => '0']));

    $this->get('/admin/customers')
        ->assertOk()
        ->assertSee(Customer::first()->login_password)
        ->assertDontSee('Add customers and keep track of what they still owe')
        ->assertSeeInOrder(['Total customers', '2', 'Total remaining', 'Rs 0.00'])
        ->assertDontSee('>Payment pending</h2>', false)
        ->assertDontSee('>Fully paid</h2>', false);
});

it('updates a customer but keeps their login email', function () {
    $this->actingAs($this->admin)->postJson('/admin/customers', customerData());
    $customer = Customer::first();
    $password = $customer->login_password;

    $this->putJson("/admin/customers/{$customer->customer_code}", [
        'name' => 'Ahmed Raza',
        'phone' => '0300 1234567',
        'remaining_payment' => '200',
    ])->assertOk()->assertJson(['success' => true]);

    $customer->refresh();

    expect($customer->user->name)->toBe('Ahmed Raza')
        ->and($customer->user->email)->toBe('ahmedkhan.100001@khanchicken.com')
        ->and($customer->remaining_payment)->toBe('200.00')
        ->and($customer->customer_code)->toBe(100001)
        ->and($customer->login_password)->toBe($password);
});

it('does not let an edit take another customers phone', function () {
    $this->actingAs($this->admin);
    $this->postJson('/admin/customers', customerData());
    $this->postJson('/admin/customers', customerData(['name' => 'Bilal', 'phone' => '0311 7654321']));
    $bilal = Customer::where('phone', '0311 7654321')->first();

    $this->putJson("/admin/customers/{$bilal->customer_code}", customerData(['name' => 'Bilal']))
        ->assertStatus(422)
        ->assertJsonValidationErrors('phone');
});

it('deletes a customer together with their login', function () {
    $this->actingAs($this->admin)->postJson('/admin/customers', customerData());
    $customer = Customer::first();
    $userId = $customer->user_id;

    $this->deleteJson("/admin/customers/{$customer->customer_code}")
        ->assertOk()
        ->assertJson(['success' => true]);

    expect(Customer::count())->toBe(0)
        ->and(User::find($userId))->toBeNull()
        ->and(User::find($this->admin->id))->not->toBeNull();
});

it('shows view, edit and delete actions for each customer', function () {
    $this->actingAs($this->admin)->postJson('/admin/customers', customerData());

    $this->get('/admin/customers')
        ->assertOk()
        ->assertSee('href="'.route('admin.customers.show', 100001).'"', false)
        ->assertSee('data-action="edit"', false)
        ->assertSee('data-action="delete"', false);
});

it('blocks guests from editing or deleting customers', function () {
    $this->actingAs($this->admin)->postJson('/admin/customers', customerData());
    $customer = Customer::first();
    auth()->logout();

    $this->put("/admin/customers/{$customer->customer_code}", customerData(['name' => 'Hacked']))->assertRedirect(route('login'));
    $this->delete("/admin/customers/{$customer->customer_code}")->assertRedirect(route('login'));

    expect($customer->fresh()->user->name)->toBe('Ahmed Khan');
});

it('shows a customer on their own page', function () {
    $this->actingAs($this->admin)->postJson('/admin/customers', customerData());
    $customer = Customer::first();

    $this->get('/admin/customers/100001')
        ->assertOk()
        ->assertSee('Ahmed Khan')
        ->assertSee('ID 100001')
        ->assertSee('ahmedkhan.100001@khanchicken.com')
        ->assertSee($customer->login_password)
        ->assertSee('Rs 1,500.50')
        ->assertSee('Payment pending')
        ->assertSee('href="tel:03001234567"', false);
});

it('returns 404 for a customer id that does not exist', function () {
    $this->actingAs($this->admin)->get('/admin/customers/999999')->assertNotFound();
});

it('keeps guests off the customer view page', function () {
    $this->actingAs($this->admin)->postJson('/admin/customers', customerData());
    auth()->logout();

    $this->get('/admin/customers/100001')->assertRedirect(route('login'));
});

function seedCustomers($test): void
{
    $test->actingAs($test->admin);
    $test->postJson('/admin/customers', customerData(['name' => 'Ahmed Khan', 'phone' => '0300 1234567', 'remaining_payment' => '1500']));
    $test->postJson('/admin/customers', customerData(['name' => 'Bilal Hussain', 'phone' => '0311-7654321', 'remaining_payment' => '0']));
    $test->postJson('/admin/customers', customerData(['name' => 'Sana Malik', 'phone' => '0333 9876543', 'remaining_payment' => '24750']));
}

// 300 a kg, so the customer owes weight x 300
function supplyTo($test, string $name, float $weight): void
{
    $test->postJson('/admin/supplies', [
        'supply_date' => now()->toDateString(), 'driver_name' => 'Usman', 'supply_rate' => '300',
        'supply_weight' => '500', 'farmer_name' => 'Rashid', 'farmer_rate' => '250',
    ]);
    $customer = Customer::whereRelation('user', 'name', $name)->first();
    $test->postJson('/admin/supplies/'.\App\Models\Supply::latest('id')->value('id').'/items', ['customer_id' => $customer->id, 'weight' => $weight, 'less_amount' => '0']);
}

function namesOn($response): array
{
    return $response->viewData('customers')->getCollection()->map(fn ($c) => $c->user->name)->all();
}

it('searches customers by name, customer id, email and phone', function () {
    seedCustomers($this);

    expect(namesOn($this->get('/admin/customers?search=sana')))->toBe(['Sana Malik'])
        ->and(namesOn($this->get('/admin/customers?search=100002')))->toBe(['Bilal Hussain'])
        ->and(namesOn($this->get('/admin/customers?search=ahmedkhan.100001')))->toBe(['Ahmed Khan'])
        ->and(namesOn($this->get('/admin/customers?search=03117654321')))->toBe(['Bilal Hussain'])
        ->and(namesOn($this->get('/admin/customers?search=0300 123')))->toBe(['Ahmed Khan']);
});

it('treats percent signs in the search as plain text', function () {
    seedCustomers($this);

    expect(namesOn($this->get('/admin/customers?search=%25')))->toBe([]);
});

it('ignores the old payment status filter', function () {
    seedCustomers($this);

    expect(namesOn($this->get('/admin/customers?status=paid')))->toHaveCount(3);
});

it('returns only the results block for the live search', function () {
    seedCustomers($this);

    $this->get('/admin/customers?search=sana')
        ->assertOk()
        ->assertSee('data-results', false)
        ->assertSee('Sana Malik')
        ->assertDontSee('Bilal Hussain');
});

it('sorts customers', function () {
    seedCustomers($this);
    supplyTo($this, 'Sana Malik', 30);
    supplyTo($this, 'Ahmed Khan', 10);

    expect(namesOn($this->get('/admin/customers?sort=oldest')))->toBe(['Ahmed Khan', 'Bilal Hussain', 'Sana Malik'])
        ->and(namesOn($this->get('/admin/customers?sort=highest')))->toBe(['Sana Malik', 'Ahmed Khan', 'Bilal Hussain'])
        ->and(namesOn($this->get('/admin/customers?sort=lowest')))->toBe(['Bilal Hussain', 'Ahmed Khan', 'Sana Malik'])
        ->and(namesOn($this->get('/admin/customers?sort=name&search=a')))->toBe(['Ahmed Khan', 'Bilal Hussain', 'Sana Malik']);
});

it('shows what each customer still owes for supplies, like their own page', function () {
    seedCustomers($this);
    supplyTo($this, 'Bilal Hussain', 90);
    $bilal = Customer::whereRelation('user', 'name', 'Bilal Hussain')->first();
    $this->postJson("/admin/customers/{$bilal->customer_code}/payments", ['amount' => '2000']);

    // 90 kg x 300 = 27,000, less the 2,000 paid. The opening 1,500 and 24,750 are not supplies
    $response = $this->get('/admin/customers');
    $remaining = $response->viewData('customers')->getCollection()->mapWithKeys(fn ($c) => [$c->user->name => (float) $c->supply_remaining])->all();

    expect($remaining)->toBe(['Sana Malik' => 0.0, 'Bilal Hussain' => 25000.0, 'Ahmed Khan' => 0.0])
        ->and($bilal->supplyTotals()['remaining'])->toEqual(25000)
        ->and($response->viewData('totalRemaining'))->toEqual(25000);

    $response->assertSee('Rs 25,000.00');
});

it('searches by name and shows a no match message', function () {
    seedCustomers($this);

    expect(namesOn($this->get('/admin/customers?search=khan')))->toBe(['Ahmed Khan']);

    $this->get('/admin/customers?search=nobody')
        ->assertOk()
        ->assertSee('No customers match')
        ->assertSee('Found')
        ->assertDontSee('No customers yet');
});

it('keeps the search in the pagination links', function () {
    $this->actingAs($this->admin);
    foreach (range(1, 16) as $i) {
        $this->postJson('/admin/customers', customerData(['name' => "Test {$i}", 'phone' => '0300 00000'.str_pad($i, 2, '0', STR_PAD_LEFT)]));
    }

    $this->get('/admin/customers?search=test')
        ->assertOk()
        ->assertSee('search=test', false);
});

it('does not match every customer on the shared email domain', function () {
    seedCustomers($this);

    expect(namesOn($this->get('/admin/customers?search=chicken')))->toBe([])
        ->and(namesOn($this->get('/admin/customers?search=sanamalik.100003@khanchicken.com')))->toBe(['Sana Malik']);
});

it('saves less as 0 when it is left out', function () {
    $this->actingAs($this->admin)->postJson('/admin/customers', customerData())->assertOk();

    expect(Customer::first()->less_amount)->toBe('0.00');
});

it('saves, updates and shows the less amount', function () {
    $this->actingAs($this->admin)->postJson('/admin/customers', customerData(['less_amount' => '250']));
    $customer = Customer::first();

    expect($customer->less_amount)->toBe('250.00');

    $this->get('/admin/customers')->assertSee('Less')->assertSee('Rs 250.00');

    $this->putJson("/admin/customers/{$customer->customer_code}", customerData(['less_amount' => '75.5']))->assertOk();

    expect($customer->fresh()->less_amount)->toBe('75.50');
    $this->get('/admin/customers')->assertSee('Rs 75.50');
});

it('rejects a negative or non numeric less amount', function () {
    $this->actingAs($this->admin);

    $this->postJson('/admin/customers', customerData(['less_amount' => '-1']))->assertStatus(422)->assertJsonValidationErrors('less_amount');
    $this->postJson('/admin/customers', customerData(['less_amount' => 'abc']))->assertStatus(422)->assertJsonValidationErrors('less_amount');
});
