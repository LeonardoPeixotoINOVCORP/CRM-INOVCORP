<script setup lang="ts">
import { useForm, Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import { onMounted } from 'vue';

onMounted(() => {
    if (!document.getElementById('turnstile-script')) {
        const script = document.createElement('script');
        script.id = 'turnstile-script';
        script.src =
            'https://challenges.cloudflare.com/turnstile/v0/api.js';
        script.async = true;
        script.defer = true;
        document.head.appendChild(script);
    }
});

const props = defineProps<{
    form: {
        id: number;
        name: string;
        slug: string;
        fields: Array<{ name: string; label: string; type: string; required: boolean }>;
        success_message: string | null;
    };
}>()

const submitted  = ref(false);
const submitting = ref(false);
const erro       = ref('');

const siteKey = import.meta.env.VITE_TURNSTILE_SITE_KEY;

const formData = useForm(
    Object.fromEntries(
        props.form.fields.map(field => [field.name, ''])
    ) as Record<string, string>
);

async function submit() {
    submitting.value = true;
    erro.value = '';

    try {
        const token = (
            document.querySelector('[name="cf-turnstile-response"]')as HTMLInputElement)?.value;

        const payload = {
            ...formData.data(),
            turnstile_token: token,
        };

        if (!token) {
            erro.value = 'Confirma que não és um robô.';
            submitting.value = false;
           
            return;
        }
        
        const res = await fetch(`/f/${props.form.slug}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN':
                    (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content ?? '',
            },
            body: JSON.stringify(payload),
        });

        const data = await res.json();

        if (data.success) {
            submitted.value = true;
        } else {
            erro.value = 'Erro ao enviar. Tenta novamente.';
        }
    } catch {
        erro.value = 'Erro de ligação. Tenta novamente.';
    } finally {
        submitting.value = false;
    }
}

</script>

<template>
    <Head :title="form.name">
    </Head>
    

    <div class="min-h-screen bg-background flex items-center justify-center p-6">
        <div class="w-full max-w-lg space-y-6">

            <div v-if="submitted" class="text-center space-y-4 py-12">
                <div class="text-5xl">✓</div>
                <p class="text-xl font-medium">{{ form.success_message }}</p>
            </div>

            <div v-else class="rounded-lg border p-8 space-y-6">
                <h1 class="text-2xl font-bold">{{ form.name }}</h1>

                <p v-if="erro" class="text-sm text-destructive bg-destructive/10 rounded p-3">{{ erro }}</p>

                <form @submit.prevent="submit" class="space-y-4">
                    <div v-for="field in form.fields" :key="field.name" class="space-y-1">
                        <label class="block text-sm font-medium">
                            {{ field.label }}
                            <span v-if="field.required" class="text-destructive">*</span>
                        </label>

                        <textarea
                            v-if="field.type === 'textarea'"
                            v-model="formData[field.name]"
                            :required="field.required"
                            rows="4"
                            class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                        />
                        <input
                            v-else
                            v-model="formData[field.name]"
                            :type="field.type"
                            :required="field.required"
                            class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                        />
                    </div>

                    <div
                        class="cf-turnstile"
                        :data-sitekey="siteKey"
                    ></div>

                    <button
                        type="submit"
                        :disabled="submitting"
                        class="w-full rounded-md bg-primary text-primary-foreground px-4 py-2"
                    >
                        {{ submitting ? 'A enviar...' : 'Enviar' }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</template>