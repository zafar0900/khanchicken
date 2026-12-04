<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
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
        'highest' => 'Highest remaining',
        'lowest' => 'Lowest remaining',
        'name' => 'Name A to Z',
    ];

    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $sort = array_key_exists($request->query('sort'), self::SORTS) ? $request->query('sort') : 'newest';

        $query = Customer::with('user')->select('customers.*');

        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $digits = preg_replace('/\D/', '', $search);

            // Every email ends in @khanchicken.com, so only search the part before the @
            // unless the admin typed an @ themselves
            $emailLike = str_contains($search, '@') ? $like : $like.'@%';

            $query->where(function ($q) use ($like, $emailLike, $digits) {
                $q->where('customer_code', 'like', $like)
                    ->orWhereHas('user', fn ($user) => $user->where('name', 'like', $like)->orWhere('email', 'like', $emailLike));

                // Match phones whether or not the admin types the spaces and dashes
                if ($digits !== '') {
                    $q->orWhereRaw("REPLACE(REPLACE(phone, ' ', ''), '-', '') like ?", ['%'.$digits.'%']);
                }
            });
        }

        match ($sort) {
            'oldest' => $query->oldest('customers.id'),
            'highest' => $query->orderByDesc('remaining_payment')->latest('customers.id'),
            'lowest' => $query->orderBy('remaining_payment')->latest('customers.id'),
            'name' => $query->join('users', 'users.id', '=', 'customers.user_id')->orderBy('users.name'),
            default => $query->latest('customers.id'),
        };

        $data['customers'] = $query->paginate(15)->withQueryString();
        $data['filters'] = compact('search', 'sort');
        $data['filtering'] = $search !== '' || $sort !== 'newest';
        $data['sorts'] = self::SORTS;
        $data['totalCustomers'] = Customer::count();
        $data['totalRemaining'] = Customer::sum('remaining_payment');

        return view('admin.customers.index', $data);
    }

    public function show(Customer $customer)
    {
        $data['customer'] = $customer->load('user');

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
        return $request->validate([
            'name' => 'required|string|max:255',
            'phone' => [
                'required', 'string', 'max:20', 'regex:/^\+?[0-9\s-]{7,20}$/',
                Rule::unique('customers', 'phone')->ignore($customer?->id),
            ],
            'remaining_payment' => 'required|numeric|min:0|max:9999999999',
            'less_amount' => 'nullable|numeric|min:0|max:9999999999',
        ], [
            'phone.regex' => 'Enter a valid phone number, digits only.',
            'phone.unique' => 'A customer with this phone number already exists.',
        ]);
    }

    // "Ahmed Khan" with ID 100001 becomes ahmedkhan.100001@khanchicken.com
    private function makeEmail(string $name, int $code): string
    {
        $slug = Str::limit(Str::slug($name, ''), 30, '') ?: 'customer';

        return "{$slug}.{$code}@".Customer::EMAIL_DOMAIN;
    }
}
