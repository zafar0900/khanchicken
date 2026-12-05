<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Supply;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class SupplyController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $from = $this->filterDate($request->query('from'));
        $to = $this->filterDate($request->query('to'));

        // Someone picking the range backwards still means the same days
        if ($from !== '' && $to !== '' && $from > $to) {
            [$from, $to] = [$to, $from];
        }

        $query = Supply::query();

        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';

            $query->where(fn ($q) => $q->where('driver_name', 'like', $like)->orWhere('farmer_name', 'like', $like));
        }

        if ($from !== '') {
            $query->whereDate('supply_date', '>=', $from);
        }

        if ($to !== '') {
            $query->whereDate('supply_date', '<=', $to);
        }

        $data['supplies'] = $query->withSum('items', 'weight')->latest('supply_date')->latest('id')->paginate(15)->withQueryString();
        $data['filters'] = compact('search', 'from', 'to');
        $data['filtering'] = $search !== '' || $from !== '' || $to !== '';
        $data['totalSupplies'] = Supply::count();
        $data['totalWeight'] = Supply::sum('supply_weight');
        $data['totalAmount'] = Supply::sum(DB::raw('supply_weight * supply_rate'));

        return view('admin.supplies.index', $data);
    }

    public function show(Supply $supply)
    {
        $data = SupplyItemController::itemsData($supply);
        $data['remainingWeight'] = $supply->remainingWeight();

        return view('admin.supplies.show', $data);
    }

    public function store(Request $request)
    {
        $validatedData = $this->validateSupply($request);

        try {
            $supply = new Supply();
            $this->fillSupply($supply, $validatedData);
            $supply->save();

            session()->flash('success', "Supply from {$supply->driver_name} added.");

            return response()->json([
                'success' => true,
                'redirect_url' => route('admin.supplies.index'),
            ]);
        } catch (\Exception $e) {
            Log::error('Supply create failed', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Could not save the supply. Please try again.',
            ], 500);
        }
    }

    public function update(Request $request, Supply $supply)
    {
        $validatedData = $this->validateSupply($request);

        // Customers already got part of this supply, the new numbers have to still cover them
        $usedWeight = (float) $supply->items()->sum('weight') + (float) $supply->expired_weight;
        $highestLess = (float) $supply->items()->max('less_amount');

        if (round($validatedData['supply_weight'], 2) < round($usedWeight, 2)) {
            throw ValidationException::withMessages([
                'supply_weight' => number_format($usedWeight, 2).' kg is already given to customers or expired, weight can\'t be less than that.',
            ]);
        }

        if ($validatedData['supply_rate'] < $highestLess) {
            throw ValidationException::withMessages([
                'supply_rate' => 'A customer has Rs '.number_format($highestLess, 2).' less on this supply, rate can\'t be lower than that.',
            ]);
        }

        $paidMoreThanNewRate = $supply->items()
            ->whereRaw('ROUND(weight * (? - less_amount), 2) < paid_amount', [$validatedData['supply_rate']])
            ->exists();

        if ($paidMoreThanNewRate) {
            throw ValidationException::withMessages([
                'supply_rate' => 'A customer already paid more than this rate would charge them.',
            ]);
        }

        try {
            $this->fillSupply($supply, $validatedData);
            $supply->save();

            session()->flash('success', "Supply from {$supply->driver_name} updated.");

            return response()->json([
                'success' => true,
                'redirect_url' => url()->previous(route('admin.supplies.index')),
            ]);
        } catch (\Exception $e) {
            Log::error('Supply update failed', ['supply_id' => $supply->id, 'error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Could not update the supply. Please try again.',
            ], 500);
        }
    }

    public function expire(Request $request, Supply $supply)
    {
        // Expired weight can only come out of what customers haven't been given yet
        $available = $supply->remainingWeight() + (float) $supply->expired_weight;

        $validatedData = $request->validate([
            'expired_weight' => 'required|numeric|min:0|max:'.$available,
        ], [
            'expired_weight.max' => 'Only '.number_format($available, 2).' kg is not given to customers yet.',
        ]);

        try {
            $supply->expired_weight = $validatedData['expired_weight'];
            $supply->save();

            // The page swaps in the new red block and left weight, no reload
            return response()->json([
                'success' => true,
                'message' => $supply->expired_weight > 0
                    ? 'Expired weight set to '.number_format($supply->expired_weight, 2).' kg.'
                    : 'Expired weight cleared.',
                'expired_weight' => (float) $supply->expired_weight,
                'remaining_weight' => $supply->remainingWeight(),
                'html' => view('admin.supplies.partials.expired', ['supply' => $supply])->render(),
                'redirect_url' => route('admin.supplies.show', $supply),
            ]);
        } catch (\Exception $e) {
            Log::error('Supply expire failed', ['supply_id' => $supply->id, 'error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Could not save the expired weight. Please try again.',
            ], 500);
        }
    }

    public function destroy(Supply $supply)
    {
        if ($supply->items()->where('paid_amount', '>', 0)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Customers already paid for this supply, it can\'t be deleted.',
            ], 422);
        }

        try {
            $supply->delete();

            session()->flash('success', "Supply from {$supply->driver_name} deleted.");

            return response()->json([
                'success' => true,
                'redirect_url' => route('admin.supplies.index'),
            ]);
        } catch (\Exception $e) {
            Log::error('Supply delete failed', ['supply_id' => $supply->id, 'error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Could not delete the supply. Please try again.',
            ], 500);
        }
    }

    private function validateSupply(Request $request): array
    {
        return $request->validate([
            'supply_date' => 'required|date_format:Y-m-d',
            'driver_name' => 'required|string|max:255',
            'supply_rate' => 'required|numeric|min:0|max:9999999999',
            'supply_weight' => 'required|numeric|gt:0|max:9999999999',
            'farmer_name' => 'required|string|max:255',
            'farmer_rate' => 'required|numeric|min:0|max:9999999999',
        ], [
            'supply_date.date_format' => 'Pick a valid date.',
            'supply_weight.gt' => 'Weight must be more than 0.',
        ]);
    }

    private function fillSupply(Supply $supply, array $validatedData): void
    {
        $supply->supply_date = $validatedData['supply_date'];
        $supply->driver_name = $validatedData['driver_name'];
        $supply->supply_rate = $validatedData['supply_rate'];
        $supply->supply_weight = $validatedData['supply_weight'];
        $supply->farmer_name = $validatedData['farmer_name'];
        $supply->farmer_rate = $validatedData['farmer_rate'];
    }

    // Bad dates in the URL are ignored instead of breaking the page
    private function filterDate(mixed $value): string
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return '';
        }

        try {
            return Carbon::createFromFormat('!Y-m-d', $value)->format('Y-m-d') === $value ? $value : '';
        } catch (\Exception $e) {
            return '';
        }
    }
}
