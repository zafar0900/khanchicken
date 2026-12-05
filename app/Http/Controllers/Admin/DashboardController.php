<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Supply;
use App\Models\SupplyItem;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $data['admin'] = Auth::user();
        $data['totalSupply'] = (float) Supply::sum('supply_weight');
        $data['customerCount'] = Customer::count();
        $data['totalRemaining'] = Customer::totalCurrentRemaining();
        $data['totalPaid'] = SupplyItem::totalPaid();

        // In the order they were entered, first supply of the day on top
        $data['todaySupplies'] = Supply::whereDate('supply_date', today())
            ->withCount('items')
            ->withSum('items', 'weight')
            ->oldest('id')
            ->get();

        return view('admin.dashboard', $data);
    }
}
