<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import {
    Check,
    Maximize2,
    Minimize2,
    RefreshCw,
    UserCheck,
    WifiOff,
} from '@lucide/vue';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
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
const storageKey = computed(
    () => `recomenda:kiosk:${props.collector.token}:attendant`,
);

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
        return 'hover:border-rose-500 hover:bg-rose-500/10 focus-visible:ring-rose-500';
    }

    if (value <= 8) {
        return 'hover:border-amber-500 hover:bg-amber-500/10 focus-visible:ring-amber-500';
    }

    return 'hover:border-emerald-500 hover:bg-emerald-500/10 focus-visible:ring-emerald-500';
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
            class="h-1.5 w-full"
            :style="{ backgroundColor: 'var(--kiosk-accent)' }"
        />

        <header
            class="flex flex-wrap items-center justify-between gap-2 px-6 py-4 text-sm text-muted-foreground"
        >
            <div class="flex items-center gap-2">
                <span class="font-medium text-foreground">{{
                    collector.organization_name
                }}</span>
                <span>·</span>
                <span>{{ collector.name }}</span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span
                    v-if="!isOnline"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-amber-500/30 bg-amber-500/10 px-2.5 py-1 text-xs font-medium text-amber-700 dark:text-amber-300"
                >
                    <WifiOff class="size-3.5" />
                    Sem conexão
                </span>

                <button
                    v-if="pendingCount > 0"
                    type="button"
                    @click="flush"
                    :disabled="syncing || !isOnline"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-border px-2.5 py-1 text-xs font-medium text-foreground tabular-nums hover:bg-muted disabled:opacity-60"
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
                    class="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-1.5 text-xs font-medium text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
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
                    @click="toggleFullscreen"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-1.5 text-xs font-medium text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                >
                    <Minimize2 v-if="isFullscreen" class="size-3.5" />
                    <Maximize2 v-else class="size-3.5" />
                    {{ isFullscreen ? 'Sair da tela cheia' : 'Tela cheia' }}
                </button>
            </div>
        </header>

        <main class="flex flex-1 items-center justify-center px-6 py-8">
            <section
                v-if="isLocked"
                class="w-full max-w-sm rounded-2xl border border-border bg-card p-6 text-center shadow-xs sm:p-8"
            >
                <div
                    class="mx-auto flex size-12 items-center justify-center rounded-full text-white"
                    :style="{ backgroundColor: 'var(--kiosk-accent)' }"
                >
                    <UserCheck class="size-6" />
                </div>

                <h1 class="mt-4 text-xl font-semibold tracking-tight">
                    Totem aguardando atendente
                </h1>
                <p class="mt-1.5 text-sm text-muted-foreground">
                    Informe seu código curto para liberar as avaliações.
                </p>

                <form
                    @submit.prevent="linkShiftAttendant"
                    class="mt-6 space-y-3"
                >
                    <input
                        v-model="shiftCodeInput"
                        type="text"
                        placeholder="Ex.: JUL"
                        autofocus
                        class="h-11 w-full rounded-xl border border-border bg-background px-4 text-center font-mono text-base uppercase focus:ring-2 focus:ring-ring focus:outline-none"
                    />
                    <p
                        v-if="shiftCodeError"
                        class="text-xs font-medium text-rose-600"
                    >
                        {{ shiftCodeError }}
                    </p>

                    <button
                        type="submit"
                        class="h-11 w-full rounded-xl text-sm font-semibold text-white transition-opacity hover:opacity-90"
                        :style="{ backgroundColor: 'var(--kiosk-accent)' }"
                    >
                        Iniciar turno
                    </button>
                </form>
            </section>

            <section
                v-else-if="step === 'score'"
                class="w-full max-w-4xl text-center"
            >
                <h1 class="text-2xl font-semibold tracking-tight sm:text-4xl">
                    {{ collector.question }}
                </h1>

                <div
                    class="mt-10 grid grid-cols-6 gap-2.5 sm:grid-cols-11 sm:gap-3"
                >
                    <button
                        v-for="value in scores"
                        :key="value"
                        type="button"
                        @click="selectScore(value)"
                        :class="[
                            'flex aspect-square items-center justify-center rounded-xl border border-border bg-card text-xl font-semibold tabular-nums shadow-xs transition-all active:scale-95 sm:text-2xl',
                            scoreToneClass(value),
                        ]"
                    >
                        {{ value }}
                    </button>
                </div>

                <div
                    class="mt-3 flex justify-between text-xs font-medium text-muted-foreground sm:text-sm"
                >
                    <span>0 — Nada provável</span>
                    <span>10 — Muito provável</span>
                </div>
            </section>

            <section
                v-else-if="step === 'attendant'"
                class="w-full max-w-2xl text-center"
            >
                <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">
                    Quem te atendeu?
                </h1>

                <div class="mt-8 grid gap-3 sm:grid-cols-2">
                    <button
                        v-for="attendant in attendants"
                        :key="attendant.id"
                        type="button"
                        @click="selectAttendant(attendant.id)"
                        class="flex items-center justify-between rounded-xl border border-border bg-card px-5 py-4 text-left transition-colors hover:border-foreground/40 hover:bg-muted/50 active:scale-[0.99]"
                    >
                        <span class="text-base font-medium">{{
                            attendant.name
                        }}</span>
                        <span
                            v-if="attendant.code"
                            class="rounded-md bg-muted px-2 py-0.5 font-mono text-xs text-muted-foreground"
                        >
                            {{ attendant.code }}
                        </span>
                    </button>
                </div>

                <div class="mt-6 flex items-center justify-center gap-3">
                    <button
                        type="button"
                        @click="goBack"
                        class="rounded-xl border border-border px-5 py-3 text-sm font-medium text-muted-foreground hover:bg-muted hover:text-foreground"
                    >
                        Voltar
                    </button>
                    <button
                        type="button"
                        @click="selectAttendant(null)"
                        class="rounded-xl border border-border bg-muted/40 px-5 py-3 text-sm font-medium hover:bg-muted"
                    >
                        Prefiro não informar
                    </button>
                </div>
            </section>

            <section v-else-if="step === 'comment'" class="w-full max-w-xl">
                <h1
                    class="text-center text-2xl font-semibold tracking-tight sm:text-3xl"
                >
                    Quer deixar algum comentário?
                </h1>
                <p class="mt-2 text-center text-sm text-muted-foreground">
                    Opcional · Nota selecionada:
                    <span class="font-semibold text-foreground tabular-nums">{{
                        selectedScore
                    }}</span>
                </p>

                <form @submit.prevent="submit" class="mt-6 space-y-4">
                    <textarea
                        v-model="comment"
                        rows="4"
                        maxlength="1000"
                        placeholder="Conte rapidamente como foi sua experiência..."
                        class="w-full rounded-xl border border-border bg-card p-4 text-base text-foreground placeholder:text-muted-foreground focus:ring-2 focus:ring-ring focus:outline-none"
                    />

                    <p
                        v-if="submitError"
                        class="text-sm font-medium text-rose-600"
                    >
                        {{ submitError }}
                    </p>

                    <div class="flex items-center justify-between gap-3">
                        <button
                            type="button"
                            @click="goBack"
                            class="rounded-xl border border-border px-5 py-3 text-sm font-medium text-muted-foreground hover:bg-muted hover:text-foreground"
                        >
                            Voltar
                        </button>

                        <button
                            type="submit"
                            :disabled="submitting"
                            class="rounded-xl px-6 py-3 text-sm font-semibold text-white transition-opacity hover:opacity-90 disabled:opacity-50"
                            :style="{ backgroundColor: 'var(--kiosk-accent)' }"
                        >
                            {{
                                submitting ? 'Enviando...' : 'Enviar avaliação'
                            }}
                        </button>
                    </div>
                </form>
            </section>

            <section v-else class="w-full max-w-md text-center">
                <div
                    class="mx-auto flex size-16 items-center justify-center rounded-full text-white"
                    :style="{ backgroundColor: 'var(--kiosk-accent)' }"
                >
                    <Check class="size-8" />
                </div>

                <h1
                    class="mt-6 text-2xl font-semibold tracking-tight sm:text-3xl"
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
                    class="mt-8 rounded-xl border border-border px-5 py-2.5 text-sm font-medium hover:bg-muted"
                >
                    Nova avaliação
                </button>
            </section>
        </main>

        <div
            v-if="shiftDialogOpen"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            @click.self="shiftDialogOpen = false"
        >
            <div
                class="w-full max-w-sm rounded-xl border border-border bg-card p-6 shadow-lg"
            >
                <h2 class="text-base font-semibold">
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
                        placeholder="Ex.: JUL"
                        autofocus
                        class="h-10 w-full rounded-lg border border-border bg-background px-3 font-mono text-sm uppercase focus:ring-2 focus:ring-ring focus:outline-none"
                    />
                    <p
                        v-if="shiftCodeError"
                        class="text-xs font-medium text-rose-600"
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
                                class="rounded-lg border border-border px-3 py-1.5 text-xs font-medium hover:bg-muted"
                            >
                                Cancelar
                            </button>
                            <button
                                type="submit"
                                class="rounded-lg px-3 py-1.5 text-xs font-semibold text-white"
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
