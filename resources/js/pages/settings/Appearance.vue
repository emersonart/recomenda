<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Monitor, Moon, Sun } from '@lucide/vue';
import { useAppearance, type Appearance } from '@/composables/useAppearance';
import { edit } from '@/routes/appearance';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Configurações de aparência',
                href: edit(),
            },
        ],
    },
});

const { appearance, updateAppearance } = useAppearance();

const modeOptions: Array<{
    value: Appearance;
    label: string;
    description: string;
    icon: typeof Sun;
}> = [
    {
        value: 'light',
        label: 'Claro',
        description: 'Superfícies claras',
        icon: Sun,
    },
    {
        value: 'dark',
        label: 'Escuro',
        description: 'Neutros profundos',
        icon: Moon,
    },
    {
        value: 'system',
        label: 'Sistema',
        description: 'Segue o dispositivo',
        icon: Monitor,
    },
];

const envSnippet = [
    'RECOMENDA_PRIMARY_COLOR=#2563EB',
    'RECOMENDA_SECONDARY_COLOR=#0D9488',
    'RECOMENDA_DEFAULT_THEME=system',
].join('\n');
</script>

<template>
    <Head title="Configurações de aparência" />

    <h1 class="sr-only">Configurações de aparência</h1>

    <article
        class="flex flex-col gap-4 rounded-md border border-border bg-card p-5"
    >
        <header class="flex flex-col gap-1">
            <h2 class="font-display text-base font-semibold text-foreground">
                Tema da interface
            </h2>
            <p class="text-[13px] text-muted-foreground">
                Escolha entre modo claro, escuro ou automático conforme o
                sistema operacional.
            </p>
        </header>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <button
                v-for="option in modeOptions"
                :key="option.value"
                type="button"
                @click="updateAppearance(option.value)"
                :class="[
                    'flex items-center gap-3 rounded-md border p-4 text-left transition-colors duration-150',
                    appearance === option.value
                        ? 'border-primary bg-primary/5 dark:bg-primary/15'
                        : 'border-border bg-card hover:bg-muted/50',
                ]"
            >
                <component
                    :is="option.icon"
                    :class="[
                        'size-4 shrink-0',
                        appearance === option.value
                            ? 'text-primary'
                            : 'text-muted-foreground',
                    ]"
                    aria-hidden="true"
                />
                <div>
                    <p class="text-sm font-semibold text-foreground">
                        {{ option.label }}
                    </p>
                    <p class="text-[13px] text-muted-foreground">
                        {{ option.description }}
                    </p>
                </div>
            </button>
        </div>
    </article>

    <article
        class="flex flex-col gap-4 rounded-md border border-border bg-card p-5"
    >
        <header class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-col gap-1">
                <h2
                    class="font-display text-base font-semibold text-foreground"
                >
                    Cores ativas via .env
                </h2>
                <p class="text-[13px] text-muted-foreground">
                    Apenas duas variáveis no arquivo de ambiente geram os tokens
                    claro e escuro da instância.
                </p>
            </div>
            <span
                class="rounded-full bg-[#86F2E4]/60 px-2.5 py-0.5 text-xs font-medium text-[#006A61] dark:bg-[#29A195]/25 dark:text-[#6BD8CB]"
            >
                Configurado no servidor
            </span>
        </header>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div
                class="flex items-center gap-3 rounded border border-border p-3"
            >
                <span
                    class="size-10 shrink-0 rounded"
                    style="background-color: var(--brand-primary)"
                    aria-hidden="true"
                />
                <div class="flex min-w-0 flex-col">
                    <span
                        class="truncate font-mono text-xs font-medium text-foreground"
                    >
                        RECOMENDA_PRIMARY_COLOR
                    </span>
                    <span class="text-[13px] text-muted-foreground">
                        Ações principais, foco e links
                    </span>
                </div>
            </div>

            <div
                class="flex items-center gap-3 rounded border border-border p-3"
            >
                <span
                    class="size-10 shrink-0 rounded"
                    style="background-color: var(--brand-secondary)"
                    aria-hidden="true"
                />
                <div class="flex min-w-0 flex-col">
                    <span
                        class="truncate font-mono text-xs font-medium text-foreground"
                    >
                        RECOMENDA_SECONDARY_COLOR
                    </span>
                    <span class="text-[13px] text-muted-foreground">
                        Promotores, status ativo e destaques
                    </span>
                </div>
            </div>
        </div>

        <pre
            class="overflow-x-auto rounded bg-muted p-4 font-mono text-xs leading-relaxed text-foreground"
        ><code>{{ envSnippet }}</code></pre>
    </article>
</template>
