<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Table « food_dishes ». */
class Dish extends Model
{
    protected $table = 'food_dishes';

    protected $guarded = [];

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_vegetarian' => 'boolean',
            'is_available' => 'boolean',
            'created_at' => 'datetime',
            'is_formula' => 'boolean',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function foodOrderItems(): HasMany
    {
        return $this->hasMany(FoodOrderItem::class, 'dish_id');
    }
}
