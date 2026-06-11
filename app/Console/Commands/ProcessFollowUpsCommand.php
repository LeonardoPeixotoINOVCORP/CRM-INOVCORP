<?php

namespace App\Console\Commands;

use App\Jobs\ProcessFollowUpJob;
use App\Models\Deal;
use Illuminate\Console\Command;

class ProcessFollowUpsCommand extends Command
{
    protected $signature   = 'followups:process';
    protected $description = 'Processa follow-ups automáticos agendados';

    public function handle(): void
    {
        $deals = Deal::where('follow_up_status', 'active')
            ->where('next_follow_up_at', '<=', now())
            ->with(['entity', 'person', 'owner'])
            ->get();

        $this->info("A processar {$deals->count()} follow-ups...");

        foreach ($deals as $deal) {
            // Define o tenant_id na sessão para o BelongsToTenant funcionar
            session(['tenant_id' => $deal->tenant_id]);
            ProcessFollowUpJob::dispatch($deal);
            $this->line("✓ Follow-up agendado para: {$deal->title}");
        }

        $this->info('Concluído.');
    }
}