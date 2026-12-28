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
            ['name' => 'VIEW_CAFE_DASHBOARD', 'name_ar' => 'عرض لوحة المقهى', 'group' => 'Cafe'],
            ['name' => 'VIEW_CAFE_MENU', 'name_ar' => 'عرض قائمة المقهى', 'group' => 'Cafe'],
            ['name' => 'CREATE_CAFE_MENU', 'name_ar' => 'إضافة قائمة المقهى', 'group' => 'Cafe'],
            ['name' => 'UPDATE_CAFE_MENU', 'name_ar' => 'تعديل قائمة المقهى', 'group' => 'Cafe'],
            ['name' => 'DELETE_CAFE_MENU', 'name_ar' => 'حذف قائمة المقهى', 'group' => 'Cafe'],
            ['name' => 'ACCESS_CAFE_POS', 'name_ar' => 'استخدام نقطة بيع المقهى', 'group' => 'Cafe'],
            ['name' => 'VIEW_CAFE_ORDERS', 'name_ar' => 'عرض طلبات المقهى', 'group' => 'Cafe'],
            ['name' => 'CREATE_CAFE_ORDERS', 'name_ar' => 'إنشاء طلبات المقهى', 'group' => 'Cafe'],
            ['name' => 'CANCEL_CAFE_ORDERS', 'name_ar' => 'إلغاء طلبات المقهى', 'group' => 'Cafe'],
            ['name' => 'REFUND_CAFE_ORDERS', 'name_ar' => 'استرداد طلبات المقهى', 'group' => 'Cafe'],
            ['name' => 'ACCESS_CAFE_KITCHEN', 'name_ar' => 'دخول شاشة المطبخ', 'group' => 'Cafe'],
            ['name' => 'UPDATE_CAFE_KITCHEN', 'name_ar' => 'تحديث شاشة المطبخ', 'group' => 'Cafe'],
            ['name' => 'VIEW_CAFE_RECIPES', 'name_ar' => 'عرض وصفات المقهى', 'group' => 'Cafe'],
            ['name' => 'MANAGE_CAFE_RECIPES', 'name_ar' => 'إدارة وصفات المقهى', 'group' => 'Cafe'],
            ['name' => 'VIEW_CAFE_REPORTS', 'name_ar' => 'عرض تقارير المقهى', 'group' => 'Cafe'],
            ['name' => 'MANAGE_CAFE_SETTINGS', 'name_ar' => 'إدارة إعدادات المقهى', 'group' => 'Cafe'],
            ['name' => 'CREATE_CAFE_WASTE', 'name_ar' => 'تسجيل هدر المقهى', 'group' => 'Cafe'],
            ['name' => 'APPROVE_CAFE_WASTE', 'name_ar' => 'اعتماد هدر المقهى', 'group' => 'Cafe'],
        ];

        $now = now();

        foreach ($permissions as $row) {
            $existing = DB::table('permissions')
                ->where('name', $row['name'])
                ->where('guard_name', 'center_api')
                ->first();

            if ($existing) {
                DB::table('permissions')->where('id', $existing->id)->update([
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
        DB::table('permissions')
            ->where('guard_name', 'center_api')
            ->where('group', 'Cafe')
            ->delete();
    }
};
