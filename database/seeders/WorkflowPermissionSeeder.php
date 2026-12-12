<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permission workflow penerimaan sesuai konvensi Filament Shield
 * (Pascal + pemisah ":").
 */
class WorkflowPermissionSeeder extends Seeder
{
    /**
     * @var array<int, string>
     */
    private const PERMISSIONS = [
        'ViewAny:Receipt',
        'View:Receipt',
        'Create:Receipt',
        'Update:Receipt',
        'Delete:Receipt',
        'Restore:Receipt',
        'ForceDelete:Receipt',
        'Submit:Receipt',
        'Verify:Receipt',
        'Approve:Receipt',
        'Post:Receipt',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $superAdmin = Role::firstOrCreate([
            'name' => 'super_admin',
            'guard_name' => 'web',
        ]);

        $superAdmin->givePermissionTo(self::PERMISSIONS);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
