<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        // Public page, so only names and customer IDs are shown or searched, never phones or balances
        $query = Customer::with('user:id,name')->select('customers.id', 'customers.user_id', 'customers.customer_code', 'customers.created_at');

        if ($search !== '') {
            $like = '%'.Str::of($search)->replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_']).'%';

            $query->where(fn ($q) => $q->where('customer_code', 'like', $like)
                ->orWhereRelation('user', 'name', 'like', $like));
        }

        $data['customers'] = $query->orderBy('customer_code')->paginate(24)->withQueryString();
        $data['search'] = $search;
        $data['totalCustomers'] = Customer::count();

        return view('frontend.customers', $data);
    }
}
