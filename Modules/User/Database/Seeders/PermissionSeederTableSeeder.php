<?php

namespace Modules\User\Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionSeederTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $indicePermissions = [
            ['name' => 'view-indice', 'label' => 'view-indice', 'group' => 'indice management'],
            ['name' => 'create-indice', 'label' => 'create-indice', 'group' => 'indice management'],
            ['name' => 'update-indice', 'label' => 'update-indice', 'group' => 'indice management'],
            ['name' => 'delete-indice', 'label' => 'delete-indice', 'group' => 'indice management'],
        ];

        foreach ($indicePermissions as $permission) {
            Permission::firstOrCreate(
                ['name' => $permission['name'], 'guard_name' => 'api'],
                ['label' => $permission['label'], 'group' => $permission['group']]
            );
        }
    }
}
