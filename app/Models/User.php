<?php

namespace App\Models;

use App\Enums\RoleSlug;
use App\Enums\UserStatus;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'uuid', 'first_name', 'last_name', 'email', 'phone', 'national_id',
        'national_id_status', 'national_id_verified_at', 'national_id_rejection_reason',
        'password', 'status', 'timezone', 'locale', 'preferences',
    ];

    protected $hidden = [
        'password', 'remember_token',
        'two_factor_secret', 'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at'         => 'datetime',
            'two_factor_confirmed_at'   => 'datetime',
            'last_login_at'             => 'datetime',
            'locked_until'              => 'datetime',
            'national_id_verified_at'   => 'datetime',
            'preferences'               => 'array',
            'password'                  => 'hashed',
            'status'                    => UserStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $u) {
            $u->uuid ??= (string) Str::uuid();
        });
    }

    public function getNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    /* -------------------------------------------------- relationships */

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user')
            ->withPivot(['company_id', 'assigned_at', 'assigned_by']);
    }

    public function hrProfiles(): HasMany
    {
        return $this->hasMany(HrProfile::class);
    }

    public function headHrProfiles(): HasMany
    {
        return $this->hasMany(HeadHrProfile::class);
    }

    public function employeeProfile(): HasOne
    {
        return $this->hasOne(EmployeeProfile::class);
    }

    public function loginHistories(): HasMany
    {
        return $this->hasMany(LoginHistory::class);
    }

    /* -------------------------------------------------- RBAC helpers */

    /**
     * A role row with company_id IS NULL is "global" — it satisfies any
     * company-scoped check. Otherwise the row's company_id must match.
     */
    private static function applyCompanyScope($q, ?int $companyId): void
    {
        if ($companyId === null) return;
        $q->where(function ($w) use ($companyId) {
            $w->where('role_user.company_id', $companyId)
              ->orWhereNull('role_user.company_id');
        });
    }

    public function hasRole(RoleSlug|string $role, ?int $companyId = null): bool
    {
        $slug = $role instanceof RoleSlug ? $role->value : $role;

        $q = DB::table('role_user')
            ->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->where('role_user.user_id', $this->id)
            ->where('roles.slug', $slug);

        self::applyCompanyScope($q, $companyId);
        return $q->exists();
    }

    public function hasAnyRole(array $roles, ?int $companyId = null): bool
    {
        $slugs = array_map(fn ($r) => $r instanceof RoleSlug ? $r->value : $r, $roles);

        $q = DB::table('role_user')
            ->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->where('role_user.user_id', $this->id)
            ->whereIn('roles.slug', $slugs);

        self::applyCompanyScope($q, $companyId);
        return $q->exists();
    }

    public function hasPermission(string $slug, ?int $companyId = null): bool
    {
        $q = DB::table('role_user')
            ->join('permission_role', 'permission_role.role_id', '=', 'role_user.role_id')
            ->join('permissions', 'permissions.id', '=', 'permission_role.permission_id')
            ->where('role_user.user_id', $this->id)
            ->where('permissions.slug', $slug);

        self::applyCompanyScope($q, $companyId);
        return $q->exists();
    }

    public function isSystemAdmin(): bool
    {
        return $this->hasRole(RoleSlug::SystemAdmin);
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    public function hasTwoFactor(): bool
    {
        return $this->two_factor_confirmed_at !== null;
    }

    public function isNidLocked(): bool
    {
        return $this->national_id_status === 'verified';
    }
}
