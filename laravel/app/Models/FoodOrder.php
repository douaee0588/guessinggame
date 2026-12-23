<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Table « food_orders ». */
class FoodOrder extends Model
{
    protected $table = 'food_orders';

    protected $guarded = [];

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'requested_for' => 'datetime',
            'subtotal' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'total' => 'decimal:2',
            'status_changed_at' => 'datetime',
            'created_at' => 'datetime',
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

    public function foodOrderItems(): HasMany
    {
        return $this->hasMany(FoodOrderItem::class, 'order_id');
    }
}
