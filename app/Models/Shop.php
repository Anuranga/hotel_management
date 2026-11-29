<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shop extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'owner_name',
        'phone',
        'address',
        'description',
        'vat_rate',
        'service_charge_rate',
        'max_cashier_discount',
        'is_active',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'address' => 'Main Street, Ampara',
        'vat_rate' => 18.00,
        'service_charge_rate' => 10.00,
        'max_cashier_discount' => 10.00,
        'is_active' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'vat_rate' => 'decimal:2',
            'service_charge_rate' => 'decimal:2',
            'max_cashier_discount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Staff/manager/owner users belonging to this shop.
     *
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Tables and online pickup counters belonging to this shop.
     *
     * @return HasMany<RestaurantTable, $this>
     */
    public function restaurantTables(): HasMany
    {
        return $this->hasMany(RestaurantTable::class);
    }

    /**
     * Master food categories belonging to this shop.
     *
     * @return HasMany<Category, $this>
     */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class)->orderBy('display_order');
    }

    /**
     * Master menu items belonging to this shop.
     *
     * @return HasMany<MenuItem, $this>
     */
    public function menuItems(): HasMany
    {
        return $this->hasMany(MenuItem::class);
    }

    /**
     * Orders placed with this shop.
     *
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Scope only active shops.
     *
     * @param  Builder<Shop>  $query
     * @return Builder<Shop>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
