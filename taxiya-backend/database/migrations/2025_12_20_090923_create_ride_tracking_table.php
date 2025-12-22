<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ride_tracking', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ride_id')->constrained()->onDelete('cascade');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->decimal('speed', 5, 2)->default(0);
            $table->integer('bearing')->nullable();
            $table->timestamp('recorded_at');
            $table->timestamps();
            
            $table->index(['ride_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ride_tracking');
    }
};
