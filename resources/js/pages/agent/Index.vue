<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { watch } from 'vue'
import { toast } from 'vue-sonner';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useRoute } from '@/composables/useRoute';
import AppLayout from '@/layouts/AppLayout.vue';

const route = useRoute();

const page = usePage();

watch(
  () => page.props.flash?.sucesso,
  (msg) => {
    if (msg) {
      toast.success(msg)
    }
  }
)

const props = defineProps<{
    suggestions: Array<{
        id: string;
        deal_id: number;
        deal_title: string;
        priority: 'high' | 'medium' | 'low';
        action_type: string;
        title: string;
        reason: string;
        description: string;
    }>;
}>()

const priorityConfig = {
    high:   { label: 'Alta',  variant: 'destructive' as const, icon: '🔴' },
    medium: { label: 'Média', variant: 'default' as const,     icon: '🟡' },
    low:    { label: 'Baixa', variant: 'secondary' as const,   icon: '🟢' },
};

const actionIcon: Record<string, string> = {
    call:    '📞',
    email:   '✉️',
    meeting: '🤝',
    task:    '✅',
};

function accept(suggestion: typeof props.suggestions[0]) {
    router.post(route('agent.accept'), {
        deal_id: suggestion.deal_id,
        type: suggestion.action_type,
        title: suggestion.title,
        description: suggestion.description,
    }, {
        preserveScroll: true,
    })
}

function dismiss(id: string) {
    router.post(route('agent.dismiss'), { id }, { preserveScroll: true });
}

function refresh() {
    router.post(route('agent.refresh'), {}, { preserveScroll: true });
}
</script>

<template>
    <AppLayout>
        <Head title="Agente Comercial AI" />
        <div class="p-6 space-y-6 max-w-4xl mx-auto">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-semibold">Agente Comercial AI</h1>
                    <p class="text-sm text-muted-foreground mt-1">
                        Sugestões inteligentes baseadas nos teus negócios
                    </p>
                </div>
                <Button variant="outline" class="cursor-pointer" @click="refresh">
                    Atualizar sugestões
                </Button>
            </div>

            <!-- Sem sugestões -->
            <div v-if="props.suggestions.length === 0"
                class="rounded-lg border p-12 text-center space-y-3">
                <div class="text-5xl">🎯</div>
                <p class="font-medium">Nenhuma sugestão de momento</p>
                <p class="text-sm text-muted-foreground">
                    O agente analisa os teus negócios periodicamente. Clica em "Atualizar sugestões" para gerar agora.
                </p>
                <Button class="cursor-pointer" @click="refresh">
                    Gerar sugestões agora
                </Button>
            </div>

            <!-- Lista de sugestões -->
            <div v-else class="space-y-4">
                <p class="text-sm text-muted-foreground">
                    {{ props.suggestions.length }} sugestões de ação de alto impacto
                </p>

                <div v-for="suggestion in props.suggestions" :key="suggestion.id"
                    class="rounded-lg border p-5 space-y-3 hover:border-primary/30 transition-colors">

                    <div class="flex items-start justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <span class="text-xl">{{ actionIcon[suggestion.action_type] ?? '📋' }}</span>
                            <div>
                                <p class="font-medium">{{ suggestion.title }}</p>
                                <p class="text-xs text-muted-foreground mt-0.5">
                                    Negócio:
                                    <a :href="`/deals/${suggestion.deal_id}`"
                                        class="text-primary hover:underline" target="_blank">
                                        {{ suggestion.deal_title }}
                                    </a>
                                </p>
                            </div>
                        </div>
                        <Badge :variant="priorityConfig[suggestion.priority]?.variant ?? 'secondary'">
                            {{ priorityConfig[suggestion.priority]?.icon }}
                            {{ priorityConfig[suggestion.priority]?.label ?? suggestion.priority }}
                        </Badge>
                    </div>

                    <!-- Razão -->
                    <div class="rounded-md bg-muted/50 px-3 py-2 text-xs text-muted-foreground flex items-start gap-2">
                        <span>💡</span>
                        <span>{{ suggestion.reason }}</span>
                    </div>

                    <!-- Descrição -->
                    <p class="text-sm text-muted-foreground">{{ suggestion.description }}</p>

                    <!-- Ações -->
                    <div class="flex gap-2 pt-1">
                        <Button size="sm" class="cursor-pointer" @click="accept(suggestion)">
                            Criar atividade
                        </Button>
                        <Button size="sm" variant="ghost" class="cursor-pointer text-muted-foreground"
                            @click="dismiss(suggestion.id)">
                            Arquivar
                        </Button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>