<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Part of an Add payment that went past the current remaining and came off the remaining
        // entered when the customer was added. Saved at payment time so later supplies don't move it.
        Schema::table('customer_payments', function (Blueprint $table) {
            $table->decimal('opening_amount', 12, 2)->default(0)->after('amount');
        });
    }

    public function down(): void
    {
        Schema::table('customer_payments', function (Blueprint $table) {
            $table->dropColumn('opening_amount');
        });
    }
};
