<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pricing_configs', function (Blueprint $table) {
            $table->id();
            $table->enum('vehicle_type', ['standard', 'comfort', 'vip', 'family']);
            $table->decimal('base_fare', 10, 2);
            $table->decimal('per_km_rate', 10, 2);
            $table->decimal('per_minute_rate', 10, 2);
            $table->decimal('minimum_fare', 10, 2);
            $table->decimal('cancellation_fee', 10, 2);
            $table->decimal('peak_multiplier', 3, 2)->default(1.00);
            $table->time('peak_start_time')->nullable();
            $table->time('peak_end_time')->nullable();
            $table->json('peak_days')->nullable(); // ["Monday", "Friday"]
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            $table->unique('vehicle_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_configs');
    }
};
