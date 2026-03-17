<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cars', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('brand');
            $table->string('model');
            $table->integer('year');
            $table->string('license_plate')->unique();
            $table->enum('type', ['SUV', 'Sedan', 'MPV', 'Hatchback', 'Van', 'Pickup']);
            $table->enum('transmission', ['Manual', 'Automatic']);
            $table->integer('passenger_capacity');
            $table->decimal('price_per_day', 10, 2);
            $table->text('description')->nullable();
            $table->json('images')->nullable();
            $table->string('primary_image')->nullable();
            $table->enum('status', ['available', 'booked', 'maintenance'])->default('available');
            $table->string('color')->nullable();
            $table->string('fuel_type')->nullable();
            $table->boolean('has_ac')->default(true);
            $table->boolean('has_gps')->default(false);
            $table->json('features')->nullable();
            $table->decimal('rating', 3, 2)->default(0.00);
            $table->integer('total_reviews')->default(0);
            $table->date('last_maintenance_date')->nullable();
            $table->date('next_maintenance_date')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cars');
    }
};
