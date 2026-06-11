<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Select, SelectContent, SelectItem,
    SelectTrigger, SelectValue,
} from '@/components/ui/select';
import {
    Table, TableBody, TableCell,
    TableHead, TableHeader, TableRow,
} from '@/components/ui/table';
import { useRoute } from '@/composables/useRoute';
import AppLayout from '@/layouts/AppLayout.vue';

const route = useRoute();

const props = defineProps<{
    activities: {
        data: Array<{
            id: number;
            type: string;
            title: string;
            status: string;
            due_at: string | null;
            deal: { id: number; title: string } | null;
            entity: { id: number; name: string } | null;
            person: { id: number; name: string } | null;
            owner: { id: number; name: string } | null;
        }>;
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
    filters: { status?: string; type?: string; owner_id?: string };
    users: Array<{ id: number; name: string }>;
}>()

const filterStatus = ref(props.filters.status ?? 'all');
const filterType = ref(props.filters.type ?? 'all');

function applyFilters() {
    router.get(route('activities.index'), {
        status:   filterStatus.value,
        type:     filterType.value,
    }, { preserveState: true });
}

function complete(id: number) {
    router.patch(route('activities.complete', id), {}, {
        preserveScroll: true,
    });
}

function destroy(id: number) {
    if (confirm('Remover esta atividade?')) {
        router.delete(route('activities.destroy', id));
    }
}

function formatDate(date: string | null): string {
    if (!date) {
        return '—'; 
        }

    return new Date(date).toLocaleDateString('pt-PT');
}

const typeLabel: Record<string, string> = {
    call:      '📞 Chamada',
    email:     '✉️ Email',
    meeting:   '🤝 Reunião',
    task:      '✅ Tarefa',
    note:      '📝 Nota',
    follow_up: '🔄 Follow-up',
};

const statusVariant: Record<string, 'default' | 'secondary' | 'destructive'> = {
    pending:   'secondary',
    completed: 'default',
    cancelled: 'destructive',
};

function decodeHtml(label: string): string {
    return label.replace(/&laquo;/g, '«').replace(/&raquo;/g, '»').replace(/&amp;/g, '&');
}
</script>

<template>
    <AppLayout>
        <Head title="Atividades" />
        <div class="p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h1 class="text-2xl font-semibold">Atividades</h1>
            </div>

            <!-- Filtros -->
            <div class="flex gap-2">
                <Select v-model="filterStatus" @update:modelValue="applyFilters">
                    <SelectTrigger class="w-40"><SelectValue placeholder="Estado" /></SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">Todos</SelectItem>
                        <SelectItem value="pending">Pendente</SelectItem>
                        <SelectItem value="completed">Concluído</SelectItem>
                        <SelectItem value="cancelled">Cancelado</SelectItem>
                    </SelectContent>
                </Select>

                <Select v-model="filterType" @update:modelValue="applyFilters">
                    <SelectTrigger class="w-40"><SelectValue placeholder="Tipo" /></SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">Todos</SelectItem>
                        <SelectItem value="call">Chamada</SelectItem>
                        <SelectItem value="email">Email</SelectItem>
                        <SelectItem value="meeting">Reunião</SelectItem>
                        <SelectItem value="task">Tarefa</SelectItem>
                        <SelectItem value="note">Nota</SelectItem>
                        <SelectItem value="follow_up">Follow-up</SelectItem>
                    </SelectContent>
                </Select>
            </div>

            <div class="rounded-md border">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Tipo</TableHead>
                            <TableHead>Título</TableHead>
                            <TableHead>Negócio</TableHead>
                            <TableHead>Empresa</TableHead>
                            <TableHead>Responsável</TableHead>
                            <TableHead>Data</TableHead>
                            <TableHead>Estado</TableHead>
                            <TableHead class="text-right">Ações</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="activity in activities.data" :key="activity.id">
                            <TableCell class="text-sm">{{ typeLabel[activity.type] ?? activity.type }}</TableCell>
                            <TableCell class="font-medium">{{ activity.title }}</TableCell>
                            <TableCell>
                                <Link v-if="activity.deal" :href="route('deals.show', activity.deal.id)"
                                    class="hover:underline text-sm text-muted-foreground">
                                    {{ activity.deal.title }}
                                </Link>
                                <span v-else class="text-muted-foreground">—</span>
                            </TableCell>
                            <TableCell>
                                <Link v-if="activity.entity" :href="route('entities.show', activity.entity.id)"
                                    class="hover:underline text-sm text-muted-foreground">
                                    {{ activity.entity.name }}
                                </Link>
                                <span v-else class="text-muted-foreground">—</span>
                            </TableCell>
                            <TableCell>{{ activity.owner?.name ?? '—' }}</TableCell>
                            <TableCell>{{ formatDate(activity.due_at) }}</TableCell>
                            <TableCell>
                                <Badge :variant="statusVariant[activity.status] ?? 'secondary'">
                                    {{ activity.status === 'pending' ? 'Pendente' : activity.status === 'completed' ? 'Concluído' : activity.status === 'cancelled' ? 'Cancelado' : activity.status }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-right space-x-2">
                                <Button
                                    v-if="activity.status === 'pending'"
                                    variant="outline" size="sm"
                                    class="cursor-pointer"
                                    @click="complete(activity.id)"
                                >
                                    Concluir
                                </Button>
                                <Button variant="destructive" size="sm" class="cursor-pointer"
                                    @click="destroy(activity.id)">
                                    Remover
                                </Button>
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="activities.data.length === 0">
                            <TableCell colspan="8" class="text-center text-muted-foreground py-8">
                                Nenhuma atividade encontrada.
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>

            <div class="flex gap-1">
                <template v-for="link in activities.links" :key="link.label">
                    <Link v-if="link.url" :href="link.url" class="px-3 py-1 text-sm rounded border"
                        :class="link.active ? 'bg-primary text-primary-foreground' : 'hover:bg-muted'">
                        {{ decodeHtml(link.label) }}
                    </Link>
                    <span v-else class="px-3 py-1 text-sm rounded border text-muted-foreground cursor-not-allowed">
                        {{ decodeHtml(link.label) }}
                    </span>
                </template>
            </div>
        </div>
    </AppLayout>
</template>