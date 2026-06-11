<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Table, TableBody, TableCell,
    TableHead, TableHeader, TableRow,
} from '@/components/ui/table';
import { useRoute } from '@/composables/useRoute';
import AppLayout from '@/layouts/AppLayout.vue';

const route = useRoute();

const props = defineProps<{
    entities: {
        data: Array<{
            id: number;
            name: string;
            vat: string | null;
            email: string | null;
            phone: string | null;
            status: string;
            owner: { name: string } | null;
        }>;
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
    filters: { search?: string; status?: string };
}>()

const search = ref(props.filters.search ?? '');

function applySearch() {
    router.get(route('entities.index'), { search: search.value }, { preserveState: true });
}

function destroy(id: number) {
    if (confirm('Remover esta entidade?')) {
        router.delete(route('entities.destroy', id));
    }
}

const statusVariant: Record<string, 'default' | 'secondary' | 'destructive'> = {
    active:   'default',
    lead:     'secondary',
    inactive: 'destructive',
};

const statusLabel: Record<string, string> = {
    active:   'Ativo',
    lead:     'Lead',
    inactive: 'Inativo',
};

function decodeHtml(label: string): string {
    return label.replace(/&laquo;/g, '«').replace(/&raquo;/g, '»').replace(/&amp;/g, '&');
}
</script>

<template>
    <AppLayout>
        <Head title="Entidades" />
        <div class="p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h1 class="text-2xl font-semibold">Entidades</h1>
                <Link :href="route('entities.create')">
                    <Button class="cursor-pointer">Nova Entidade</Button>
                </Link>
            </div>

            <div class="flex gap-2">
                <Input v-model="search" placeholder="Pesquisar por nome, NIF ou email..."
                    class="max-w-sm" @keyup.enter="applySearch" />
                <Button variant="outline" class="cursor-pointer" @click="applySearch">Pesquisar</Button>
            </div>

            <div class="rounded-md border">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Nome</TableHead>
                            <TableHead>NIF</TableHead>
                            <TableHead>Email</TableHead>
                            <TableHead>Telefone</TableHead>
                            <TableHead>Responsável</TableHead>
                            <TableHead>Estado</TableHead>
                            <TableHead class="text-right">Ações</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="entity in entities.data" :key="entity.id">
                            <TableCell class="font-medium">
                                <Link :href="route('entities.show', entity.id)"
                                    class="hover:underline">
                                    {{ entity.name }}
                                </Link>
                            </TableCell>
                            <TableCell>{{ entity.vat ?? '—' }}</TableCell>
                            <TableCell>{{ entity.email ?? '—' }}</TableCell>
                            <TableCell>{{ entity.phone ?? '—' }}</TableCell>
                            <TableCell>{{ entity.owner?.name ?? '—' }}</TableCell>
                            <TableCell>
                                <Badge :variant="statusVariant[entity.status] ?? 'secondary'">
                                    {{ statusLabel[entity.status] ?? entity.status }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-right space-x-2">
                                <Link :href="route('entities.edit', entity.id)">
                                    <Button variant="outline" size="sm">Editar</Button>
                                </Link>
                                <Button variant="destructive" size="sm" @click="destroy(entity.id)">
                                    Remover
                                </Button>
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="entities.data.length === 0">
                            <TableCell colspan="7" class="text-center text-muted-foreground py-8">
                                Nenhuma entidade encontrada.
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>

            <div class="flex gap-1">
                <template v-for="link in entities.links" :key="link.label">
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