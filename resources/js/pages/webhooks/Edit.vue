<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Send } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    edit as webhooksEdit,
    test as webhooksTest,
    update as webhooksUpdate,
} from '@/routes/webhooks';

const props = defineProps<{
    detractor_webhook_url: string | null;
    has_secret: boolean;
}>();

const testing = ref(false);

const form = useForm({
    detractor_webhook_url: props.detractor_webhook_url ?? '',
    detractor_webhook_secret: '',
    clear_secret: false,
});

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Webhooks',
                href: webhooksEdit(),
            },
        ],
    },
});

function submit(): void {
    form.patch(webhooksUpdate().url, {
        preserveScroll: true,
        onSuccess: () => {
            form.detractor_webhook_secret = '';
            form.clear_secret = false;
        },
    });
}

function sendTest(): void {
    testing.value = true;
    router.post(
        webhooksTest().url,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                testing.value = false;
            },
        },
    );
}

const webhookUrlPlaceholder = 'https://seu-sistema.com.br/hooks/nps';

const samplePayload = JSON.stringify(
    {
        event: 'response.detractor',
        occurred_at: '2026-12-11T08:30:00-03:00',
        organization: { id: 1, name: 'Padaria Pão de Mel' },
        collector: { id: 1, name: 'Balcão Principal', type: 'kiosk' },
        attendant: { id: 2, name: 'Juliana Costa', code: 'JUL' },
        response: {
            id: 42,
            score: 4,
            comment: 'Fila grande.',
            source: 'kiosk',
        },
    },
    null,
    2,
);
</script>

<template>
    <Head title="Webhooks" />

    <div
        class="mx-auto flex w-full max-w-[1200px] flex-1 flex-col gap-6 p-4 md:p-6"
    >
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Webhooks</h1>
            <p class="text-sm text-muted-foreground">
                Receba uma notificação HTTP sempre que entrar uma avaliação de
                detrator (nota de 0 a 6).
            </p>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <form
                @submit.prevent="submit"
                class="space-y-5 rounded-lg border border-border bg-card p-6"
            >
                <div class="grid gap-2">
                    <Label for="webhook-url">URL do webhook</Label>
                    <Input
                        id="webhook-url"
                        type="url"
                        v-model="form.detractor_webhook_url"
                        :placeholder="webhookUrlPlaceholder"
                    />
                    <InputError :message="form.errors.detractor_webhook_url" />
                </div>

                <div class="grid gap-2">
                    <Label for="webhook-secret">
                        Segredo HMAC-SHA256 (opcional)
                    </Label>
                    <Input
                        id="webhook-secret"
                        type="password"
                        v-model="form.detractor_webhook_secret"
                        :placeholder="
                            has_secret
                                ? 'Segredo configurado (preencha para substituir)'
                                : 'Opcional para assinar o cabeçalho X-Recomenda-Signature'
                        "
                        autocomplete="new-password"
                    />
                    <InputError
                        :message="form.errors.detractor_webhook_secret"
                    />
                </div>

                <label
                    v-if="has_secret"
                    class="flex cursor-pointer items-center gap-2 text-sm text-muted-foreground"
                >
                    <input
                        type="checkbox"
                        v-model="form.clear_secret"
                        class="size-4 rounded border-border accent-primary"
                    />
                    Remover segredo atual
                </label>

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <Button type="submit" :disabled="form.processing">
                        Salvar
                    </Button>

                    <Button
                        v-if="detractor_webhook_url"
                        type="button"
                        variant="outline"
                        :disabled="testing"
                        @click="sendTest"
                    >
                        <Send class="size-3.5" />
                        {{ testing ? 'Enviando...' : 'Enviar teste' }}
                    </Button>
                </div>
            </form>

            <div class="space-y-3 rounded-lg border border-border bg-card p-6">
                <h2 class="text-sm font-semibold">Formato da requisição</h2>
                <p class="text-xs text-muted-foreground">
                    Enviado via
                    <code class="rounded bg-muted px-1.5 py-0.5 font-mono"
                        >POST</code
                    >
                    com
                    <code class="rounded bg-muted px-1.5 py-0.5 font-mono"
                        >X-Recomenda-Event: response.detractor</code
                    >. Se um segredo estiver configurado, o cabeçalho
                    <code class="rounded bg-muted px-1.5 py-0.5 font-mono"
                        >X-Recomenda-Signature</code
                    >
                    traz o HMAC-SHA256 em hexadecimal do corpo JSON.
                </p>

                <pre
                    class="overflow-x-auto rounded-lg border border-border bg-muted/40 p-3 font-mono text-xs leading-relaxed"
                ><code>{{ samplePayload }}</code></pre>
            </div>
        </div>
    </div>
</template>
