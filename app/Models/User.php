<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'company_id',
        'role_id',
        'branch_id',
        'employee_id',
        'name',
        'email',
        'phone',
        'avatar',
        'password',
        'created_by',
        'is_active',
        'locale',
        'notifications_read_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_super_admin' => 'boolean',
            'notifications_read_at' => 'datetime',
        ];
    }

    // ─── Scopes ────────────────────────────────────────────────

    /**
     * Standard (tenant) users only — excludes the platform super admin.
     * Used by the setup/onboarding gates so the seeded super admin never
     * counts as "the app has been set up".
     */
    public function scopeStandard($query)
    {
        return $query->where('is_super_admin', false);
    }

    // ─── Relationships ─────────────────────────────────────────

    /**
     * The company this user belongs to (works for both owners and sub-users)
     */
    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function createdUsers()
    {
        return $this->hasMany(User::class, 'created_by');
    }

    // ─── Permission Helpers ────────────────────────────────────

    /**
     * Check if user is the owner (original account creator)
     */
    public function isOwner(): bool
    {
        // User is owner if they have the owner role OR have no created_by (original user)
        if ($this->role && $this->role->is_owner) {
            return true;
        }
        return $this->created_by === null && $this->company_id !== null;
    }

    /**
     * Check if user is the platform super admin (the only user allowed to
     * change application branding). Has full access to everything.
     */
    public function isSuperAdmin(): bool
    {
        return (bool) $this->is_super_admin;
    }

    /**
     * Check if user has a specific permission
     */
    public function hasPermission(string $slug): bool
    {
        if ($this->isSuperAdmin() || $this->isOwner()) {
            return true;
        }

        if ($this->role) {
            return $this->role->hasPermission($slug);
        }

        return false;
    }

    /**
     * Check if user has any of given permissions
     */
    public function hasAnyPermission(array $slugs): bool
    {
        if ($this->isSuperAdmin() || $this->isOwner()) {
            return true;
        }

        if ($this->role) {
            return $this->role->hasAnyPermission($slugs);
        }

        return false;
    }

    /**
     * Get the effective company for this user (works for both owners and sub-users)
     */
    public function getCompany()
    {
        return $this->company;
    }

    /**
     * Get the company ID for this user
     */
    public function getCompanyId(): ?int
    {
        return $this->company_id ?? optional($this->company)->id;
    }

    public function productCategories()
    {
        return $this->hasMany(ProductCategory::class, 'company_id', 'company_id');
    }

    public function products()
    {
        return $this->hasMany(Product::class, 'company_id', 'company_id');
    }

    public function bills()
    {
        return $this->hasMany(Bill::class, 'company_id', 'company_id');
    }

    public function quotations()
    {
        return $this->hasMany(Quotation::class, 'company_id', 'company_id');
    }

    public function purchases()
    {
        return $this->hasMany(Purchase::class, 'company_id', 'company_id');
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class, 'company_id', 'company_id');
    }

    public function employees()
    {
        return $this->hasMany(Employee::class, 'company_id', 'company_id');
    }

    public function emis()
    {
        return $this->hasMany(Emi::class);
    }

    public function emiPayments()
    {
        return $this->hasMany(EmiPayment::class);
    }

    // ─── Chat Relationships ────────────────────────────────────

    public function conversations()
    {
        return Conversation::where('user_one_id', $this->id)
            ->orWhere('user_two_id', $this->id);
    }

    public function sentMessages()
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    /**
     * Get total unread messages count for this user
     */
    public function unreadMessagesCount(): int
    {
        return Message::whereHas('conversation', function ($query) {
            $query->where('user_one_id', $this->id)
                ->orWhere('user_two_id', $this->id);
        })
            ->where('sender_id', '!=', $this->id)
            ->whereNull('read_at')
            ->count();
    }
}
