<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantSetupService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TenantSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::create([
            'name'     => 'Administrador',
            'email'    => 'admin@crm.test',
            'password' => Hash::make('password'),
        ]);

        $tenant = Tenant::create([
            'nome'                => 'Demo CRM',
            'slug'                => 'demo-crm',
            'owner_id'            => $owner->id,
        ]);

        $tenant->users()->attach($owner->id, [
            'role'  => 'owner',
            'ativo' => true,
        ]);

        (new TenantSetupService())->setup($tenant, $owner);

        session(['tenant_id' => $tenant->id]);
    }
}