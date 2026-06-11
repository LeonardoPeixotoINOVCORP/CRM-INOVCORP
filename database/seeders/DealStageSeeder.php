<?php

namespace Database\Seeders;

use App\Models\DealStage;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

class DealStageSeeder extends Seeder
{
    public function run(): void
    {

        $tenants = Tenant::all();

        $stages = [
            ['name' => 'Lead',         'color' => '#94a3b8', 'order' => 1],
            ['name' => 'Contactado',   'color' => '#3b82f6', 'order' => 2],
            ['name' => 'Proposta',     'color' => '#f59e0b', 'order' => 3],
            ['name' => 'Negociação',   'color' => '#8b5cf6', 'order' => 4],
            ['name' => 'Follow Up',    'color' => '#06b6d4', 'order' => 5],
            ['name' => 'Ganho',        'color' => '#22c55e', 'order' => 6, 'is_won' => true],
            ['name' => 'Perdido',      'color' => '#ef4444', 'order' => 7, 'is_lost' => true],
        ];

        foreach ($tenants as $tenant) {
            session(['tenant_id' => $tenant->id]);

            foreach ($stages as $stage) {
                DealStage::create(array_merge($stage, [
                    'ativo'   => true,
                    'is_won'  => $stage['is_won'] ?? false,
                    'is_lost' => $stage['is_lost'] ?? false,
                ]));
            }
        }

        session()->forget('tenant_id');
    }
}