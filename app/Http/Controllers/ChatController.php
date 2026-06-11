<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Deal;
use App\Models\Entity;
use App\Models\Person;
use Illuminate\Http\Request;
use Inertia\Inertia;
// use OpenAI\Laravel\Facades\OpenAI;
use Illuminate\Support\Facades\Http;

class ChatController extends Controller
{
    public function index()
    {
        return Inertia::render('chat/Index');
    }
    public function message(Request $request)
    {
        $request->validate([
            'message' => 'required|string|max:1000',
            'history' => 'array',
        ]);

        $tenantId = (int) session('tenant_id');

        if (!$tenantId) {
            return response()->json([
                'error' => 'Tenant não encontrado.'
            ], 400);
        }

        $stages = \App\Models\DealStage::query()
            ->where('tenant_id', $tenantId)
            ->get(['id', 'name'])
            ->toJson();

        $systemPrompt = <<<PROMPT
        És um interpretador de intenções para um CRM.

        Responde APENAS com JSON válido.

        Ações permitidas:
        - find_person
        - find_entity
        - find_deal
        - aggregate_deals
        - list_activities
        - pipeline_summary
        - analyze_deal

        Stages disponíveis:
        {$stages}

        REGRAS:
        - Quando o utilizador mencionar uma etapa, usa SEMPRE o id correspondente
        - Responde APENAS com JSON válido
        - Não uses markdown nem ```json
        - Não escrevas texto antes nem depois do JSON

        EXEMPLOS:

        Pergunta: Qual o telefone do António?
        {"action":"find_person","filters":{"name":"António"},"fields":["phone","mobile"]}

        Pergunta: Qual o volume de negócios em negociação?
        {"action":"aggregate_deals","stage_id":18}

        Pergunta: Mostra as atividades de hoje
        {"action":"list_activities","filters":{"today":true}}

        Pergunta: Resumo do pipeline
        {"action":"pipeline_summary"}

        Pergunta: Encontra o negócio da empresa XYZ
        {"action":"find_deal","filters":{"entity":"XYZ"}}

        Pergunta: Qual o email da empresa Acme?
        {"action":"find_entity","filters":{"name":"Acme"}}

        Quando o utilizador pedir para analisar um negócio, explicar inatividade, verificar falta de atividade, último contacto ou estado de um negócio, usa a ação "analyze_deal" e inclui o título do negócio nos filtros. Por exemplo:
        Pergunta: Qual o motivo da inatividade do Projeto Inativo?
        {"action":"analyze_deal","filters":{"title":"Projeto Inativo"}}

        Pergunta: Mostra os negócios em estado de proposta
        {"action":"find_deal","filters":{"stage_id": ID_DA_FASE_PROPOSTA}}
        PROMPT;
        
        $messages = [];

        foreach ($request->history ?? [] as $msg) {
            $messages[] = [
                'role' => $msg['role'],
                'content' => $msg['content'],
            ];
        }

        $messages[] = [
            'role' => 'user',
            'content' => $request->message,
        ];

        try {

            $response = Http::withToken(env('GROQ_API_KEY'))
                ->timeout(60)
                ->post('https://api.groq.com/openai/v1/chat/completions', [
                    'model' => env('GROQ_MODEL', 'llama-3.3-70b-versatile'),
                    'messages' => array_merge(
                        [['role' => 'system', 'content' => $systemPrompt]],
                        $messages
                    ),
                    'temperature' => 0.7,
                    'max_tokens' => 1000,
                ]);

            if (!$response->successful()) {

                \Log::error('Groq Error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return response()->json([
                    'error' => 'Erro ao contactar o Groq',
                ], 500);
            }

            \Log::info('Groq response', [
                'response' => $response->json(),
            ]);

            $content = $response->json('choices.0.message.content');

            $clean = preg_replace('/```json|```/', '', $content);

            $intent = json_decode(trim($clean), true);

            if (
                json_last_error() === JSON_ERROR_NONE &&
                isset($intent['action'])
            ) {

                $result = app(
                    \App\Services\CrmIntentExecutor::class
                )->execute(
                    $intent,
                    $tenantId
                );

                return response()->json([
                    'message' => $result,
                ]);
            }

            return response()->json([
                'message' => 'Não consegui interpretar o pedido.',
            ]);

        } catch (\Throwable $e) {

            \Log::error($e);

            return response()->json([
                'error' => $e->getMessage(),
            ], 500);
        }
        
    }

    public function suggestions(Request $request)
    {
        $tenantId = (int) session('tenant_id');

        if (!$tenantId) {
            return response()->json([
                'suggestions' => [
                    'Quais os negócios em aberto?',
                    'Quais as atividades para hoje?',
                    'Qual o valor total do pipeline?',
                    'Quais os negócios sem atividade recente?',
                ],
            ]);
        }

        $context = $this->buildContext($tenantId);

        $response = Http::withToken(env('GROQ_API_KEY'))
            ->post('https://api.groq.com/openai/v1/chat/completions', [
                'model' => env('GROQ_MODEL', 'llama-3.3-70b-versatile'),
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => <<<PROMPT
                        Responde APENAS com JSON válido.

                        Formato obrigatório:

                        {
                        "suggestions": [
                            "Pergunta 1",
                            "Pergunta 2",
                            "Pergunta 3",
                            "Pergunta 4"
                        ]
                        }

                        Não escrevas texto antes nem depois do JSON.
                        PROMPT
                    ],
                    [
                        'role' => 'user',
                        'content' => "Dados do CRM:\n{$context}\n\nSugere 4 perguntas úteis."
                    ]
                ],
                'temperature' => 0.8,
                'max_tokens' => 200,
        ]);

        if (!$response->successful()) {
            \Log::error('Groq Suggestions Error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return response()->json([
                'suggestions' => [
                    'Quais os negócios em aberto?',
                    'Quais as atividades para hoje?',
                    'Qual o valor total do pipeline?',
                    'Quais os negócios sem atividade recente?',
                ],
            ]);
        }

        $text = $response->json('choices.0.message.content');

        try {
            $clean = preg_replace('/```json|```/', '', $text);
            
            $data  = json_decode(trim($clean), true);

            if (
                json_last_error() !== JSON_ERROR_NONE ||
                !isset($data['suggestions'])
            ) {
                throw new \Exception('JSON inválido');
            }

            return response()->json($data);

        } catch (\Exception $e) {
            return response()->json([
                'suggestions' => [
                    'Quais os negócios em aberto?',
                    'Quais as atividades para hoje?',
                    'Qual o valor total do pipeline?',
                    'Quais os negócios sem atividade recente?',
                ],
            ]);
        }
    }

    private function buildContext(int $tenantId): string
    {
        // Negócios
        $deals = Deal::where('tenant_id', $tenantId)
            ->with(['stage', 'entity', 'person', 'owner'])
            ->whereHas('stage', fn($q) => $q->where('is_won', false)->where('is_lost', false))
            ->orderByDesc('updated_at')
            ->limit(20)
            ->get();

        $dealsText = $deals->map(function ($d) {
            $entity = $d->entity?->name ?? 'N/A';
            $person = $d->person?->name ?? 'N/A';
            $owner  = $d->owner?->name ?? 'N/A';
            return "- [{$d->id}] {$d->title} | Valor: {$d->value}€ | Etapa: {$d->stage->name} | Entidade: {$entity} | Pessoa: {$person} | Responsável: {$owner}";
        })->join("\n");

        // Atividades pendentes
        $activities = Activity::where('tenant_id', $tenantId)
            ->where('status', 'pending') 
            ->with(['deal', 'owner'])
            ->orderBy('due_at')
            ->limit(10)
            ->get();

        $activitiesText = $activities->map(function ($a) {
            $deal  = $a->deal?->title ?? 'N/A';
            $date  = $a->due_at?->format('d/m/Y') ?? 'N/A';
            $owner = $a->owner?->name ?? 'N/A';
            return "- [{$a->id}] {$a->title} | Tipo: {$a->type} | Negócio: {$deal} | Data: {$date} | Responsável: {$owner}";
        })->join("\n");

        // Stats
        $totalPipeline = Deal::where('tenant_id', $tenantId)
            ->whereHas('stage', fn($q) => $q->where('is_won', false)->where('is_lost', false))
            ->sum('value');

        $ganhos = Deal::where('tenant_id', $tenantId)
            ->whereHas('stage', fn($q) => $q->where('is_won', true))
            ->count();

        $entidades = Entity::where('tenant_id', $tenantId)->count();
        $pessoas   = Person::where('tenant_id', $tenantId)->count();

        return <<<CONTEXT
    ESTATÍSTICAS GERAIS:
    - Total pipeline: {$totalPipeline}€
    - Negócios ganhos: {$ganhos}
    - Entidades: {$entidades}
    - Pessoas: {$pessoas}

    NEGÓCIOS EM ABERTO (últimos 20):
    {$dealsText}

    ATIVIDADES PENDENTES (próximas 10):
    {$activitiesText}
    CONTEXT;
    }

    public function stream(Request $request)
    {
        $request->validate([
            'message' => 'required|string|max:1000',
            'data'    => 'required|string', // resultado da intent
        ]);

        $tenantId = (int) session('tenant_id');
        $message  = $request->message;
        $data     = $request->data;

        $systemPrompt = <<<PROMPT
        És um assistente comercial de um CRM. Responde em português de Portugal de forma clara e natural.
        Tens acesso aos dados reais do CRM abaixo. Usa-os para responder à pergunta do utilizador.
        Não inventes dados. Se não souberes, diz que não encontraste informação.
        PROMPT;

        $userContent = "Pergunta: {$message}\n\nDados do CRM:\n{$data}";

        return response()->stream(function () use ($systemPrompt, $userContent) {

            $response = Http::withToken(env('GROQ_API_KEY'))
                ->timeout(60)
                ->withOptions(['stream' => true])
                ->post('https://api.groq.com/openai/v1/chat/completions', [
                    'model'       => env('GROQ_MODEL', 'llama-3.3-70b-versatile'),
                    'messages'    => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user',   'content' => $userContent],
                    ],
                    'temperature' => 0.5,
                    'max_tokens'  => 1000,
                    'stream'      => true,
                ]);

            foreach (explode("\n", $response->body()) as $line) {
                $line = trim($line);
                if (!str_starts_with($line, 'data: ')) continue;
                $json = substr($line, 6);
                if ($json === '[DONE]') break;

                $chunk = json_decode($json, true);
                $token = $chunk['choices'][0]['delta']['content'] ?? '';

                if ($token) {
                    echo "data: " . json_encode(['token' => $token]) . "\n\n";
                    ob_flush();
                    flush();
                }
            }

        }, 200, [
            'Content-Type'      => 'text/event-stream',
            'Cache-Control'     => 'no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}