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
            [
                'name' => 'VIEW_BOOKING_CALENDAR',
                'name_ar' => 'عرض تقويم الحجوزات',
                'group' => 'Reports',
            ],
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
        DB::table('permissions')
            ->where('guard_name', 'center_api')
            ->where('name', 'VIEW_BOOKING_CALENDAR')
            ->delete();
    }
};
