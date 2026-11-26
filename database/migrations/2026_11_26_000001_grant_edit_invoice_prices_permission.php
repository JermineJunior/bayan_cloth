<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $permission = Permission::firstOrCreate([
            'name' => 'تعديل الأسعار في الفواتير',
            'guard_name' => 'web',
        ]);

        Role::all()->each(fn (Role $role) => $role->givePermissionTo($permission));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $permission = Permission::where('name', 'تعديل الأسعار في الفواتير')
            ->where('guard_name', 'web')
            ->first();

        if ($permission) {
            Role::all()->each(fn (Role $role) => $role->revokePermissionTo($permission));
            $permission->delete();
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }
};
