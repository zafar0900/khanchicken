<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\SupplyItem;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public const SORTS = [
        'newest' => 'Newest first',
        'oldest' => 'Oldest first',
        'highest' => 'Highest current remaining',
        'lowest' => 'Lowest current remaining',
        'name' => 'Name A to Z',
    ];

    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $sort = array_key_exists($request->query('sort'), self::SORTS) ? $request->query('sort') : 'newest';

        $query = Customer::with('user')->select('customers.*')->withSupplyRemaining();

        if ($search !== '') {
            $query->search($search);
        }

        match ($sort) {
            'oldest' => $query->oldest('customers.id'),
            'highest' => $query->orderByDesc('supply_remaining')->latest('customers.id'),
            'lowest' => $query->orderBy('supply_remaining')->latest('customers.id'),
            'name' => $query->join('users', 'users.id', '=', 'customers.user_id')->orderBy('users.name'),
            default => $query->latest('customers.id'),
        };

        $data['customers'] = $query->paginate(15)->withQueryString();
        $data['filters'] = compact('search', 'sort');
        $data['filtering'] = $search !== '' || $sort !== 'newest';
        $data['sorts'] = self::SORTS;
        $data['totalCustomers'] = Customer::count();
        // Current remaining is what supplies still owe, total remaining adds what is left of the remaining entered with the customer
        $data['totalRemaining'] = Customer::totalRemaining();
        $data['totalCurrentRemaining'] = Customer::totalCurrentRemaining();

        return view('admin.customers.index', $data);
    }

    public const TABS = [
        'supplies' => 'Supplies',
        'payments' => 'Other payments',
    ];

    public function show(Request $request, Customer $customer)
    {
        $data['customer'] = $customer->load('user');

        $data['totals'] = $customer->supplyTotals();

        // Anything still owed goes on top, fully paid supplies sink to the bottom
        $data['items'] = $customer->supplyItems()
            ->join('supplies', 'supplies.id', '=', 'supply_items.supply_id')
            ->select('supply_items.*')
            ->with('supply')
            ->orderByRaw('supply_items.paid_amount >= '.SupplyItem::PAYMENT_SQL)
            ->orderByDesc('supplies.supply_date')
            ->latest('supply_items.id')
            ->paginate(10)
            ->appends('tab', 'supplies');

        // Payments added against the total with Add payment, not the ones marked on a single supply
        $data['payments'] = $customer->payments()
            ->whereNull('supply_item_id')
            ->latest()
            ->latest('id')
            ->paginate(10, ['*'], 'payments_page')
            ->appends('tab', 'payments');

        $data['otherPaid'] = (float) $customer->payments()->whereNull('supply_item_id')->sum('amount');
        $data['tabs'] = self::TABS;
        $data['tab'] = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'supplies';

        return view('admin.customers.show', $data);
    }

    public function store(Request $request)
    {
        $validatedData = $this->validateCustomer($request);

        try {
            $customer = DB::transaction(function () use ($validatedData) {
                // Lock so two admins saving at once can't get the same customer ID
                $lastCode = Customer::lockForUpdate()->max('customer_code');
                $code = $lastCode ? $lastCode + 1 : Customer::FIRST_CODE;
                $password = (string) random_int(10000000, 99999999);

                $user = new User();
                $user->name = $validatedData['name'];
                $user->email = $this->makeEmail($validatedData['name'], $code);
                $user->password = Hash::make($password);
                $user->role = User::ROLE_CUSTOMER;
                $user->save();

                $customer = new Customer();
                $customer->user_id = $user->id;
                $customer->customer_code = $code;
                $customer->phone = $validatedData['phone'];
                $customer->remaining_payment = $validatedData['remaining_payment'];
                $customer->less_amount = $validatedData['less_amount'] ?? 0;
                $customer->login_password = $password;
                $customer->save();

                return $customer;
            });

            session()->flash('success', "Customer {$validatedData['name']} added with ID {$customer->customer_code}.");

            return response()->json([
                'success' => true,
                'redirect_url' => route('admin.customers.index'),
            ]);
        } catch (\Exception $e) {
            Log::error('Customer create failed', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Could not save the customer. Please try again.',
            ], 500);
        }
    }

    public function update(Request $request, Customer $customer)
    {
        $validatedData = $this->validateCustomer($request, $customer);

        try {
            DB::transaction(function () use ($validatedData, $customer) {
                // The email is the customer's mobile app login, so it never changes after creation
                $user = $customer->user;
                $user->name = $validatedData['name'];
                $user->save();

                $customer->phone = $validatedData['phone'];
                $customer->remaining_payment = $validatedData['remaining_payment'];
                $customer->less_amount = $validatedData['less_amount'] ?? 0;
                $customer->save();
            });

            session()->flash('success', "Customer {$validatedData['name']} updated.");

            return response()->json([
                'success' => true,
                'redirect_url' => url()->previous(route('admin.customers.index')),
            ]);
        } catch (\Exception $e) {
            Log::error('Customer update failed', ['customer_id' => $customer->id, 'error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Could not update the customer. Please try again.',
            ], 500);
        }
    }

    public function destroy(Customer $customer)
    {
        try {
            $name = $customer->user->name;

            // Removing the user also removes the customer row through the foreign key
            $customer->user->delete();

            session()->flash('success', "Customer {$name} deleted.");

            return response()->json([
                'success' => true,
                'redirect_url' => route('admin.customers.index'),
            ]);
        } catch (\Exception $e) {
            Log::error('Customer delete failed', ['customer_id' => $customer->id, 'error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Could not delete the customer. Please try again.',
            ], 500);
        }
    }

    private function validateCustomer(Request $request, ?Customer $customer = null): array
    {
        // Payments already taken off the entered remaining can't be undone by lowering it
        $alreadyPaid = $customer ? (float) $customer->payments()->sum('opening_amount') : 0;

        return $request->validate([
            'name' => 'required|string|max:255',
            'phone' => [
                'required', 'string', 'max:20', 'regex:/^\+?[0-9\s-]{7,20}$/',
                Rule::unique('customers', 'phone')->ignore($customer?->id),
            ],
            'remaining_payment' => 'required|numeric|min:'.$alreadyPaid.'|max:9999999999',
            'less_amount' => 'nullable|numeric|min:0|max:9999999999',
        ], [
            'phone.regex' => 'Enter a valid phone number, digits only.',
            'phone.unique' => 'A customer with this phone number already exists.',
            'remaining_payment.min' => 'Rs '.number_format($alreadyPaid, 2).' of this remaining is already paid, it can\'t go lower than that.',
        ]);
    }

    // "Ahmed Khan" with ID 100001 becomes ahmedkhan.100001@khanchicken.com
    private function makeEmail(string $name, int $code): string
    {
        $slug = Str::limit(Str::slug($name, ''), 30, '') ?: 'customer';

        return "{$slug}.{$code}@".Customer::EMAIL_DOMAIN;
    }
}
