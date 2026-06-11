<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ref, onMounted, nextTick } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useRoute } from '@/composables/useRoute';
import AppLayout from '@/layouts/AppLayout.vue';

const route = useRoute();

interface Message {
    role: 'user' | 'assistant';
    content: string;
    loading?: boolean;
}

const messages    = ref<Message[]>([]);
const input       = ref('');
const sending     = ref(false);
const suggestions = ref<string[]>([]);
const messagesEnd = ref<HTMLDivElement | null>(null);

onMounted(async () => {
    await loadSuggestions();
    messages.value.push({
        role:    'assistant',
        content: 'Olá! Sou o teu assistente de CRM. Posso ajudar-te a consultar negócios, atividades, contactos e muito mais. O que precisas?',
    });
});

async function loadSuggestions() {
    try {
        const res  = await fetch(route('chat.suggestions'));
        const data = await res.json();
        suggestions.value = data.suggestions ?? [];
    } catch {
        suggestions.value = [
            'Quais os negócios em aberto?',
            'Quais as atividades para hoje?',
            'Qual o valor total do pipeline?',
            'Quais os negócios sem atividade recente?',
        ];
    }
}

async function sendMessage(text?: string) {
    const msg = text ?? input.value.trim();

    if (!msg || sending.value) {
        return
    }

    input.value   = '';
    sending.value = true;

    messages.value.push({ role: 'user', content: msg });

    const assistantMsg: Message = { role: 'assistant', content: '', loading: true };
    messages.value.push(assistantMsg);
    await scrollToBottom();

    try {
        const history = messages.value
            .slice(0, -1)
            .filter(m => !m.loading)
            .map(m => ({ role: m.role, content: m.content }));

        // 1. Resolve a intent (igual ao atual)
        const res = await fetch(route('chat.message'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrf(),
                'Accept': 'application/json',
            },
            body: JSON.stringify({ message: msg, history }),
        });

        const data = await res.json();
        const intentResult = data.message ?? '';

        assistantMsg.loading = false;

        // 2. Faz stream da resposta natural com base nos dados da intent
        await streamResponse(msg, intentResult, assistantMsg);

    } catch (error) {
        console.error(error);
        assistantMsg.content = 'Ocorreu um erro ao contactar o assistente.';
        assistantMsg.loading  = false;
    } finally {
        sending.value = false;
        await scrollToBottom();
    }
}

async function streamResponse(message: string, data: string, assistantMsg: Message) {
    const response = await fetch(route('chat.stream'), {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': getCsrf(),
        },
        body: JSON.stringify({ message, data }),
    });

    const reader  = response.body!.getReader();
    const decoder = new TextDecoder();

    while (true) {
        const { done, value } = await reader.read();

        if (done) {
            break;
        }

        for (const line of decoder.decode(value).split('\n')) {
            if (!line.startsWith('data: ')) {
                continue;
            }

            try {
                const parsed = JSON.parse(line.slice(6));
                assistantMsg.content += parsed.token;
                await scrollToBottom();
            } catch {}
        }
    }
}

function getCsrf(): string {
    return (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content ?? '';
}

async function scrollToBottom() {
    await nextTick();
    messagesEnd.value?.scrollIntoView({ behavior: 'smooth' });
}

// Converte [deal:123] em links clicáveis
function renderMessage(content: string): string {
    return content
        .replace(/\[deal:(\d+)\]/g, '<a href="/deals/$1" class="text-primary underline font-medium" target="_blank">Ver negócio #$1</a>')
        .replace(/\[entity:(\d+)\]/g, '<a href="/entities/$1" class="text-primary underline font-medium" target="_blank">Ver empresa #$1</a>')
        .replace(/\[person:(\d+)\]/g, '<a href="/people/$1" class="text-primary underline font-medium" target="_blank">Ver pessoa #$1</a>')
        .replace(/\n/g, '<br>');
}
</script>

<template>
    <AppLayout>
        <Head title="Chat CRM" />
        <div class="flex flex-col h-[calc(100vh-3.5rem)]">

            <!-- Header -->
            <div class="border-b px-6 py-3 flex items-center gap-3">
                <div class="w-8 h-8 rounded-full bg-primary flex items-center justify-center text-primary-foreground text-sm font-bold">
                    AI
                </div>
                <div>
                    <p class="font-medium text-sm">Assistente CRM</p>
                    <p class="text-xs text-muted-foreground">Powered by Groq</p>
                </div>
            </div>

            <!-- Mensagens -->
            <div class="flex-1 overflow-y-auto p-6 space-y-4">

                <div
                    v-for="(msg, index) in messages"
                    :key="index"
                    class="flex gap-3"
                    :class="msg.role === 'user' ? 'justify-end' : 'justify-start'"
                >
                    <!-- Avatar assistente -->
                    <div v-if="msg.role === 'assistant'"
                        class="w-8 h-8 rounded-full bg-primary flex items-center justify-center text-primary-foreground text-xs font-bold shrink-0 mt-1">
                        AI
                    </div>

                    <!-- Mensagem -->
                    <div
                        class="max-w-[70%] rounded-2xl px-4 py-3 text-sm"
                        :class="msg.role === 'user'
                            ? 'bg-primary text-primary-foreground rounded-tr-sm'
                            : 'bg-muted rounded-tl-sm'"
                    >
                        <!-- Loading -->
                        <div v-if="msg.loading" class="flex gap-1 py-1">
                            <div class="w-2 h-2 rounded-full bg-current animate-bounce" style="animation-delay: 0ms" />
                            <div class="w-2 h-2 rounded-full bg-current animate-bounce" style="animation-delay: 150ms" />
                            <div class="w-2 h-2 rounded-full bg-current animate-bounce" style="animation-delay: 300ms" />
                        </div>

                        <!-- Conteúdo -->
                        <div v-else v-html="renderMessage(msg.content)" />
                    </div>

                    <!-- Avatar utilizador -->
                    <div v-if="msg.role === 'user'"
                        class="w-8 h-8 rounded-full bg-secondary flex items-center justify-center text-xs font-bold shrink-0 mt-1">
                        Tu
                    </div>
                </div>

                <div ref="messagesEnd" />
            </div>

            <!-- Sugestões iniciais -->
            <div v-if="messages.length <= 1 && suggestions.length > 0"
                class="grid grid-cols-2 gap-2 max-w-2xl mx-auto p-4">
                <button
                    v-for="suggestion in suggestions"
                    :key="suggestion"
                    class="text-left rounded-lg border p-3 text-sm hover:bg-muted transition-colors"
                    @click="sendMessage(suggestion)"
                >
                    {{ suggestion }}
                </button>
            </div>

            <!-- Input -->
            <div class="border-t p-4">
                <div class="flex gap-2 max-w-4xl mx-auto">
                    <Input
                        v-model="input"
                        placeholder="Pergunta algo sobre os teus negócios..."
                        class="flex-1"
                        :disabled="sending"
                        @keyup.enter="sendMessage()"
                    />
                    <Button
                        class="cursor-pointer"
                        :disabled="sending || !input.trim()"
                        @click="sendMessage()"
                    >
                        {{ sending ? '...' : 'Enviar' }}
                    </Button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>