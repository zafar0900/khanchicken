<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class DashboardController extends Controller
{
    public function index()
    {
        $admin = Auth::user();

        $data['admin'] = $admin;
        $data['customerCount'] = Customer::count();
        $data['newThisMonth'] = Customer::where('created_at', '>=', now()->startOfMonth())->count();
        $data['totalRemaining'] = Customer::sum('remaining_payment');
        $data['adminCount'] = User::where('role', User::ROLE_ADMIN)->count();
        $data['usingDefaultPassword'] = Hash::check('123123123', $admin->password);

        return view('admin.dashboard', $data);
    }
}
