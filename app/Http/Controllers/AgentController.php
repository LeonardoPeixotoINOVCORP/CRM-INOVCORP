<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Deal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Inertia;

class AgentController extends Controller
{
    public function index()
    {
        $tenantId    = session('tenant_id');
        $suggestions = cache()->get("agent_suggestions_{$tenantId}", []);

        return Inertia::render('agent/Index', [
            'suggestions' => $suggestions,
        ]);
    }

    public function refresh(Request $request)
    {
        $tenantId = session('tenant_id');
        $suggestions = $this->generateSuggestions($tenantId);

        cache()->put("agent_suggestions_{$tenantId}", $suggestions, now()->addHours(4));

        return redirect()->route('agent.index')->with('sucesso', 'Sugestões atualizadas.');
    }

    public function accept(Request $request)
    {
        $request->validate([
            'deal_id'     => 'required|exists:deals,id',
            'type'        => 'required|string',
            'title'       => 'required|string',
            'description' => 'nullable|string',
        ]);

        Activity::create([
            'type'              => $request->type,
            'title'             => $request->title,
            'description'       => $request->description,
            'deal_id'           => $request->deal_id,
            'owner_id'          => auth()->id(),
            'due_at'            => now()->addDay(),
            'status'            => 'pending',
            'is_auto_generated' => true,
            'tenant_id'         => session('tenant_id'),
        ]);

        // Remove a sugestão aceite do cache (igual ao dismiss)
        $tenantId    = session('tenant_id');
        $suggestions = cache()->get("agent_suggestions_{$tenantId}", []);

        $suggestions = array_filter(
            $suggestions,
            fn($s) => $s['deal_id'] !== $request->deal_id
        );

        cache()->put("agent_suggestions_{$tenantId}", array_values($suggestions), now()->addHours(4));

        return back()->with('sucesso', 'Atividade criada com sucesso.');
    }

    public function dismiss(Request $request)
    {
        $tenantId   = session('tenant_id');
        $suggestions = cache()->get("agent_suggestions_{$tenantId}", []);

        $suggestions = array_filter(
            $suggestions,
            fn($s) => $s['id'] !== $request->input('id')
        );

        cache()->put("agent_suggestions_{$tenantId}", array_values($suggestions), now()->addHours(4));

        return back()->with('sucesso', 'Sugestão arquivada.');
    }

    private function generateSuggestions(int $tenantId): array
    {
        $dealsParados = Deal::where('tenant_id', $tenantId)
            ->whereHas('stage', fn($q) => $q->where('is_won', false)->where('is_lost', false))
            ->where(function($q) {
                $q->whereNull('last_activity_at')
                ->orWhere('last_activity_at', '<=', now()->subDays(5));
            })
            ->with(['stage', 'entity', 'owner'])
            ->limit(10)
            ->get();

        $dealsSemAtividade = Deal::where('tenant_id', $tenantId)
            ->whereHas('stage', fn($q) => $q->where('is_won', false)->where('is_lost', false))
            ->whereNull('last_activity_at')
            ->with(['stage', 'entity'])
            ->limit(5)
            ->get();

        if ($dealsParados->isEmpty() && $dealsSemAtividade->isEmpty()) {
            return [];
        }

        $contexto = "NEGÓCIOS PARADOS (sem atividade há mais de 5 dias):\n";
        foreach ($dealsParados as $deal) {
            $entityName      = $deal->entity?->name ?? 'N/A';
            $ultimaAtividade = $deal->last_activity_at?->diffForHumans() ?? 'nunca';
            $contexto .= "- ID:{$deal->id} | {$deal->title} | Fase: {$deal->stage->name} | Valor: {$deal->value}€ | Empresa: {$entityName} | Última atividade: {$ultimaAtividade}\n";
        }

        $contexto .= "\nNEGÓCIOS SEM NENHUMA ATIVIDADE:\n";
        foreach ($dealsSemAtividade as $deal) {
            $contexto .= "- ID:{$deal->id} | {$deal->title} | Fase: {$deal->stage->name} | Criado: {$deal->created_at->diffForHumans()}\n";
        }

        try {
            $response = Http::withToken(env('GROQ_API_KEY'))
                ->timeout(30)
                ->post('https://api.groq.com/openai/v1/chat/completions', [
                    'model'       => env('GROQ_MODEL', 'llama-3.3-70b-versatile'),
                    'temperature' => 0.7,
                    'max_tokens'  => 1000,
                    'messages'    => [
                        [
                            'role'    => 'system',
                            'content' => <<<PROMPT
                            És um agente comercial AI. Analisa os negócios e gera sugestões de ação.

                            Responde APENAS com JSON válido no formato:
                            {
                            "suggestions": [
                                {
                                "id": "uuid_unico",
                                "deal_id": 123,
                                "deal_title": "Título do negócio",
                                "priority": "high|medium|low",
                                "action_type": "call|email|meeting|task",
                                "title": "Título da atividade sugerida",
                                "reason": "Explicação curta do porquê (max 100 chars)",
                                "description": "Descrição detalhada da ação sugerida"
                                }
                            ]
                            }

                            Regras:
                            - Máximo 6 sugestões
                            - Prioriza negócios de maior valor
                            - Sê específico e prático
                            - Responde em português de Portugal
                            - Não uses markdown
                            PROMPT
                        ],
                        [
                            'role'    => 'user',
                            'content' => $contexto,
                        ],
                    ],
                ]);

            if (!$response->successful()) {
                return [];
            }

            $content = $response->json('choices.0.message.content');
            $clean   = preg_replace('/```json|```/', '', $content);
            $data    = json_decode(trim($clean), true);

            return $data['suggestions'] ?? [];

        } catch (\Throwable $e) {
            \Log::error('Agent error: ' . $e->getMessage());
            return [];
        }
    }
}