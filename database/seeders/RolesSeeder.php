<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Permissões hierárquicas padrão do uspdev/senhaunica-socialite (guard 'senhaunica')
        foreach (User::$permissoesHierarquia as $permissao) {
            Permission::findOrCreate($permissao, User::$hierarquiaNs);
        }

        // Papéis da aplicação (guard 'web')
        Role::firstOrCreate(['name' => 'equipe-auditorio', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
    }
}
