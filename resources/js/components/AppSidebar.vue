<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { usePermissions } from '@/composables/usePermissions';
import { useRoute } from '@/composables/useRoute';

defineProps<{
    collapsed: boolean;
}>();

const { can }  = usePermissions();
const route    = useRoute();
const page     = usePage();

const expandedGroups = ref<string[]>(['CRM']);

function isActive(path: string): boolean {
    return page.url === path || page.url.startsWith(path + '/');
}

function isGroupActive(items: Array<{ path: string }>): boolean {
    return items.some(i => isActive(i.path));
}

function toggleGroup(label: string) {
    const idx = expandedGroups.value.indexOf(label);
    
    if (idx >= 0) { 
        expandedGroups.value.splice(idx, 1);
    } else {
        expandedGroups.value.push(label)
    }
}

function isGroupExpanded(label: string): boolean {
    return expandedGroups.value.includes(label);
}

type MenuItem = {
    label: string;
    path: string;
    routeName: string;
    permission?: string;
    icon: string;
};

type MenuGroup = {
    label: string;
    icon: string;
    items: MenuItem[];
};

type NavEntry = { type: 'link' } & MenuItem | { type: 'group' } & MenuGroup;

const icons: Record<string, string> = {
    dashboard:   'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
    entities:    'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
    people:      'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
    deals:       'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
    calendar:    'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
    activities:  'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
    products:    'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
    forms:       'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
    automations: 'M13 10V3L4 14h7v7l9-11h-7z',
    users:       'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
    permissions: 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z',
    logs:        'M4 6h16M4 10h16M4 14h16M4 18h16',
    chat:        'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z',
    agent:       'M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17H3a2 2 0 01-2-2V5a2 2 0 012-2h14a2 2 0 012 2v10a2 2 0 01-2 2h-2',
    crm:         'M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z',
    marketing:   'M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z',
    gestao:      'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z',
};

const navEntries = computed<NavEntry[]>(() => {
    const all: NavEntry[] = [
        {
            type: 'link',
            label: 'Dashboard',
            path: '/dashboard',
            routeName: 'dashboard',
            icon: icons.dashboard,
        },
        {
            type: 'group',
            label: 'CRM',
            icon: icons.crm,
            items: [
                { label: 'Entidades',  routeName: 'entities.index',   path: '/entities',   icon: icons.entities,   permission: 'read_entities' },
                { label: 'Pessoas',    routeName: 'people.index',     path: '/people',     icon: icons.people,     permission: 'read_people' },
                { label: 'Negócios',   routeName: 'deals.index',      path: '/deals',      icon: icons.deals,      permission: 'read_deals' },
                { label: 'Calendário', routeName: 'calendar.index',   path: '/calendar',   icon: icons.calendar,   permission: 'read_calendar' },
                { label: 'Atividades', routeName: 'activities.index', path: '/activities', icon: icons.activities, permission: 'read_activities' },
                { label: 'Produtos',   routeName: 'products.stats',   path: '/products',   icon: icons.products },
            ].filter(i => !i.permission || can(i.permission)) as MenuItem[],
        },
        {
            type: 'group',
            label: 'Marketing',
            icon: icons.marketing,
            items: [
                { label: 'Formulários Lead', routeName: 'lead-forms.index',  path: '/lead-forms',  icon: icons.forms,       permission: 'read_lead-forms' },
                { label: 'Automatizações',   routeName: 'automations.index', path: '/automations', icon: icons.automations, permission: 'read_automations' },
            ].filter(i => !i.permission || can(i.permission)) as MenuItem[],
        },
        {
            type: 'group',
            label: 'Gestão',
            icon: icons.gestao,
            items: [
                { label: 'Utilizadores', routeName: 'gestao-acessos.utilizadores.index', path: '/gestao-acessos/utilizadores', icon: icons.users,       permission: 'read_utilizadores' },
                { label: 'Permissões',   routeName: 'gestao-acessos.permissoes.index',   path: '/gestao-acessos/permissoes',   icon: icons.permissions, permission: 'read_permissoes' },
                { label: 'Logs',         routeName: 'logs.index',                        path: '/logs',                        icon: icons.logs,        permission: 'read_logs' },
            ].filter(i => !i.permission || can(i.permission)) as MenuItem[],
        },
        {
            type: 'link',
            label: 'Chat AI',
            path: '/chat',
            routeName: 'chat.index',
            icon: icons.chat,
        },
        {
            type: 'link',
            label: 'Agente AI',
            path: '/agent',
            routeName: 'agent.index',
            icon: icons.agent,
        },
    ];

    return all.filter(entry => {
        if (entry.type === 'group') {
            return entry.items.length > 0;
        }

        return true;
    });
});
</script>

