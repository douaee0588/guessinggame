<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Table « customer_tags ». */
class CustomerTag extends Model
{
    protected $table = 'customer_tags';

    protected $guarded = [];

    public $timestamps = false;

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }
}
