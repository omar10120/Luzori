<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        $permissions = [
            ['name' => 'VIEW_STOCKISSUES', 'name_ar' => 'عرض صرف المخزون', 'group' => 'Stock Issues'],
            ['name' => 'CREATE_STOCKISSUES', 'name_ar' => 'إضافة صرف مخزون', 'group' => 'Stock Issues'],
            ['name' => 'UPDATE_STOCKISSUES', 'name_ar' => 'تعديل صرف مخزون', 'group' => 'Stock Issues'],
            ['name' => 'POST_STOCKISSUES', 'name_ar' => 'ترحيل صرف مخزون', 'group' => 'Stock Issues'],
            ['name' => 'REVERSE_STOCKISSUES', 'name_ar' => 'عكس صرف مخزون', 'group' => 'Stock Issues'],
            ['name' => 'DELETE_STOCKISSUES', 'name_ar' => 'حذف صرف مخزون', 'group' => 'Stock Issues'],
            ['name' => 'CREATE_STOCKISSUES_MAIN_STOCK', 'name_ar' => 'صرف من المخزون الرئيسي', 'group' => 'Stock Issues'],
        ];

        $now = now();

        foreach ($permissions as $row) {
            $existing = DB::table('permissions')
                ->where('name', $row['name'])
                ->where('guard_name', 'center_api')
                ->first();

            if ($existing) {
                DB::table('permissions')
                    ->where('id', $existing->id)
                    ->update([
                        'name_ar' => $row['name_ar'],
                        'group' => $row['group'],
                        'updated_at' => $now,
                    ]);
                $permissionId = $existing->id;
            } else {
                $permissionId = DB::table('permissions')->insertGetId([
                    'name' => $row['name'],
                    'name_ar' => $row['name_ar'],
                    'group' => $row['group'],
                    'guard_name' => 'center_api',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            try {
                $permission = Permission::findById($permissionId, 'center_api');
                $superAdmin = Role::findByName('Super Admin', 'center_api');
                if ($superAdmin && !$superAdmin->hasPermissionTo($permission)) {
                    $superAdmin->givePermissionTo($permission);
                }
            } catch (\Throwable $e) {
                // Role may not exist yet on fresh tenants.
            }
        }
    }

    public function down(): void
    {
        $names = [
            'VIEW_STOCKISSUES',
            'CREATE_STOCKISSUES',
            'UPDATE_STOCKISSUES',
            'POST_STOCKISSUES',
            'REVERSE_STOCKISSUES',
            'DELETE_STOCKISSUES',
            'CREATE_STOCKISSUES_MAIN_STOCK',
        ];

        DB::table('permissions')
            ->where('guard_name', 'center_api')
            ->whereIn('name', $names)
            ->delete();
    }
};
