<?php

namespace App\Console\Commands;

use App\Models\Activity;
use App\Models\AutomationRule;
use App\Models\Deal;
use App\Models\DealTimeline;
use Illuminate\Console\Command;

class ProcessAutomationsCommand extends Command
{
    protected $signature   = 'automations:process';
    protected $description = 'Processa regras de automatização';

    public function handle(): void
    {
        $rules = AutomationRule::where('ativo', true)->get();

        foreach ($rules as $rule) {
            match($rule->trigger) {
                'no_activity'  => $this->processNoActivity($rule),
                'deal_created' => $this->processDealCreated($rule),
                default        => null,
            };
        }

        $this->info('Automatizações processadas.');
    }

    private function processNoActivity(AutomationRule $rule): void
    {
        $days = $rule->trigger_days ?? 7;
        $deals = Deal::whereHas('stage', fn($q) =>
            $q->where('is_won', false)
            ->where('is_lost', false)
        )
        ->where(function ($q) use ($days) {
            $q->whereNull('last_activity_at')
            ->orWhere('last_activity_at', '<=', now()->subDays($days));
        })
        ->get();

        foreach ($deals as $deal) {
            $tenantId = $deal->tenant_id;

            if (is_null($tenantId)) {
                $this->warn("⚠ Deal #{$deal->id} ({$deal->title}) tem tenant_id null — a ignorar.");
                continue; 
            }

            if ($rule->action === 'create_activity') {
                $config = $rule->action_config ?? [];

                Activity::create([
                    'type'              => $config['type'] ?? 'task',
                    'title'             => $config['title'] ?? "Negócio sem atividade há {$days} dias: {$deal->title}",
                    'description'       => "Automatização: {$rule->name}",
                    'deal_id'           => $deal->id,
                    'owner_id'          => $deal->owner_id ?? 1,
                    'due_at'            => now()->addDay(),
                    'status'            => 'pending',
                    'is_auto_generated' => true,
                    'tenant_id'         => $tenantId,
                ]);

                DealTimeline::create([
                    'deal_id'     => $deal->id,
                    'tenant_id'   => $tenantId,
                    'type'        => 'activity',
                    'title'       => 'Atividade criada automaticamente',
                    'description' => "Regra: {$rule->name}",
                ]);

                $this->line("✓ Atividade criada para: {$deal->title}");
            }
        }
    }

    private function processDealCreated(AutomationRule $rule): void
    {
        $deals = Deal::where('created_at', '>=', now()->subDay())
            ->where(function ($q) {
                $q->whereNull('last_activity_at')
                ->orWhere('last_activity_at', '<', now()->subDay());
            })
            ->get();

        foreach ($deals as $deal) {
            $tenantId = $deal->tenant_id;

            if (is_null($tenantId)) {
                $this->warn("⚠ Deal #{$deal->id} ({$deal->title}) tem tenant_id null — a ignorar.");
                continue;
            }

            if ($rule->action === 'create_activity') {
                $config = $rule->action_config ?? [];

                Activity::create([
                    'type'              => $config['type'] ?? 'call',
                    'title'             => $config['title'] ?? "Primeiro contacto: {$deal->title}",
                    'description'       => "Automatização: {$rule->name}",
                    'deal_id'           => $deal->id,
                    'owner_id'          => $deal->owner_id, 
                    'due_at'            => now()->addHours(2),
                    'status'            => 'pending',
                    'is_auto_generated' => true,
                    'tenant_id'         => $tenantId,
                ]);

                $deal->update(['last_activity_at' => now()]);

                $this->line("✓ Atividade de boas-vindas criada para: {$deal->title}");
            }
        }
    }
}