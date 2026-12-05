<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Support\AnalyticsPeriod;
use Illuminate\Http\Request;

class CustomerAnalyticsController extends Controller
{
    public const RANGES = [
        'week' => 'Weekly',
        'month' => 'Monthly',
        'year' => 'Yearly',
    ];

    private const FIELDS = ['weight', 'supply', 'paid'];

    public function show(Request $request, Customer $customer)
    {
        $range = array_key_exists($request->query('range'), self::RANGES) ? $request->query('range') : 'week';
        $analytics = $this->analytics($customer, $range);

        if ($request->wantsJson()) {
            return response()->json($analytics);
        }

        $data['customer'] = $customer->load('user');
        $data['analytics'] = $analytics;
        $data['ranges'] = self::RANGES;

        return view('admin.customers.analytics', $data);
    }

    // Weekly and monthly are one bar pair per day, yearly is one per month
    private function analytics(Customer $customer, string $range): array
    {
        $period = AnalyticsPeriod::forRange($range);
        $buckets = $period->buckets(self::FIELDS);

        $items = $customer->supplyItems()
            ->join('supplies', 'supplies.id', '=', 'supply_items.supply_id')
            ->whereDate('supplies.supply_date', '>=', $period->from())
            ->whereDate('supplies.supply_date', '<=', $period->to())
            ->select('supply_items.*')
            ->with('supply')
            ->get();

        foreach ($items as $item) {
            $key = $period->key($item->supply->supply_date);
            $buckets[$key]['weight'] += (float) $item->weight;
            $buckets[$key]['supply'] += $item->payment();
        }

        $payments = $customer->payments()->whereBetween('created_at', [$period->start, $period->end])->get();

        foreach ($payments as $payment) {
            $buckets[$period->key($payment->created_at)]['paid'] += (float) $payment->amount;
        }

        return [
            'range' => $range,
            'period' => $period->description(),
            ...$period->summarise($buckets, self::FIELDS),
            'remaining' => $customer->supplyTotals()['remaining'],
        ];
    }
}
