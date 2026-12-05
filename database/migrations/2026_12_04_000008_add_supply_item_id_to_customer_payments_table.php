<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Payments marked on a single supply row are logged here too, so every payment has a date.
        // Rows without a supply_item_id are the ones added against the customer's total.
        Schema::table('customer_payments', function (Blueprint $table) {
            $table->foreignId('supply_item_id')->nullable()->after('customer_id')->constrained()->cascadeOnDelete();
        });

        // Bring over what was already marked paid, dated when the row was last changed
        DB::table('supply_items')->where('paid_amount', '>', 0)->orderBy('id')->each(function ($item) {
            DB::table('customer_payments')->insert([
                'customer_id' => $item->customer_id,
                'supply_item_id' => $item->id,
                'amount' => $item->paid_amount,
                'created_at' => $item->updated_at,
                'updated_at' => $item->updated_at,
            ]);
        });
    }

    public function down(): void
    {
        DB::table('customer_payments')->whereNotNull('supply_item_id')->delete();

        Schema::table('customer_payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supply_item_id');
        });
    }
};
