<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Booking extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'booking_number', 'user_id', 'car_id', 'pickup_location_id',
        'return_location_id', 'is_guest', 'guest_name', 'guest_email',
        'guest_phone', 'guest_address', 'pickup_date', 'return_date',
        'rental_days', 'car_price_per_day', 'facilities_total', 'subtotal',
        'discount', 'promo_code', 'total_amount', 'need_delivery',
        'delivery_address', 'delivery_fee', 'status', 'notes',
        'cancellation_reason', 'cancelled_at',
    ];

    protected $casts = [
        'is_guest'         => 'boolean',
        'pickup_date'      => 'datetime',
        'return_date'      => 'datetime',
        'car_price_per_day'=> 'decimal:2',
        'facilities_total' => 'decimal:2',
        'subtotal'         => 'decimal:2',
        'discount'         => 'decimal:2',
        'total_amount'     => 'decimal:2',
        'delivery_fee'     => 'decimal:2',
        'need_delivery'    => 'boolean',
        'cancelled_at'     => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($booking) {
            if (empty($booking->booking_number)) {
                $booking->booking_number = self::generateBookingNumber();
            }
        });
    }

    public static function generateBookingNumber(): string
    {
        do {
            $number = 'BK' . date('Ymd') . strtoupper(Str::random(6));
        } while (self::where('booking_number', $number)->exists());
        return $number;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function car()
    {
        return $this->belongsTo(Car::class);
    }

    public function pickupLocation()
    {
        return $this->belongsTo(Location::class, 'pickup_location_id');
    }

    public function returnLocation()
    {
        return $this->belongsTo(Location::class, 'return_location_id');
    }

    public function bookingFacilities()
    {
        return $this->hasMany(BookingFacility::class);
    }

    public function payment()
    {
        return $this->hasOne(Payment::class);
    }

    public function review()
    {
        return $this->hasOne(Review::class);
    }

    public function getCustomerName(): string
    {
        return $this->is_guest ? $this->guest_name : ($this->user?->name ?? '-');
    }

    public function getCustomerEmail(): string
    {
        return $this->is_guest ? $this->guest_email : ($this->user?->email ?? '-');
    }

    public function getCustomerPhone(): string
    {
        return $this->is_guest ? $this->guest_phone : ($this->user?->phone ?? '-');
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, ['pending_payment', 'waiting_verification']);
    }

    public function canBeReviewed(): bool
    {
        return $this->status === 'completed' && !$this->review;
    }

    public function scopeUpcoming($query)
    {
        return $query->where('pickup_date', '>', now())
                     ->whereIn('status', ['confirmed', 'waiting_verification']);
    }

    public function scopeOngoing($query)
    {
        return $query->where('status', 'ongoing');
    }
}
