<script setup lang="ts">
import dayGridPlugin from '@fullcalendar/daygrid';
import interactionPlugin from '@fullcalendar/interaction';
import listPlugin from '@fullcalendar/list';
import timeGridPlugin from '@fullcalendar/timegrid';
import FullCalendar from '@fullcalendar/vue3';
import { Head } from '@inertiajs/vue3';
import { useForm } from '@inertiajs/vue3';
import { ref, onMounted, computed } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useRoute } from '@/composables/useRoute';
import AppLayout from '@/layouts/AppLayout.vue';

const route = useRoute();

const props = defineProps<{
    entities: Array<{ id: number; name: string }>;
    people:   Array<{ id: number; name: string }>;
    deals:    Array<{ id: number; title: string }>;
    users:    Array<{ id: number; name: string }>;
}>()

const mostrarModal  = ref(false);
const eventoAtual   = ref<any>(null);
const eventos       = ref<any[]>([]);
const filtroUser    = ref('');
const filtroTipo = ref('');
const filtroPesquisa = ref('');

async function carregarEventos() {
    const params = new URLSearchParams();

    if (filtroUser.value) {
        params.append('owner_id', filtroUser.value);
    }

    if (filtroTipo.value) {
        params.append('eventable_type', filtroTipo.value);
    }

    if (filtroPesquisa.value) {
        params.append('search', filtroPesquisa.value);
    }

    const res = await fetch(`/calendar/events?${params}`);
    eventos.value = await res.json();
}

onMounted(carregarEventos);

const form = useForm({
    title:          '',
    description:    '',
    start_at:       '',
    end_at:         '',
    location:       '',
    color:          '#3b82f6',
    all_day:        false,
    eventable_type: '',
    eventable_id:   '',
    owner_id:       props.users[0]?.id?.toString() ?? '',
});

const calendarOptions = ref({
    plugins:     [dayGridPlugin, timeGridPlugin, interactionPlugin, listPlugin],
    initialView: 'dayGridMonth',
    locale:      'pt',
    headerToolbar: {
        left:   'prev,next today',
        center: 'title',
        right:  'dayGridMonth,timeGridWeek,timeGridDay,listWeek',
    },
    editable:   true,
    selectable: true,
    events:     eventos,
    select(info: any) {
        form.reset();
        form.start_at = info.startStr;
        form.end_at   = info.endStr;
        form.owner_id = props.users[0]?.id?.toString() ?? '';
        eventoAtual.value = null;
        mostrarModal.value = true;
    },
    eventClick(info: any) {
        eventoAtual.value  = info.event;
        form.title         = info.event.title;
        form.start_at      = info.event.startStr;
        form.end_at        = info.event.endStr ?? '';
        form.description   = info.event.extendedProps.description ?? '';
        form.location      = info.event.extendedProps.location ?? '';
        form.color         = info.event.backgroundColor ?? '#3b82f6';
        mostrarModal.value = true;
    },
});

function submit() {
    if (eventoAtual.value) {
        form.put(route('calendar.update', eventoAtual.value.id), {
            onSuccess: () => {
                mostrarModal.value = false; carregarEventos();
            },
        });
    } else {
        form.post(route('calendar.store'), {
            onSuccess: () => {
                mostrarModal.value = false; carregarEventos();
            },
        });
    }
}

function eliminarEvento() {
    if (!eventoAtual.value) {
        return;
    }

    if (confirm('Remover este evento?')) {
        form.delete(route('calendar.destroy', eventoAtual.value.id), {
            onSuccess: () => {
                mostrarModal.value = false; carregarEventos();
            },
        });
    }
}

const eventableItems = computed(() => {
    switch (form.eventable_type) {
        case 'entity':
            return props.entities.map(e => ({
                id: e.id,
                label: e.name,
            }));

        case 'person':
            return props.people.map(p => ({
                id: p.id,
                label: p.name,
            }));

        case 'deal':
            return props.deals.map(d => ({
                id: d.id,
                label: d.title,
            }));

        default:
            return [];
    }
});

</script>

