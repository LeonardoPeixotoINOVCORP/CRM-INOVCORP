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
    users: Array<{ id: number; name: string }>;
    entity?: {
        id: number; name: string; vat: string | null;
        email: string | null; phone: string | null;
        website: string | null; address: string | null;
        city: string | null; country: string | null;
        industry: string | null; status: string;
        notes: string | null; owner_id: number | null;
    };
}>()

const isEditing = !!props.entity;

const form = useForm({
    name:     props.entity?.name ?? '',
    vat:      props.entity?.vat ?? '',
    email:    props.entity?.email ?? '',
    phone:    props.entity?.phone ?? '',
    website:  props.entity?.website ?? '',
    address:  props.entity?.address ?? '',
    city:     props.entity?.city ?? '',
    country:  props.entity?.country ?? '',
    industry: props.entity?.industry ?? '',
    status:   props.entity?.status ?? 'active',
    notes:    props.entity?.notes ?? '',
    owner_id: props.entity?.owner_id?.toString() ?? 'null',
});

function submit() {
    form.transform((data) => ({
        ...data,
        owner_id: data.owner_id === 'null' ? null : data.owner_id,
    }));

    if (isEditing) {
        form.put(route('entities.update', props.entity!.id));
    } else {
        form.post(route('entities.store'));
    }
}
</script>

<template>
    <AppLayout>
        <Head :title="isEditing ? 'Editar Entidade' : 'Nova Entidade'" />
        <div class="p-6 max-w-3xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <h1 class="text-2xl font-semibold">{{ isEditing ? 'Editar Entidade' : 'Nova Entidade' }}</h1>
                <Link :href="route('entities.index')">
                    <Button variant="outline" class="cursor-pointer">Voltar</Button>
                </Link>
            </div>

            <form @submit.prevent="submit" class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <Label>Nome *</Label>
                        <Input v-model="form.name" />
                        <p v-if="form.errors.name" class="text-sm text-destructive">
                            {{ form.errors.name }}
                        </p>
                    </div>
                    <div class="space-y-1">
                        <Label>NIF</Label>
                        <Input v-model="form.vat" />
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
                        <Label>Website</Label>
                        <Input v-model="form.website" type="url" />
                    </div>
                    <div class="space-y-1">
                        <Label>Setor</Label>
                        <Input v-model="form.industry" />
                    </div>
                    <div class="space-y-1">
                        <Label>Cidade</Label>
                        <Input v-model="form.city" />
                    </div>
                    <div class="space-y-1">
                        <Label>País</Label>
                        <Input v-model="form.country" />
                    </div>
                </div>

                <div class="space-y-1">
                    <Label>Morada</Label>
                    <Input v-model="form.address" />
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <Label>Estado</Label>
                        <Select v-model="form.status">
                            <SelectTrigger><SelectValue /></SelectTrigger>
                            <SelectContent>
                                <SelectItem value="active">Ativo</SelectItem>
                                <SelectItem value="lead">Lead</SelectItem>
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
                            <p v-if="form.errors.owner_id" class="text-sm text-destructive">
                                {{ form.errors.owner_id }}
                            </p>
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