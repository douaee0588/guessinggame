<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Table « chef_profiles ». */
class ChefProfile extends Model
{
    protected $table = 'chef_profiles';

    protected $guarded = [];

    protected $primaryKey = 'business_id';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'travel_fee' => 'decimal:2',
            'is_accepting' => 'boolean',
            'updated_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }
}
