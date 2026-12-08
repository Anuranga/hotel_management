<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Granular per-user permission keys and human-readable descriptions.
     *
     * @var array<string, array{label: string, description: string}>
     */
    public const AVAILABLE_PERMISSIONS = [
        'view_orders' => [
            'label' => 'View Shop Orders',
            'description' => 'View all incoming, active, and received orders for the shop.',
        ],
        'confirm_orders' => [
            'label' => 'Confirm Orders & Print Bill',
            'description' => 'Approve/confirm pending customer orders and print 80mm bills.',
        ],
        'mark_order_completed' => [
            'label' => 'Mark Ready / Completed',
            'description' => 'Mark orders Ready to Deliver and Completed for customer handover.',
        ],
        'process_payments' => [
            'label' => 'Collect Payments & Settle',
            'description' => 'Record Cash/Card/QR payments and finalize customer receipts.',
        ],
        'edit_orders' => [
            'label' => 'Edit / Add / Cancel Items',
            'description' => 'Add extra items to existing orders or cancel/delete order items.',
        ],
        'manage_kitchen' => [
            'label' => 'Kitchen Display (KDS)',
            'description' => 'Access the Kitchen Display System to mark food cooking/ready.',
        ],
        'view_reports' => [
            'label' => 'View Sales & Shift Reports',
            'description' => 'View shift ledgers, revenue totals, SKU consumption, and audit logs.',
        ],
        'manage_menu_staff' => [
            'label' => 'Manage Menu, Tables & Staff',
            'description' => 'Edit master food items, prices, discounts, QR tables, and staff accounts.',
        ],
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'shop_id',
        'role_id',
        'name',
        'email',
        'password',
        'pin_code',
        'permissions',
        'is_active',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'pin_code',
        'remember_token',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'pin_code' => 'hashed',
            'permissions' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Shop that this user belongs to (nullable for global admin).
     *
     * @return BelongsTo<Shop, $this>
     */
    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    /**
     * Role belonging to the user.
     *
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Orders whose discount was approved by this user.
     *
     * @return HasMany<Order, $this>
     */
    public function approvedOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'discount_approved_by');
    }

    /**
     * Audit logs triggered by this user.
     *
     * @return HasMany<AuditLog, $this>
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    /**
     * Scope a query to only include active users.
     *
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Determine whether the user has any of the given role names.
     *
     * @param  string|array<int, string>  $roles
     */
    public function hasRole(string|array $roles): bool
    {
        $roleList = is_array($roles) ? $roles : [$roles];

        return $this->role !== null && in_array($this->role->name, $roleList, true);
    }

    /**
     * Default permission matrix for a given role name.
     *
     * @return array<string, bool>
     */
    public static function defaultPermissionsForRole(?string $roleName): array
    {
        return match ($roleName) {
            Role::SUPER_ADMIN, Role::ADMIN => [
                'view_orders' => true,
                'confirm_orders' => true,
                'mark_order_completed' => true,
                'process_payments' => true,
                'edit_orders' => true,
                'manage_kitchen' => true,
                'view_reports' => true,
                'manage_menu_staff' => true,
            ],
            Role::MANAGER => [
                'view_orders' => true,
                'confirm_orders' => true,
                'mark_order_completed' => true,
                'process_payments' => true,
                'edit_orders' => true,
                'manage_kitchen' => true,
                'view_reports' => true,
                'manage_menu_staff' => true,
            ],
            Role::CASHIER => [
                'view_orders' => true,
                'confirm_orders' => true,
                'mark_order_completed' => true,
                'process_payments' => true,
                'edit_orders' => false,
                'manage_kitchen' => false,
                'view_reports' => false,
                'manage_menu_staff' => false,
            ],
            Role::KITCHEN => [
                'view_orders' => true,
                'confirm_orders' => false,
                'mark_order_completed' => true,
                'process_payments' => false,
                'edit_orders' => false,
                'manage_kitchen' => true,
                'view_reports' => false,
                'manage_menu_staff' => false,
            ],
            Role::STAFF => [
                'view_orders' => true,
                'confirm_orders' => true,
                'mark_order_completed' => false,
                'process_payments' => false,
                'edit_orders' => true,
                'manage_kitchen' => false,
                'view_reports' => false,
                'manage_menu_staff' => false,
            ],
            default => array_fill_keys(array_keys(self::AVAILABLE_PERMISSIONS), false),
        };
    }

    /**
     * Resolve effective permissions combining role defaults with explicit per-user overrides.
     *
     * @return array<string, bool>
     */
    public function resolvedPermissions(): array
    {
        $this->loadMissing('role');
        $defaults = self::defaultPermissionsForRole($this->role?->name);
        $overrides = is_array($this->permissions) ? $this->permissions : [];

        $resolved = [];
        foreach (array_keys(self::AVAILABLE_PERMISSIONS) as $key) {
            if (array_key_exists($key, $overrides)) {
                $resolved[$key] = (bool) $overrides[$key];
            } else {
                $resolved[$key] = (bool) ($defaults[$key] ?? false);
            }
        }

        return $resolved;
    }

    /**
     * Determine whether this user has a specific granular permission.
     */
    public function hasPermission(string $permission): bool
    {
        if ($this->hasRole([Role::SUPER_ADMIN, Role::ADMIN])) {
            return true;
        }

        $resolved = $this->resolvedPermissions();

        return (bool) ($resolved[$permission] ?? false);
    }

    /**
     * Verify a plain-text PIN against this user's hashed pin_code.
     */
    public function verifyPin(string $plainPin): bool
    {
        if (! $this->is_active || empty($this->pin_code)) {
            return false;
        }

        return Hash::check($plainPin, $this->pin_code);
    }
}
