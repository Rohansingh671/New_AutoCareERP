<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'name',
        'slug',
        'description',
        'is_predefined',
        'is_owner',
    ];

    protected $casts = [
        'is_predefined' => 'boolean',
        'is_owner' => 'boolean',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'role_permission')->withTimestamps();
    }

    /**
     * Check if role has a specific permission
     */
    public function hasPermission(string $slug): bool
    {
        // Owner role has all permissions
        if ($this->is_owner) {
            return true;
        }

        return $this->permissions()->where('slug', $slug)->exists();
    }

    /**
     * Check if role has any of the given permissions
     */
    public function hasAnyPermission(array $slugs): bool
    {
        if ($this->is_owner) {
            return true;
        }

        return $this->permissions()->whereIn('slug', $slugs)->exists();
    }

    /**
     * Sync permissions by slug array
     */
    public function syncPermissionsBySlugs(array $slugs): void
    {
        $permissionIds = Permission::whereIn('slug', $slugs)->pluck('id')->toArray();
        $this->permissions()->sync($permissionIds);
    }

    /**
     * Get all permission slugs for this role
     */
    public function getPermissionSlugs(): array
    {
        if ($this->is_owner) {
            return Permission::pluck('slug')->toArray();
        }

        return $this->permissions()->pluck('slug')->toArray();
    }
}
