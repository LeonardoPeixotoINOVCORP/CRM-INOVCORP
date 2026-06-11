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
    forms: {
        data: Array<{
            id: number;
            name: string;
            slug: string;
            ativo: boolean;
            submissions_count: number;
        }>;
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
}>()

function destroy(id: number) {
    if (confirm('Remover este formulário?')) {
        router.delete(route('lead-forms.destroy', id));
    }
}

function copyEmbed(slug: string) {
    const code = `<iframe src="${window.location.origin}/f/${slug}" width="100%" height="600" frameborder="0"></iframe>`;
    navigator.clipboard.writeText(code);
    alert('Código de embed copiado!');
}

function decodeHtml(label: string): string {
    return label.replace(/&laquo;/g, '«').replace(/&raquo;/g, '»').replace(/&amp;/g, '&');
}
</script>

<template>
    <AppLayout>
        <Head title="Formulários de Lead" />
        <div class="p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h1 class="text-2xl font-semibold">Formulários de Lead</h1>
                <Link :href="route('lead-forms.create')">
                    <Button class="cursor-pointer">Novo Formulário</Button>
                </Link>
            </div>

            <div class="rounded-md border">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Nome</TableHead>
                            <TableHead>Slug</TableHead>
                            <TableHead>Submissões</TableHead>
                            <TableHead>Estado</TableHead>
                            <TableHead class="text-right">Ações</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="form in forms.data" :key="form.id">
                            <TableCell class="font-medium">
                                <Link :href="route('lead-forms.show', form.id)" class="hover:underline">
                                    {{ form.name }}
                                </Link>
                            </TableCell>
                            <TableCell class="font-mono text-sm text-muted-foreground">
                                /f/{{ form.slug }}
                            </TableCell>
                            <TableCell>{{ form.submissions_count }}</TableCell>
                            <TableCell>
                                <Badge :variant="form.ativo ? 'default' : 'secondary'">
                                    {{ form.ativo ? 'Ativo' : 'Inativo' }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-right space-x-2">
                                <Button variant="outline" size="sm" class="cursor-pointer"
                                    @click="copyEmbed(form.slug)">
                                    Embed
                                </Button>
                                <a :href="`/f/${form.slug}`" target="_blank">
                                    <Button variant="outline" size="sm">Ver</Button>
                                </a>
                                <Link :href="route('lead-forms.edit', form.id)">
                                    <Button variant="outline" size="sm">Editar</Button>
                                </Link>
                                <Button variant="destructive" size="sm" class="cursor-pointer"
                                    @click="destroy(form.id)">
                                    Remover
                                </Button>
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="forms.data.length === 0">
                            <TableCell colspan="5" class="text-center text-muted-foreground py-8">
                                Nenhum formulário encontrado.
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>

            <div class="flex gap-1">
                <template v-for="link in forms.links" :key="link.label">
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