<template>
    <aside
        class="shrink-0 h-[calc(100vh-3.5rem)] sticky top-14 overflow-y-auto overflow-x-hidden border-r bg-sidebar transition-all duration-300 flex flex-col"
        :class="collapsed ? 'w-14' : 'w-56'"
    >
        <nav class="flex flex-col gap-0.5 p-2 flex-1">
            <template v-for="entry in navEntries" :key="entry.label">

                <!-- Single link -->
                <Link
                    v-if="entry.type === 'link'"
                    :href="route((entry as any).routeName)"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-md text-sm transition-colors group"
                    :class="isActive((entry as any).path)
                        ? 'bg-sidebar-primary text-sidebar-primary-foreground font-medium'
                        : 'text-sidebar-foreground hover:bg-sidebar-accent hover:text-sidebar-accent-foreground'"
                    :title="collapsed ? entry.label : undefined"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" :d="(entry as any).icon" />
                    </svg>
                    <span v-if="!collapsed" class="truncate">{{ entry.label }}</span>
                </Link>

                <!-- Group -->
                <div v-else>
                    <button
                        class="w-full flex items-center gap-2.5 px-2.5 py-2 rounded-md text-sm transition-colors"
                        :class="[
                            isGroupActive((entry as any).items)
                                ? 'text-sidebar-foreground font-medium'
                                : 'text-sidebar-foreground/70 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground',
                            collapsed ? 'justify-center' : ''
                        ]"
                        :title="collapsed ? entry.label : undefined"
                        @click="!collapsed && toggleGroup(entry.label)"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" :d="(entry as any).icon" />
                        </svg>
                        <span v-if="!collapsed" class="flex-1 text-left truncate">{{ entry.label }}</span>
                        <svg v-if="!collapsed" class="w-3 h-3 shrink-0 transition-transform text-sidebar-foreground/40"
                            :class="isGroupExpanded(entry.label) ? 'rotate-180' : ''"
                            fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <!-- Group items -->
                    <Transition name="dropdown">
                        <div v-if="!collapsed && isGroupExpanded(entry.label)" class="mt-0.5 ml-4 border-l border-sidebar-border pl-2 flex flex-col gap-0.5">
                            <Link
                                v-for="item in (entry as any).items"
                                :key="item.routeName"
                                :href="route(item.routeName)"
                                class="flex items-center gap-2 px-2 py-1.5 rounded-md text-sm transition-colors"
                                :class="isActive(item.path)
                                    ? 'bg-sidebar-primary text-sidebar-primary-foreground font-medium'
                                    : 'text-sidebar-foreground/70 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground hover:text-sidebar-foreground'"
                            >
                                <svg 
                                v-if="!collapsed"
                                class="w-3 h-3 shrink-0 transition-all duration-300 ease-out text-sidebar-foreground/40"
                                fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"
                                :class="isGroupExpanded(entry.label) ? 'rotate-180' : 'rotate-0'"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" :d="item.icon" />
                                class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                    <path stroke-linecap="round" stroke-linejoin="round" :d="item.icon" />
                                </svg>
                                <span class="truncate">{{ item.label }}</span>
                            </Link>
                        </div>
                    </Transition>

                    <!-- Collapsed: show icons for group items as tooltips -->
                    <div v-if="collapsed" class="flex flex-col gap-0.5 mt-0.5">
                        <Link
                            v-for="item in (entry as any).items"
                            :key="item.routeName"
                            :href="route(item.routeName)"
                            class="flex items-center justify-center px-2.5 py-1.5 rounded-md transition-colors"
                            :class="isActive(item.path)
                                ? 'bg-sidebar-primary text-sidebar-primary-foreground'
                                : 'text-sidebar-foreground/50 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground'"
                            :title="item.label"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" :d="item.icon" />
                            </svg>
                        </Link>
                    </div>
                </div>

            </template>
        </nav>
    </aside>
</template>

<style scoped>
.dropdown-enter-active,
.dropdown-leave-active {
    transition:
        max-height 0.70s ease,
        opacity 0.70s ease,
        transform 0.70s ease;
    overflow: hidden;
}

.dropdown-enter-from,
.dropdown-leave-to {
    max-height: 0;
    opacity: 0;
    transform: translateY(-6px);
}

.dropdown-enter-to,
.dropdown-leave-from {
    max-height: 500px;
    opacity: 1;
    transform: translateY(0);
}
</style>