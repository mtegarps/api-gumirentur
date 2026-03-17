<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_number')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('car_id')->constrained()->onDelete('cascade');
            $table->foreignId('pickup_location_id')->constrained('locations');
            $table->foreignId('return_location_id')->constrained('locations');
            $table->boolean('is_guest')->default(false);
            $table->string('guest_name')->nullable();
            $table->string('guest_email')->nullable();
            $table->string('guest_phone')->nullable();
            $table->text('guest_address')->nullable();
            $table->dateTime('pickup_date');
            $table->dateTime('return_date');
            $table->integer('rental_days');
            $table->decimal('car_price_per_day', 10, 2);
            $table->decimal('facilities_total', 10, 2)->default(0.00);
            $table->decimal('subtotal', 10, 2);
            $table->decimal('discount', 10, 2)->default(0.00);
            $table->string('promo_code')->nullable();
            $table->decimal('total_amount', 10, 2);
            $table->boolean('need_delivery')->default(false);
            $table->text('delivery_address')->nullable();
            $table->decimal('delivery_fee', 10, 2)->default(0.00);
            $table->enum('status', [
                'pending_payment',
                'waiting_verification',
                'confirmed',
                'ongoing',
                'completed',
                'cancelled',
            ])->default('pending_payment');
            $table->text('notes')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('booking_number');
            $table->index('status');
            $table->index(['pickup_date', 'return_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
