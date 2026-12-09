<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            // Master data
            'master.view',
            'master.manage',
            'factories.manage',
            'users.manage',
            // Rules & settings
            'rules.view',
            'rules.manage',
            'settings.manage',
            // Inline QC
            'inline.view',
            'inline.create',
            'inline.audit',
            // Alerts & CAPA
            'alerts.view',
            'alerts.acknowledge',
            'alerts.resolve',
            'capa.create',
            'capa.manage',
            // Endline QC
            'endline.view',
            'endline.create',
            // Production
            'production.view',
            'production.manage',
            // Maintenance
            'maintenance.view',
            'maintenance.create',
            'maintenance.manage',
            // Reports & Exports
            'reports.view',
            'reports.export',
            // Live board
            'board.view',
            // AI
            'ai.view',
            'ai.ask',
            'ai.manage',
            // Hardware
            'hardware.view',
            'hardware.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $rolePermissions = [
            UserRole::SuperAdmin->value => $permissions,
            UserRole::FactoryAdmin->value => array_values(array_diff($permissions, ['factories.manage'])),
            UserRole::QualityManager->value => [
                'master.view', 'master.manage', 'rules.view', 'rules.manage',
                'inline.view', 'inline.create', 'inline.audit',
                'alerts.view', 'alerts.acknowledge', 'alerts.resolve',
                'capa.create', 'capa.manage',
                'endline.view', 'endline.create',
                'production.view', 'maintenance.view', 'maintenance.create',
                'reports.view', 'reports.export', 'board.view',
                'ai.view', 'ai.ask', 'ai.manage', 'hardware.view',
            ],
            UserRole::ProductionManager->value => [
                'master.view', 'master.manage', 'rules.view',
                'inline.view', 'alerts.view', 'alerts.acknowledge',
                'capa.create', 'endline.view',
                'production.view', 'production.manage',
                'maintenance.view', 'maintenance.create',
                'reports.view', 'reports.export', 'board.view',
                'ai.view', 'ai.ask', 'hardware.view',
            ],
            UserRole::LineChief->value => [
                'master.view', 'rules.view', 'inline.view',
                'alerts.view', 'alerts.acknowledge', 'capa.create',
                'endline.view', 'production.view', 'production.manage',
                'maintenance.view', 'maintenance.create',
                'reports.view', 'board.view', 'ai.view',
            ],
            UserRole::Supervisor->value => [
                'master.view', 'inline.view',
                'alerts.view', 'alerts.acknowledge', 'capa.create',
                'endline.view', 'production.view', 'production.manage',
                'maintenance.view', 'maintenance.create', 'board.view',
            ],
            UserRole::InlineQc->value => [
                'master.view', 'inline.view', 'inline.create',
                'alerts.view', 'maintenance.create', 'board.view',
            ],
            UserRole::EndlineQc->value => [
                'master.view', 'endline.view', 'endline.create', 'board.view',
            ],
            UserRole::Maintenance->value => [
                'master.view', 'maintenance.view', 'maintenance.create', 'maintenance.manage',
                'alerts.view', 'alerts.acknowledge', 'hardware.view', 'hardware.manage', 'board.view',
            ],
            UserRole::Viewer->value => [
                'board.view', 'reports.view',
            ],
        ];

        foreach ($rolePermissions as $roleName => $perms) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($perms);
        }
    }
}
