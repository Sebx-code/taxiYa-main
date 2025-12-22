<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('driver_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained('users')->onDelete('cascade');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->decimal('speed', 5, 2)->default(0); // km/h
            $table->integer('bearing')->nullable(); // degrees
            $table->decimal('accuracy', 8, 2)->nullable(); // meters
            $table->integer('battery_level')->nullable(); // percentage
            $table->timestamp('recorded_at');
            $table->timestamps();
            
            $table->index(['driver_id', 'recorded_at']);
            $table->index(['latitude', 'longitude']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_locations');
    }
};
