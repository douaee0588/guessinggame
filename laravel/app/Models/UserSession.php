<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Table « user_sessions ». */
class UserSession extends Model
{
    protected $table = 'user_sessions';

    protected $guarded = [];

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'remember_expires_at' => 'datetime',
            'created_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /** Sessions ni révoquées ni expirées (l'heure est celle de la base, en UTC). */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('revoked_at')->whereRaw('expires_at > UTC_TIMESTAMP()');
    }

    /** Note la dernière visite, au plus toutes les cinq minutes. */
    public function touchIfIdle(): void
    {
        self::query()->whereKey($this->id)->whereRaw('last_seen_at < UTC_TIMESTAMP() - INTERVAL 5 MINUTE')
            ->update(['last_seen_at' => now('UTC')]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
