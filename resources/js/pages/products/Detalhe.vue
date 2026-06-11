<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
// import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Table, TableBody, TableCell,
    TableHead, TableHeader, TableRow,
} from '@/components/ui/table';
import { useRoute } from '@/composables/useRoute';
import AppLayout from '@/layouts/AppLayout.vue';

const route = useRoute();

defineProps<{
    nome: string;
    negocios: {
        data: Array<{
            id: number;
            title: string;
            value: number;
            stage: { name: string; color: string };
            entity: { id: number; name: string } | null;
            owner: { name: string } | null;
            products: Array<{ quantity: number; unit_price: number; total: number }>;
            created_at: string;
        }>;
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
}>()

function formatCurrency(value: number): string {
    return new Intl.NumberFormat('pt-PT', { style: 'currency', currency: 'EUR' }).format(value);
}

function formatDate(date: string): string {
    return new Date(date).toLocaleDateString('pt-PT');
}

function decodeHtml(label: string): string {
    return label.replace(/&laquo;/g, '«').replace(/&raquo;/g, '»').replace(/&amp;/g, '&');
}
</script>

<template>
    <AppLayout>
        <Head :title="`Produto: ${nome}`" />
        <div class="p-6 space-y-4 max-w-5xl mx-auto">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-semibold">{{ nome }}</h1>
                    <p class="text-sm text-muted-foreground">Negócios que contêm este produto</p>
                </div>
                <Link :href="route('products.stats')">
                    <Button variant="ghost" class="cursor-pointer">← Voltar</Button>
                </Link>
            </div>

            <div class="rounded-md border">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Negócio</TableHead>
                            <TableHead>Empresa</TableHead>
                            <TableHead>Fase</TableHead>
                            <TableHead class="text-right">Qtd</TableHead>
                            <TableHead class="text-right">Preço Unit.</TableHead>
                            <TableHead class="text-right">Total</TableHead>
                            <TableHead>Responsável</TableHead>
                            <TableHead>Data</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="deal in negocios.data" :key="deal.id">
                            <TableCell class="font-medium">
                                <Link :href="route('deals.show', deal.id)" class="hover:underline">
                                    {{ deal.title }}
                                </Link>
                            </TableCell>
                            <TableCell>
                                <Link v-if="deal.entity" :href="route('entities.show', deal.entity.id)"
                                    class="hover:underline text-muted-foreground">
                                    {{ deal.entity.name }}
                                </Link>
                                <span v-else class="text-muted-foreground">—</span>
                            </TableCell>
                            <TableCell>
                                <span class="text-xs px-2 py-0.5 rounded-full text-white font-medium"
                                    :style="{ backgroundColor: deal.stage.color }">
                                    {{ deal.stage.name }}
                                </span>
                            </TableCell>
                            <TableCell class="text-right">{{ deal.products[0]?.quantity ?? 0 }}</TableCell>
                            <TableCell class="text-right font-mono">
                                {{ formatCurrency(deal.products[0]?.unit_price ?? 0) }}
                            </TableCell>
                            <TableCell class="text-right font-mono font-medium">
                                {{ formatCurrency(deal.products[0]?.total ?? 0) }}
                            </TableCell>
                            <TableCell>{{ deal.owner?.name ?? '—' }}</TableCell>
                            <TableCell>{{ formatDate(deal.created_at) }}</TableCell>
                        </TableRow>
                        <TableRow v-if="negocios.data.length === 0">
                            <TableCell colspan="8" class="text-center text-muted-foreground py-8">
                                Nenhum negócio encontrado.
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>

            <div class="flex gap-1">
                <template v-for="link in negocios.links" :key="link.label">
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