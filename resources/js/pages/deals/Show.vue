<script setup lang="ts">
import { useForm, Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useRoute } from '@/composables/useRoute';
import AppLayout from '@/layouts/AppLayout.vue';

const route = useRoute();

const props = defineProps<{
    deal: {
        id: number; title: string; value: number;
        probability: number; expected_close_date: string | null;
        notes: string | null; proposal_file: string | null;
        proposal_sent_at: string | null;
        follow_up_status: string; next_follow_up_at: string | null;
        follow_up_count: number;
        entity: { id: number; name: string } | null;
        person: { id: number; name: string; email: string | null } | null;
        stage: { id: number; name: string; color: string };
        owner: { id: number; name: string } | null;
        products: Array<{ id: number; name: string; quantity: number; unit_price: number; total: number }>;
        files: Array<{ id: number; name: string; path: string; is_proposal: boolean; uploader: { name: string } | null; created_at: string }>;
        activities: Array<{ id: number; type: string; title: string; status: string; due_at: string | null; owner: { name: string } | null }>;
        timeline: Array<{ id: number; type: string; title: string; description: string | null; created_at: string; user: { name: string } | null }>;
    };
    stages: Array<{ id: number; name: string; color: string }>;
    users: Array<{ id: number; name: string }>;
    entities: Array<{ id: number; name: string }>;
    people: Array<{ id: number; name: string }>;
}>()

const mostrarProposal  = ref(false);
const mostrarAtividade = ref(false);

// Form proposta
const proposalForm = useForm({
    to:      props.deal.entity ? '' : (props.deal.person?.email ?? ''),
    subject: `Proposta — ${props.deal.title}`,
    body:    `Exmo(a) Sr(a),\n\nEm anexo enviamos a nossa proposta referente a ${props.deal.title}.\n\nFicamos ao dispor para qualquer esclarecimento.\n\nCom os melhores cumprimentos`,
    file:    null as File | null,
});

// Form atividade rápida
const activityForm = useForm({
    type:        'call',
    title:       '',
    description: '',
    deal_id:     props.deal.id,
    owner_id:    props.deal.owner?.id?.toString() ?? '',
    due_at:      '',
    status:      'pending',
});

function sendProposal() {
    proposalForm.post(route('deals.proposal', props.deal.id), {
        forceFormData: true,
        onSuccess: () => { 
            mostrarProposal.value = false;
         },
    });
}

function createActivity() {
    activityForm.post(route('activities.store'), {
        preserveScroll: true,
        onSuccess: () => {
            activityForm.reset('title', 'description', 'due_at');
            mostrarAtividade.value = false;
        },
    });
}

function moveStage(stageId: string) {
    router.patch(route('deals.stage', props.deal.id), { stage_id: stageId }, {
        preserveScroll: true,
    });
}

function formatDate(date: string | null): string {
    if (!date) { 
        return '—';
    }

    return new Date(date).toLocaleDateString('pt-PT');
}

function formatDateTime(date: string | null): string {
    if (!date) {
        return '—';
        }

    return new Date(date).toLocaleString('pt-PT');
}

function formatCurrency(value: number): string {
    return new Intl.NumberFormat('pt-PT', { style: 'currency', currency: 'EUR' }).format(value);
}

const timelineIcons: Record<string, string> = {
    stage_change:   '⇄',
    activity:       '📋',
    note:           '📝',
    proposal_sent:  '📧',
    file_uploaded:  '📎',
    email_sent:     '✉️',
};
</script>

