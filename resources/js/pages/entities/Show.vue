<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useRoute } from '@/composables/useRoute';
import AppLayout from '@/layouts/AppLayout.vue';

const route = useRoute();

defineProps<{
    entity: {
        id: number; name: string; vat: string | null;
        email: string | null; phone: string | null;
        website: string | null; address: string | null;
        city: string | null; country: string | null;
        industry: string | null; status: string;
        notes: string | null;
        owner: { name: string } | null;
        people: Array<{ id: number; name: string; position: string | null; email: string | null }>;
        deals: Array<{ id: number; title: string; value: number; stage: { name: string; color: string } }>;
    };
    activities: Array<{
        id: number; type: string; title: string;
        due_at: string | null; status: string;
        owner: { name: string } | null;
    }>;
}>()

function formatDate(date: string | null): string {
    if (!date) {
         return '—';
        }

    return new Date(date).toLocaleDateString('pt-PT');
}

function formatCurrency(value: number): string {
    return new Intl.NumberFormat('pt-PT', { style: 'currency', currency: 'EUR' }).format(value);
}
</script>

<template>
    <AppLayout>
        <Head :title="entity.name" />
        <div class="p-6 space-y-6 max-w-5xl mx-auto">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-semibold">{{ entity.name }}</h1>
                    <p class="text-sm text-muted-foreground">{{ entity.industry ?? '' }}</p>
                </div>
                <div class="flex gap-2">
                    <Link :href="route('entities.edit', entity.id)">
                        <Button variant="outline" class="cursor-pointer">Editar</Button>
                    </Link>
                    <Link :href="route('entities.index')">
                        <Button variant="ghost" class="cursor-pointer">← Voltar</Button>
                    </Link>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- Info -->
                <div class="rounded-lg border p-4 space-y-3">
                    <h2 class="font-medium text-sm">Informação</h2>
                    <div class="space-y-2 text-sm">
                        <div v-if="entity.email"><span class="text-muted-foreground">Email:</span> {{ entity.email }}</div>
                        <div v-if="entity.phone"><span class="text-muted-foreground">Tel:</span> {{ entity.phone }}</div>
                        <div v-if="entity.vat"><span class="text-muted-foreground">NIF:</span> {{ entity.vat }}</div>
                        <div v-if="entity.website"><span class="text-muted-foreground">Web:</span>
                            <a :href="entity.website" target="_blank" class="underline ml-1">{{ entity.website }}</a>
                        </div>
                        <div v-if="entity.address"><span class="text-muted-foreground">Morada:</span> {{ entity.address }}</div>
                        <div v-if="entity.city"><span class="text-muted-foreground">Cidade:</span> {{ entity.city }}</div>
                        <div><span class="text-muted-foreground">Responsável:</span> {{ entity.owner?.name ?? '—' }}</div>
                    </div>
                </div>

                <!-- Pessoas -->
                <div class="rounded-lg border p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="font-medium text-sm">Pessoas ({{ entity.people.length }})</h2>
                        <Link :href="route('people.create') + `?entity_id=${entity.id}`" class="text-xs text-muted-foreground hover:text-foreground">
                            + Adicionar
                        </Link>
                    </div>
                    <div v-if="entity.people.length === 0" class="text-sm text-muted-foreground">Sem pessoas associadas.</div>
                    <div v-for="person in entity.people" :key="person.id"
                        class="flex items-center justify-between text-sm">
                        <div>
                            <Link :href="route('people.show', person.id)" class="font-medium hover:underline">
                                {{ person.name }}
                            </Link>
                            <p class="text-xs text-muted-foreground">{{ person.position ?? '' }}</p>
                        </div>
                        <span class="text-xs text-muted-foreground">{{ person.email ?? '' }}</span>
                    </div>
                </div>

                <!-- Negócios -->
                <div class="rounded-lg border p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="font-medium text-sm">Negócios ({{ entity.deals.length }})</h2>
                        <Link :href="route('deals.create') + `?entity_id=${entity.id}`" class="text-xs text-muted-foreground hover:text-foreground">
                            + Adicionar
                        </Link>
                    </div>
                    <div v-if="entity.deals.length === 0" class="text-sm text-muted-foreground">Sem negócios.</div>
                    <div v-for="deal in entity.deals" :key="deal.id"
                        class="flex items-center justify-between text-sm">
                        <Link :href="route('deals.show', deal.id)" class="hover:underline font-medium">
                            {{ deal.title }}
                        </Link>
                        <div class="flex items-center gap-2">
                            <span class="text-xs px-2 py-0.5 rounded-full text-white"
                                :style="{ backgroundColor: deal.stage.color }">
                                {{ deal.stage.name }}
                            </span>
                            <span class="text-xs font-mono">{{ formatCurrency(deal.value) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Atividades recentes -->
            <div class="rounded-lg border">
                <div class="px-4 py-3 border-b">
                    <h2 class="font-medium text-sm">Atividades Recentes</h2>
                </div>
                <div class="divide-y">
                    <div v-for="activity in activities" :key="activity.id"
                        class="flex items-center justify-between px-4 py-3 text-sm">
                        <div>
                            <p class="font-medium">{{ activity.title }}</p>
                            <p class="text-xs text-muted-foreground">{{ activity.type }} · {{ activity.owner?.name }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-xs text-muted-foreground">{{ formatDate(activity.due_at) }}</p>
                            <Badge :variant="activity.status === 'completed' ? 'default' : 'secondary'" class="text-xs">
                                {{ activity.status }}
                            </Badge>
                        </div>
                    </div>
                    <div v-if="activities.length === 0" class="px-4 py-6 text-center text-sm text-muted-foreground">
                        Sem atividades.
                    </div>
                </div>
            </div>

            <!-- Notas -->
            <div v-if="entity.notes" class="rounded-lg border p-4">
                <h2 class="font-medium text-sm mb-2">Notas</h2>
                <p class="text-sm text-muted-foreground whitespace-pre-line">{{ entity.notes }}</p>
            </div>
        </div>
    </AppLayout>
</template>