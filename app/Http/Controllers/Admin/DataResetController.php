<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomerPayment;
use App\Models\Supply;
use App\Models\SupplyItem;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DataResetController extends Controller
{
    public const CONFIRM_WORD = 'DELETE';

    public function destroy(Request $request)
    {
        $request->validate([
            'confirm' => 'required|in:'.self::CONFIRM_WORD,
        ], [
            'confirm.required' => 'Type '.self::CONFIRM_WORD.' to confirm.',
            'confirm.in' => 'Type '.self::CONFIRM_WORD.' in capital letters to confirm.',
        ]);

        try {
            // Children first so nothing is left pointing at a deleted row. Admin accounts stay.
            DB::transaction(function () {
                CustomerPayment::query()->delete();
                SupplyItem::query()->delete();
                Supply::query()->delete();
                User::where('role', '!=', User::ROLE_ADMIN)->delete();
            });

            Log::info('All data deleted', ['admin_id' => $request->user()->id]);
            session()->flash('success', 'All customers, supplies and payments are deleted. Admin accounts were kept.');

            return response()->json([
                'success' => true,
                'redirect_url' => route('admin.analytics'),
            ]);
        } catch (\Exception $e) {
            Log::error('Data reset failed', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Could not delete the data. Please try again.',
            ], 500);
        }
    }
}
