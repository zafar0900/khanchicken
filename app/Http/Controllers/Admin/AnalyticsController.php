<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Supply;
use App\Models\SupplyItem;
use App\Support\AnalyticsPeriod;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public const RANGES = [
        'week' => 'Weekly',
        'month' => 'Monthly',
        'year' => 'Yearly',
        'custom' => 'Date wise',
    ];

    private const FIELDS = ['weight', 'supply_amount', 'expired', 'expired_amount', 'less', 'sales', 'paid'];

    public function index(Request $request)
    {
        $request->validate([
            'from' => 'nullable|date|after_or_equal:2000-01-01',
            'to' => 'nullable|date|after_or_equal:from',
        ], [
            'to.after_or_equal' => 'The to date must be on or after the from date.',
        ]);

        if ($request->filled(['from', 'to'])) {
            $range = 'custom';
            $period = AnalyticsPeriod::between(Carbon::parse($request->from), Carbon::parse($request->to));
        } else {
            $range = in_array($request->query('range'), ['week', 'month', 'year']) ? $request->query('range') : 'week';
            $period = AnalyticsPeriod::forRange($range);
        }

        $analytics = $this->analytics($period, $range);

        if ($request->wantsJson()) {
            return response()->json($analytics);
        }

        $data['analytics'] = $analytics;
        $data['ranges'] = self::RANGES;

        return view('admin.analytics.index', $data);
    }

    private function analytics(AnalyticsPeriod $period, string $range): array
    {
        $buckets = $period->buckets(self::FIELDS);

        $supplies = Supply::whereDate('supply_date', '>=', $period->from())
            ->whereDate('supply_date', '<=', $period->to())
            ->get();

        foreach ($supplies as $supply) {
            $key = $period->key($supply->supply_date);
            $buckets[$key]['weight'] += (float) $supply->supply_weight;
            $buckets[$key]['supply_amount'] += $supply->supplyAmount();
            $buckets[$key]['expired'] += (float) $supply->expired_weight;
            $buckets[$key]['expired_amount'] += $supply->expiredAmount();
        }

        // What customers were charged and the less taken off for them, counted on the day the supply came in
        $sales = SupplyItem::join('supplies', 'supplies.id', '=', 'supply_items.supply_id')
            ->whereDate('supplies.supply_date', '>=', $period->from())
            ->whereDate('supplies.supply_date', '<=', $period->to())
            ->select('supplies.supply_date', DB::raw(SupplyItem::PAYMENT_SQL.' as amount'), DB::raw('ROUND(supply_items.weight * supply_items.less_amount, 2) as less_total'))
            ->get();

        foreach ($sales as $sale) {
            $key = $period->key(Carbon::parse($sale->supply_date));
            $buckets[$key]['sales'] += (float) $sale->amount;
            $buckets[$key]['less'] += (float) $sale->less_total;
        }

        // Money is counted on the day it was received
        $payments = CustomerPayment::whereBetween('created_at', [$period->start, $period->end])->get(['amount', 'created_at']);

        foreach ($payments as $payment) {
            $buckets[$period->key($payment->created_at)]['paid'] += (float) $payment->amount;
        }

        return [
            'range' => $range,
            'from' => $period->from(),
            'to' => $period->to(),
            'period' => $period->description(),
            ...$period->summarise($buckets, self::FIELDS),
            'remaining' => Customer::totalCurrentRemaining(),
            'total_remaining' => Customer::totalRemaining(),
        ];
    }
}
