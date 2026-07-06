<?php

namespace App\Services;

class BranchScope
{
    /**
     * Get the active branch ID for the current user.
     * Returns null if "All Branches" is selected (owner/admin sees everything).
     */
    public static function getActiveBranchId(): ?int
    {
        // If user has a specific branch assigned, always use it
        $user = auth()->user();
        if ($user->branch_id) {
            return $user->branch_id;
        }

        // Otherwise check session (for owner/admin who can switch)
        return session('active_branch_id');
    }

    /**
     * Apply branch scope to a query builder.
     */
    public static function apply($query, string $column = 'branch_id')
    {
        $branchId = self::getActiveBranchId();
        if ($branchId) {
            return $query->where($column, $branchId);
        }
        return $query; // No branch filter = see all
    }

    /**
     * Check if user can see all branches (owner/admin without assigned branch).
     */
    public static function canSeeAllBranches(): bool
    {
        $user = auth()->user();
        return !$user->branch_id && ($user->isOwner() || $user->hasPermission('branches.manage'));
    }
}
