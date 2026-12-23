<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Table « users ». */
class User extends Authenticatable
{
    protected $table = 'users';

    protected $guarded = [];

    protected $hidden = ['password_hash'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password_changed_at' => 'datetime',
            'last_login_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'whatsapp_opt_in_at' => 'datetime',
        ];
    }

    /** Rôles actifs, gardés pour la durée de la requête. */
    private ?array $activeRoles = null;

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    /** Seul un compte actif, vérifié et non supprimé peut se connecter. */
    public function canSignIn(): bool
    {
        return $this->status === 'active' && $this->email_verified_at !== null && $this->deleted_at === null;
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status', 'active')->whereNotNull('email_verified_at')->whereNull('deleted_at');
    }

    public function hasRole(string $role): bool
    {
        $this->activeRoles ??= $this->userRoles()->whereNull('revoked_at')->pluck('role_code')->all();
        return in_array($role, $this->activeRoles, true);
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    /** Colonnes brutes du compte, sans le mot de passe (format utilisé par les services). */
    public function toAccountArray(): array
    {
        $row = $this->getAttributes();
        unset($row['password_hash']);
        $row['id'] = (int)$row['id'];
        return $row;
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'client_user_id');
    }

    public function ownedBusinesses(): HasMany
    {
        return $this->hasMany(Business::class, 'owner_user_id');
    }

    public function businessCustomers(): HasMany
    {
        return $this->hasMany(BusinessCustomer::class, 'user_id');
    }

    public function vehicleBookings(): HasMany
    {
        return $this->hasMany(VehicleBooking::class, 'client_user_id');
    }

    public function chefBookings(): HasMany
    {
        return $this->hasMany(ChefBooking::class, 'client_user_id');
    }

    public function experienceBookings(): HasMany
    {
        return $this->hasMany(ExperienceBooking::class, 'client_user_id');
    }

    public function foodOrders(): HasMany
    {
        return $this->hasMany(FoodOrder::class, 'client_user_id');
    }

    public function inAppNotifications(): HasMany
    {
        return $this->hasMany(InAppNotification::class, 'user_id');
    }

    public function notificationPreferences(): HasMany
    {
        return $this->hasMany(NotificationPreference::class, 'user_id');
    }

    public function professionalEnrollment(): HasOne
    {
        return $this->hasOne(ProfessionalEnrollment::class, 'user_id');
    }

    public function rentalItemBookings(): HasMany
    {
        return $this->hasMany(RentalItemBooking::class, 'client_user_id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'client_user_id');
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class, 'user_id');
    }

    public function userRoles(): HasMany
    {
        return $this->hasMany(UserRole::class, 'user_id');
    }

    public function userSessions(): HasMany
    {
        return $this->hasMany(UserSession::class, 'user_id');
    }
}
