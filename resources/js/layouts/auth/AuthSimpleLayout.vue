<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Moon, Sun } from '@lucide/vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { useAppearance } from '@/composables/useAppearance';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();

const { resolvedAppearance, updateAppearance } = useAppearance();

function toggleTheme(): void {
    updateAppearance(resolvedAppearance.value === 'dark' ? 'light' : 'dark');
}
</script>

<template>
    <div
        class="dot-canvas flex min-h-svh flex-col justify-between bg-background p-6 text-foreground"
    >
        <header
            class="mx-auto flex w-full max-w-6xl items-center justify-between gap-4"
        >
            <Link
                :href="home()"
                class="inline-flex items-center gap-2 rounded-full border border-border bg-card px-3 py-1 text-xs font-medium text-muted-foreground transition-colors hover:text-foreground"
            >
                <span
                    class="size-2 rounded-full"
                    style="background-color: var(--brand-secondary)"
                    aria-hidden="true"
                />
                <span class="font-mono">RECOMENDA_THEME</span>
                <span class="inline-flex items-center gap-1" aria-hidden="true">
                    <span
                        class="size-3 rounded-xs border border-border"
                        style="background-color: var(--brand-primary)"
                    />
                    <span
                        class="size-3 rounded-xs border border-border"
                        style="background-color: var(--brand-secondary)"
                    />
                </span>
            </Link>

            <button
                type="button"
                @click="toggleTheme"
                class="inline-flex items-center gap-1.5 rounded-full border border-border bg-card px-3 py-1 text-xs font-medium text-muted-foreground transition-colors hover:text-foreground"
                aria-label="Alternar tema"
            >
                <Sun v-if="resolvedAppearance === 'dark'" class="size-3.5" />
                <Moon v-else class="size-3.5" />
                <span>{{
                    resolvedAppearance === 'dark' ? 'Modo claro' : 'Modo escuro'
                }}</span>
            </button>
        </header>

        <main class="my-auto flex w-full items-center justify-center py-6">
            <div
                class="w-full max-w-md rounded-md border border-border bg-card p-6"
            >
                <div class="mb-6 flex flex-col items-center gap-4 text-center">
                    <Link
                        :href="home()"
                        class="flex size-11 items-center justify-center rounded-md text-primary-foreground"
                        style="background-color: var(--brand-primary)"
                    >
                        <AppLogoIcon class="size-6" />
                    </Link>

                    <div class="space-y-1">
                        <span
                            class="block text-xs font-medium tracking-wide text-primary uppercase"
                        >
                            Recomenda NPS
                        </span>
                        <h1
                            class="font-display text-[22px] leading-7 font-semibold tracking-tight text-balance"
                        >
                            {{ title }}
                        </h1>
                        <p
                            class="text-[13px] text-pretty text-muted-foreground"
                        >
                            {{ description }}
                        </p>
                    </div>
                </div>

                <slot />
            </div>
        </main>

        <footer class="text-center text-[13px] text-muted-foreground">
            Recomenda • Plataforma aberta de NPS
        </footer>
    </div>
</template>

<style scoped>
.dot-canvas {
    background-image: radial-gradient(
        circle,
        rgba(115, 118, 134, 0.16) 1px,
        transparent 1px
    );
    background-size: 20px 20px;
}

:global(.dark) .dot-canvas {
    background-image: radial-gradient(
        circle,
        rgba(141, 144, 160, 0.14) 1px,
        transparent 1px
    );
}
</style>
