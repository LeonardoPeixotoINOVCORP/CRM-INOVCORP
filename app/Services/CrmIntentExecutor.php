<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Deal;
use App\Models\DealStage;
use App\Models\Entity;
use App\Models\Person;

class CrmIntentExecutor
{
    public function execute(array $intent, int $tenantId): string
    {
        return match ($intent['action'] ?? null) {
            'find_person'      => $this->findPerson($intent, $tenantId),
            'find_entity'      => $this->findEntity($intent, $tenantId),
            'find_deal'        => $this->findDeal($intent, $tenantId),
            'aggregate_deals'  => $this->aggregateDeals($intent, $tenantId),
            'list_activities'  => $this->listActivities($intent, $tenantId),
            'pipeline_summary' => $this->pipelineSummary($tenantId),
            'analyze_deal' => $this->analyzeDeal($intent, $tenantId),
            default            => 'Não consegui interpretar o pedido.',
        };
    }

    private function findPerson(array $intent, int $tenantId): string
    {
        $name = $intent['filters']['name'] ?? null;

        if (!$name) {
            return 'Nome não indicado.';
        }

        $people = Person::where('tenant_id', $tenantId)
            ->where('name', 'like', "%{$name}%")
            ->with('entity')
            ->limit(5)
            ->get();

        if ($people->isEmpty()) {
            return "Nenhuma pessoa encontrada com o nome \"{$name}\".";
        }

        $fields  = $intent['fields'] ?? ['name', 'email', 'phone', 'mobile', 'position'];
        $allowed = ['name', 'email', 'phone', 'mobile', 'position'];
        $lines   = [];

        foreach ($people as $person) {
            $info = [];

            foreach ($fields as $field) {
                if (!in_array($field, $allowed)) { continue; }
                if (!empty($person->{$field})) {
                    $info[] = ucfirst($field) . ': ' . $person->{$field};
                }
            }

            if ($person->entity) {
                $info[] = 'Empresa: ' . $person->entity->name;
            }

            $lines[] = implode(' | ', $info) . " [person:{$person->id}]";
        }

        return implode("\n", $lines);
    }

    private function findEntity(array $intent, int $tenantId): string
    {
        $name = $intent['filters']['name'] ?? null;

        if (!$name) {
            return 'Nome não indicado.';
        }

        $entities = Entity::where('tenant_id', $tenantId)
            ->where('name', 'like', "%{$name}%")
            ->limit(5)
            ->get();

        if ($entities->isEmpty()) {
            return "Nenhuma empresa encontrada com o nome \"{$name}\".";
        }

        return $entities->map(fn($e) =>
            "{$e->name} | Email: {$e->email} | Tel: {$e->phone} [entity:{$e->id}]"
        )->join("\n");
    }

    private function findDeal(array $intent, int $tenantId): string
    {
        $query = Deal::where('tenant_id', $tenantId)
            ->with(['stage', 'entity', 'owner']);

        if (!empty($intent['filters']['title'])) {
            $query->where('title', 'like', "%{$intent['filters']['title']}%");
        }

        if (!empty($intent['filters']['entity'])) {
            $query->whereHas('entity', fn($q) =>
                $q->where('name', 'like', "%{$intent['filters']['entity']}%")
            );
        }

        if (!empty($intent['stage_id'])) {
            $query->where('stage_id', $intent['stage_id']);
        }

        $stageId = $intent['stage_id'] ?? $intent['filters']['stage_id'] ?? null;

        if ($stageId) {
            $query->where('stage_id', $stageId);
        }

        $deals = $query->orderByDesc('updated_at')->limit(10)->get();

        if ($deals->isEmpty()) {
            return 'Nenhum negócio encontrado.';
        }

        return $deals->map(fn($d) =>
            "{$d->title} | Fase: {$d->stage->name} | Valor: " .
            number_format($d->value, 2, ',', '.') . "€ | " .
            "Empresa: " . (($d->entity?->name) ?? 'N/A') . " [deal:{$d->id}]"
        )->join("\n");
    }

    private function aggregateDeals(array $intent, int $tenantId): string
    {
        $query = Deal::where('tenant_id', $tenantId);

        if (!empty($intent['stage_id'])) {
            $query->where('stage_id', $intent['stage_id']);
            $stage = DealStage::find($intent['stage_id']);
            $stageName = $stage?->name ?? 'fase selecionada';
        }

        $total = $query->sum('value');
        $count = $query->count();

        $label = isset($stageName) ? "na fase \"{$stageName}\"" : "total";

        return "Existem {$count} negócios {$label} com um valor total de " .
               number_format($total, 2, ',', '.') . "€.";
    }

