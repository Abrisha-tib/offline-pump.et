<?php

namespace App\Models;

use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    protected $fillable = [
        'name',
        'guard_name',
        'mfa_required',
    ];

    /**
     * Check if this role requires MFA
     */
    public function requiresMfa(): bool
    {
        return (bool) $this->mfa_required;
    }

    /**
     * Enable MFA requirement for this role
     */
    public function enableMfa(): void
    {
        $this->update(['mfa_required' => true]);
    }

    /**
     * Disable MFA requirement for this role
     */
    public function disableMfa(): void
    {
        $this->update(['mfa_required' => false]);
    }
}
