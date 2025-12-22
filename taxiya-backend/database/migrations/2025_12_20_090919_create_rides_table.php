<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rides', function (Blueprint $table) {
            $table->id();
            $table->string('ride_code')->unique();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('driver_id')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('vehicle_id')->nullable()->constrained()->onDelete('set null');
            
            // Pickup information
            $table->string('pickup_address');
            $table->decimal('pickup_lat', 10, 7);
            $table->decimal('pickup_lng', 10, 7);
            $table->text('pickup_details')->nullable();
            
            // Destination information
            $table->string('destination_address');
            $table->decimal('destination_lat', 10, 7);
            $table->decimal('destination_lng', 10, 7);
            $table->text('destination_details')->nullable();
            
            // Additional stops
            $table->json('stops')->nullable();
            
            // Trip details
            $table->decimal('distance', 8, 2)->nullable(); // in kilometers
            $table->integer('duration')->nullable(); // in minutes
            $table->decimal('base_fare', 10, 2);
            $table->decimal('distance_fare', 10, 2)->default(0);
            $table->decimal('time_fare', 10, 2)->default(0);
            $table->decimal('peak_multiplier', 3, 2)->default(1.00);
            $table->decimal('discount', 10, 2)->default(0);
            $table->decimal('total_fare', 10, 2);
            $table->decimal('driver_earnings', 10, 2)->nullable();
            $table->decimal('commission', 10, 2)->nullable();
            
            // Ride status
            $table->enum('status', [
                'pending', 
                'searching', 
                'accepted', 
                'arrived', 
                'started', 
                'completed', 
                'cancelled'
            ])->default('pending');
            
            // Vehicle and ride preferences
            $table->enum('vehicle_type', ['standard', 'comfort', 'vip', 'family'])->default('standard');
            $table->integer('passengers')->default(1);
            $table->integer('luggage')->default(0);
            
            // Payment
            $table->enum('payment_method', ['cash', 'mtn_momo', 'orange_money', 'card'])->default('cash');
            $table->enum('payment_status', ['pending', 'completed', 'failed', 'refunded'])->default('pending');
            $table->string('payment_reference')->nullable();
            
            // Scheduling
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('arrived_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            
            // Cancellation
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->onDelete('set null');
            $table->text('cancellation_reason')->nullable();
            $table->decimal('cancellation_fee', 10, 2)->default(0);
            
            // Additional info
            $table->json('special_requests')->nullable();
            $table->text('notes')->nullable();
            $table->string('promo_code')->nullable();
            $table->decimal('promo_discount', 10, 2)->default(0);
            
            // OTP for ride verification
            $table->string('start_otp', 6)->nullable();
            $table->string('end_otp', 6)->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes
            $table->index('ride_code');
            $table->index(['user_id', 'status']);
            $table->index(['driver_id', 'status']);
            $table->index('status');
            $table->index('scheduled_at');
            $table->index(['pickup_lat', 'pickup_lng']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rides');
    }
};
