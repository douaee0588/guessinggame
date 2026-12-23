<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Table « reservations ». */
class Reservation extends Model
{
    protected $table = 'reservations';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'local_start_date' => 'date',
            'local_end_date' => 'date',
            'unit_price_snapshot' => 'decimal:2',
            'total_price' => 'decimal:2',
            'hold_expires_at' => 'datetime',
            'decided_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deposit_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
        ];
    }

    public function clientUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_user_id');
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function resource(): BelongsTo
    {
        return $this->belongsTo(Space::class, 'resource_id');
    }

    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class, 'promo_code_id');
    }

    public function decidedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by_user_id');
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class, 'reservation_id');
    }
}
