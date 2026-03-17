<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'address',
        'city',
        'province',
        'postal_code',
        'latitude',
        'longitude',
        'phone',
        'opening_time',
        'closing_time',
        'holiday_dates',
        'is_active',
    ];

    protected $casts = [
        'latitude'      => 'decimal:8',
        'longitude'     => 'decimal:8',
        'holiday_dates' => 'array',
        'is_active'     => 'boolean',
    ];

    public function pickupBookings()
    {
        return $this->hasMany(Booking::class, 'pickup_location_id');
    }

    public function returnBookings()
    {
        return $this->hasMany(Booking::class, 'return_location_id');
    }
}
