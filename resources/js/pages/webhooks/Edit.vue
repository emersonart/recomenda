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

    <div class="flex flex-col gap-6">
        <section class="flex flex-col gap-1">
            <h1
                class="font-display text-[22px] leading-7 font-bold tracking-tight text-foreground md:text-[28px] md:leading-[34px]"
            >
                Webhooks
            </h1>
            <p class="text-[13px] text-muted-foreground">
                Receba uma notificação HTTP em tempo real sempre que entrar uma
                avaliação de detrator (nota de 0 a 6).
            </p>
        </section>

        <section class="grid grid-cols-1 items-start gap-4 lg:grid-cols-12">
            <article
                class="flex flex-col gap-4 rounded-md border border-border bg-card p-5 lg:col-span-6"
            >
                <header class="flex flex-col gap-1">
                    <h2
                        class="font-display text-base font-semibold text-foreground"
                    >
                        Destino da notificação
                    </h2>
                    <p class="text-[13px] text-muted-foreground">
                        Configure a URL que receberá o evento POST e uma chave
                        secreta opcional.
                    </p>
                </header>

                <form @submit.prevent="submit" class="flex flex-col gap-4">
                    <div class="grid gap-1.5">
                        <Label for="webhook-url" class="text-xs"
                            >URL do webhook</Label
                        >
                        <Input
                            id="webhook-url"
                            type="url"
                            v-model="form.detractor_webhook_url"
                            :placeholder="webhookUrlPlaceholder"
                            class="rounded"
                        />
                        <InputError
                            :message="form.errors.detractor_webhook_url"
                        />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="webhook-secret" class="text-xs">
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
                            class="rounded"
                        />
                        <InputError
                            :message="form.errors.detractor_webhook_secret"
                        />
                    </div>

                    <label
                        v-if="has_secret"
                        class="flex cursor-pointer items-center gap-2 text-xs font-medium text-muted-foreground"
                    >
                        <input
                            type="checkbox"
                            v-model="form.clear_secret"
                            class="size-4 rounded-xs border-border accent-primary"
                        />
                        Remover segredo atual
                    </label>

                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <Button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded font-semibold"
                        >
                            Salvar webhook
                        </Button>

                        <Button
                            v-if="detractor_webhook_url"
                            type="button"
                            variant="outline"
                            :disabled="testing"
                            @click="sendTest"
                            class="rounded font-semibold"
                        >
                            <Send class="size-3.5" />
                            {{ testing ? 'Enviando...' : 'Enviar teste' }}
                        </Button>
                    </div>
                </form>
            </article>

            <article
                class="flex flex-col gap-3 rounded-md border border-border bg-card p-5 lg:col-span-6"
            >
                <header class="flex items-center justify-between gap-2">
                    <h2
                        class="font-display text-base font-semibold text-foreground"
                    >
                        Formato da requisição
                    </h2>
                    <span
                        class="rounded bg-muted px-2 py-1 font-mono text-xs font-medium text-primary"
                    >
                        POST JSON
                    </span>
                </header>
                <p class="text-[13px] text-muted-foreground">
                    Enviado com
                    <code class="font-mono text-xs text-foreground"
                        >X-Recomenda-Event: response.detractor</code
                    >
                    e assinatura HMAC opcional em
                    <code class="font-mono text-xs text-foreground"
                        >X-Recomenda-Signature</code
                    >.
                </p>

                <pre
                    class="overflow-x-auto rounded bg-muted p-4 font-mono text-xs leading-relaxed text-foreground"
                ><code>{{ samplePayload }}</code></pre>
            </article>
        </section>
    </div>
</template>
