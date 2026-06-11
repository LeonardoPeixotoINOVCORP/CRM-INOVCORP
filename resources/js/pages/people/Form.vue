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
    entities: Array<{ id: number; name: string }>;
    users: Array<{ id: number; name: string }>;
    person?: {
        id: number; entity_id: number | null; name: string;
        email: string | null; phone: string | null;
        mobile: string | null; position: string | null;
        notes: string | null; status: string;
        owner_id: number | null;
    };
}>()

const isEditing = !!props.person;

const form = useForm({
    entity_id: props.person?.entity_id?.toString() ?? '',
    name:      props.person?.name ?? '',
    email:     props.person?.email ?? '',
    phone:     props.person?.phone ?? '',
    mobile:    props.person?.mobile ?? '',
    position:  props.person?.position ?? '',
    notes:     props.person?.notes ?? '',
    status:    props.person?.status ?? 'active',
    owner_id:  props.person?.owner_id?.toString() ?? '',
});

function submit() {
    if (isEditing) {
        form.put(route('people.update', props.person!.id));
    } else {
        form.post(route('people.store'));
    }
}
</script>

<template>
    <AppLayout>
        <Head :title="isEditing ? 'Editar Pessoa' : 'Nova Pessoa'" />
        <div class="p-6 max-w-3xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <h1 class="text-2xl font-semibold">{{ isEditing ? 'Editar Pessoa' : 'Nova Pessoa' }}</h1>
                <Link :href="route('people.index')">
                    <Button variant="outline" class="cursor-pointer">Voltar</Button>
                </Link>
            </div>

            <form @submit.prevent="submit" class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <Label>Nome *</Label>
                        <Input v-model="form.name" />
                        <p v-if="form.errors.name" class="text-sm text-destructive">{{ form.errors.name }}</p>
                    </div>
                    <div class="space-y-1">
                        <Label>Empresa</Label>
                        <Select v-model="form.entity_id">
                            <SelectTrigger><SelectValue placeholder="Selecionar empresa" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem value="none">— Nenhuma —</SelectItem>
                                <SelectItem v-for="e in entities" :key="e.id" :value="e.id.toString()">
                                    {{ e.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="space-y-1">
                        <Label>Email</Label>
                        <Input v-model="form.email" type="email" />
                    </div>
                    <div class="space-y-1">
                        <Label>Telefone</Label>
                        <Input v-model="form.phone" />
                    </div>
                    <div class="space-y-1">
                        <Label>Telemóvel</Label>
                        <Input v-model="form.mobile" />
                    </div>
                    <div class="space-y-1">
                        <Label>Cargo</Label>
                        <Input v-model="form.position" />
                    </div>
                    <div class="space-y-1">
                        <Label>Estado</Label>
                        <Select v-model="form.status">
                            <SelectTrigger><SelectValue /></SelectTrigger>
                            <SelectContent>
                                <SelectItem value="active">Ativo</SelectItem>
                                <SelectItem value="inactive">Inativo</SelectItem>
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