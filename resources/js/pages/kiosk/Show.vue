<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import {
    Check,
    Maximize2,
    Minimize2,
    Moon,
    RefreshCw,
    Sun,
    UserCheck,
    WifiOff,
} from '@lucide/vue';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { useAppearance } from '@/composables/useAppearance';
import { useOfflineQueue } from '@/composables/useOfflineQueue';

type Step = 'score' | 'attendant' | 'comment' | 'thanks';
type AttendantMode = 'none' | 'ask' | 'code' | 'fixed';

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
        attendant_mode: AttendantMode;
        fixed_attendant: Attendant | null;
        token: string;
        organization_name: string;
    };
    attendants: Attendant[];
}>();

const step = ref<Step>('score');
const isFullscreen = ref(false);
const shiftDialogOpen = ref(false);
const shiftCodeInput = ref('');
const shiftCodeError = ref('');
const shiftAttendant = ref<Attendant | null>(null);

const selectedScore = ref<number | null>(null);
const selectedAttendantId = ref<number | null>(null);
const comment = ref('');
const submitting = ref(false);
const submitError = ref('');
const savedOffline = ref(false);

const { resolvedAppearance, updateAppearance } = useAppearance();

function toggleTheme(): void {
    updateAppearance(resolvedAppearance.value === 'dark' ? 'light' : 'dark');
}

const { isOnline, syncing, pendingCount, sendOrQueue, flush } = useOfflineQueue(
    props.collector.token,
);

let idleTimer: number | null = null;
let resetTimer: number | null = null;
let wakeLock: WakeLockSentinel | null = null;

const scores = [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10];
const isLocked = computed(
    () =>
        props.collector.attendant_mode === 'code' &&
        shiftAttendant.value === null,
);
const shouldAskAttendant = computed(
    () =>
        props.collector.attendant_mode === 'ask' && props.attendants.length > 0,
);
const totalSteps = computed(() => (shouldAskAttendant.value ? 3 : 2));
const currentStepNumber = computed(() => {
    if (step.value === 'score') {
        return 1;
    }

    if (step.value === 'attendant') {
        return 2;
    }

    return totalSteps.value;
});
const storageKey = computed(
    () => `recomenda:kiosk:${props.collector.token}:attendant`,
);

function attendantInitials(name: string): string {
    const parts = name.trim().split(/\s+/).filter(Boolean);
    if (parts.length === 0) {
        return '?';
    }

    const first = parts[0][0] ?? '';
    const last = parts.length > 1 ? (parts[parts.length - 1][0] ?? '') : '';

    return `${first}${last}`.toUpperCase();
}

function clearTimers(): void {
    if (idleTimer !== null) {
        window.clearTimeout(idleTimer);
        idleTimer = null;
    }

    if (resetTimer !== null) {
        window.clearTimeout(resetTimer);
        resetTimer = null;
    }
}

function resetSurvey(): void {
    clearTimers();
    selectedScore.value = null;
    selectedAttendantId.value = null;
    comment.value = '';
    submitError.value = '';
    savedOffline.value = false;
    step.value = 'score';
}

function scheduleIdleReset(): void {
    if (idleTimer !== null) {
        window.clearTimeout(idleTimer);
        idleTimer = null;
    }

    if (step.value === 'attendant' || step.value === 'comment') {
        idleTimer = window.setTimeout(resetSurvey, 30_000);
    }
}

function selectScore(value: number): void {
    selectedScore.value = value;
    step.value = shouldAskAttendant.value ? 'attendant' : 'comment';
}

function selectAttendant(attendantId: number | null): void {
    selectedAttendantId.value = attendantId;
    step.value = 'comment';
}

function goBack(): void {
    if (step.value === 'comment') {
        step.value = shouldAskAttendant.value ? 'attendant' : 'score';
        return;
    }

    if (step.value === 'attendant') {
        step.value = 'score';
    }
}

