<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Table « appointment_settings ». */
class AppointmentSetting extends Model
{
    protected $table = 'appointment_settings';

    protected $guarded = [];

    protected $primaryKey = 'business_id';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'auto_confirm' => 'boolean',
            'updated_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }
}
