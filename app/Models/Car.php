<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Car extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'brand', 'model', 'year', 'license_plate', 'type',
        'transmission', 'passenger_capacity', 'price_per_day', 'driver_price_per_day',
        'description', 'images', 'primary_image', 'status', 'color',
        'fuel_type', 'has_ac', 'has_gps', 'features', 'rating',
        'total_reviews', 'last_maintenance_date', 'next_maintenance_date',
    ];

    protected $casts = [
        'images'                 => 'array',
        'features'               => 'array',
        'has_ac'                 => 'boolean',
        'has_gps'                => 'boolean',
        'price_per_day'          => 'decimal:2',
        'driver_price_per_day'   => 'decimal:2',
        'rating'                 => 'decimal:2',
        'last_maintenance_date'  => 'date',
        'next_maintenance_date'  => 'date',
    ];

    public function facilities()
    {
        return $this->belongsToMany(CarFacility::class, 'car_car_facility');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function approvedReviews()
    {
        return $this->reviews()->where('is_approved', true);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', 'available');
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    public function scopeWithTransmission(Builder $query, string $transmission): Builder
    {
        return $query->where('transmission', $transmission);
    }

    public function scopeWithCapacity(Builder $query, int $capacity): Builder
    {
        return $query->where('passenger_capacity', '>=', $capacity);
    }

    public function scopePriceBetween(Builder $query, float $min, float $max): Builder
    {
        return $query->whereBetween('price_per_day', [$min, $max]);
    }

    public function scopeSearch(Builder $query, string $search): Builder
    {
        return $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
              ->orWhere('brand', 'like', "%{$search}%")
              ->orWhere('model', 'like', "%{$search}%");
        });
    }

    public function isAvailableOn(Carbon $pickupDate, Carbon $returnDate): bool
    {
        if ($this->status !== 'available') {
            return false;
        }

        return !$this->bookings()
            ->whereIn('status', ['confirmed', 'ongoing'])
            ->where(function ($query) use ($pickupDate, $returnDate) {
                $query->whereBetween('pickup_date', [$pickupDate, $returnDate])
                      ->orWhereBetween('return_date', [$pickupDate, $returnDate])
                      ->orWhere(function ($q) use ($pickupDate, $returnDate) {
                          $q->where('pickup_date', '<=', $pickupDate)
                            ->where('return_date', '>=', $returnDate);
                      });
            })
            ->exists();
    }

    public function getUnavailableDates(): array
    {
        $bookings = $this->bookings()
            ->whereIn('status', ['confirmed', 'ongoing'])
            ->get(['pickup_date', 'return_date']);

        $unavailableDates = [];
        foreach ($bookings as $booking) {
            $period = Carbon::parse($booking->pickup_date)
                ->daysUntil(Carbon::parse($booking->return_date));
            foreach ($period as $date) {
                $unavailableDates[] = $date->format('Y-m-d');
            }
        }

        return array_unique($unavailableDates);
    }

    public function updateRating(): void
    {
        $reviews = $this->approvedReviews;
        if ($reviews->count() > 0) {
            $this->rating        = $reviews->avg('rating');
            $this->total_reviews = $reviews->count();
            $this->save();
        }
    }
}
