<script setup lang="ts">
import { Link, usePage, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import TenantSwitcher from '@/components/TenantSwitcher.vue';
import { useRoute } from '@/composables/useRoute';

defineProps<{
    sidebarCollapsed: boolean;
}>();

const emit = defineEmits<{
    (e: 'toggle-sidebar'): void;
}>();

const route = useRoute();
const page  = usePage();

const mostrarNotificacoes = ref(false);
const notificacoes = computed(() => (page.props.notificacoes as any[]) ?? []);

const { props: pageProps } = usePage();
const tenants       = pageProps.tenants as Array<{ id: number; nome: string; slug: string }>;
const currentTenant = pageProps.tenant  as { id: number; nome: string } | null;

function marcarTodasLidas() {
    router.post(route('notificacoes.lerTodas'), {}, {
        preserveScroll: true,
        onSuccess: () => { 
            mostrarNotificacoes.value = false; 
        },
    });
}
</script>

<template>
    <header class="sticky top-0 z-40 w-full h-14 border-b bg-background/95 backdrop-blur flex items-center px-4 gap-3 shrink-0">

        <!-- Sidebar toggle -->
        <button
            class="flex items-center justify-center w-8 h-8 rounded-md hover:bg-muted transition-colors text-muted-foreground hover:text-foreground"
            @click="emit('toggle-sidebar')"
            aria-label="Toggle sidebar"
        >
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>

        <!-- Logo -->
        <Link :href="route('dashboard')" class="font-semibold text-sm text-foreground tracking-tight mr-2">
            <img src="storage//img/favicon.png" alt="Logo" class="w-5 h-5 inline-block mr-1" />
        </Link>

        <div class="flex-1" />

        <!-- Tenant Switcher -->
        <TenantSwitcher :tenants="tenants" :currentTenant="currentTenant" />

        <!-- Notificações -->
        <div class="relative" v-if="notificacoes.length > 0">
            <button
                class="relative flex items-center justify-center w-8 h-8 rounded-md hover:bg-muted transition-colors text-muted-foreground hover:text-foreground"
                @click="mostrarNotificacoes = !mostrarNotificacoes"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>
                <span class="absolute top-1 right-1 w-2 h-2 bg-red-500 rounded-full" />
            </button>

            <div v-if="mostrarNotificacoes"
                class="absolute right-0 top-full mt-1 w-80 rounded-md border bg-background shadow-lg z-50 py-1">
                <div class="flex items-center justify-between px-4 py-2 border-b">
                    <span class="text-sm font-medium">Notificações</span>
                    <button class="text-xs text-muted-foreground hover:text-foreground" @click="marcarTodasLidas">
                        Marcar todas como lidas
                    </button>
                </div>
                <div v-for="n in notificacoes" :key="n.id"
                    class="px-4 py-3 text-sm border-b last:border-0 hover:bg-muted/50">
                    <p>{{ n.mensagem }}</p>
                    <p class="text-xs text-muted-foreground mt-1">
                        {{ new Date(n.created_at).toLocaleDateString('pt-PT') }}
                    </p>
                </div>
            </div>
        </div>

        <!-- User -->
        <div class="flex items-center gap-2 pl-2 border-l">
            <div class="w-7 h-7 rounded-full bg-muted flex items-center justify-center text-xs font-medium text-muted-foreground select-none">
                {{ (page.props.auth as any)?.user?.name?.charAt(0)?.toUpperCase() }}
            </div>
            <span class="text-sm text-muted-foreground hidden sm:inline">
                {{ (page.props.auth as any)?.user?.name }}
            </span>
            <Link href="/logout" method="post" as="button"
                class="text-sm text-muted-foreground hover:text-foreground transition-colors">
                Sair
            </Link>
        </div>
    </header>
</template>