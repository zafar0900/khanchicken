<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supply_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supply_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->decimal('weight', 12, 2);
            // Rs taken off the supply rate for every kg this customer buys
            $table->decimal('less_amount', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['supply_id', 'customer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supply_items');
    }
};
