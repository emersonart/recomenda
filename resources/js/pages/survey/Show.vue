<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Check, Moon, Sun } from '@lucide/vue';
import { ref } from 'vue';
import { useAppearance } from '@/composables/useAppearance';
import { store as surveyStore } from '@/routes/survey';

type Attendant = {
    id: number;
    name: string;
    code: string | null;
};

const props = defineProps<{
    collector: {
        id: number;
        name: string;
        question: string;
        color: string;
        attendant_mode: 'none' | 'ask' | 'code' | 'fixed';
        token: string;
        organization_name: string;
    };
    attendants: Attendant[];
    preselectedAttendant: Attendant | null;
    source: string;
}>();

const submitted = ref(false);
const scores = [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10];
const { resolvedAppearance, updateAppearance } = useAppearance();

function toggleTheme(): void {
    updateAppearance(resolvedAppearance.value === 'dark' ? 'light' : 'dark');
}

const form = useForm<{
    score: number | null;
    attendant_id: number | null;
    comment: string;
    source: string;
}>({
    score: null,
    attendant_id: props.preselectedAttendant?.id ?? null,
    comment: '',
    source: props.source,
});

function handleAttendantChange(event: Event): void {
    const target = event.target as HTMLSelectElement;
    form.attendant_id = target.value ? Number(target.value) : null;
}

function submit(): void {
    if (form.processing || form.score === null) {
        return;
    }

    form.post(surveyStore(props.collector.token).url, {
        preserveScroll: true,
        onSuccess: () => {
            submitted.value = true;
        },
    });
}
</script>

<template>
    <Head :title="`${collector.organization_name} — Avaliação`" />

    <div
        class="dot-canvas flex min-h-screen flex-col justify-between bg-background p-6 text-foreground"
        :style="{ '--survey-accent': collector.color }"
    >
        <header
            class="mx-auto flex w-full max-w-4xl items-center justify-between gap-2 sm:justify-end"
        >
            <div
                class="inline-flex items-center gap-1.5 rounded-full border border-border bg-card px-2.5 py-1 text-xs font-medium text-muted-foreground sm:hidden"
            >
                <span
                    class="size-2 rounded-full"
                    style="background-color: var(--brand-secondary)"
                    aria-hidden="true"
                />
                <span>{{ collector.organization_name }}</span>
            </div>

            <button
                type="button"
                @click="toggleTheme"
                aria-label="Alternar tema claro e escuro"
                class="inline-flex items-center justify-center rounded border border-border bg-card p-2 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
            >
                <Sun v-if="resolvedAppearance === 'dark'" class="size-4" />
                <Moon v-else class="size-4" />
            </button>
        </header>

        <main class="flex w-full items-center justify-center py-6">
            <article
                class="flex w-full max-w-lg flex-col overflow-hidden rounded-lg border border-border bg-card"
            >
                <div
                    class="h-1 w-full"
                    :style="{ backgroundColor: 'var(--survey-accent)' }"
                    aria-hidden="true"
                />

                <div v-if="submitted" class="p-8 text-center sm:p-10">
                    <div
                        class="mx-auto flex size-14 items-center justify-center rounded-full text-white"
                        :style="{ backgroundColor: 'var(--survey-accent)' }"
                    >
                        <Check class="size-7" />
                    </div>

                    <h1
                        class="mt-5 font-display text-[22px] leading-7 font-semibold tracking-tight text-foreground"
                    >
                        Obrigado pela sua avaliação!
                    </h1>
                    <p class="mt-2 text-sm text-muted-foreground">
                        Sua opinião ajuda a {{ collector.organization_name }} a
                        melhorar o atendimento.
                    </p>
                </div>

                <form v-else @submit.prevent="submit" class="space-y-5 p-6">
                    <header class="flex flex-col gap-1">
                        <span
                            class="text-xs font-medium tracking-wide uppercase sm:hidden"
                            :style="{ color: 'var(--survey-accent)' }"
                        >
                            Avaliação rápida
                        </span>
                        <div class="hidden items-center gap-1.5 sm:inline-flex">
                            <span
                                class="size-2 rounded-full"
                                style="background-color: var(--brand-secondary)"
                                aria-hidden="true"
                            />
                            <span
                                class="text-xs font-medium text-muted-foreground"
                            >
                                {{ collector.organization_name }}
                            </span>
                        </div>
                        <h1
                            class="font-display text-[22px] leading-7 font-semibold tracking-tight text-balance text-foreground"
                        >
                            {{ collector.question }}
                        </h1>
                        <p
                            v-if="preselectedAttendant"
                            class="mt-1 inline-flex w-fit rounded border border-border bg-muted px-2.5 py-1 text-xs font-medium text-muted-foreground"
                        >
                            Atendimento: {{ preselectedAttendant.name }}
                        </p>
                    </header>

                    <div class="flex flex-col gap-2">
                        <div class="grid grid-cols-4 gap-1.5 sm:grid-cols-11">
                            <button
                                v-for="value in scores"
                                :key="value"
                                type="button"
                                @click="form.score = value"
                                :class="[
                                    'flex h-12 items-center justify-center rounded border font-display text-base font-semibold tabular-nums transition-colors duration-150 focus:outline-none sm:h-11 sm:text-sm',
                                    form.score === value
                                        ? 'border-transparent text-white'
                                        : 'border-border bg-muted text-foreground hover:border-primary',
                                ]"
                                :style="
                                    form.score === value
                                        ? {
                                              backgroundColor:
                                                  'var(--survey-accent)',
                                          }
                                        : undefined
                                "
                            >
                                {{ value }}
                            </button>
                        </div>

                        <div
                            class="flex items-center justify-between text-xs font-medium text-muted-foreground"
                        >
                            <span>0 — Nada provável</span>
                            <span>10 — Muito provável</span>
                        </div>
                    </div>

                    <div v-if="attendants.length > 0" class="grid gap-1.5">
                        <label
                            for="survey-attendant"
                            class="text-xs font-medium text-foreground"
                        >
                            Quem te atendeu? (opcional)
                        </label>
                        <select
                            id="survey-attendant"
                            :value="form.attendant_id ?? ''"
                            @change="handleAttendantChange"
                            class="h-10 w-full rounded border border-border bg-muted px-3 text-sm text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none"
                        >
                            <option value="">Prefiro não informar</option>
                            <option
                                v-for="attendant in attendants"
                                :key="attendant.id"
                                :value="attendant.id"
                            >
                                {{ attendant.name }}
                            </option>
                        </select>
                    </div>

                    <div class="grid gap-1.5">
                        <label
                            for="survey-comment"
                            class="text-xs font-medium text-foreground"
                        >
                            Quer deixar algum comentário? (opcional)
                        </label>
                        <textarea
                            id="survey-comment"
                            v-model="form.comment"
                            rows="3"
                            maxlength="1000"
                            placeholder="Conte rapidamente como foi sua experiência..."
                            class="w-full rounded border border-border bg-muted p-3 text-sm text-foreground placeholder:text-muted-foreground/60 focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none"
                        />
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing || form.score === null"
                        class="inline-flex h-11 w-full items-center justify-center rounded px-4 text-sm font-semibold text-white transition-opacity hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-45"
                        :style="{ backgroundColor: 'var(--survey-accent)' }"
                    >
                        {{
                            form.processing ? 'Enviando...' : 'Enviar avaliação'
                        }}
                    </button>
                </form>
            </article>
        </main>

        <footer
            class="w-full text-center text-xs font-medium text-muted-foreground"
        >
            Pesquisa via link · Recomenda NPS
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
