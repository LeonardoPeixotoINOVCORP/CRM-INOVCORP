<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useRoute } from '@/composables/useRoute';
import AppLayout from '@/layouts/AppLayout.vue';

const route = useRoute();

const props = defineProps<{
    stages: Array<{
        id: number;
        name: string;
        color: string;
        is_won: boolean;
        is_lost: boolean;
        deals: Array<{
            id: number;
            title: string;
            value: number;
            probability: number;
            expected_close_date: string | null;
            entity: { id: number; name: string } | null;
            person: { id: number; name: string } | null;
            owner: { id: number; name: string } | null;
        }>;
    }>;
    filters: { search?: string; owner_id?: string };
    users: Array<{ id: number; name: string }>;
}>()

const search   = ref(props.filters.search ?? '');
const dragging = ref<{ dealId: number; fromStageId: number } | null>(null);

function applySearch() {
    router.get(route('deals.index'), { search: search.value }, { preserveState: true });
}

function onDragStart(dealId: number, stageId: number) {
    dragging.value = { dealId, fromStageId: stageId };
}

function onDrop(toStageId: number) {
    if (!dragging.value) {
        return; 
        }

    if (dragging.value.fromStageId === toStageId) {
        dragging.value = null;
        
        return;
    }

    router.patch(route('deals.stage', dragging.value.dealId), {
        stage_id: toStageId,
    }, {
        preserveScroll: true,
        onFinish: () => { 
            dragging.value = null; 
        },
    });
}

function onDragOver(e: DragEvent) {
    e.preventDefault();
}

function formatCurrency(value: number): string {
    return new Intl.NumberFormat('pt-PT', { style: 'currency', currency: 'EUR' }).format(value);
}

function stageTotal(deals: typeof props.stages[0]['deals']): number {
    return deals.reduce((acc, d) => acc + Number(d.value), 0);
}
</script>

<template>
    <AppLayout>
        <Head title="Negócios" />
        <div class="p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h1 class="text-2xl font-semibold">Negócios</h1>
                <Link :href="route('deals.create')">
                    <Button class="cursor-pointer">Novo Negócio</Button>
                </Link>
            </div>

            <div class="flex gap-2">
                <Input v-model="search" placeholder="Pesquisar negócios..."
                    class="max-w-sm" @keyup.enter="applySearch" />
                <Button variant="outline" class="cursor-pointer" @click="applySearch">Pesquisar</Button>
            </div>

            <!-- Kanban -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 ">
                <div
                    v-for="stage in stages"
                    :key="stage.id"
                    class="flex-shrink-0 w-full flex flex-col rounded-lg border bg-muted/30"
                    @dragover="onDragOver"
                    @drop="onDrop(stage.id)"
                >
                    <!-- Header da coluna -->
                    <div class="p-3 border-b flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <div class="w-3 h-3 rounded-full" :style="{ backgroundColor: stage.color }" />
                            <span class="font-medium text-sm">{{ stage.name }}</span>
                            <span class="text-xs text-muted-foreground bg-muted rounded-full px-2 py-0.5">
                                {{ stage.deals.length }}
                            </span>
                        </div>
                        <span class="text-xs font-mono text-muted-foreground">
                            {{ formatCurrency(stageTotal(stage.deals)) }}
                        </span>
                    </div>

                    <!-- Cards -->
                    <div class="p-2 space-y-2 min-h-32">
                        <div
                            v-for="deal in stage.deals"
                            :key="deal.id"
                            draggable="true"
                            class="bg-background rounded-md border p-3 cursor-grab active:cursor-grabbing hover:border-primary/50 transition-colors space-y-2"
                            :class="dragging?.dealId === deal.id ? 'opacity-50' : ''"
                            @dragstart="onDragStart(deal.id, stage.id)"
                        >
                            <Link :href="route('deals.show', deal.id)" class="block">
                                <p class="font-medium text-sm hover:underline">{{ deal.title }}</p>
                                <p v-if="deal.entity" class="text-xs text-muted-foreground mt-0.5">
                                    {{ deal.entity.name }}
                                </p>
                            </Link>

                            <div class="flex items-center justify-between">
                                <span class="text-sm font-mono font-medium">
                                    {{ formatCurrency(deal.value) }}
                                </span>
                                <span class="text-xs text-muted-foreground">
                                    {{ deal.probability }}%
                                </span>
                            </div>

                            <div v-if="deal.expected_close_date" class="text-xs text-muted-foreground">
                                📅 {{ new Date(deal.expected_close_date).toLocaleDateString('pt-PT') }}
                            </div>

                            <div v-if="deal.owner" class="flex items-center gap-1">
                                <div class="w-5 h-5 rounded-full bg-primary/20 flex items-center justify-center text-xs font-medium">
                                    {{ deal.owner.name.charAt(0).toUpperCase() }}
                                </div>
                                <span class="text-xs text-muted-foreground">{{ deal.owner.name }}</span>
                            </div>
                        </div>

                        <div v-if="stage.deals.length === 0"
                            class="text-center text-xs text-muted-foreground py-4">
                            Arrasta negócios para aqui
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>