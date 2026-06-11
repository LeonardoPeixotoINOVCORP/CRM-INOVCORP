<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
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
    produtos: {
        data: Array<{
            name: string;
            reference: string | null;
            total_quantity: number;
            total_value: number;
            deal_count: number;
        }>;
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
    totais: {
        total_quantity: number;
        total_value: number;
        total_products: number;
    };
    filters: {
        date_from?: string;
        date_to?: string;
        stage_status?: string;
        owner_id?: string;
    };
    users: Array<{ id: number; name: string }>;
}>()

const dateFrom    = ref(props.filters.date_from ?? '');
const dateTo      = ref(props.filters.date_to ?? '');
const stageStatus = ref(props.filters.stage_status ?? '');
const ownerId     = ref(props.filters.owner_id ?? '');

function applyFilters() {
    router.get(route('products.stats'), {
        date_from:    dateFrom.value,
        date_to:      dateTo.value,
        stage_status: stageStatus.value,
        owner_id:     ownerId.value,
    }, { preserveState: true });
}

function formatCurrency(value: number): string {
    return new Intl.NumberFormat('pt-PT', { style: 'currency', currency: 'EUR' }).format(value);
}

function decodeHtml(label: string): string {
    return label.replace(/&laquo;/g, '«').replace(/&raquo;/g, '»').replace(/&amp;/g, '&');
}
</script>

<template>
    <AppLayout>
        <Head title="Estatísticas de Produtos" />
        <div class="p-6 space-y-6">
            <div class="flex items-center justify-between">
                <h1 class="text-2xl font-semibold">Estatísticas de Produtos</h1>
                <a :href="route('products.exportar')">
                    <Button variant="outline" class="cursor-pointer">Exportar CSV</Button>
                </a>
            </div>

            <!-- Totais -->
            <div class="grid grid-cols-3 gap-4">
                <div class="rounded-lg border p-4 space-y-1">
                    <p class="text-xs text-muted-foreground uppercase tracking-wide">Produtos distintos</p>
                    <p class="text-3xl font-bold">{{ totais.total_products }}</p>
                </div>
                <div class="rounded-lg border p-4 space-y-1">
                    <p class="text-xs text-muted-foreground uppercase tracking-wide">Unidades totais</p>
                    <p class="text-3xl font-bold">{{ totais.total_quantity }}</p>
                </div>
                <div class="rounded-lg border p-4 space-y-1">
                    <p class="text-xs text-muted-foreground uppercase tracking-wide">Valor total</p>
                    <p class="text-2xl font-bold">{{ formatCurrency(totais.total_value) }}</p>
                </div>
            </div>

            <!-- Filtros -->
            <div class="rounded-lg border p-4 space-y-4">
                <h2 class="font-medium text-sm">Filtros</h2>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div class="space-y-1">
                        <Label class="text-xs">Data início</Label>
                        <Input v-model="dateFrom" type="date" class="h-8 text-sm" />
                    </div>
                    <div class="space-y-1">
                        <Label class="text-xs">Data fim</Label>
                        <Input v-model="dateTo" type="date" class="h-8 text-sm" />
                    </div>
                    <div class="space-y-1">
                        <Label class="text-xs">Estado do negócio</Label>
                        <Select v-model="stageStatus">
                            <SelectTrigger class="h-8 text-sm"><SelectValue placeholder="Todos" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem value="null">Todos</SelectItem>
                                <SelectItem value="open">Em aberto</SelectItem>
                                <SelectItem value="won">Ganhos</SelectItem>
                                <SelectItem value="lost">Perdidos</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="space-y-1">
                        <Label class="text-xs">Responsável</Label>
                        <Select v-model="ownerId">
                            <SelectTrigger class="h-8 text-sm"><SelectValue placeholder="Todos" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">Todos</SelectItem>
                                <SelectItem v-for="u in users" :key="u.id" :value="u.id.toString()">
                                    {{ u.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </div>
                <Button size="sm" class="cursor-pointer" @click="applyFilters">Aplicar filtros</Button>
            </div>

            <!-- Tabela -->
            <div class="rounded-md border">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Produto</TableHead>
                            <TableHead>Referência</TableHead>
                            <TableHead class="text-right">Unidades</TableHead>
                            <TableHead class="text-right">Negócios</TableHead>
                            <TableHead class="text-right">Valor Total</TableHead>
                            <TableHead class="text-right">Ações</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="produto in produtos.data" :key="produto.name">
                            <TableCell class="font-medium">{{ produto.name }}</TableCell>
                            <TableCell class="font-mono text-sm text-muted-foreground">
                                {{ produto.reference ?? '—' }}
                            </TableCell>
                            <TableCell class="text-right">{{ produto.total_quantity }}</TableCell>
                            <TableCell class="text-right">{{ produto.deal_count }}</TableCell>
                            <TableCell class="text-right font-mono font-medium">
                                {{ formatCurrency(produto.total_value) }}
                            </TableCell>
                            <TableCell class="text-right">
                                <Link :href="route('products.detalhe', produto.name)">
                                    <Button variant="outline" size="sm">Ver negócios</Button>
                                </Link>
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="produtos.data.length === 0">
                            <TableCell colspan="6" class="text-center text-muted-foreground py-8">
                                Nenhum produto encontrado.
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>

            <div class="flex gap-1">
                <template v-for="link in produtos.links" :key="link.label">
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