<template>
    <AppLayout>
        <Head :title="deal.title" />
        <div class="p-6 space-y-6 max-w-6xl mx-auto">

            <!-- Header -->
            <div class="flex items-start justify-between">
                <div>
                    <h1 class="text-2xl font-semibold">{{ deal.title }}</h1>
                    <div class="flex items-center gap-3 mt-1">
                        <span class="text-sm px-2 py-0.5 rounded-full text-white font-medium"
                            :style="{ backgroundColor: deal.stage.color }">
                            {{ deal.stage.name }}
                        </span>
                        <span class="text-sm font-mono font-bold">{{ formatCurrency(deal.value) }}</span>
                        <span class="text-sm text-muted-foreground">{{ deal.probability }}% prob.</span>
                    </div>
                </div>
                <div class="flex gap-2">
                    <Link :href="route('deals.edit', deal.id)">
                        <Button variant="outline" size="sm" class="cursor-pointer">Editar</Button>
                    </Link>
                    <Link :href="route('deals.index')">
                        <Button variant="ghost" size="sm" class="cursor-pointer">← Kanban</Button>
                    </Link>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- Coluna esquerda -->
                <div class="space-y-4">

                    <!-- Info -->
                    <div class="rounded-lg border p-4 space-y-3">
                        <h2 class="font-medium text-sm">Detalhes</h2>
                        <div class="space-y-2 text-sm">
                            <div v-if="deal.entity">
                                <span class="text-muted-foreground">Empresa:</span>
                                <Link :href="route('entities.show', deal.entity.id)" class="ml-1 hover:underline">
                                    {{ deal.entity.name }}
                                </Link>
                            </div>
                            <div v-if="deal.person">
                                <span class="text-muted-foreground">Pessoa:</span>
                                <Link :href="route('people.show', deal.person.id)" class="ml-1 hover:underline">
                                    {{ deal.person.name }}
                                </Link>
                            </div>
                            <div v-if="deal.owner">
                                <span class="text-muted-foreground">Responsável:</span>
                                <span class="ml-1">{{ deal.owner.name }}</span>
                            </div>
                            <div v-if="deal.expected_close_date">
                                <span class="text-muted-foreground">Fecho previsto:</span>
                                <span class="ml-1">{{ formatDate(deal.expected_close_date) }}</span>
                            </div>
                        </div>

                        <!-- Mover fase -->
                        <div class="pt-2 border-t space-y-1">
                            <Label class="text-xs">Mover para fase</Label>
                            <select
                                class="w-full rounded-md border border-input bg-background px-3 py-1.5 text-sm"
                                :value="deal.stage.id.toString()"
                                @change="moveStage(($event.target as HTMLSelectElement).value)"
                            >
                                <option v-for="s in stages" :key="s.id" :value="s.id.toString()">
                                    {{ s.name }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <!-- Follow-up status -->
                    <div v-if="deal.follow_up_status !== 'none'" class="rounded-lg border p-4 space-y-2">
                        <h2 class="font-medium text-sm">Follow-up Automático</h2>
                        <Badge :variant="deal.follow_up_status === 'active' ? 'default' : 'secondary'">
                            {{ 
                                deal.follow_up_status === 'active' ? 'Ativo' :
                                deal.follow_up_status === 'paused' ? 'Pausado' :
                                deal.follow_up_status === 'stopped' ? 'Parado' :
                                deal.follow_up_status
                            }}
                        </Badge>
                        <div class="text-xs text-muted-foreground space-y-1">
                            <div>Emails enviados: {{ deal.follow_up_count }}</div>
                            <div v-if="deal.next_follow_up_at">
                                Próximo envio: {{ formatDateTime(deal.next_follow_up_at) }}
                            </div>
                        </div>
                        <!-- Follow-up status -->
                        <div v-if="deal.follow_up_status !== 'none'" class="rounded-lg border p-4 space-y-2">
                            <h2 class="font-medium text-sm">Follow-up Automático</h2>
                            <Badge :variant="deal.follow_up_status === 'active' ? 'default' : 'secondary'">
                                {{ 
                                    deal.follow_up_status === 'active' ? 'Ativo' :
                                    deal.follow_up_status === 'paused' ? 'Pausado' :
                                    deal.follow_up_status === 'stopped' ? 'Parado' :
                                    deal.follow_up_status
                                }}
                            </Badge>
                            <div class="text-xs text-muted-foreground space-y-1">
                                <div>Emails enviados: {{ deal.follow_up_count }}</div>
                                <div v-if="deal.next_follow_up_at">
                                    Próximo envio: {{ formatDateTime(deal.next_follow_up_at) }}
                                </div>
                            </div>
                            <div class="flex gap-2 pt-2">
                                <Button
                                    v-if="deal.follow_up_status === 'active'"
                                    size="sm" variant="outline" class="cursor-pointer"
                                    @click="router.patch(route('deals.followup', deal.id), { action: 'pause' }, { preserveScroll: true })"
                                >
                                    ⏸ Pausar
                                </Button>
                                <Button
                                    v-if="deal.follow_up_status === 'paused'"
                                    size="sm" variant="outline" class="cursor-pointer"
                                    @click="router.patch(route('deals.followup', deal.id), { action: 'resume' }, { preserveScroll: true })"
                                >
                                    ▶ Retomar
                                </Button>
                                <Button
                                    v-if="deal.follow_up_status !== 'stopped'"
                                    size="sm" variant="destructive" class="cursor-pointer"
                                    @click="router.patch(route('deals.followup', deal.id), { action: 'stop' }, { preserveScroll: true })"
                                >
                                    ✕ Parar
                                </Button>
                            </div>
                        </div>
                    </div>

                    <!-- Proposta -->
                    <div class="rounded-lg border p-4 space-y-3">
                        <div class="flex items-center justify-between">
                            <h2 class="font-medium text-sm">Proposta</h2>
                            <Button size="sm" variant="outline" class="cursor-pointer"
                                @click="mostrarProposal = true">
                                {{ deal.proposal_sent_at ? 'Reenviar' : 'Enviar Proposta' }}
                            </Button>
                        </div>
                        <div v-if="deal.proposal_sent_at" class="text-xs text-muted-foreground">
                            ✓ Enviada em {{ formatDateTime(deal.proposal_sent_at) }}
                        </div>
                        <div v-else class="text-xs text-muted-foreground">
                            Nenhuma proposta enviada ainda.
                        </div>
                    </div>

                    <!-- Produtos -->
                    <div v-if="deal.products.length > 0" class="rounded-lg border p-4 space-y-3">
                        <h2 class="font-medium text-sm">Produtos</h2>
                        <div v-for="p in deal.products" :key="p.id"
                            class="flex justify-between text-sm">
                            <span>{{ p.name }} × {{ p.quantity }}</span>
                            <span class="font-mono">{{ formatCurrency(p.total) }}</span>
                        </div>
                    </div>
                </div>

                <!-- Coluna direita — Timeline + Atividades -->
                <div class="lg:col-span-2 space-y-4">

                    <!-- Criar atividade rápida -->
                    <div class="rounded-lg border p-4 space-y-3">
                        <div class="flex items-center justify-between">
                            <h2 class="font-medium text-sm">Atividades</h2>
                            <Button size="sm" variant="outline" class="cursor-pointer"
                                @click="mostrarAtividade = !mostrarAtividade">
                                + 
                            </Button>
                        </div>

                        <form v-if="mostrarAtividade" @submit.prevent="createActivity" class="space-y-3 pt-2 border-t">
                            <div class="grid grid-cols-2 gap-3">
                                <div class="space-y-1">
                                    <Label class="text-xs">Tipo</Label>
                                    <select v-model="activityForm.type"
                                        class="w-full rounded-md border border-input bg-background px-3 py-1.5 text-sm">
                                        <option value="call">Chamada</option>
                                        <option value="email">Email</option>
                                        <option value="meeting">Reunião</option>
                                        <option value="task">Tarefa</option>
                                        <option value="note">Nota</option>
                                    </select>
                                </div>
                                <div class="space-y-1">
                                    <Label class="text-xs">Data</Label>
                                    <Input v-model="activityForm.due_at" type="datetime-local" class="text-sm h-9" />
                                </div>
                            </div>
                            <div class="space-y-1">
                                <Label class="text-xs">Título *</Label>
                                <Input v-model="activityForm.title" placeholder="Descreve a atividade..." class="text-sm" />
                            </div>
                            <div class="space-y-1">
                                <Label class="text-xs">Responsável</Label>
                                <select v-model="activityForm.owner_id"
                                    class="w-full rounded-md border border-input bg-background px-3 py-1.5 text-sm">
                                    <option v-for="u in users" :key="u.id" :value="u.id.toString()">
                                        {{ u.name }}
                                    </option>
                                </select>
                            </div>
                            <div class="flex gap-2">
                                <Button type="submit" size="sm" class="cursor-pointer" :disabled="activityForm.processing">
                                    Guardar
                                </Button>
                                <Button type="button" size="sm" variant="ghost" class="cursor-pointer"
                                    @click="mostrarAtividade = false">
                                    Cancelar
                                </Button>
                            </div>
                        </form>

                        <div class="space-y-2">
                            <div v-for="activity in deal.activities" :key="activity.id"
                                class="flex items-center justify-between text-sm p-2 rounded-md hover:bg-muted/50">
                                <div>
                                    <p class="font-medium">{{ activity.title }}</p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ activity.type }} · {{ activity.owner?.name }}
                                    </p>
                                </div>
                                <div class="text-right">
                                    <p class="text-xs text-muted-foreground">{{ formatDate(activity.due_at) }}</p>
                                    <Badge :variant="activity.status === 'completed' ? 'default' : 'secondary'" class="text-xs">
                                        {{ 
                                            activity.status === 'completed' ? 'Concluída' : 
                                            activity.status === 'pending' ? 'Pendente' :
                                            activity.status === 'cancelled' ? 'Cancelada' :
                                            activity.status
                                        }}
                                    </Badge>
                                </div>
                            </div>
                            <div v-if="deal.activities.length === 0" class="text-sm text-muted-foreground text-center py-2 ">
                                Sem atividades.
                            </div>
                        </div>
                    </div>

                    <!-- Timeline -->
                    <div class="rounded-lg border p-4 space-y-3">
                        <h2 class="font-medium text-sm">Cronologia</h2>
                        <div class="space-y-3">
                            <div v-for="item in deal.timeline" :key="item.id"
                                class="flex gap-3 text-sm">
                                <div class="w-8 h-8 rounded-full bg-muted flex items-center justify-center shrink-0 text-base">
                                    {{ timelineIcons[item.type] ?? '📌' }}
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="font-medium">{{ item.title }}</p>
                                    <p v-if="item.description" class="text-xs text-muted-foreground mt-0.5">
                                        {{ item.description }}
                                    </p>
                                    <p class="text-xs text-muted-foreground mt-1">
                                        {{ item.user?.name ?? 'Sistema' }} · {{ formatDateTime(item.created_at) }}
                                    </p>
                                </div>
                            </div>
                            <div v-if="deal.timeline.length === 0" class="text-sm text-muted-foreground text-center py-2">
                                Sem registos na cronologia.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Proposta -->
        <div v-if="mostrarProposal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
            <div class="bg-background rounded-lg p-6 w-full max-w-lg space-y-4 shadow-xl max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold">Enviar Proposta</h2>
                    <button @click="mostrarProposal = false" class="text-muted-foreground hover:text-foreground">✕</button>
                </div>

                <form @submit.prevent="sendProposal" class="space-y-4">
                    <div class="space-y-1">
                        <Label>Para *</Label>
                        <Input v-model="proposalForm.to" type="email" />
                        <p v-if="proposalForm.errors.to" class="text-sm text-destructive">{{ proposalForm.errors.to }}</p>
                    </div>
                    <div class="space-y-1">
                        <Label>Assunto *</Label>
                        <Input v-model="proposalForm.subject" />
                    </div>
                    <div class="space-y-1">
                        <Label>Mensagem *</Label>
                        <Textarea v-model="proposalForm.body" rows="6" />
                    </div>
                    <div class="space-y-1">
                        <Label>Ficheiro de Proposta</Label>
                        <Input type="file"
                            @change="(e: Event) => proposalForm.file = (e.target as HTMLInputElement).files?.[0] ?? null" />
                    </div>
                    <div class="flex gap-2 justify-end">
                        <Button type="button" variant="outline" class="cursor-pointer" @click="mostrarProposal = false">
                            Cancelar
                        </Button>
                        <Button type="submit" class="cursor-pointer" :disabled="proposalForm.processing">
                            Enviar
                        </Button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>