<template>
    <AppLayout>
        <Head title="Calendário" />
        <div class="p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h1 class="text-2xl font-semibold">Calendário</h1>
                <div class="flex gap-2">
                    <Input
                        v-model="filtroPesquisa"
                        placeholder="Pesquisar evento..."
                        @input="carregarEventos"
                    />
                    <select v-model="filtroUser" @change="carregarEventos"
                        class="rounded-md border border-input bg-background px-3 py-1.5 text-sm">
                        <option value="">Todos os utilizadores</option>
                        <option v-for="u in users" :key="u.id" :value="u.id.toString()">{{ u.name }}</option>
                    </select>
                    <select v-model="filtroTipo" @change="carregarEventos"
                        class="rounded-md border border-input bg-background px-3 py-1.5 text-sm">
                        <option value="">Todos os tipos</option>
                        <option value="entity">Empresa</option>
                        <option value="person">Pessoa</option>
                        <option value="deal">Negócio</option>
                    </select>
                </div>
            </div>

            <div class="max-w-4xl mx-auto">
                <FullCalendar :options="calendarOptions" />
            </div>
        </div>

        <!-- Modal -->
        <div v-if="mostrarModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
            <div class="bg-background rounded-lg p-6 w-full max-w-lg space-y-4 shadow-xl max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold">{{ eventoAtual ? 'Editar Evento' : 'Novo Evento' }}</h2>
                    <button @click="mostrarModal = false" class="text-muted-foreground hover:text-foreground">✕</button>
                </div>

                <form @submit.prevent="submit" class="space-y-4">
                    <div class="space-y-1">
                        <Label>Título *</Label>
                        <Input v-model="form.title" />
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <Label>Início *</Label>
                            <Input v-model="form.start_at" type="datetime-local" />
                        </div>
                        <div class="space-y-1">
                            <Label>Fim</Label>
                            <Input v-model="form.end_at" type="datetime-local" />
                        </div>
                    </div>
                    <div class="space-y-1">
                        <Label>Local</Label>
                        <Input v-model="form.location" />
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <Label>Cor</Label>
                            <input v-model="form.color" type="color"
                                class="h-10 w-full rounded border cursor-pointer" />
                        </div>
                        <div class="space-y-1">
                            <Label>Responsável</Label>
                            <select v-model="form.owner_id"
                                class="w-full rounded-md border border-input bg-background px-3 py-1.5 text-sm">
                                <option v-for="u in users" :key="u.id" :value="u.id.toString()">{{ u.name }}</option>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <Label>Associar a</Label>
                            <select
                                v-model="form.eventable_type"
                                class="w-full rounded-md border border-input bg-background px-3 py-1.5 text-sm"
                            >
                                <option value="">Nenhum</option>
                                <option value="entity">Empresa</option>
                                <option value="person">Pessoa</option>
                                <option value="deal">Negócio</option>
                            </select>
                        </div>
                        <div
                            v-if="form.eventable_type"
                            class="space-y-1"
                        >
                            <Label>
                                {{
                                    form.eventable_type === 'entity'
                                        ? 'Empresa'
                                        : form.eventable_type === 'person'
                                        ? 'Pessoa'
                                        : 'Negócio'
                                }}
                            </Label>

                            <select
                                v-model="form.eventable_id"
                                class="w-full rounded-md border border-input bg-background px-3 py-1.5 text-sm"
                            >
                                <option value="null">Selecionar...</option>

                                <option
                                    v-for="item in eventableItems"
                                    :key="item.id"
                                    :value="item.id.toString()"
                                >
                                    {{ item.label }}
                                </option>
                            </select>
                        </div>
                    </div>
                    <div class="space-y-1">
                        <Label>Descrição</Label>
                        <Textarea v-model="form.description" rows="3" />
                    </div>

                    <div class="flex justify-between">
                        <Button v-if="eventoAtual" type="button" variant="destructive"
                            class="cursor-pointer" @click="eliminarEvento">
                            Remover
                        </Button>
                        <div class="flex gap-2 ml-auto">
                            <Button type="button" variant="outline" class="cursor-pointer"
                                @click="mostrarModal = false">Cancelar</Button>
                            <Button type="submit" class="cursor-pointer" :disabled="form.processing">
                                Guardar
                            </Button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>