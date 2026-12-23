<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Table « experiences ». */
class Experience extends Model
{
    protected $table = 'experiences';

    protected $guarded = [];

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'price_per_person' => 'decimal:2',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'vegetarian_option' => 'boolean',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function experienceSessions(): HasMany
    {
        return $this->hasMany(ExperienceSession::class, 'experience_id');
    }
}
