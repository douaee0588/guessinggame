<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Table « business_types ». */
class BusinessType extends Model
{
    protected $table = 'business_types';

    protected $guarded = [];

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'created_at' => 'datetime',
        ];
    }
}
