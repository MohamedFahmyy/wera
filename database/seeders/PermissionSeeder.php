<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Nwidart\Modules\Facades\Module;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $allPermissionArray = config('acl.permissions');

        foreach ($allPermissionArray as $modelType => $allPermissions) {
            $type = $modelType == 'adminMultiShop' ? 'admin' : $modelType;
            $type = $type == 'shopMultiShop' ? 'shop' : $type;

            foreach ($allPermissions as $permissionName => $permissionValues) {
                foreach ($permissionValues as $permission) {
                    Permission::firstOrCreate([
                        'name' => $type.'.'.$permissionName.'.'.$permission,
                        'guard_name' => 'web',
                    ]);
                }
            }
        }

        // Addon permissions (Report, PreOrder, ...) used to be created only when an
        // addon was first switched on from Admin -> My Addons. Addons enabled any
        // other way never got them, and saving a role that included one failed.
        foreach (Module::allEnabled() as $module) {
            $modulePermissions = config('Modules.'.$module->getName().'.acl.permissions', []);

            foreach ($modulePermissions as $type => $allPermissions) {
                foreach ($allPermissions as $permissionName => $permissionValues) {
                    foreach ((array) $permissionValues as $permission) {
                        Permission::firstOrCreate([
                            'name' => $type.'.'.$permissionName.'.'.$permission,
                            'guard_name' => 'web',
                        ]);
                    }
                }
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Artisan::call('cache:clear');
    }
}
