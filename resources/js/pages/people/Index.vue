<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useRoute } from '@/composables/useRoute';
import AppLayout from '@/layouts/AppLayout.vue';
import {
    Table, TableBody, TableCell,
    TableHead, TableHeader, TableRow,
} from '@/components/ui/table';

const route = useRoute();

const props = defineProps<{
    people: {
        data: Array<{
            id: number;
            name: string;
            email: string | null;
            phone: string | null;
            position: string | null;
            status: string;
            entity: { id: number; name: string } | null;
            owner: { name: string } | null;
        }>;
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
    filters: { search?: string; entity_id?: string };
    entities: Array<{ id: number; name: string }>;
}>()

const search = ref(props.filters.search ?? '');

function applySearch() {
    router.get(route('people.index'), { search: search.value }, { preserveState: true });
}

function destroy(id: number) {
    if (confirm('Remover esta pessoa?')) {
        router.delete(route('people.destroy', id));
    }
}

function decodeHtml(label: string): string {
    return label.replace(/&laquo;/g, '«').replace(/&raquo;/g, '»').replace(/&amp;/g, '&');
}
</script>

<template>
    <AppLayout>
        <Head title="Pessoas" />
        <div class="p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h1 class="text-2xl font-semibold">Pessoas</h1>
                <Link :href="route('people.create')">
                    <Button class="cursor-pointer">Nova Pessoa</Button>
                </Link>
            </div>

            <div class="flex gap-2">
                <Input v-model="search" placeholder="Pesquisar por nome ou email..."
                    class="max-w-sm" @keyup.enter="applySearch" />
                <Button variant="outline" class="cursor-pointer" @click="applySearch">Pesquisar</Button>
            </div>

            <div class="rounded-md border">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Nome</TableHead>
                            <TableHead>Empresa</TableHead>
                            <TableHead>Cargo</TableHead>
                            <TableHead>Email</TableHead>
                            <TableHead>Telefone</TableHead>
                            <TableHead>Estado</TableHead>
                            <TableHead class="text-right">Ações</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="person in people.data" :key="person.id">
                            <TableCell class="font-medium">
                                <Link :href="route('people.show', person.id)" class="hover:underline">
                                    {{ person.name }}
                                </Link>
                            </TableCell>
                            <TableCell>
                                <Link v-if="person.entity" :href="route('entities.show', person.entity.id)"
                                    class="hover:underline text-muted-foreground">
                                    {{ person.entity.name }}
                                </Link>
                                <span v-else class="text-muted-foreground">—</span>
                            </TableCell>
                            <TableCell>{{ person.position ?? '—' }}</TableCell>
                            <TableCell>{{ person.email ?? '—' }}</TableCell>
                            <TableCell>{{ person.phone ?? '—' }}</TableCell>
                            <TableCell>
                                <Badge :variant="person.status === 'active' ? 'default' : 'secondary'">
                                    {{ person.status === 'active' ? 'Ativo' : 'Inativo' }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-right space-x-2">
                                <Link :href="route('people.edit', person.id)">
                                    <Button variant="outline" size="sm">Editar</Button>
                                </Link>
                                <Button variant="destructive" size="sm" @click="destroy(person.id)">
                                    Remover
                                </Button>
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="people.data.length === 0">
                            <TableCell colspan="7" class="text-center text-muted-foreground py-8">
                                Nenhuma pessoa encontrada.
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>

            <div class="flex gap-1">
                <template v-for="link in people.links" :key="link.label">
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