<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useRoute } from '@/composables/useRoute';
import AppLayout from '@/layouts/AppLayout.vue';

const route = useRoute();

defineProps<{
    person: {
        id: number; name: string; email: string | null;
        phone: string | null; mobile: string | null;
        position: string | null; notes: string | null;
        status: string;
        entity: { id: number; name: string } | null;
        owner: { name: string } | null;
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
        <Head :title="person.name" />
        <div class="p-6 space-y-6 max-w-5xl mx-auto">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-semibold">{{ person.name }}</h1>
                    <p class="text-sm text-muted-foreground">
                        {{ person.position ?? '' }}
                        <span v-if="person.entity"> · 
                            <Link :href="route('entities.show', person.entity.id)" class="hover:underline">
                                {{ person.entity.name }}
                            </Link>
                        </span>
                    </p>
                </div>
                <div class="flex gap-2">
                    <Link :href="route('people.edit', person.id)">
                        <Button variant="outline" class="cursor-pointer">Editar</Button>
                    </Link>
                    <Link :href="route('people.index')">
                        <Button variant="ghost" class="cursor-pointer">← Voltar</Button>
                    </Link>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Info -->
                <div class="rounded-lg border p-4 space-y-3">
                    <h2 class="font-medium text-sm">Informação</h2>
                    <div class="space-y-2 text-sm">
                        <div v-if="person.email"><span class="text-muted-foreground">Email:</span> {{ person.email }}</div>
                        <div v-if="person.phone"><span class="text-muted-foreground">Tel:</span> {{ person.phone }}</div>
                        <div v-if="person.mobile"><span class="text-muted-foreground">Móvel:</span> {{ person.mobile }}</div>
                        <div><span class="text-muted-foreground">Responsável:</span> {{ person.owner?.name ?? '—' }}</div>
                        <div>
                            <span class="text-muted-foreground">Estado:</span>
                            <Badge :variant="person.status === 'active' ? 'default' : 'secondary'" class="ml-2">
                                {{ person.status === 'active' ? 'Ativo' : 'Inativo' }}
                            </Badge>
                        </div>
                    </div>
                </div>

                <!-- Negócios -->
                <div class="rounded-lg border p-4 space-y-3">
                    <h2 class="font-medium text-sm">Negócios ({{ person.deals.length }})</h2>
                    <div v-if="person.deals.length === 0" class="text-sm text-muted-foreground">Sem negócios.</div>
                    <div v-for="deal in person.deals" :key="deal.id"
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

            <!-- Atividades -->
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
                        <p class="text-xs text-muted-foreground">{{ formatDate(activity.due_at) }}</p>
                    </div>
                    <div v-if="activities.length === 0" class="px-4 py-6 text-center text-sm text-muted-foreground">
                        Sem atividades.
                    </div>
                </div>
            </div>

            <div v-if="person.notes" class="rounded-lg border p-4">
                <h2 class="font-medium text-sm mb-2">Notas</h2>
                <p class="text-sm text-muted-foreground whitespace-pre-line">{{ person.notes }}</p>
            </div>
        </div>
    </AppLayout>
</template>