    private function listActivities(array $intent, int $tenantId): string
    {
        $query = Activity::where('tenant_id', $tenantId)
            ->with(['deal', 'owner'])
            ->orderBy('due_at');

        if (!empty($intent['filters']['status'])) {
            $query->where('status', $intent['filters']['status']);
        } else {
            $query->where('status', 'pending');
        }

        if (!empty($intent['filters']['today'])) {
            $query->whereDate('due_at', today());
        }

        $activities = $query->limit(10)->get();

        if ($activities->isEmpty()) {
            return 'Nenhuma atividade encontrada.';
        }

        return $activities->map(fn($a) =>
            "• {$a->title} | Tipo: {$a->type} | " .
            "Negócio: " . ($a->deal?->title ?? 'N/A') . " | " .
            "Data: " . ($a->due_at?->format('d/m/Y') ?? 'N/A') . " | " .
            "Responsável: " . ($a->owner?->name ?? 'N/A')
        )->join("\n");

    }

    private function pipelineSummary(int $tenantId): string
    {
        $stages = DealStage::where('tenant_id', $tenantId)
            ->where('ativo', true)
            ->orderBy('order')
            ->get();

        $lines = [];

        foreach ($stages as $stage) {
            $count = Deal::where('tenant_id', $tenantId)
                ->where('stage_id', $stage->id)
                ->count();

            $value = Deal::where('tenant_id', $tenantId)
                ->where('stage_id', $stage->id)
                ->sum('value');

            if ($count > 0) {
                $lines[] = "• {$stage->name}: {$count} negócios | " .
                           number_format($value, 2, ',', '.') . "€";
            }
        }

        if (empty($lines)) {
            return 'Sem negócios no pipeline.';
        }

        $totalValue = Deal::where('tenant_id', $tenantId)
            ->whereHas('stage', fn($q) => $q->where('is_won', false)->where('is_lost', false))
            ->sum('value');

        return "**Resumo do Pipeline:**\n" .
               implode("\n", $lines) .
               "\n\nTotal em pipeline: " .
               number_format($totalValue, 2, ',', '.') . "€";
    }

    private function analyzeDeal(array $intent, int $tenantId): string
    {
    
        $title = $intent['filters']['title'] ?? null;

        if (!$title) {
            return 'Negócio não indicado.';
        }

        $deal = Deal::where('tenant_id', $tenantId)
            ->where('title', 'like', "%{$title}%")
            ->with([
                'stage',
                'activities' => fn ($q) =>
                    $q->orderByDesc('completed_at')
                    ->orderByDesc('created_at'),
            ])
            ->first();

        if (!$deal) {
            return 'Negócio não encontrado.';
        }

        $lastCompletedActivity = $deal->activities
            ->where('status', 'completed')
            ->sortByDesc('completed_at')
            ->first();

        $totalActivities = $deal->activities->count();

        $pendingActivities = $deal->activities
            ->where('status', 'pending')
            ->count();

        $lastActivityText = $lastCompletedActivity
            ? "Última atividade concluída: {$lastCompletedActivity->title}"
            : (
                $pendingActivities > 0
                    ? "Existem {$pendingActivities} atividades pendentes sem conclusão"
                    : "Sem atividades registadas"
            );

        $daysWithoutActivity = $lastCompletedActivity
            ? (int) $lastCompletedActivity->completed_at->diffInDays(now())
            : null;

        $daysText = $daysWithoutActivity !== null
            ? $daysWithoutActivity
            : 'Sem histórico';


        $reason = match (true) {

            $totalActivities === 0 =>
                'O negócio não possui qualquer atividade registada.',

            !$lastCompletedActivity && $pendingActivities > 0 =>
                "Existem {$pendingActivities} atividades pendentes por executar e ainda não existe qualquer atividade concluída neste negócio.",

            !$lastCompletedActivity =>
                'Existem atividades registadas mas nenhuma concluída.',

            $daysWithoutActivity >= 30 =>
                "Não existem atividades concluídas há {$daysWithoutActivity} dias.",

            $daysWithoutActivity >= 7 =>
                "O acompanhamento do negócio está atrasado há {$daysWithoutActivity} dias.",

            default =>
                "O negócio possui atividade recente.",
        };

        $nextAction = match (true) {

            $totalActivities === 0 =>
                'Criar uma primeira atividade de contacto com o cliente.',

            !$lastCompletedActivity && $pendingActivities > 0 =>
                'Executar ou concluir a atividade pendente existente.',

            !$lastCompletedActivity =>
                'Concluir uma atividade e registar o resultado do contacto.',

            $daysWithoutActivity >= 30 =>
                'Agendar contacto urgente com o cliente para reativar a oportunidade.',

            $daysWithoutActivity >= 7 =>
                'Realizar follow-up com o cliente nos próximos dias.',

            default =>
                'Manter o acompanhamento atual.',
        };

        return collect([
            "Negócio: {$deal->title}",
            "Fase: {$deal->stage->name}",
            "Motivo provável: {$reason}",
            "Última atualização: {$deal->updated_at->format('d/m/Y')}",
            "Dias sem atividade: {$daysText}",
            $lastActivityText,
            "Próxima ação sugerida: {$nextAction}",
        ])->join("\n");
    }
}