<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Head, Link } from '@inertiajs/vue3';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Table, TableBody, TableCell,
    TableHead, TableHeader, TableRow,
} from '@/components/ui/table';
import { useRoute } from '@/composables/useRoute';
import AppLayout from '@/layouts/AppLayout.vue';

const route = useRoute();

defineProps<{
    rules: {
        data: Array<{
            id: number;
            name: string;
            trigger: string;
            trigger_days: number | null;
            action: string;
            ativo: boolean;
        }>;
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
}>()

function destroy(id: number) {
    if (confirm('Remover esta automatização?')) {
        router.delete(route('automations.destroy', id));
    }
}

const triggerLabel: Record<string, string> = {
    no_activity:  'Sem atividade',
    stage_change: 'Mudança de fase',
    deal_created: 'Negócio criado',
};

const actionLabel: Record<string, string> = {
    create_activity:   'Criar atividade',
    send_notification: 'Enviar notificação',
};

function decodeHtml(label: string): string {
    return label.replace(/&laquo;/g, '«').replace(/&raquo;/g, '»').replace(/&amp;/g, '&');
}
</script>

<template>
    <AppLayout>
        <Head title="Automatizações" />
        <div class="p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h1 class="text-2xl font-semibold">Automatizações</h1>
                <Link :href="route('automations.create')">
                    <Button class="cursor-pointer">Nova Automatização</Button>
                </Link>
            </div>

            <div class="rounded-md border">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Nome</TableHead>
                            <TableHead>Gatilho</TableHead>
                            <TableHead>Dias</TableHead>
                            <TableHead>Ação</TableHead>
                            <TableHead>Estado</TableHead>
                            <TableHead class="text-right">Ações</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="rule in rules.data" :key="rule.id">
                            <TableCell class="font-medium">{{ rule.name }}</TableCell>
                            <TableCell>{{ triggerLabel[rule.trigger] ?? rule.trigger }}</TableCell>
                            <TableCell>{{ rule.trigger_days ? `${rule.trigger_days} dias` : '—' }}</TableCell>
                            <TableCell>{{ actionLabel[rule.action] ?? rule.action }}</TableCell>
                            <TableCell>
                                <Badge :variant="rule.ativo ? 'default' : 'secondary'">
                                    {{ rule.ativo ? 'Ativo' : 'Inativo' }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-right space-x-2">
                                <Link :href="route('automations.edit', rule.id)">
                                    <Button variant="outline" size="sm">Editar</Button>
                                </Link>
                                <Button variant="destructive" size="sm" class="cursor-pointer"
                                    @click="destroy(rule.id)">
                                    Remover
                                </Button>
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="rules.data.length === 0">
                            <TableCell colspan="6" class="text-center text-muted-foreground py-8">
                                Nenhuma automatização encontrada.
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>

            <div class="flex gap-1">
                <template v-for="link in rules.links" :key="link.label">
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