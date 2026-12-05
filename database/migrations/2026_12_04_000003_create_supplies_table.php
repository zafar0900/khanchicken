<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplies', function (Blueprint $table) {
            $table->id();
            $table->date('supply_date')->index();
            $table->string('driver_name');
            $table->decimal('supply_rate', 12, 2);
            $table->decimal('supply_weight', 12, 2);
            $table->string('farmer_name');
            $table->decimal('farmer_rate', 12, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplies');
    }
};
