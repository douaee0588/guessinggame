<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Table « businesses ». */
class Business extends Model
{
    protected $table = 'businesses';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'default_tax_rate' => 'decimal:2',
        ];
    }

    /** Entreprises visibles par le public : approuvées et actives. */
    public function scopeOnline(Builder $query): void
    {
        $query->where('verification_status', 'approved')->where('operational_status', 'active');
    }

    public function scopeOfType(Builder $query, string ...$typeKeys): void
    {
        $query->whereHas('businessType', fn (Builder $type) => $type->whereIn('type_key', $typeKeys));
    }

    public function businessType(): BelongsTo
    {
        return $this->belongsTo(BusinessType::class, 'business_type_id');
    }

    public function ownerUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'business_id');
    }

    public function appointmentServices(): HasMany
    {
        return $this->hasMany(AppointmentService::class, 'business_id');
    }

    public function appointmentSetting(): HasOne
    {
        return $this->hasOne(AppointmentSetting::class, 'business_id');
    }

    public function businessCustomers(): HasMany
    {
        return $this->hasMany(BusinessCustomer::class, 'business_id');
    }

    public function businessDocuments(): HasMany
    {
        return $this->hasMany(BusinessDocument::class, 'business_id');
    }

    public function businessHours(): HasMany
    {
        return $this->hasMany(BusinessHour::class, 'business_id');
    }

    public function businessPublishedSite(): HasOne
    {
        return $this->hasOne(BusinessPublishedSite::class, 'business_id');
    }

    public function businessSiteSetting(): HasOne
    {
        return $this->hasOne(BusinessSiteSetting::class, 'business_id');
    }

    public function vehicleBookings(): HasMany
    {
        return $this->hasMany(VehicleBooking::class, 'business_id');
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class, 'business_id');
    }

    public function chefBookings(): HasMany
    {
        return $this->hasMany(ChefBooking::class, 'business_id');
    }

    public function chefDishes(): HasMany
    {
        return $this->hasMany(ChefDish::class, 'business_id');
    }

    public function chefMenus(): HasMany
    {
        return $this->hasMany(ChefMenu::class, 'business_id');
    }

    public function chefProfile(): HasOne
    {
        return $this->hasOne(ChefProfile::class, 'business_id');
    }

    public function customerNotes(): HasMany
    {
        return $this->hasMany(CustomerNote::class, 'business_id');
    }

    public function customerTags(): HasMany
    {
        return $this->hasMany(CustomerTag::class, 'business_id');
    }

    public function experiences(): HasMany
    {
        return $this->hasMany(Experience::class, 'business_id');
    }

    public function experienceBookings(): HasMany
    {
        return $this->hasMany(ExperienceBooking::class, 'business_id');
    }

    public function experienceSessions(): HasMany
    {
        return $this->hasMany(ExperienceSession::class, 'business_id');
    }

    public function dishes(): HasMany
    {
        return $this->hasMany(Dish::class, 'business_id');
    }

    public function foodOrders(): HasMany
    {
        return $this->hasMany(FoodOrder::class, 'business_id');
    }

    public function inAppNotifications(): HasMany
    {
        return $this->hasMany(InAppNotification::class, 'business_id');
    }

    public function promoCodes(): HasMany
    {
        return $this->hasMany(PromoCode::class, 'business_id');
    }

    public function rentalItems(): HasMany
    {
        return $this->hasMany(RentalItem::class, 'business_id');
    }

    public function rentalItemBookings(): HasMany
    {
        return $this->hasMany(RentalItemBooking::class, 'business_id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'business_id');
    }

    public function spaces(): HasMany
    {
        return $this->hasMany(Space::class, 'business_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'business_id');
    }

    public function specialOffers(): HasMany
    {
        return $this->hasMany(SpecialOffer::class, 'business_id');
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class, 'business_id');
    }
}