async function submit(): Promise<void> {
    if (submitting.value || selectedScore.value === null) {
        return;
    }

    submitting.value = true;
    submitError.value = '';

    const attendantId =
        props.collector.attendant_mode === 'code'
            ? (shiftAttendant.value?.id ?? null)
            : selectedAttendantId.value;

    try {
        const result = await sendOrQueue({
            score: selectedScore.value,
            attendant_id: attendantId,
            comment: comment.value.trim() || null,
        });

        clearTimers();
        savedOffline.value = result.queued;
        step.value = 'thanks';
        resetTimer = window.setTimeout(resetSurvey, 4_000);
    } catch {
        submitError.value =
            'Não foi possível enviar a avaliação. Tente novamente.';
    } finally {
        submitting.value = false;
    }
}

function openShiftDialog(): void {
    shiftCodeInput.value = '';
    shiftCodeError.value = '';
    shiftDialogOpen.value = true;
}

function linkShiftAttendant(): void {
    const normalized = shiftCodeInput.value.trim().toUpperCase();

    if (!normalized) {
        shiftCodeError.value = 'Informe o código do atendente.';
        return;
    }

    const match = props.attendants.find(
        (item) => (item.code ?? '').toUpperCase() === normalized,
    );

    if (!match) {
        shiftCodeError.value = 'Código não encontrado para um atendente ativo.';
        return;
    }

    shiftAttendant.value = match;
    shiftCodeInput.value = '';
    shiftCodeError.value = '';
    sessionStorage.setItem(storageKey.value, String(match.id));
    shiftDialogOpen.value = false;
}

function clearShiftAttendant(): void {
    shiftAttendant.value = null;
    shiftCodeInput.value = '';
    shiftCodeError.value = '';
    sessionStorage.removeItem(storageKey.value);
    shiftDialogOpen.value = false;
    resetSurvey();
}

function scoreToneClass(value: number): string {
    if (value <= 6) {
        return 'hover:border-[#BA1A1A] hover:bg-[#BA1A1A]/10 focus-visible:ring-2 focus-visible:ring-[#BA1A1A] dark:hover:border-[#FFB4AB] dark:hover:bg-[#FFB4AB]/10 dark:focus-visible:ring-[#FFB4AB]';
    }

    if (value <= 8) {
        return 'hover:border-[#9A4D00] hover:bg-[#9A4D00]/10 focus-visible:ring-2 focus-visible:ring-[#9A4D00] dark:hover:border-[#FFB77C] dark:hover:bg-[#FFB77C]/10 dark:focus-visible:ring-[#FFB77C]';
    }

    return 'hover:border-[#006A61] hover:bg-[#006A61]/10 focus-visible:ring-2 focus-visible:ring-[#006A61] dark:hover:border-[#6BD8CB] dark:hover:bg-[#6BD8CB]/10 dark:focus-visible:ring-[#6BD8CB]';
}

function scoreBadgeClass(value: number | null): string {
    if (value === null) {
        return 'bg-muted text-muted-foreground';
    }

    if (value <= 6) {
        return 'bg-[#BA1A1A]/12 text-[#BA1A1A] dark:bg-[#FFB4AB]/15 dark:text-[#FFB4AB]';
    }

    if (value <= 8) {
        return 'bg-[#9A4D00]/12 text-[#9A4D00] dark:bg-[#FFB77C]/15 dark:text-[#FFB77C]';
    }

    return 'bg-[#006A61]/12 text-[#006A61] dark:bg-[#6BD8CB]/15 dark:text-[#6BD8CB]';
}

async function toggleFullscreen(): Promise<void> {
    if (!document.fullscreenElement) {
        await document.documentElement.requestFullscreen();
        return;
    }

    await document.exitFullscreen();
}

function syncFullscreenState(): void {
    isFullscreen.value = Boolean(document.fullscreenElement);
}

async function acquireWakeLock(): Promise<void> {
    if (!('wakeLock' in navigator)) {
        return;
    }

    try {
        wakeLock = await navigator.wakeLock.request('screen');
    } catch {
        // Alguns navegadores bloqueiam wakeLock sem interação prévia ou em abas ocultas.
    }
}

