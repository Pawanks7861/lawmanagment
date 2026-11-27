<?php

namespace App\Support;

use Spatie\Permission\Models\Role;

final class ChamberRoles
{
    public const SYSTEM_GUARDS = ['web'];

    /** @var list<string> */
    public const SYSTEM_ROLE_NAMES = [
        'platform_super_admin',
        'chamber_owner',
        'advocate',
        'junior_advocate',
        'clerk',
        'accounts',
        'client',
    ];

    /** @var list<string> */
    public const ASSIGNABLE_SYSTEM_ROLES = [
        'advocate',
        'junior_advocate',
        'clerk',
        'accounts',
        'client',
        'chamber_owner',
    ];

    /** @var list<string> */
    public const NON_DELETABLE_ROLE_NAMES = [
        'platform_super_admin',
        'chamber_owner',
        'advocate',
        'junior_advocate',
        'clerk',
        'accounts',
        'client',
    ];

    public static function customPrefix(int $chamberId): string
    {
        return 'c'.$chamberId.'.';
    }

    public static function customRoleName(int $chamberId, string $slug): string
    {
        $slug = self::normalizeSlug($slug);

        return self::customPrefix($chamberId).$slug;
    }

    public static function normalizeSlug(string $slug): string
    {
        $slug = strtolower(trim($slug));
        $slug = preg_replace('/[^a-z0-9_-]+/', '-', $slug) ?? $slug;
        $slug = trim($slug, '-');

        if ($slug === '') {
            throw new \InvalidArgumentException('Role slug is required.');
        }

        return $slug;
    }

    public static function isCustomRoleName(string $name, int $chamberId): bool
    {
        return str_starts_with($name, self::customPrefix($chamberId));
    }

    public static function displayLabel(string $roleName, int $chamberId): string
    {
        if (self::isCustomRoleName($roleName, $chamberId)) {
            return str_replace(['-', '_'], ' ', substr($roleName, strlen(self::customPrefix($chamberId))));
        }

        return str_replace('_', ' ', $roleName);
    }

  /**
   * @return list<string>
   */
    public static function blockedAssignmentRoles(): array
    {
        return ['platform_super_admin'];
    }

    public static function roleIsDeletable(Role $role, int $chamberId): bool
    {
        if (in_array($role->name, self::NON_DELETABLE_ROLE_NAMES, true)) {
            return false;
        }

        return self::isCustomRoleName($role->name, $chamberId);
    }

    /**
     * @return array<string, list<string>>
     */
    public static function permissionGroups(): array
    {
        return [
            'dashboard' => ['dashboard.view'],
            'clients' => ['clients.view', 'clients.create', 'clients.update', 'clients.delete'],
            'matters' => ['matters.view', 'matters.create', 'matters.update', 'matters.delete'],
            'hearings' => ['hearings.view', 'hearings.create', 'hearings.update', 'hearings.delete'],
            'documents' => ['documents.view', 'documents.create', 'documents.update', 'documents.delete'],
            'tasks' => ['tasks.view', 'tasks.create', 'tasks.update', 'tasks.delete'],
            'invoices' => ['invoices.view', 'invoices.create', 'invoices.update', 'invoices.delete'],
            'reports' => ['reports.view'],
            'settings' => ['settings.manage'],
        ];
    }
}