<script setup lang="ts">
import { ref } from 'vue';
import AppHeader from '@/components/AppHeader.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import { Toaster } from '@/components/ui/sonner';

const sidebarCollapsed = ref(false);
</script>

<template>
    <div class="min-h-screen flex flex-col bg-background">
        <AppHeader :sidebar-collapsed="sidebarCollapsed" @toggle-sidebar="sidebarCollapsed = !sidebarCollapsed" />

        <div class="flex flex-1 overflow-hidden">
            <AppSidebar :collapsed="sidebarCollapsed" />

            <main
                class="flex-1 overflow-y-auto overflow-x-hidden transition-all duration-300"
                :class="sidebarCollapsed ? 'ml-0' : ''"
            >
                <div class="p-6">
                    <slot />
                </div>
            </main>
        </div>

        <Toaster />
    </div>
</template>