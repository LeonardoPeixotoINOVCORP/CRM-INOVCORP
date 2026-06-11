<script setup lang="ts">
import { useForm, Head, Link } from '@inertiajs/vue3';
import { reactive } from 'vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
    stages: Array<{ id: number; name: string }>;
    form?: {
        id: number; name: string; slug: string;
        fields: Array<{ name: string; label: string; type: string; required: boolean }>;
        success_message: string | null;
        default_stage_id: number | null;
        ativo: boolean;
    };
}>()

const isEditing = !!props.form;

const form = useForm({
    name:             props.form?.name ?? '',
    success_message:  props.form?.success_message ?? 'Obrigado! Entraremos em contacto em breve.',
    default_stage_id: props.form?.default_stage_id?.toString() ?? '',
    ativo:            Boolean(props.form?.ativo ?? true),
});

const fields = reactive<Array<{ name: string; label: string; type: string; required: boolean }>>(
    props.form?.fields ?? [
        { name: 'name',    label: 'Nome',     type: 'text',  required: true },
        { name: 'email',   label: 'Email',    type: 'email', required: true },
        { name: 'phone',   label: 'Telefone', type: 'tel',   required: false },
        { name: 'company', label: 'Empresa',  type: 'text',  required: false },
        { name: 'message', label: 'Mensagem', type: 'textarea', required: false },
    ]
);

function addField() {
    fields.push({ name: '', label: '', type: 'text', required: false });
}

function removeField(index: number) {
    fields.splice(index, 1);
}

function submit() {
    form.transform((data) => ({ ...data, fields }));

    if (isEditing) {
        form.put(route('lead-forms.update', props.form!.id));
    } else {
        form.post(route('lead-forms.store'));
    }
}
</script>

<template>
    <AppLayout>
        <Head :title="isEditing ? 'Editar Formulário' : 'Novo Formulário'" />
        <div class="p-6 max-w-3xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <h1 class="text-2xl font-semibold">
                    {{ isEditing ? 'Editar Formulário' : 'Novo Formulário' }}
                </h1>
                <Link :href="route('lead-forms.index')">
                    <Button variant="outline" class="cursor-pointer">Voltar</Button>
                </Link>
            </div>

            <form @submit.prevent="submit" class="space-y-6">
                <div class="space-y-1">
                    <Label>Nome *</Label>
                    <Input v-model="form.name" />
                    <p v-if="form.errors.name" class="text-sm text-destructive">{{ form.errors.name }}</p>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <Label>Fase padrão dos leads</Label>
                        <Select v-model="form.default_stage_id">
                            <SelectTrigger>
                                <SelectValue placeholder="Primeiro stage" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="null">— Primeiro stage —</SelectItem>
                                <SelectItem v-for="s in stages" :key="s.id" :value="s.id.toString()">
                                    {{ s.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="flex items-center gap-2 pt-6">
                        <Checkbox id="ativo" :model-value="form.ativo"
                            @update:modelValue="(val) => form.ativo = val === true" />
                        <Label for="ativo">Ativo</Label>
                    </div>
                </div>

                <!-- Campos -->
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <Label>Campos do Formulário</Label>
                        <Button type="button" variant="outline" size="sm" class="cursor-pointer"
                            @click="addField">
                            + Adicionar Campo
                        </Button>
                    </div>

                    <div class="rounded-md border overflow-hidden">
                        <table class="w-full text-sm">
                            <thead class="bg-muted">
                                <tr>
                                    <th class="text-left px-4 py-2">Nome interno</th>
                                    <th class="text-left px-4 py-2">Label</th>
                                    <th class="text-left px-4 py-2">Tipo</th>
                                    <th class="text-center px-4 py-2">Obrigatório</th>
                                    <th class="w-10"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <tr v-for="(field, index) in fields" :key="index">
                                    <td class="px-4 py-2">
                                        <Input v-model="field.name" placeholder="ex: email" class="h-8 text-sm" />
                                    </td>
                                    <td class="px-4 py-2">
                                        <Input v-model="field.label" placeholder="ex: Email" class="h-8 text-sm" />
                                    </td>
                                    <td class="px-4 py-2">
                                        <select v-model="field.type"
                                            class="h-8 w-full rounded-md border border-input bg-background px-2 text-sm">
                                            <option value="text">Texto</option>
                                            <option value="email">Email</option>
                                            <option value="tel">Telefone</option>
                                            <option value="textarea">Área de texto</option>
                                            <option value="number">Número</option>
                                        </select>
                                    </td>
                                    <td class="px-4 py-2 text-center">
                                        <Checkbox :model-value="field.required"
                                            @update:modelValue="(val) => field.required = val === true" />
                                    </td>
                                    <td class="px-4 py-2 text-center">
                                        <button type="button" class="text-destructive hover:text-destructive/80"
                                            @click="removeField(index)">✕</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="space-y-1">
                    <Label>Mensagem de sucesso</Label>
                    <Textarea v-model="form.success_message" rows="2" />
                </div>

                <Button type="submit" class="cursor-pointer" :disabled="form.processing">
                    {{ isEditing ? 'Guardar alterações' : 'Criar' }}
                </Button>
            </form>
        </div>
    </AppLayout>
</template>