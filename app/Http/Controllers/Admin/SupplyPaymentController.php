<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupplyItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SupplyPaymentController extends Controller
{
    public function markPaid(SupplyItem $item)
    {
        try {
            $item->setPaid($item->payment());

            session()->flash('success', 'Supply on '.$item->supply->supply_date->format('j M Y').' marked as paid.');

            return response()->json([
                'success' => true,
                'redirect_url' => route('admin.customers.show', $item->customer),
            ]);
        } catch (\Exception $e) {
            Log::error('Supply mark paid failed', ['supply_item_id' => $item->id, 'error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Could not mark this supply as paid. Please try again.',
            ], 500);
        }
    }

    public function update(Request $request, SupplyItem $item)
    {
        $payment = $item->payment();

        $validatedData = $request->validate([
            'paid_amount' => 'required|numeric|min:0|max:'.$payment,
        ], [
            'paid_amount.max' => 'Paid can\'t be more than the payment of Rs '.number_format($payment, 2).'.',
        ]);

        try {
            $item->setPaid((float) $validatedData['paid_amount']);

            $message = match ($item->status()) {
                SupplyItem::STATUS_PAID => 'Supply fully paid.',
                SupplyItem::STATUS_PENDING => 'Payment saved, Rs '.number_format($item->remaining(), 2).' still remaining.',
                default => 'Payment cleared, this supply is unpaid.',
            };
            session()->flash('success', $message);

            return response()->json([
                'success' => true,
                'redirect_url' => route('admin.customers.show', $item->customer),
            ]);
        } catch (\Exception $e) {
            Log::error('Supply payment update failed', ['supply_item_id' => $item->id, 'error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Could not save the payment. Please try again.',
            ], 500);
        }
    }
}