function handleVisibilityChange(): void {
    if (document.visibilityState === 'visible') {
        void acquireWakeLock();
    }
}

watch(step, () => {
    scheduleIdleReset();
});

onMounted(() => {
    if (props.collector.attendant_mode === 'code') {
        const storedId = Number(sessionStorage.getItem(storageKey.value));
        if (storedId > 0) {
            shiftAttendant.value =
                props.attendants.find((item) => item.id === storedId) ?? null;
        }
    }

    if ('serviceWorker' in navigator) {
        void navigator.serviceWorker.register('/sw.js').catch(() => {
            // Ignora falha de registro em ambientes sem HTTPS ou SW desabilitado.
        });
    }

    document.addEventListener('fullscreenchange', syncFullscreenState);
    document.addEventListener('visibilitychange', handleVisibilityChange);
    void acquireWakeLock();
});

onUnmounted(() => {
    clearTimers();
    document.removeEventListener('fullscreenchange', syncFullscreenState);
    document.removeEventListener('visibilitychange', handleVisibilityChange);

    if (wakeLock) {
        void wakeLock.release();
        wakeLock = null;
    }
});
</script>

<template>
    <Head :title="`${collector.organization_name} — Avaliação`" />

    <div
        class="flex min-h-screen flex-col bg-background text-foreground select-none"
        :style="{ '--kiosk-accent': collector.color }"
        @pointerdown="scheduleIdleReset"
        @keydown="scheduleIdleReset"
    >
        <div
            class="h-1 w-full"
            :style="{ backgroundColor: 'var(--kiosk-accent)' }"
            aria-hidden="true"
        />

        <header
            class="mx-auto flex w-full max-w-6xl flex-wrap items-center justify-between gap-3 px-6 py-4"
        >
            <div class="inline-flex items-center gap-2">
                <span
                    class="size-2.5 rounded-full"
                    style="background-color: var(--brand-secondary)"
                    aria-hidden="true"
                />
                <span class="text-sm font-semibold text-foreground">{{
                    collector.organization_name
                }}</span>
                <span class="text-xs text-muted-foreground"
                    >· {{ collector.name }}</span
                >
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span
                    v-if="!isOnline"
                    class="inline-flex items-center gap-1.5 rounded border border-amber-500/30 bg-amber-500/10 px-2.5 py-1.5 text-xs font-medium text-amber-700 dark:text-amber-300"
                >
                    <WifiOff class="size-3.5" />
                    Sem conexão
                </span>

                <button
                    v-if="pendingCount > 0"
                    type="button"
                    @click="flush"
                    :disabled="syncing || !isOnline"
                    class="inline-flex items-center gap-1.5 rounded border border-border bg-card px-2.5 py-1.5 text-xs font-medium text-foreground tabular-nums transition-colors hover:bg-muted disabled:opacity-60"
                    title="Sincronizar avaliações pendentes"
                >
                    <RefreshCw
                        class="size-3.5"
                        :class="{ 'animate-spin': syncing }"
                    />
                    {{ pendingCount }}
                    {{ pendingCount === 1 ? 'pendente' : 'pendentes' }}
                </button>

                <button
                    v-if="collector.attendant_mode === 'code' && shiftAttendant"
                    type="button"
                    @click="openShiftDialog"
                    class="inline-flex items-center gap-1.5 rounded border border-border bg-card px-3 py-1.5 text-xs font-medium text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                >
                    <UserCheck class="size-3.5" />
                    <span>
                        Atendente: {{ shiftAttendant.name }} ({{
                            shiftAttendant.code
                        }}) · Trocar
                    </span>
                </button>

                <button
                    type="button"
                    @click="toggleTheme"
                    aria-label="Alternar tema claro e escuro"
                    class="inline-flex items-center justify-center rounded border border-border bg-card p-2 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                >
                    <Sun v-if="resolvedAppearance === 'dark'" class="size-4" />
                    <Moon v-else class="size-4" />
                </button>

                <button
                    type="button"
                    @click="toggleFullscreen"
                    class="inline-flex items-center gap-1.5 rounded border border-border bg-card px-3 py-1.5 text-xs font-medium text-foreground transition-colors hover:bg-muted"
                >
                    <Minimize2 v-if="isFullscreen" class="size-4" />
                    <Maximize2 v-else class="size-4" />
                    {{ isFullscreen ? 'Sair da tela cheia' : 'Tela cheia' }}
                </button>
            </div>
        </header>

        <main class="flex flex-1 items-center justify-center p-6">
            <section
                v-if="isLocked"
                class="flex w-full max-w-sm flex-col items-center gap-5 rounded-lg border border-border bg-card p-6 text-center sm:p-8"
            >
                <div
                    class="flex size-12 items-center justify-center rounded-full"
                    :style="{
                        backgroundColor:
                            'color-mix(in srgb, var(--kiosk-accent) 12%, transparent)',
                        color: 'var(--kiosk-accent)',
                    }"
                    aria-hidden="true"
                >
                    <UserCheck class="size-6" />
                </div>

                <div class="space-y-1">
                    <h1
                        class="font-display text-[22px] leading-7 font-semibold tracking-tight text-foreground"
                    >
                        Totem aguardando atendente
                    </h1>
                    <p class="text-[13px] text-pretty text-muted-foreground">
                        Informe seu código curto para liberar as avaliações do
                        turno.
                    </p>
                </div>

                <form
                    @submit.prevent="linkShiftAttendant"
                    class="flex w-full flex-col gap-3"
                >
                    <input
                        v-model="shiftCodeInput"
                        type="text"
                        maxlength="12"
                        placeholder="EX.: JUL"
                        aria-label="Código curto do atendente"
                        autofocus
                        class="h-12 w-full rounded border border-border bg-muted px-3 text-center font-mono text-base tracking-widest text-foreground uppercase placeholder:text-muted-foreground/60 focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none"
                    />
                    <p
                        v-if="shiftCodeError"
                        class="text-xs font-medium text-destructive"
                    >
                        {{ shiftCodeError }}
                    </p>

                    <button
                        type="submit"
                        class="inline-flex h-11 w-full items-center justify-center rounded px-4 text-sm font-semibold text-white transition-opacity hover:opacity-90"
                        :style="{ backgroundColor: 'var(--kiosk-accent)' }"
                    >
                        Iniciar turno
                    </button>
                </form>
            </section>

            <section
                v-else-if="step === 'score'"
                class="flex w-full max-w-3xl flex-col items-center gap-6 rounded-lg border border-border bg-card p-6 text-center sm:p-8"
            >
                <header class="flex flex-col gap-1">
                    <span
                        class="text-xs font-medium tracking-wide uppercase"
                        :style="{ color: 'var(--kiosk-accent)' }"
                    >
                        Etapa 1 de {{ totalSteps }}
                    </span>
                    <h1
                        class="font-display text-2xl font-bold tracking-tight text-balance text-foreground sm:text-[28px] sm:leading-[34px]"
                    >
                        {{ collector.question }}
                    </h1>
                </header>

                <div class="flex w-full flex-col gap-3">
                    <div class="grid grid-cols-6 gap-2.5 lg:grid-cols-11">
                        <button
                            v-for="value in scores"
                            :key="value"
                            type="button"
                            @click="selectScore(value)"
                            :class="[
                                'flex h-16 items-center justify-center rounded-md border border-border bg-muted font-display text-lg font-semibold text-foreground tabular-nums transition-all duration-150 focus:outline-none active:scale-95 lg:h-14 lg:text-base',
                                value === 10 ? 'col-span-2 lg:col-span-1' : '',
                                scoreToneClass(value),
                            ]"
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
            </section>

            <section
                v-else-if="step === 'attendant'"
                class="flex w-full max-w-2xl flex-col items-center gap-6 rounded-lg border border-border bg-card p-6 text-center sm:p-8"
            >
                <header class="flex flex-col gap-1">
                    <span
                        class="text-xs font-medium tracking-wide uppercase"
                        :style="{ color: 'var(--kiosk-accent)' }"
                    >
                        Etapa 2 de {{ totalSteps }}
                    </span>
                    <h1
                        class="font-display text-2xl font-bold tracking-tight text-foreground sm:text-[28px] sm:leading-[34px]"
                    >
                        Quem te atendeu?
                    </h1>
                </header>

                <div
                    class="grid w-full grid-cols-1 gap-3 text-left sm:grid-cols-2"
                >
                    <button
                        v-for="attendant in attendants"
                        :key="attendant.id"
                        type="button"
                        @click="selectAttendant(attendant.id)"
                        class="flex items-center justify-between gap-3 rounded-md border border-border bg-muted p-4 transition-colors duration-150 hover:border-primary active:scale-[0.99]"
                    >
                        <div class="flex min-w-0 items-center gap-2.5">
                            <span
                                class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-primary/12 text-xs font-semibold text-primary"
                            >
                                {{ attendantInitials(attendant.name) }}
                            </span>
                            <span
                                class="truncate font-display text-base font-semibold text-foreground"
                            >
                                {{ attendant.name }}
                            </span>
                        </div>
                        <span
                            v-if="attendant.code"
                            class="shrink-0 rounded border border-border/60 bg-card px-2 py-0.5 font-mono text-xs font-medium text-muted-foreground"
                        >
                            {{ attendant.code }}
                        </span>
                    </button>
                </div>

                <div class="flex items-center justify-center gap-3 pt-1">
                    <button
                        type="button"
                        @click="goBack"
                        class="rounded border border-border bg-card px-4 py-2 text-sm font-semibold text-foreground transition-colors hover:bg-muted"
                    >
                        Voltar
                    </button>
                    <button
                        type="button"
                        @click="selectAttendant(null)"
                        class="rounded bg-muted px-4 py-2 text-sm font-semibold text-muted-foreground transition-colors hover:text-foreground"
                    >
                        Prefiro não informar
                    </button>
                </div>
            </section>

            <section
                v-else-if="step === 'comment'"
                class="flex w-full max-w-xl flex-col gap-5 rounded-lg border border-border bg-card p-6 sm:p-8"
            >
                <header class="flex flex-col items-center gap-2 text-center">
                    <span
                        class="text-xs font-medium tracking-wide uppercase"
                        :style="{ color: 'var(--kiosk-accent)' }"
                    >
                        Etapa {{ currentStepNumber }} de {{ totalSteps }}
                    </span>
                    <h1
                        class="font-display text-2xl font-bold tracking-tight text-foreground sm:text-[28px] sm:leading-[34px]"
                    >
                        Quer deixar algum comentário?
                    </h1>
                    <div
                        :class="[
                            'inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-medium',
                            scoreBadgeClass(selectedScore),
                        ]"
                    >
                        <span>Opcional · Nota selecionada:</span>
                        <span class="font-mono font-semibold tabular-nums">{{
                            selectedScore
                        }}</span>
                    </div>
                </header>

                <form @submit.prevent="submit" class="flex flex-col gap-4">
                    <textarea
                        v-model="comment"
                        rows="4"
                        maxlength="1000"
                        aria-label="Comentário opcional"
                        placeholder="Conte rapidamente como foi sua experiência..."
                        class="w-full rounded border border-border bg-muted p-3 text-sm text-foreground placeholder:text-muted-foreground/60 focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none"
                    />

                    <p
                        v-if="submitError"
                        class="text-sm font-medium text-destructive"
                    >
                        {{ submitError }}
                    </p>

                    <div class="flex items-center justify-between gap-3">
                        <button
                            type="button"
                            @click="goBack"
                            class="rounded border border-border bg-card px-4 py-2.5 text-sm font-semibold text-foreground transition-colors hover:bg-muted"
                        >
                            Voltar
                        </button>

                        <button
                            type="submit"
                            :disabled="submitting"
                            class="inline-flex items-center justify-center rounded px-5 py-2.5 text-sm font-semibold text-white transition-opacity hover:opacity-90 disabled:opacity-50"
                            :style="{ backgroundColor: 'var(--kiosk-accent)' }"
                        >
                            {{
                                submitting ? 'Enviando...' : 'Enviar avaliação'
                            }}
                        </button>
                    </div>
                </form>
            </section>

            <section
                v-else
                class="w-full max-w-md rounded-lg border border-border bg-card p-8 text-center"
            >
                <div
                    class="mx-auto flex size-14 items-center justify-center rounded-full text-white"
                    :style="{ backgroundColor: 'var(--kiosk-accent)' }"
                >
                    <Check class="size-7" />
                </div>

                <h1
                    class="mt-5 font-display text-2xl font-bold tracking-tight text-foreground sm:text-[28px] sm:leading-[34px]"
                >
                    Obrigado pela sua avaliação!
                </h1>
                <p class="mt-2 text-sm text-muted-foreground">
                    {{
                        savedOffline
                            ? 'Sem conexão no momento — avaliação salva no aparelho para envio automático.'
                            : 'A tela voltará ao início em instantes.'
                    }}
                </p>

                <button
                    type="button"
                    @click="resetSurvey"
                    class="mt-6 rounded border border-border bg-card px-4 py-2 text-sm font-semibold text-foreground transition-colors hover:bg-muted"
                >
                    Nova avaliação
                </button>
            </section>
        </main>

        <footer
            class="w-full py-4 text-center text-xs font-medium text-muted-foreground"
        >
            {{
                !isLocked && step === 'score'
                    ? 'Toque em uma nota para continuar'
                    : 'Recomenda • Modo Totem'
            }}
        </footer>

        <div
            v-if="shiftDialogOpen"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            @click.self="shiftDialogOpen = false"
        >
            <div
                class="w-full max-w-sm rounded-lg border border-border bg-card p-6 shadow-lg"
            >
                <h2
                    class="font-display text-base font-semibold text-foreground"
                >
                    Vincular atendente ao totem
                </h2>
                <p class="mt-1 text-xs text-muted-foreground">
                    Informe seu código curto para vincular as próximas
                    avaliações ao seu atendimento.
                </p>

                <form
                    @submit.prevent="linkShiftAttendant"
                    class="mt-4 space-y-3"
                >
                    <input
                        v-model="shiftCodeInput"
                        type="text"
                        maxlength="12"
                        placeholder="EX.: JUL"
                        autofocus
                        class="h-10 w-full rounded border border-border bg-muted px-3 font-mono text-sm tracking-widest text-foreground uppercase placeholder:text-muted-foreground/60 focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none"
                    />
                    <p
                        v-if="shiftCodeError"
                        class="text-xs font-medium text-destructive"
                    >
                        {{ shiftCodeError }}
                    </p>

                    <div class="flex items-center justify-between gap-2 pt-2">
                        <button
                            v-if="shiftAttendant"
                            type="button"
                            @click="clearShiftAttendant"
                            class="text-xs font-medium text-muted-foreground hover:text-foreground"
                        >
                            Sair do turno
                        </button>
                        <span v-else />

                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="shiftDialogOpen = false"
                                class="rounded border border-border bg-card px-3 py-1.5 text-xs font-semibold text-foreground transition-colors hover:bg-muted"
                            >
                                Cancelar
                            </button>
                            <button
                                type="submit"
                                class="rounded px-3 py-1.5 text-xs font-semibold text-white transition-opacity hover:opacity-90"
                                :style="{
                                    backgroundColor: 'var(--kiosk-accent)',
                                }"
                            >
                                Vincular
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
