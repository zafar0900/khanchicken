<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Supply;
use App\Models\SupplyItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SupplyItemController extends Controller
{
    public function customers(Request $request, Supply $supply)
    {
        $search = trim((string) $request->query('search', ''));

        if ($search === '') {
            return response()->json(['customers' => []]);
        }

        $added = $supply->items()->pluck('id', 'customer_id');

        $customers = Customer::with('user')
            ->search($search)
            ->latest('id')
            ->limit(8)
            ->get()
            ->map(fn (Customer $customer) => [
                'id' => $customer->id,
                'code' => $customer->customer_code,
                'name' => $customer->user->name,
                'phone' => $customer->phone,
                'less' => $customer->less_amount,
                'item_id' => $added[$customer->id] ?? null,
            ]);

        return response()->json(['customers' => $customers]);
    }

    public function store(Request $request, Supply $supply)
    {
        $validatedData = $request->validate([
            'customer_id' => [
                'required', 'integer', 'exists:customers,id',
                Rule::unique('supply_items')->where('supply_id', $supply->id),
            ],
            ...$this->amountRules($supply),
        ], [
            'customer_id.required' => 'Search and pick a customer first.',
            'customer_id.unique' => 'This customer is already in this supply, edit their row instead.',
            ...$this->amountMessages(),
        ]);

        try {
            $item = DB::transaction(function () use ($supply, $validatedData) {
                $this->ensureWeightFits($supply, $validatedData['weight']);

                $item = new SupplyItem();
                $item->supply_id = $supply->id;
                $item->customer_id = $validatedData['customer_id'];
                $item->weight = $validatedData['weight'];
                $item->less_amount = $validatedData['less_amount'];
                $item->save();

                return $item;
            });

            return $this->itemsResponse($supply, "Added {$item->customer->user->name} to this supply.");
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('Supply item create failed', ['supply_id' => $supply->id, 'error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Could not save this entry. Please try again.',
            ], 500);
        }
    }

    public function update(Request $request, Supply $supply, SupplyItem $item)
    {
        $validatedData = $request->validate($this->amountRules($supply), $this->amountMessages());

        $newPayment = round($validatedData['weight'] * ($supply->supply_rate - $validatedData['less_amount']), 2);

        if ($newPayment < (float) $item->paid_amount) {
            throw ValidationException::withMessages([
                'weight' => 'This customer already paid Rs '.number_format($item->paid_amount, 2).', the payment can\'t go below that.',
            ]);
        }

        try {
            DB::transaction(function () use ($supply, $item, $validatedData) {
                $this->ensureWeightFits($supply, $validatedData['weight'], $item);

                $item->weight = $validatedData['weight'];
                $item->less_amount = $validatedData['less_amount'];
                $item->save();
            });

            return $this->itemsResponse($supply, "Updated {$item->customer->user->name}.");
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('Supply item update failed', ['supply_item_id' => $item->id, 'error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Could not update this entry. Please try again.',
            ], 500);
        }
    }

    public function destroy(Supply $supply, SupplyItem $item)
    {
        if ($item->paid_amount > 0) {
            return response()->json([
                'success' => false,
                'message' => 'This customer already paid for this supply, clear the payment from their page first.',
            ], 422);
        }

        try {
            $name = $item->customer->user->name;
            $item->delete();

            return $this->itemsResponse($supply, "Removed {$name} from this supply.");
        } catch (\Exception $e) {
            Log::error('Supply item delete failed', ['supply_item_id' => $item->id, 'error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Could not remove this entry. Please try again.',
            ], 500);
        }
    }

    private function amountRules(Supply $supply): array
    {
        return [
            'weight' => 'required|numeric|gt:0|max:9999999999',
            'less_amount' => 'required|numeric|min:0|max:'.$supply->supply_rate,
        ];
    }

    private function amountMessages(): array
    {
        return [
            'weight.gt' => 'Weight must be more than 0.',
            'less_amount.max' => 'Less can\'t be more than the supply rate.',
        ];
    }

    // Lock the supply so two saves at once can't hand out more than was delivered
    private function ensureWeightFits(Supply $supply, float $weight, ?SupplyItem $item = null): void
    {
        Supply::whereKey($supply->id)->lockForUpdate()->first();

        $available = $supply->remainingWeight() + ($item ? (float) $item->weight : 0);

        if (round($weight, 2) > round($available, 2)) {
            throw ValidationException::withMessages([
                'weight' => 'Only '.number_format($available, 2).' kg is left in this supply.',
            ]);
        }
    }

    private function itemsResponse(Supply $supply, string $message)
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'html' => view('admin.supplies.partials.items', $this->itemsData($supply))->render(),
            'remaining_weight' => $supply->remainingWeight(),
        ]);
    }

    public static function itemsData(Supply $supply): array
    {
        $items = $supply->items()->with('customer.user')->oldest('id')->get();

        return [
            'supply' => $supply,
            'items' => $items,
            'totalWeight' => $items->sum('weight'),
            'totalPayment' => $items->sum(fn (SupplyItem $item) => $item->payment()),
        ];
    }
}
