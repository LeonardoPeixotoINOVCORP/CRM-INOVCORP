<?php

namespace App\Console\Commands;

use App\Http\Controllers\AgentController;
use App\Models\Tenant;
use Illuminate\Console\Command;

class ProcessAgentSuggestionsCommand extends Command
{
    protected $signature   = 'agent:process';
    protected $description = 'Gera sugestões do agente AI para todos os tenants';

    public function handle(): void
    {
        $tenants = Tenant::all();

        foreach ($tenants as $tenant) {
            session(['tenant_id' => $tenant->id]);
            $controller = new AgentController();
            $method     = new \ReflectionMethod($controller, 'generateSuggestions');
            $method->setAccessible(true);
            $suggestions = $method->invoke($controller, $tenant->id);

            cache()->put(
                "agent_suggestions_{$tenant->id}",
                $suggestions,
                now()->addHours(4)
            );

            $this->line("✓ {$tenant->nome}: " . count($suggestions) . " sugestões");
        }

        $this->info('Agente processado.');
    }
}