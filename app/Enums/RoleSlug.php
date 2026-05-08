<?php

namespace App\Enums;

enum RoleSlug: string
{
    case SystemAdmin = 'system_admin';
    case HeadHr      = 'head_hr';
    case Hr          = 'hr';
    case Employee    = 'employee';

    public function label(): string
    {
        return match ($this) {
            self::SystemAdmin => 'System Administrator',
            self::HeadHr      => 'Head HR',
            self::Hr          => 'Standard HR',
            self::Employee    => 'Employee',
        };
    }

    /** Roles that are scoped to a specific company. */
    public function isCompanyScoped(): bool
    {
        return match ($this) {
            self::HeadHr, self::Hr => true,
            default                => false,
        };
    }
}
