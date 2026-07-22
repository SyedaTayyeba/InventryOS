<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Company extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'slug', 'owner_email', 'subscription_plan_id',
        'status', 'trial_ends_at', 'settings',
    ];

    protected $casts = [
        'settings' => 'array',
        'trial_ends_at' => 'datetime',
    ];

    public function subscriptionPlan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function warehouses(): HasMany
    {
        return $this->hasMany(Warehouse::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** Enforce plan limits before allowing another warehouse/product/user to be created. */
    public function hasReachedWarehouseLimit(): bool
    {
        $limit = $this->subscriptionPlan?->max_warehouses;
        return $limit !== null && $this->warehouses()->count() >= $limit;
    }

    public function hasReachedProductLimit(): bool
    {
        $limit = $this->subscriptionPlan?->max_products;
        return $limit !== null && $this->products()->count() >= $limit;
    }

    public function hasReachedUserLimit(): bool
    {
        $limit = $this->subscriptionPlan?->max_users;
        return $limit !== null && $this->users()->count() >= $limit;
    }
}
