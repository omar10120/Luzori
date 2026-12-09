<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        $permission = Permission::findOrCreate('VIEW_INVENTORY_REPORTS', 'center_api');

        if (empty($permission->name_ar) || empty($permission->group)) {
            DB::table('permissions')
                ->where('id', $permission->id)
                ->update([
                    'name_ar' => 'عرض تقارير المخزون',
                    'group' => 'Reports',
                    'updated_at' => now(),
                ]);
        }

        try {
            $superAdmin = Role::findByName('Super Admin', 'center_api');
            if ($superAdmin && !$superAdmin->hasPermissionTo($permission)) {
                $superAdmin->givePermissionTo($permission);
            }
        } catch (\Throwable $e) {
            // Role may not exist yet on fresh tenants before role seeder.
        }
    }

    public function down(): void
    {
        $permission = Permission::where('name', 'VIEW_INVENTORY_REPORTS')
            ->where('guard_name', 'center_api')
            ->first();

        if ($permission) {
            $permission->delete();
        }
    }
};
