<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_id')->unique();
            $table->foreignId('ride_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('driver_id')->nullable()->constrained('users')->onDelete('set null');
            $table->enum('method', ['cash', 'mtn_momo', 'orange_money', 'card']); 
            $table->decimal('amount', 10, 2);
            $table->decimal('driver_amount', 10, 2)->nullable();
            $table->decimal('commission', 10, 2)->nullable();
            $table->enum('status', ['pending', 'processing', 'completed', 'failed', 'refunded'])->default('pending');
            $table->string('external_reference')->nullable();
            $table->string('phone_number')->nullable();
            $table->json('metadata')->nullable();
            $table->text('failure_reason')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            
            $table->index('transaction_id');
            $table->index(['user_id', 'status']);
            $table->index('ride_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
