<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ride_id')->constrained()->onDelete('cascade');
            $table->foreignId('reviewer_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('reviewee_id')->constrained('users')->onDelete('cascade');
            $table->enum('reviewer_type', ['user', 'driver']);
            $table->integer('rating'); // 1-5
            $table->text('comment')->nullable();
            $table->json('tags')->nullable(); // ["Polite", "Clean Car", "Safe Driving"]
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
            
            $table->index(['reviewee_id', 'rating']);
            $table->index('ride_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
