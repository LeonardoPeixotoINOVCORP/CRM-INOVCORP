<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
// import { usePermissions } from '@/composables/usePermissions';
import { useRoute } from '@/composables/useRoute';
import AppLayout from '@/layouts/AppLayout.vue';

const route = useRoute();
// const { can } = usePermissions();

const props = defineProps<{
    stats: {
        entities:         number;
        people:           number;
        deals_open:       number;
        deals_won:        number;
        activities_today: number;
        pipeline_value:   number;
    };
}>()

function formatCurrency(value: number): string {
    return new Intl.NumberFormat('pt-PT', { style: 'currency', currency: 'EUR' }).format(value);
}
</script>

<template>
    <AppLayout>
        <Head title="Dashboard" />
        <div class="p-6 space-y-6">
            <div>
                <h1 class="text-2xl font-semibold">Dashboard</h1>
                <p class="text-sm text-muted-foreground mt-1">Visão geral do CRM</p>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
                <Link :href="route('entities.index')"
                    class="rounded-lg border bg-card p-4 hover:bg-muted/50 transition-colors space-y-1">
                    <p class="text-xs text-muted-foreground uppercase tracking-wide">Entidades</p>
                    <p class="text-3xl font-bold">{{ props.stats.entities }}</p>
                </Link>
                <Link :href="route('people.index')"
                    class="rounded-lg border bg-card p-4 hover:bg-muted/50 transition-colors space-y-1">
                    <p class="text-xs text-muted-foreground uppercase tracking-wide">Pessoas</p>
                    <p class="text-3xl font-bold">{{ props.stats.people }}</p>
                </Link>
                <Link :href="route('deals.index')"
                    class="rounded-lg border bg-card p-4 hover:bg-muted/50 transition-colors space-y-1">
                    <p class="text-xs text-muted-foreground uppercase tracking-wide">Negócios Abertos</p>
                    <p class="text-3xl font-bold">{{ props.stats.deals_open }}</p>
                </Link>
                <div class="rounded-lg border bg-card p-4 space-y-1">
                    <p class="text-xs text-muted-foreground uppercase tracking-wide">Negócios Ganhos</p>
                    <p class="text-3xl font-bold text-green-500">{{ props.stats.deals_won }}</p>
                </div>
                <Link :href="route('activities.index')"
                    class="rounded-lg border bg-card p-4 hover:bg-muted/50 transition-colors space-y-1">
                    <p class="text-xs text-muted-foreground uppercase tracking-wide">Atividades Hoje</p>
                    <p class="text-3xl font-bold">{{ props.stats.activities_today }}</p>
                </Link>
                <div class="rounded-lg border bg-card p-4 space-y-1">
                    <p class="text-xs text-muted-foreground uppercase tracking-wide">Pipeline Total</p>
                    <p class="text-2xl font-bold">{{ formatCurrency(props.stats.pipeline_value) }}</p>
                </div>
            </div>
        </div>
    </AppLayout>
</template>