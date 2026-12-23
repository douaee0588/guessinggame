<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Table « business_published_sites ». */
class BusinessPublishedSite extends Model
{
    protected $table = 'business_published_sites';

    protected $guarded = [];

    protected $primaryKey = 'business_id';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'published_settings_json' => 'array',
            'first_published_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function publishedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by_user_id');
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }
}
