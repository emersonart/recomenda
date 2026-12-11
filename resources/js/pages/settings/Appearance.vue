<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import Heading from '@/components/Heading.vue';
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
</script>

<template>
    <Head title="Configurações de aparência" />

    <h1 class="sr-only">Configurações de aparência</h1>

    <div class="space-y-6">
        <div class="space-y-4 rounded-lg border border-border bg-card p-6">
            <Heading
                variant="small"
                title="Tema da interface"
                description="Escolha entre modo claro, escuro ou automático do sistema"
            />
            <AppearanceTabs />
        </div>

        <div class="space-y-4 rounded-lg border border-border bg-card p-6">
            <Heading
                variant="small"
                title="Identidade visual (.env)"
                description="As cores da marca são definidas nas variáveis de ambiente da instância."
            />

            <div class="grid gap-3 sm:grid-cols-2">
                <div
                    class="flex items-center gap-3 rounded-md border border-border bg-background p-3"
                >
                    <span
                        class="size-7 shrink-0 rounded border border-border"
                        style="background-color: var(--brand-primary)"
                    />
                    <div class="min-w-0">
                        <p class="text-xs font-medium">Cor primária</p>
                        <p
                            class="truncate font-mono text-xs text-muted-foreground"
                        >
                            RECOMENDA_PRIMARY_COLOR
                        </p>
                    </div>
                </div>

                <div
                    class="flex items-center gap-3 rounded-md border border-border bg-background p-3"
                >
                    <span
                        class="size-7 shrink-0 rounded border border-border"
                        style="background-color: var(--brand-secondary)"
                    />
                    <div class="min-w-0">
                        <p class="text-xs font-medium">Cor secundária</p>
                        <p
                            class="truncate font-mono text-xs text-muted-foreground"
                        >
                            RECOMENDA_SECONDARY_COLOR
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
