<?php

namespace App\Jobs;

use App\Models\Deal;
use App\Models\DealTimeline;
use App\Models\FollowUpSequence;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class ProcessFollowUpJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(private Deal $deal) {}

    public function handle(): void
    {
        if ($this->deal->follow_up_status !== 'active') {
            return;
        }

        // Verifica horário de trabalho (9h-18h, seg-sex)
        $now = now();
        if ($now->isWeekend() || $now->hour < 9 || $now->hour >= 18) {
            // Reagenda para o próximo dia útil às 9h
            $nextBusinessDay = $now->copy()->addDay()->startOfDay()->setHour(9);
            while ($nextBusinessDay->isWeekend()) {
                $nextBusinessDay->addDay();
            }
            $this->deal->update(['next_follow_up_at' => $nextBusinessDay]);
            return;
        }

        $templates = $this->getTemplates();
        $index     = $this->deal->follow_up_count % count($templates);
        $template  = $templates[$index];

        $email = $this->deal->person?->email ?? $this->deal->entity?->email;

        if (!$email) {
            $this->deal->update(['follow_up_status' => 'stopped']);
            return;
        }

        // Substitui placeholders
        $subject = str_replace(
            ['{deal}', '{entity}', '{person}'],
            [$this->deal->title, $this->deal->entity?->name ?? '', $this->deal->person?->name ?? ''],
            $template['subject']
        );

        $body = str_replace(
            ['{deal}', '{entity}', '{person}', '{owner}'],
            [
                $this->deal->title,
                $this->deal->entity?->name ?? '',
                $this->deal->person?->name ?? '',
                $this->deal->owner?->name ?? '',
            ],
            $template['body']
        );

        Mail::send([], [], function ($message) use ($email, $subject, $body) {
            $message->to($email)->subject($subject)->text($body);
        });

        // Regista na sequência
        FollowUpSequence::create([
            'deal_id'              => $this->deal->id,
            'tenant_id'            => $this->deal->tenant_id,
            'sequence_number'      => $this->deal->follow_up_count + 1,
            'email_template_index' => $index,
            'sent_at'              => now(),
            'scheduled_at'         => now(),
            'status'               => 'sent',
        ]);

        // Regista na timeline
        DealTimeline::create([
            'deal_id'     => $this->deal->id,
            'tenant_id'   => $this->deal->tenant_id,
            'type'        => 'email_sent',
            'title'       => "Follow-up #" . ($this->deal->follow_up_count + 1) . " enviado",
            'description' => "Email enviado para {$email}: {$subject}",
            'user_id'     => $this->deal->owner_id,
        ]);

        // Atualiza contagem e próximo envio
        $this->deal->update([
            'follow_up_count'  => $this->deal->follow_up_count + 1,
            'next_follow_up_at' => now()->addDays(2),
        ]);
    }

    private function getTemplates(): array
    {
        return [
            [
                'subject' => 'Alguma novidade sobre {deal}?',
                'body'    => "Olá,\n\nEspero que esteja tudo bem.\nQueria apenas saber se teve oportunidade de analisar a nossa proposta referente a {deal}.\n\nFico ao dispor para qualquer questão.\n\nCumprimentos,\n{owner}",
            ],
            [
                'subject' => 'Posso ajudar com algo em relação a {deal}?',
                'body'    => "Olá,\n\nEm seguimento ao nosso contacto anterior, queria saber se posso esclarecer alguma dúvida sobre {deal}.\n\nEstou disponível para uma chamada rápida se preferir.\n\nCumprimentos,\n{owner}",
            ],
            [
                'subject' => 'Ainda interessado em {deal}?',
                'body'    => "Olá,\n\nNão quero ser intrusivo, mas queria garantir que a nossa proposta para {deal} ainda é relevante para si.\n\nSe as prioridades mudaram, diga-nos e retomamos quando for mais oportuno.\n\nCumprimentos,\n{owner}",
            ],
            [
                'subject' => 'Última tentativa — {deal}',
                'body'    => "Olá,\n\nPrometo que esta é a última mensagem da nossa parte por agora.\n\nSe houver interesse em retomar a conversa sobre {deal}, estarei aqui.\n\nCaso contrário, desejo-lhe o melhor.\n\nCumprimentos,\n{owner}",
            ],
            [
                'subject' => 'Novidades que podem interessar — {entity}',
                'body'    => "Olá,\n\nTemos algumas novidades que podem ser relevantes para {entity}.\n\nGostaria de marcar uma breve conversa para partilhar?\n\nCumprimentos,\n{owner}",
            ],
            [
                'subject' => 'A proposta de {deal} ainda está disponível',
                'body'    => "Olá,\n\nQueria informar que a nossa proposta para {deal} ainda está válida.\n\nSe precisar de algum ajuste ou esclarecimento, estou aqui.\n\nCumprimentos,\n{owner}",
            ],
            [
                'subject' => 'Como posso ajudar, {person}?',
                'body'    => "Olá {person},\n\nTenho pensado na nossa conversa e queria saber como posso ser mais útil neste processo.\n\nQual seria o próximo passo ideal para si?\n\nCumprimentos,\n{owner}",
            ],
            [
                'subject' => 'Verificação rápida — {deal}',
                'body'    => "Olá,\n\nUma verificação rápida para saber se {deal} ainda faz sentido para os vossos objetivos atuais.\n\nResposta de sim ou não é suficiente!\n\nCumprimentos,\n{owner}",
            ],
            [
                'subject' => 'Algo mudou desde a nossa última conversa?',
                'body'    => "Olá,\n\nPassou algum tempo desde o nosso último contacto sobre {deal}.\n\nHouve alguma mudança nas vossas prioridades que deva conhecer?\n\nCumprimentos,\n{owner}",
            ],
            [
                'subject' => 'Ainda aqui para ajudar — {entity}',
                'body'    => "Olá,\n\nSó queria reforçar que continuamos disponíveis para apoiar {entity} no que precisar.\n\nQuando quiser retomar a conversa sobre {deal}, é só contactar.\n\nCumprimentos,\n{owner}",
            ],
        ];
    }
}