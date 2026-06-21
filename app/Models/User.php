<?php

namespace App\Models;

use App\Enums\RoleType;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'name',
        'username',
        'email',
        'password',
        'phone',
        'role',
        'status',
        'mfa_secret',
        'mfa_enabled',
        'mfa_confirmed_at',
        'mfa_enabled_at',
        'mfa_recovery_codes',
    ];

    public function biller(): BelongsTo
    {
        return $this->belongsTo(Biller::class, 'tenant_id');
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'mfa_secret',
        'mfa_recovery_codes',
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
            'role' => RoleType::class,
            'status' => 'string',
            'mfa_enabled' => 'boolean',
            'mfa_confirmed_at' => 'datetime',
            'mfa_secret' => 'encrypted',
            'mfa_recovery_codes' => 'encrypted:array',
            'locked_until' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function ($user) {
            $roleValue = $user->role instanceof RoleType ? $user->role->value : $user->role;
            
            if ($roleValue === 'super-admin') {
                // Super admin must have email, cannot have username
                if (empty($user->email)) {
                    throw new \InvalidArgumentException('Super admin must have an email');
                }
                $user->username = null;
            } else {
                // Tenants must have username, cannot have email
                if (empty($user->username)) {
                    throw new \InvalidArgumentException('Tenant must have a username');
                }
                $user->email = null;
            }
        });
    }

    protected function name(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                if ($value === null) {
                    return null;
                }

                try {
                    return Crypt::decryptString($value);
                } catch (DecryptException $e) {
                    return $value;
                }
            },
            set: fn ($value) => $value === null ? null : Crypt::encryptString((string) $value),
        );
    }

    protected function email(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                if ($value === null) {
                    return null;
                }

                try {
                    return Crypt::decryptString($value);
                } catch (DecryptException $e) {
                    return $value;
                }
            },
            set: fn ($value) => $value === null ? null : Crypt::encryptString((string) $value),
        );
    }

    protected function username(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                if ($value === null) {
                    return null;
                }

                try {
                    return Crypt::decryptString($value);
                } catch (DecryptException $e) {
                    return $value;
                }
            },
            set: fn ($value) => $value === null ? null : Crypt::encryptString((string) $value),
        );
    }

    protected function phone(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                if ($value === null) {
                    return null;
                }

                try {
                    return Crypt::decryptString($value);
                } catch (DecryptException $e) {
                    return $value;
                }
            },
            set: fn ($value) => $value === null ? null : Crypt::encryptString((string) $value),
        );
    }

    protected function rememberToken(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                if ($value === null) {
                    return null;
                }

                try {
                    return Crypt::decryptString($value);
                } catch (DecryptException $e) {
                    return $value;
                }
            },
            set: fn ($value) => $value === null ? null : Crypt::encryptString((string) $value),
        );
    }

    /**
     * Check if the user account is locked
     */
    public function isLocked(): bool
    {
        if ($this->locked_until === null) {
            return false;
        }

        // Check if lockout has expired
        if ($this->locked_until->isPast()) {
            $this->update([
                'login_attempts' => 0,
                'locked_until' => null,
            ]);
            return false;
        }

        return true;
    }

    /**
     * Increment login attempts and lock account if threshold reached
     */
    public function incrementLoginAttempts(): void
    {
        $maxAttempts = (int) config('logging.max_attempts', 5);
        $lockoutDuration = (int) config('logging.lockout_duration', 30);

        $this->increment('login_attempts');

        if ($this->fresh()->login_attempts >= $maxAttempts) {
            $this->update([
                'locked_until' => now()->addMinutes($lockoutDuration),
            ]);
        }
    }

    /**
     * Reset login attempts and unlock account
     */
    public function resetLoginAttempts(): void
    {
        $this->update([
            'login_attempts' => 0,
            'locked_until' => null,
        ]);
    }

    /**
     * Check if MFA is required for this user
     * Priority: user setting > role setting > global setting
     */
    public function requiresMfa(): bool
    {
        // User-level override
        if ($this->mfa_enabled) {
            return true;
        }

        // Role-level requirement
        if ($this->roles->contains(fn($role) => $role->mfa_required)) {
            return true;
        }

        // Config-based role requirement
        $mfaForRoles = config('security.mfa_for_roles', []);
        if (!empty($mfaForRoles) && $this->roles->contains(fn($role) => in_array($role->name, $mfaForRoles))) {
            return true;
        }

        // Global setting
        return (bool) config('security.mfa_required', false);
    }

    /**
     * Check if MFA is configured for this user
     */
    public function hasMfaConfigured(): bool
    {
        return !empty($this->mfa_secret) && $this->mfa_enabled;
    }

    /**
     * Enable MFA for this user
     */
    public function enableMfa(string $secret): void
    {
        // Use direct DB update to bypass encrypted cast and prevent double-encryption
        DB::table('users')->where('id', $this->id)->update([
            'mfa_secret' => Crypt::encryptString($secret),
            'mfa_enabled' => true,
            'mfa_enabled_at' => now(),
        ]);
    }

    /**
     * Disable MFA for this user
     * 
     * @throws \Exception If MFA is required for this user
     */
    public function disableMfa(): void
    {
        // Prevent disabling MFA if it's required by role or global setting
        if ($this->requiresMfa()) {
            throw new \Exception('MFA is required for this user and cannot be disabled');
        }

        $this->update([
            'mfa_secret' => null,
            'mfa_enabled' => false,
            'mfa_enabled_at' => null,
            'mfa_recovery_codes' => null,
        ]);
    }

    /**
     * Force disable MFA for this user (bypasses requirement check)
     * This should only be called by super admins
     */
    public function forceDisableMfa(): void
    {
        $this->update([
            'mfa_secret' => null,
            'mfa_enabled' => false,
            'mfa_enabled_at' => null,
            'mfa_recovery_codes' => null,
        ]);
    }

    /**
     * Check authentication credentials with account lockout
     */
    public function authenticateWithLockout(string $password): bool
    {
        if ($this->isLocked()) {
            return false;
        }

        if (! \Illuminate\Support\Facades\Hash::check($password, $this->password)) {
            $this->incrementLoginAttempts();
            return false;
        }

        $this->resetLoginAttempts();
        return true;
    }
}
