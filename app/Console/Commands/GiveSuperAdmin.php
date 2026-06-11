<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class GiveSuperAdmin extends Command
{
    protected $signature = 'admin:super {email} {tenant_id}';
    protected $description = 'Dá todas as permissões a um utilizador num tenant';

    public function handle(): void
    {
        $user     = User::where('email', $this->argument('email'))->firstOrFail();
        $tenantId = (int) $this->argument('tenant_id');

        app(PermissionRegistrar::class)->setPermissionsTeamId($tenantId);

        $role = Role::firstOrCreate([
            'name'       => 'Super Admin',
            'guard_name' => 'web',
            'team_id'    => $tenantId,
        ]);

        $role->syncPermissions(Permission::all());
        $user->assignRole($role);

        $this->info("✓ {$user->email} tem agora todas as permissões no tenant {$tenantId}.");
    }
}