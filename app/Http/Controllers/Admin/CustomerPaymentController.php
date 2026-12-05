<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class CustomerPaymentController extends Controller
{
    public function store(Request $request, Customer $customer)
    {
        $validatedData = $request->validate([
            'amount' => 'required|numeric|gt:0|max:9999999999',
        ], [
            'amount.gt' => 'Enter an amount more than 0.',
        ]);

        try {
            DB::transaction(function () use ($customer, $validatedData) {
                // Lock so two payments saved at once can't both fit under the same remaining
                Customer::whereKey($customer->id)->lockForUpdate()->first();

                $totals = $customer->supplyTotals();
                $amount = round($validatedData['amount'], 2);

                if ($amount > $totals['total_remaining']) {
                    throw ValidationException::withMessages([
                        'amount' => 'Payment can\'t be more than the total remaining Rs '.number_format($totals['total_remaining'], 2).'.',
                    ]);
                }

                // Supplies get paid off first, anything over that comes off the remaining entered with the customer
                $payment = new CustomerPayment();
                $payment->customer_id = $customer->id;
                $payment->amount = $amount;
                $payment->opening_amount = max(round($amount - $totals['remaining'], 2), 0);
                $payment->save();
            });

            $totals = $customer->supplyTotals();
            session()->flash('success', 'Payment of Rs '.number_format($validatedData['amount'], 2).' added. Total remaining Rs '.number_format($totals['total_remaining'], 2).', current remaining Rs '.number_format($totals['remaining'], 2).'.');

            return response()->json([
                'success' => true,
                'redirect_url' => route('admin.customers.show', [$customer, 'tab' => 'payments']),
            ]);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('Customer payment failed', ['customer_id' => $customer->id, 'error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Could not add the payment. Please try again.',
            ], 500);
        }
    }
}
