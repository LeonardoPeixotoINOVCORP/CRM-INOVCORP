<script setup lang="ts">
import { useForm, Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select, SelectContent, SelectItem,
    SelectTrigger, SelectValue,
} from '@/components/ui/select';
import { useRoute } from '@/composables/useRoute';
import AppLayout from '@/layouts/AppLayout.vue';

const route = useRoute();

const props = defineProps<{
    stages: Array<{ id: number; name: string }>;
    rule?: {
        id: number; name: string; trigger: string;
        trigger_days: number | null; action: string;
        action_config: Record<string, any> | null;
        ativo: boolean;
    };
}>()

const isEditing = !!props.rule;

const form = useForm({
    name:          props.rule?.name ?? '',
    trigger:       props.rule?.trigger ?? 'no_activity',
    trigger_days:  props.rule?.trigger_days ?? 7,
    action:        props.rule?.action ?? 'create_activity',
    action_config: {
        type:  props.rule?.action_config?.type ?? 'task',
        title: props.rule?.action_config?.title ?? '',
    },
    ativo: Boolean(props.rule?.ativo ?? true),
});

const mostraDias = computed(() =>
    form.trigger === 'no_activity'
);

function submit() {
    if (isEditing) {
        form.put(route('automations.update', props.rule!.id));
    } else {
        form.post(route('automations.store'));
    }
}
</script>

<template>
    <AppLayout>
        <Head :title="isEditing ? 'Editar Automatização' : 'Nova Automatização'" />
        <div class="p-6 max-w-2xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <h1 class="text-2xl font-semibold">
                    {{ isEditing ? 'Editar Automatização' : 'Nova Automatização' }}
                </h1>
                <Link :href="route('automations.index')">
                    <Button variant="outline" class="cursor-pointer">Voltar</Button>
                </Link>
            </div>

            <form @submit.prevent="submit" class="space-y-6">

                <div class="space-y-1">
                    <Label>Nome *</Label>
                    <Input v-model="form.name" placeholder="ex: Negócio parado há 7 dias" />
                    <p v-if="form.errors.name" class="text-sm text-destructive">{{ form.errors.name }}</p>
                </div>

                <!-- Gatilho -->
                <div class="rounded-lg border p-4 space-y-4">
                    <h2 class="font-medium text-sm">Quando acontece</h2>

                    <div class="space-y-1">
                        <Label>Gatilho</Label>
                        <Select v-model="form.trigger">
                            <SelectTrigger><SelectValue /></SelectTrigger>
                            <SelectContent>
                                <SelectItem value="no_activity">Negócio sem atividade</SelectItem>
                                <SelectItem value="deal_created">Negócio criado</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div v-if="mostraDias" class="space-y-1">
                        <Label>Número de dias sem atividade</Label>
                        <Input v-model.number="form.trigger_days" type="number" min="1" class="w-32" />
                    </div>
                </div>

                <!-- Ação -->
                <div class="rounded-lg border p-4 space-y-4">
                    <h2 class="font-medium text-sm">O que fazer</h2>

                    <div class="space-y-1">
                        <Label>Ação</Label>
                        <Select v-model="form.action">
                            <SelectTrigger><SelectValue /></SelectTrigger>
                            <SelectContent>
                                <SelectItem value="create_activity">Criar atividade</SelectItem>
                                <SelectItem value="send_notification">Enviar notificação</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div v-if="form.action === 'create_activity'" class="space-y-3">
                        <div class="space-y-1">
                            <Label>Tipo de atividade</Label>
                            <Select v-model="form.action_config.type">
                                <SelectTrigger><SelectValue /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="call">Chamada</SelectItem>
                                    <SelectItem value="email">Email</SelectItem>
                                    <SelectItem value="meeting">Reunião</SelectItem>
                                    <SelectItem value="task">Tarefa</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="space-y-1">
                            <Label>Título da atividade</Label>
                            <Input v-model="form.action_config.title"
                                placeholder="Deixa em branco para usar título automático" />
                            <p class="text-xs text-muted-foreground">
                                Podes usar {deal} para inserir o nome do negócio.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <Checkbox id="ativo" :model-value="form.ativo"
                        @update:modelValue="(val) => form.ativo = val === true" />
                    <Label for="ativo">Ativo</Label>
                </div>

                <Button type="submit" class="cursor-pointer" :disabled="form.processing">
                    {{ isEditing ? 'Guardar alterações' : 'Criar' }}
                </Button>
            </form>
        </div>
    </AppLayout>
</template>