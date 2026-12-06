<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shop extends Model
{
    public const STATUS_PENDING = 'pending_approval';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public const STATUS_BLOCKED = 'blocked';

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
        'status',
        'status_reason',
        'approved_at',
        'approved_by',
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
        'status' => self::STATUS_PENDING,
        'is_active' => false,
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
            'approved_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Super Admin user who approved or last moderated this shop.
     *
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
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
     * Determine whether this shop is approved and actively accepting orders.
     */
    public function isApprovedAndActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE && $this->is_active;
    }

    /**
     * Human-readable badge label for the shop's current governance status.
     */
    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Pending Approval',
            self::STATUS_ACTIVE => 'Active (Live)',
            self::STATUS_INACTIVE => 'Inactive',
            self::STATUS_BLOCKED => 'Temporarily Blocked',
            default => ucfirst(str_replace('_', ' ', (string) $this->status)),
        };
    }

    /**
     * Scope only approved and active shops.
     *
     * @param  Builder<Shop>  $query
     * @return Builder<Shop>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_ACTIVE)
            ->where('is_active', true);
    }
}
