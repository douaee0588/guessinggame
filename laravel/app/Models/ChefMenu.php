<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Table « chef_menus ». */
class ChefMenu extends Model
{
    protected $table = 'chef_menus';

    protected $guarded = [];

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'price_per_guest' => 'decimal:2',
            'includes_groceries' => 'boolean',
            'includes_service' => 'boolean',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'includes_cleanup' => 'boolean',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function chefBookings(): HasMany
    {
        return $this->hasMany(ChefBooking::class, 'menu_id');
    }
}
