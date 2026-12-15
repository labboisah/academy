<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::transaction(function (): void {
            DB::table('permissions')->insertOrIgnore([
                'name' => 'finance.invoices.manage',
                'guard_name' => 'web',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $permissionId = DB::table('permissions')
                ->where('name', 'finance.invoices.manage')
                ->where('guard_name', 'web')
                ->value('id');
            $roleIds = DB::table('roles')
                ->where('guard_name', 'web')
                ->whereIn('name', ['Super Admin', 'Academy Admin', 'Finance Officer'])
                ->pluck('id');

            if ($roleIds->isNotEmpty()) {
                DB::table('role_has_permissions')->insertOrIgnore(
                    $roleIds->map(fn (int|string $roleId): array => [
                        'permission_id' => $permissionId,
                        'role_id' => $roleId,
                    ])->all(),
                );
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $permissionId = DB::table('permissions')
            ->where('name', 'finance.invoices.manage')
            ->where('guard_name', 'web')
            ->value('id');

        if ($permissionId === null) {
            return;
        }

        $roleIds = DB::table('roles')
            ->where('guard_name', 'web')
            ->whereIn('name', ['Super Admin', 'Academy Admin', 'Finance Officer'])
            ->pluck('id');

        DB::table('role_has_permissions')
            ->where('permission_id', $permissionId)
            ->whereIn('role_id', $roleIds)
            ->delete();

        if (! DB::table('role_has_permissions')->where('permission_id', $permissionId)->exists()
            && ! DB::table('model_has_permissions')->where('permission_id', $permissionId)->exists()) {
            DB::table('permissions')->where('id', $permissionId)->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
