<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'students.view',
            'students.manage',
            'admissions.view',
            'admissions.approve',
            'admissions.reject',
            'admissions.configure',
            'finance.payments.record',
            'finance.invoices.manage',
            'finance.refunds.approve',
            'academics.results.approve',
            'users.manage',
            'permissions.manage',
            'audit.view',
            'academics.configuration.manage',
            'admissions.documents.download',
            'academics.structure.manage',
            'attendance.manage',
            'attendance.mark',
            'attendance.correct',
            'attendance.view',
            'learning.manage',
            'learning.view',
            'learning.assignments.grade',
            'academics.results.submit',
            'academics.results.publish',
            'academics.results.view',
            'certificates.view',
            'certificates.issue',
            'certificates.manage',
            'communication.announcements.manage',
            'finance.reports.view',
            'learning.reports.view',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $roles = [
            'Super Admin' => $permissions,
            'Academy Admin' => [
                'students.view', 'students.manage', 'admissions.view', 'admissions.approve',
                'admissions.reject', 'finance.payments.record', 'finance.invoices.manage', 'finance.refunds.approve',
                'admissions.configure',
                'academics.results.approve', 'certificates.issue', 'users.manage', 'audit.view',
                'academics.configuration.manage',
                'admissions.documents.download',
                'academics.structure.manage',
                'attendance.manage',
                'attendance.mark',
                'attendance.correct',
                'attendance.view',
                'learning.manage',
                'learning.view',
                'learning.assignments.grade',
                'academics.results.submit',
                'academics.results.publish',
                'academics.results.view',
                'certificates.view',
                'certificates.issue',
                'certificates.manage',
                'communication.announcements.manage',
                'finance.reports.view',
                'learning.reports.view',
            ],
            'Instructor' => ['students.view', 'attendance.mark', 'attendance.view', 'learning.manage', 'learning.view', 'learning.assignments.grade', 'academics.results.submit', 'academics.results.view', 'learning.reports.view'],
            'Admissions Officer' => ['students.view', 'admissions.view', 'admissions.approve', 'admissions.reject', 'admissions.documents.download'],
            'Registrar' => ['students.view', 'students.manage', 'academics.results.approve', 'academics.results.view', 'certificates.view', 'certificates.issue', 'certificates.manage'],
            'Finance Officer' => ['finance.payments.record', 'finance.invoices.manage', 'finance.refunds.approve', 'finance.reports.view'],
            'Applicant' => [],
            'Student' => [],
            'Support Officer' => ['students.view', 'admissions.view'],
        ];

        foreach ($roles as $name => $rolePermissions) {
            $role = Role::findOrCreate($name, 'web');
            $role->syncPermissions($rolePermissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
