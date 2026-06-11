<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use App\Models\DealStage;


class TenantSetupService
{
    const MENUS = [
        'entities', 'people', 'deals', 'calendar',
        'activities', 'lead-forms', 'automations',
        'utilizadores', 'permissoes', 'configuracoes', 'logs',
    ];

    const ACOES = ['create', 'read', 'update', 'delete'];

    public function setup(Tenant $tenant, User $user): void
    {

        $registrar = app(\Spatie\Permission\PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($tenant->id);

        session(['tenant_id' => $tenant->id]);

        // Criar stages por defeito para o tenant
        $stages = [
            ['name' => 'Lead',       'color' => '#94a3b8', 'order' => 1],
            ['name' => 'Contactado', 'color' => '#3b82f6', 'order' => 2],
            ['name' => 'Proposta',   'color' => '#f59e0b', 'order' => 3],
            ['name' => 'Negociação', 'color' => '#8b5cf6', 'order' => 4],
            ['name' => 'Follow Up',  'color' => '#06b6d4', 'order' => 5],
            ['name' => 'Ganho',      'color' => '#22c55e', 'order' => 6, 'is_won' => true],
            ['name' => 'Perdido',    'color' => '#ef4444', 'order' => 7, 'is_lost' => true],
        ];

        foreach ($stages as $stage) {
            DealStage::create(array_merge($stage, [
                'ativo'   => true,
                'is_won'  => $stage['is_won'] ?? false,
                'is_lost' => $stage['is_lost'] ?? false,
            ]));
        }

        foreach (self::MENUS as $menu) {
            foreach (self::ACOES as $acao) {
                Permission::firstOrCreate([
                    'name' => "{$acao}_{$menu}",
                    'guard_name' => 'web',
                    'team_id' => $tenant->id,
                ]);
            }
        }

        $admin = Role::firstOrCreate([
            'name' => 'Administrador',
            'guard_name' => 'web',
            'team_id' => $tenant->id,
        ]);

        $admin->syncPermissions(Permission::all());

        $comercial = Role::firstOrCreate([
            'name'       => 'Comercial',
            'guard_name' => 'web',
            'team_id'    => $tenant->id,
        ]);

        $comercial->syncPermissions(
            Permission::where('team_id', $tenant->id)
                ->whereIn('name', [
                    'create_entities', 'read_entities', 'update_entities',
                    'create_people', 'read_people', 'update_people',
                    'create_deals', 'read_deals', 'update_deals', 'delete_deals',
                    'create_activities', 'read_activities', 'update_activities', 'delete_activities',
                    'read_calendar', 'create_calendar', 'update_calendar', 'delete_calendar',
                ])->get()
        );

        $user->assignRole('Administrador');

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}