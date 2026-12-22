<?php

use Database\Seeders\PermissionSeeder;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        (new PermissionSeeder)->run();

        $manager = Role::query()->whereNull('tenant_id')->where('name', 'Manager')->where('guard_name', 'web')->first();

        if ($manager) {
            $manager->givePermissionTo(
                Permission::query()->where('name', 'like', 'memberships.%')->where('guard_name', 'web')->get()
            );
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
