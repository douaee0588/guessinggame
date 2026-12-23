<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Table « chef_bookings ». */
class ChefBooking extends Model
{
    protected $table = 'chef_bookings';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'event_at' => 'datetime',
            'event_day' => 'date',
            'price_per_guest' => 'decimal:2',
            'travel_fee' => 'decimal:2',
            'total_price' => 'decimal:2',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(ChefMenu::class, 'menu_id');
    }

    public function clientUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_user_id');
    }
}
