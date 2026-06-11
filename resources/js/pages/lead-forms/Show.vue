<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import {
    Table, TableBody, TableCell,
    TableHead, TableHeader, TableRow,
} from '@/components/ui/table';
import { useRoute } from '@/composables/useRoute';
import AppLayout from '@/layouts/AppLayout.vue';

const route = useRoute();

defineProps<{
    form: {
        id: number; name: string; slug: string;
        success_message: string | null;
        default_stage: { name: string } | null;
    };
    submissions: {
        data: Array<{
            id: number; ip: string | null; source: string | null;
            created_at: string;
            data: Record<string, any>;
            deal: { id: number; title: string } | null;
        }>;
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
}>()

function formatDate(date: string): string {
    return new Date(date).toLocaleDateString('pt-PT');
}


function decodeHtml(label: string): string {
    return label.replace(/&laquo;/g, '«').replace(/&raquo;/g, '»').replace(/&amp;/g, '&');
}

function getEmbedCode(slug: string): string {
    return `<iframe src="${window.location.origin}/f/${slug}" width="100%" height="600" frameborder="0"></iframe>`;
}

function copyEmbed(slug: string) {
    navigator.clipboard.writeText(getEmbedCode(slug));
    alert('Código de embed copiado!');
}
</script>

<template>
    <AppLayout>
        <Head :title="form.name" />
        <div class="p-6 space-y-6 max-w-5xl mx-auto">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-semibold">{{ form.name }}</h1>
                    <p class="text-sm text-muted-foreground font-mono mt-1">/f/{{ form.slug }}</p>
                </div>
                <div class="flex gap-2">
                    <Button variant="outline" class="cursor-pointer" @click="copyEmbed(form.slug)">
                        📋 Copiar Embed
                    </Button>
                    <a :href="`/f/${form.slug}`" target="_blank">
                        <Button variant="outline">🔗 Ver Formulário</Button>
                    </a>
                    <Link :href="route('lead-forms.edit', form.id)">
                        <Button variant="outline" class="cursor-pointer">Editar</Button>
                    </Link>
                    <Link :href="route('lead-forms.index')">
                        <Button variant="ghost" class="cursor-pointer">← Voltar</Button>
                    </Link>
                </div>
            </div>

            <!-- Embed code -->
            <div class="rounded-lg border p-4 space-y-2">
                <p class="text-sm font-medium">Código de incorporação</p>
                <div class="rounded-md bg-muted p-3 font-mono text-xs break-all">
                    {{ getEmbedCode(form.slug) }}
                </div>
            </div>

            <!-- Submissões -->
            <div>
                <h2 class="font-medium mb-3">Submissões ({{ submissions.data.length }})</h2>
                <div class="rounded-md border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Data</TableHead>
                                <TableHead>Nome</TableHead>
                                <TableHead>Email</TableHead>
                                <TableHead>Negócio criado</TableHead>
                                <TableHead>IP</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="sub in submissions.data" :key="sub.id">
                                <TableCell>{{ formatDate(sub.created_at) }}</TableCell>
                                <TableCell>{{ sub.data.name ?? '—' }}</TableCell>
                                <TableCell>{{ sub.data.email ?? '—' }}</TableCell>
                                <TableCell>
                                    <Link v-if="sub.deal" :href="route('deals.show', sub.deal.id)"
                                        class="hover:underline text-sm">
                                        {{ sub.deal.title }}
                                    </Link>
                                    <span v-else class="text-muted-foreground">—</span>
                                </TableCell>
                                <TableCell class="text-muted-foreground text-xs">{{ sub.ip ?? '—' }}</TableCell>
                            </TableRow>
                            <TableRow v-if="submissions.data.length === 0">
                                <TableCell colspan="5" class="text-center text-muted-foreground py-8">
                                    Nenhuma submissão ainda.
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </div>

                <div class="flex gap-1 mt-3">
                    <template v-for="link in submissions.links" :key="link.label">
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
        </div>
    </AppLayout>
</template>