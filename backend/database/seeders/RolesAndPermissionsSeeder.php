<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'clients.view', 'clients.create', 'clients.update', 'clients.delete',
            'matters.view', 'matters.create', 'matters.update', 'matters.delete',
            'hearings.view', 'hearings.create', 'hearings.update', 'hearings.delete',
            'documents.view', 'documents.create', 'documents.update', 'documents.delete', 'documents.manage_quarantine',
            'invoices.view', 'invoices.create', 'invoices.update', 'invoices.delete',
            'reports.view',
            'settings.manage',
            'integrations.view', 'integrations.manage',
            'ai.use', 'ai.manage',
            'dashboard.view',
            'tasks.view', 'tasks.create', 'tasks.update', 'tasks.delete',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $allPermissions = Permission::all();

        $roles = [
            'platform_super_admin' => $allPermissions->pluck('name')->all(),
            'chamber_owner' => $permissions,
            'advocate' => [
                'clients.view', 'clients.create', 'clients.update',
                'matters.view', 'matters.create', 'matters.update',
                'hearings.view', 'hearings.create', 'hearings.update',
                'documents.view', 'documents.create', 'documents.update', 'documents.manage_quarantine',
                'tasks.view', 'tasks.create', 'tasks.update',
                'dashboard.view', 'reports.view', 'integrations.view', 'ai.use',
            ],
            'junior_advocate' => [
                'clients.view', 'matters.view', 'matters.update',
                'hearings.view', 'documents.view', 'documents.create',
                'tasks.view', 'tasks.update', 'dashboard.view', 'integrations.view', 'ai.use',
            ],
            'clerk' => [
                'clients.view', 'clients.create', 'clients.update',
                'matters.view', 'hearings.view', 'hearings.create',
                'documents.view', 'documents.create', 'tasks.view', 'tasks.create',
                'dashboard.view', 'integrations.view',
            ],
            'accounts' => [
                'clients.view', 'matters.view', 'invoices.view', 'invoices.create',
                'invoices.update', 'reports.view', 'dashboard.view',
            ],
            'client' => [
                'matters.view', 'documents.view',
            ],
        ];

        foreach ($roles as $roleName => $rolePermissions) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($rolePermissions);
        }
    }
}