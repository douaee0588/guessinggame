<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Table « car_rental_vehicles ». */
class Vehicle extends Model
{
    protected $table = 'car_rental_vehicles';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'has_air_conditioning' => 'boolean',
            'daily_price' => 'decimal:2',
            'deposit_amount' => 'decimal:2',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function vehicleBookings(): HasMany
    {
        return $this->hasMany(VehicleBooking::class, 'vehicle_id');
    }
}
