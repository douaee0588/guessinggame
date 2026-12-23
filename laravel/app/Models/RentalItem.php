<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Table « rental_items ». */
class RentalItem extends Model
{
    protected $table = 'rental_items';

    protected $guarded = [];

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'daily_price' => 'decimal:2',
            'deposit' => 'decimal:2',
            'needs_license' => 'boolean',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'hourly_price' => 'decimal:2',
            'weekly_price' => 'decimal:2',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function rentalItemBookings(): HasMany
    {
        return $this->hasMany(RentalItemBooking::class, 'item_id');
    }
}
