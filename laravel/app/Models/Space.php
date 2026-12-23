<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Table « resources ». */
class Space extends Model
{
    protected $table = 'resources';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'month_price' => 'decimal:2',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'resource_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'resource_id');
    }
}
