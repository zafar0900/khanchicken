<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SupplyItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Password;

class CustomerController extends Controller
{
    public function profile(Request $request)
    {
        return response()->json(['customer' => $request->user()->customer->profileData()]);
    }

    public function home(Request $request)
    {
        $customer = $request->user()->customer;

        $today = $this->items($customer)
            ->whereDate('supplies.supply_date', today())
            ->latest('supply_items.id')
            ->get();

        return response()->json([
            'date' => today()->toDateString(),
            'today' => [
                'weight' => round($today->sum(fn ($item) => (float) $item->weight), 2),
                'payment' => round($today->sum(fn ($item) => $item->payment()), 2),
                'items' => $today->map->apiData()->values(),
            ],
            'totals' => $customer->supplyTotals(),
        ]);
    }

    public function summary(Request $request)
    {
        $customer = $request->user()->customer;

        return response()->json([
            'totals' => $customer->supplyTotals(),
            'supplies' => $customer->supplyItems()->count(),
        ]);
    }

    public function supplies(Request $request)
    {
        $customer = $request->user()->customer;

        $unpaid = SupplyItem::query()
            ->where('supply_items.customer_id', $customer->id)
            ->join('supplies', 'supplies.id', '=', 'supply_items.supply_id')
            ->whereRaw('supply_items.paid_amount < '.SupplyItem::PAYMENT_SQL)
            ->selectRaw('COUNT(*) as count, COALESCE(SUM('.SupplyItem::PAYMENT_SQL.' - supply_items.paid_amount), 0) as amount')
            ->first();

        // Anything still owed comes first, same order as the admin sees it
        $items = $this->items($customer)
            ->orderByRaw('supply_items.paid_amount >= '.SupplyItem::PAYMENT_SQL)
            ->orderByDesc('supplies.supply_date')
            ->latest('supply_items.id')
            ->paginate(10);

        return response()->json([
            'unpaid' => [
                'count' => (int) $unpaid->count,
                'amount' => round((float) $unpaid->amount, 2),
            ],
            'data' => collect($items->items())->map->apiData()->values(),
            'meta' => [
                'current_page' => $items->currentPage(),
                'last_page' => $items->lastPage(),
                'per_page' => $items->perPage(),
                'total' => $items->total(),
            ],
        ]);
    }

    public function updatePassword(Request $request)
    {
        $validatedData = $request->validate([
            'current_password' => 'required|string|current_password:sanctum',
            'password' => ['required', 'string', 'confirmed', 'different:current_password', Password::min(8)],
        ], [
            'current_password.current_password' => 'Your current password is wrong.',
            'password.different' => 'The new password must be different from the current one.',
        ]);

        $user = $request->user();

        try {
            DB::transaction(function () use ($user, $validatedData) {
                $user->password = $validatedData['password'];
                $user->save();

                // The admin hands out logins and reads them on the customer page, so keep it in step
                $customer = $user->customer;
                $customer->login_password = $validatedData['password'];
                $customer->save();

                // Every other phone gets logged out, this one stays in
                $user->tokens()->whereKeyNot($user->currentAccessToken()->id)->delete();
            });

            return response()->json(['message' => 'Password updated.']);
        } catch (\Exception $e) {
            Log::error('Customer password update failed', ['user_id' => $user->id, 'error' => $e->getMessage()]);

            return response()->json(['message' => 'Could not update the password. Please try again.'], 500);
        }
    }

    private function items($customer): Builder
    {
        return SupplyItem::query()
            ->where('supply_items.customer_id', $customer->id)
            ->join('supplies', 'supplies.id', '=', 'supply_items.supply_id')
            ->select('supply_items.*')
            ->with('supply');
    }
}
