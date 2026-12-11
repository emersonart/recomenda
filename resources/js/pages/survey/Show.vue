<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Check } from '@lucide/vue';
import { ref } from 'vue';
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
        class="flex min-h-screen flex-col items-center justify-center bg-muted/30 px-4 py-10 text-foreground"
        :style="{ '--survey-accent': collector.color }"
    >
        <div
            class="w-full max-w-xl overflow-hidden rounded-2xl border border-border bg-card shadow-xs"
        >
            <div
                class="h-1.5 w-full"
                :style="{ backgroundColor: 'var(--survey-accent)' }"
            />

            <div v-if="submitted" class="p-8 text-center sm:p-10">
                <div
                    class="mx-auto flex size-14 items-center justify-center rounded-full text-white"
                    :style="{ backgroundColor: 'var(--survey-accent)' }"
                >
                    <Check class="size-7" />
                </div>

                <h1 class="mt-5 text-2xl font-semibold tracking-tight">
                    Obrigado pela sua avaliação!
                </h1>
                <p class="mt-2 text-sm text-muted-foreground">
                    Sua opinião ajuda a {{ collector.organization_name }} a
                    melhorar o atendimento.
                </p>
            </div>

            <form v-else @submit.prevent="submit" class="space-y-6 p-6 sm:p-8">
                <div>
                    <p class="text-xs font-medium text-muted-foreground">
                        {{ collector.organization_name }}
                    </p>
                    <h1
                        class="mt-1 text-xl font-semibold tracking-tight sm:text-2xl"
                    >
                        {{ collector.question }}
                    </h1>
                    <p
                        v-if="preselectedAttendant"
                        class="mt-2 inline-flex rounded-md bg-muted px-2.5 py-1 text-xs text-muted-foreground"
                    >
                        Atendimento: {{ preselectedAttendant.name }}
                    </p>
                </div>

                <div>
                    <div class="grid grid-cols-6 gap-2 sm:grid-cols-11">
                        <button
                            v-for="value in scores"
                            :key="value"
                            type="button"
                            @click="form.score = value"
                            :class="[
                                'flex aspect-square items-center justify-center rounded-lg border text-sm font-semibold tabular-nums transition-all sm:text-base',
                                form.score === value
                                    ? 'border-transparent text-white shadow-xs'
                                    : 'border-border bg-background hover:border-foreground/40',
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
                        class="mt-2 flex justify-between text-xs text-muted-foreground"
                    >
                        <span>0 — Nada provável</span>
                        <span>10 — Muito provável</span>
                    </div>
                </div>

                <div v-if="attendants.length > 0" class="grid gap-2">
                    <label
                        for="survey-attendant"
                        class="text-sm font-medium text-foreground"
                    >
                        Quem te atendeu? (opcional)
                    </label>
                    <select
                        id="survey-attendant"
                        :value="form.attendant_id ?? ''"
                        @change="handleAttendantChange"
                        class="h-10 w-full rounded-lg border border-border bg-background px-3 text-sm text-foreground focus:ring-2 focus:ring-ring focus:outline-none"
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

                <div class="grid gap-2">
                    <label
                        for="survey-comment"
                        class="text-sm font-medium text-foreground"
                    >
                        Quer deixar algum comentário? (opcional)
                    </label>
                    <textarea
                        id="survey-comment"
                        v-model="form.comment"
                        rows="3"
                        maxlength="1000"
                        placeholder="Conte rapidamente como foi sua experiência..."
                        class="w-full rounded-lg border border-border bg-background p-3 text-sm text-foreground placeholder:text-muted-foreground focus:ring-2 focus:ring-ring focus:outline-none"
                    />
                </div>

                <button
                    type="submit"
                    :disabled="form.processing || form.score === null"
                    class="h-11 w-full rounded-lg text-sm font-semibold text-white transition-opacity hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-45"
                    :style="{ backgroundColor: 'var(--survey-accent)' }"
                >
                    {{ form.processing ? 'Enviando...' : 'Enviar avaliação' }}
                </button>
            </form>
        </div>
    </div>
</template>
