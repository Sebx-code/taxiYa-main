<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('registration_number')->unique();
            $table->enum('type', ['standard', 'comfort', 'vip', 'family'])->default('standard');
            $table->string('make');
            $table->string('model');
            $table->string('year');
            $table->string('color');
            $table->integer('seats')->default(4);
            $table->boolean('has_ac')->default(true);
            $table->boolean('is_active')->default(true);
            $table->string('insurance_number')->nullable();
            $table->date('insurance_expiry')->nullable();
            $table->date('inspection_expiry')->nullable();
            $table->json('photos')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('type');
            $table->index('registration_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
