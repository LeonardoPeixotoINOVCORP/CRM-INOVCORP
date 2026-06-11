<script setup lang="ts">
import { useForm, Head, Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select, SelectContent, SelectItem,
    SelectTrigger, SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { useRoute } from '@/composables/useRoute';
import AppLayout from '@/layouts/AppLayout.vue';

const route = useRoute();

const props = defineProps<{
    stages:   Array<{ id: number; name: string; color: string }>;
    entities: Array<{ id: number; name: string }>;
    people:   Array<{ id: number; name: string; entity_id: number | null }>;
    users:    Array<{ id: number; name: string }>;
    deal?: {
        id: number; title: string;
        entity_id: number | null; person_id: number | null;
        stage_id: number; owner_id: number | null;
        value: number; probability: number;
        expected_close_date: string | null;
        notes: string | null;
    };
}>()

const isEditing = !!props.deal;

const form = useForm({
    title:               props.deal?.title ?? '',
    entity_id:           props.deal?.entity_id?.toString() ?? '',
    person_id:           props.deal?.person_id?.toString() ?? '',
    stage_id:            props.deal?.stage_id?.toString() ?? props.stages[0]?.id?.toString() ?? '',
    owner_id:            props.deal?.owner_id?.toString() ?? '',
    value:               props.deal?.value ?? 0,
    probability:         props.deal?.probability ?? 50,
    expected_close_date: props.deal?.expected_close_date ?? '',
    notes:               props.deal?.notes ?? '',
});

function submit() {
    if (isEditing) {
        form.put(route('deals.update', props.deal!.id));
    } else {
        form.post(route('deals.store'));
    }
}
</script>

<template>
    <AppLayout>
        <Head :title="isEditing ? 'Editar Negócio' : 'Novo Negócio'" />
        <div class="p-6 max-w-3xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <h1 class="text-2xl font-semibold">{{ isEditing ? 'Editar Negócio' : 'Novo Negócio' }}</h1>
                <Link :href="route('deals.index')">
                    <Button variant="outline" class="cursor-pointer">Voltar</Button>
                </Link>
            </div>

            <form @submit.prevent="submit" class="space-y-4">
                <div class="space-y-1">
                    <Label>Título *</Label>
                    <Input v-model="form.title" />
                    <p v-if="form.errors.title" class="text-sm text-destructive">{{ form.errors.title }}</p>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <Label>Empresa</Label>
                        <Select v-model="form.entity_id">
                            <SelectTrigger><SelectValue placeholder="Selecionar empresa" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem value="null">— Nenhuma —</SelectItem>
                                <SelectItem v-for="e in entities" :key="e.id" :value="e.id.toString()">
                                    {{ e.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="space-y-1">
                        <Label>Pessoa</Label>
                        <Select v-model="form.person_id">
                            <SelectTrigger><SelectValue placeholder="Selecionar pessoa" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem value="null">— Nenhuma —</SelectItem>
                                <SelectItem v-for="p in people" :key="p.id" :value="p.id.toString()">
                                    {{ p.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="space-y-1">
                        <Label>Fase *</Label>
                        <Select v-model="form.stage_id">
                            <SelectTrigger><SelectValue /></SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="s in stages" :key="s.id" :value="s.id.toString()">
                                    {{ s.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="space-y-1">
                        <Label>Responsável</Label>
                        <Select v-model="form.owner_id">
                            <SelectTrigger><SelectValue placeholder="Selecionar" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem value="null">— Nenhum —</SelectItem>
                                <SelectItem v-for="u in users" :key="u.id" :value="u.id.toString()">
                                    {{ u.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="space-y-1">
                        <Label>Valor</Label>
                        <Input v-model.number="form.value" type="number" step="0.01" min="0" />
                    </div>
                    <div class="space-y-1">
                        <Label>Probabilidade (%)</Label>
                        <Input v-model.number="form.probability" type="number" min="0" max="100" />
                    </div>
                    <div class="space-y-1 col-span-2">
                        <Label>Data de fecho prevista</Label>
                        <Input v-model="form.expected_close_date" type="date" />
                    </div>
                </div>

                <div class="space-y-1">
                    <Label>Notas</Label>
                    <Textarea v-model="form.notes" rows="3" />
                </div>

                <Button type="submit" class="cursor-pointer" :disabled="form.processing">
                    {{ isEditing ? 'Guardar alterações' : 'Criar' }}
                </Button>
            </form>
        </div>
    </AppLayout>
</template>