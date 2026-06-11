<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { useRoute } from '@/composables/useRoute';

const route = useRoute();

const props = defineProps<{
    tenants: Array<{ id: number; nome: string; slug: string }>;
}>()

function selecionar(id: number) {
    router.post(route('tenant.switch', { tenant: id }));
}
</script>

<template>
    <div class="min-h-screen flex items-center justify-center bg-background">
        <Head title="Selecionar Empresa" />
        <div class="w-full max-w-md space-y-6 p-6">
            <div class="text-center">
                <h1 class="text-2xl font-bold">Selecionar Empresa</h1>
                <p class="text-muted-foreground mt-1">Escolhe a empresa com que queres trabalhar.</p>
            </div>

            <div class="space-y-3">
                <button
                    v-for="tenant in props.tenants"
                    :key="tenant.id"
                    class="w-full text-left rounded-lg border p-4 hover:bg-muted transition-colors"
                    @click="selecionar(tenant.id)"
                >
                    <div class="font-medium">{{ tenant.nome }}</div>
                    <div class="text-sm text-muted-foreground">{{ tenant.slug }}</div>
                </button>
            </div>

            <div class="text-center">
                <Button :href="route('tenant.create')" class="text-sm text-muted-foreground hover:text-foreground">
                    Criar nova empresa
                </Button>
            </div>
        </div>
    </div>
</template>