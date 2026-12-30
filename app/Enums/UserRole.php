<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Organiser = 'organiser';
    case Customer = 'customer';

    /**
     * Human readable name shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Admin => 'Admin',
            self::Organiser => 'Organiser',
            self::Customer => 'Customer',
        };
    }

    /**
     * The landing page after signing in.
     */
    public function homeRoute(): string
    {
        return match ($this) {
            self::SuperAdmin, self::Admin => 'admin.dashboard',
            self::Organiser => 'organiser.dashboard',
            self::Customer => 'customer.dashboard',
        };
    }

    /**
     * Roles that administrators are allowed to create.
     *
     * @return list<self>
     */
    public static function creatableByAdmin(): array
    {
        return [self::Admin, self::Organiser];
    }

    /**
     * Roles that administrators can manage (view / edit / change status).
     *
     * @return list<self>
     */
    public static function manageableByAdmin(): array
    {
        return [self::Admin, self::Organiser];
    }

    /**
     * Roles that belong to the organisation a person signs up for.
     */
    public function isOrganisationMember(): bool
    {
        return in_array($this, [self::Organiser, self::Customer], true);
    }

    public function isAdministrator(): bool
    {
        return in_array($this, [self::SuperAdmin, self::Admin], true);
    }
}
