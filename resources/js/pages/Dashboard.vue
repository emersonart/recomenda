<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Download, MessageSquare } from '@lucide/vue';
import { computed } from 'vue';
import NpsSeriesChart, {
    type SeriesPoint,
} from '@/components/NpsSeriesChart.vue';
import { dashboard } from '@/routes';
import { exportMethod as responsesExport } from '@/routes/responses';

type Summary = {
    score: number | null;
    total: number;
    promoters: number;
    passives: number;
    detractors: number;
    promoters_percentage: number;
    passives_percentage: number;
    detractors_percentage: number;
};

type CollectorStat = Summary & {
    id: number;
    name: string;
};

type AttendantStat = Summary & {
    id: number;
    name: string;
    code: string | null;
};

type CommentItem = {
    id: number;
    score: number;
    comment: string | null;
    created_at: string | null;
    collector_name: string | null;
    attendant_name: string | null;
};

type PaginatedComments = {
    data: CommentItem[];
    prev_page_url: string | null;
    next_page_url: string | null;
    current_page: number;
    last_page: number;
    total: number;
};

const props = defineProps<{
    organization: { id: number; name: string };
    isAdmin: boolean;
    filters: {
        period: string;
        collector: number | null;
        detractors_only: boolean;
    };
    collectors: Array<{ id: number; name: string }>;
    summary: Summary;
    series: SeriesPoint[];
    byCollector: CollectorStat[];
    byAttendant: AttendantStat[];
    comments: PaginatedComments;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Painel',
                href: dashboard(),
            },
        ],
    },
});

const page = usePage();
const firstName = computed(
    () => page.props.auth.user?.name?.trim().split(/\s+/)[0] ?? 'Atendente',
);
const attendantCode = computed(() => page.props.auth.user?.code ?? null);

const periodOptions = [
    { value: '7', label: '7 dias' },
    { value: '30', label: '30 dias' },
    { value: '90', label: '90 dias' },
];

function applyFilters(next: {
    period?: string;
    collector?: number | null;
    detractors_only?: boolean;
}): void {
    const period = next.period ?? props.filters.period;
    const collector =
        next.collector !== undefined ? next.collector : props.filters.collector;
    const detractorsOnly =
        next.detractors_only !== undefined
            ? next.detractors_only
            : props.filters.detractors_only;

    router.get(
        dashboard().url,
        {
            period,
            ...(collector ? { collector } : {}),
            ...(detractorsOnly ? { detractors_only: 1 } : {}),
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

function handleCollectorChange(event: Event): void {
    const target = event.target as HTMLSelectElement;
    const value = target.value ? Number(target.value) : null;
    applyFilters({ collector: value });
}

const exportUrl = computed(
    () =>
        responsesExport({
            query: {
                period: props.filters.period,
                ...(props.filters.collector
                    ? { collector: props.filters.collector }
                    : {}),
                ...(props.filters.detractors_only
                    ? { detractors_only: 1 }
                    : {}),
            },
        }).url,
);

const percentFormatter = new Intl.NumberFormat('pt-BR', {
    minimumFractionDigits: 1,
    maximumFractionDigits: 1,
});

function formatPercentage(value: number): string {
    return `${percentFormatter.format(value)}%`;
}

function formatResponsesCount(total: number): string {
    return `${total} ${total === 1 ? 'resposta' : 'respostas'}`;
}

const scoreTone = computed(() => {
    const score = props.summary.score;

    if (score === null) {
        return 'text-muted-foreground';
    }

    if (score >= 50) {
        return 'text-[#006A61] dark:text-[#6BD8CB]';
    }

    if (score >= 0) {
        return 'text-[#9A4D00] dark:text-[#FFB77C]';
    }

    return 'text-[#BA1A1A] dark:text-[#FFB4AB]';
});

const zoneBadgeClass = computed(() => {
    const score = props.summary.score;

    if (score === null) {
        return 'bg-muted text-muted-foreground';
    }

    if (score >= 50) {
        return 'bg-[#86F2E4]/60 text-[#006F66] dark:bg-[#29A195]/25 dark:text-[#6BD8CB]';
    }

    if (score >= 0) {
        return 'bg-muted text-[#9A4D00] dark:text-[#FFB77C]';
    }

    return 'bg-[#FFDAD6] text-[#93000A] dark:bg-[#93000A]/40 dark:text-[#FFB4AB]';
});

const scoreZoneLabel = computed(() => {
    const score = props.summary.score;

    if (score === null) {
        return 'Sem respostas no período';
    }

    if (score >= 75) {
        return 'Zona de excelência';
    }

    if (score >= 50) {
        return 'Zona de qualidade';
    }

    if (score >= 0) {
        return 'Zona de aperfeiçoamento';
    }

    return 'Zona crítica';
});

function npsPillClass(score: number | null): string {
    if (score === null) {
        return 'bg-muted text-muted-foreground';
    }

    if (score >= 50) {
        return 'bg-[#86F2E4]/60 text-[#006A61] dark:bg-[#29A195]/25 dark:text-[#6BD8CB]';
    }

    if (score >= 0) {
        return 'bg-muted text-[#9A4D00] dark:text-[#FFB77C]';
    }

    return 'bg-[#FFDAD6] text-[#93000A] dark:bg-[#93000A]/40 dark:text-[#FFB4AB]';
}

function collectorDotClass(score: number | null): string {
    if (score === null) {
        return 'bg-muted-foreground';
    }

    if (score >= 50) {
        return 'bg-primary';
    }

    if (score >= 0) {
        return 'bg-[#9A4D00] dark:bg-[#FFB77C]';
    }

    return 'bg-[#BA1A1A] dark:bg-[#FFB4AB]';
}

function responseScoreBadgeClass(score: number): string {
    if (score >= 9) {
        return 'bg-[#86F2E4]/60 text-[#006A61] dark:bg-[#29A195]/25 dark:text-[#6BD8CB]';
    }

    if (score >= 7) {
        return 'bg-muted text-[#9A4D00] dark:text-[#FFB77C]';
    }

    return 'bg-[#FFDAD6] text-[#93000A] dark:bg-[#93000A]/40 dark:text-[#FFB4AB]';
}

const dateFormatter = new Intl.DateTimeFormat('pt-BR', {
    dateStyle: 'short',
    timeStyle: 'short',
});

function formatDate(iso: string | null): string {
    if (!iso) {
        return '';
    }

    return dateFormatter.format(new Date(iso));
}
</script>

<template>
    <Head title="Painel" />

    <div class="flex flex-col gap-6">
        <section
            class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between"
        >
            <div class="flex flex-col gap-1">
                <div v-if="isAdmin">
                    <h1
                        class="font-display text-[22px] leading-7 font-bold tracking-tight text-foreground md:text-[28px] md:leading-[34px]"
                    >
                        Painel de NPS
                    </h1>
                    <p class="text-[13px] text-muted-foreground">
                        Acompanhe a recomendação dos clientes em tempo real por
                        coletor e atendente.
                    </p>
                </div>
                <div v-else class="flex flex-col gap-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1
                            class="font-display text-[22px] leading-7 font-bold tracking-tight text-foreground md:text-[28px] md:leading-[34px]"
                        >
                            Olá, {{ firstName }}
                        </h1>
                        <span
                            class="rounded-full bg-primary/10 px-2.5 py-0.5 text-xs font-medium text-primary dark:bg-primary/15"
                        >
                            Visão do atendente{{
                                attendantCode ? ` · ${attendantCode}` : ''
                            }}
                        </span>
                    </div>
                    <p class="text-[13px] text-muted-foreground">
                        Resumo das avaliações vinculadas ao seu código de
                        atendimento.
                    </p>
                </div>
            </div>

            <div
                class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center"
            >
                <div
                    class="grid grid-cols-3 rounded-md border border-border bg-card p-1 md:inline-flex"
                    role="group"
                    aria-label="Período"
                >
                    <button
                        v-for="option in periodOptions"
                        :key="option.value"
                        type="button"
                        @click="applyFilters({ period: option.value })"
                        :class="[
                            'rounded px-3 py-1 text-center text-xs font-medium transition-colors duration-150',
                            filters.period === option.value
                                ? 'bg-primary text-primary-foreground'
                                : 'text-muted-foreground hover:text-foreground',
                        ]"
                    >
                        {{ option.label }}
                    </button>
                </div>

                <div class="flex items-center gap-2">
                    <select
                        :value="filters.collector ?? ''"
                        @change="handleCollectorChange"
                        aria-label="Filtrar por coletor"
                        class="h-9 min-w-0 flex-1 rounded border border-border bg-card px-3 text-[13px] text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none sm:flex-initial"
                    >
                        <option value="">Todos os coletores</option>
                        <option
                            v-for="collector in collectors"
                            :key="collector.id"
                            :value="collector.id"
                        >
                            {{ collector.name }}
                        </option>
                    </select>

                    <a
                        :href="exportUrl"
                        class="inline-flex h-9 shrink-0 items-center gap-1.5 rounded border border-border bg-card px-3 text-xs font-medium text-foreground transition-colors duration-150 hover:bg-muted"
                    >
                        <Download class="size-3.5" aria-hidden="true" />
                        <span class="sm:hidden">CSV</span>
                        <span class="hidden sm:inline">Exportar CSV</span>
                    </a>
                </div>
            </div>
        </section>

        <section class="grid grid-cols-1 items-stretch gap-4 md:grid-cols-3">
            <article
                class="flex h-full flex-col justify-between gap-3 rounded-md border border-border bg-card p-5"
            >
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-muted-foreground">
                        {{ isAdmin ? 'NPS geral' : 'Seu NPS' }}
                    </span>
                    <span
                        class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                        :class="zoneBadgeClass"
                    >
                        {{ scoreZoneLabel }}
                    </span>
                </div>
                <div class="flex items-baseline gap-3">
                    <span
                        class="font-display text-[32px] leading-none font-bold tracking-tight tabular-nums md:text-[40px]"
                        :class="scoreTone"
                    >
                        {{ summary.score ?? '—' }}
                    </span>
                </div>
            </article>

            <article
                class="flex h-full flex-col justify-between gap-3 rounded-md border border-border bg-card p-5"
            >
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-muted-foreground">
                        Total de respostas
                    </span>
                    <MessageSquare
                        class="size-4 text-primary"
                        aria-hidden="true"
                    />
                </div>
                <div class="flex flex-col gap-1">
                    <span
                        class="font-display text-[32px] leading-none font-bold tracking-tight text-foreground tabular-nums md:text-[40px]"
                    >
                        {{ summary.total }}
                    </span>
                    <p class="text-[13px] text-muted-foreground tabular-nums">
                        {{ summary.promoters }} promotores ·
                        {{ summary.passives }} neutros ·
                        {{ summary.detractors }} detratores
                    </p>
                </div>
            </article>

            <article
                class="flex h-full flex-col justify-between gap-3 rounded-md border border-border bg-card p-5"
            >
                <span class="text-xs font-medium text-muted-foreground">
                    {{ isAdmin ? 'Distribuição das notas' : 'Distribuição' }}
                </span>
                <div class="flex flex-col gap-3">
                    <div
                        class="flex h-3 w-full overflow-hidden rounded-full bg-muted"
                    >
                        <div
                            v-if="summary.promoters_percentage > 0"
                            class="h-full bg-[#006A61] dark:bg-[#6BD8CB]"
                            :style="{
                                width: `${summary.promoters_percentage}%`,
                            }"
                        />
                        <div
                            v-if="summary.passives_percentage > 0"
                            class="h-full bg-[#9A4D00] dark:bg-[#FFB77C]"
                            :style="{
                                width: `${summary.passives_percentage}%`,
                            }"
                        />
                        <div
                            v-if="summary.detractors_percentage > 0"
                            class="h-full bg-[#BA1A1A] dark:bg-[#FFB4AB]"
                            :style="{
                                width: `${summary.detractors_percentage}%`,
                            }"
                        />
                    </div>
                    <div class="grid grid-cols-3 gap-2 tabular-nums">
                        <div class="flex flex-col">
                            <span
                                class="text-xs font-medium text-[#006A61] dark:text-[#6BD8CB]"
                            >
                                Promotores
                            </span>
                            <span
                                class="font-display text-base font-semibold text-foreground"
                            >
                                {{
                                    formatPercentage(
                                        summary.promoters_percentage,
                                    )
                                }}
                            </span>
                        </div>
                        <div class="flex flex-col">
                            <span
                                class="text-xs font-medium text-[#9A4D00] dark:text-[#FFB77C]"
                            >
                                Neutros
                            </span>
                            <span
                                class="font-display text-base font-semibold text-foreground"
                            >
                                {{
                                    formatPercentage(
                                        summary.passives_percentage,
                                    )
                                }}
                            </span>
                        </div>
                        <div class="flex flex-col">
                            <span
                                class="text-xs font-medium text-[#BA1A1A] dark:text-[#FFB4AB]"
                            >
                                Detratores
                            </span>
                            <span
                                class="font-display text-base font-semibold text-foreground"
                            >
                                {{
                                    formatPercentage(
                                        summary.detractors_percentage,
                                    )
                                }}
                            </span>
                        </div>
                    </div>
                </div>
            </article>
        </section>

        <article
            class="flex flex-col gap-4 rounded-md border border-border bg-card p-5"
        >
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2
                        class="font-display text-base font-semibold text-foreground"
                    >
                        Evolução diária do NPS
                    </h2>
                    <p class="text-[13px] text-muted-foreground">
                        Saldo entre promotores e detratores nos últimos
                        {{ filters.period }} dias
                    </p>
                </div>
                <div
                    class="flex items-center gap-4 text-xs text-muted-foreground"
                >
                    <span class="inline-flex items-center gap-1.5">
                        <span
                            class="size-2.5 rounded-xs bg-[#006A61] dark:bg-[#6BD8CB]"
                            aria-hidden="true"
                        />
                        Positivo
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span
                            class="size-2.5 rounded-xs bg-[#BA1A1A] dark:bg-[#FFB4AB]"
                            aria-hidden="true"
                        />
                        Negativo
                    </span>
                </div>
            </div>

            <NpsSeriesChart v-if="series.length > 0" :series="series" />
            <p v-else class="text-sm text-muted-foreground">
                Nenhuma resposta registrada neste período.
            </p>
        </article>

        <template v-if="isAdmin">
            <section
                class="grid grid-cols-1 items-stretch gap-4 lg:grid-cols-2"
            >
                <article
                    class="flex h-full flex-col gap-4 rounded-md border border-border bg-card p-5"
                >
                    <div class="flex items-center justify-between">
                        <h2
                            class="font-display text-base font-semibold text-foreground"
                        >
                            Por coletor
                        </h2>
                        <span class="text-xs font-medium text-muted-foreground">
                            {{ byCollector.length }}
                            {{ byCollector.length === 1 ? 'ativo' : 'ativos' }}
                        </span>
                    </div>

                    <div
                        v-if="byCollector.length > 0"
                        class="flex flex-col divide-y divide-border/60"
                    >
                        <div
                            v-for="item in byCollector"
                            :key="item.id"
                            class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0"
                        >
                            <div class="flex min-w-0 items-center gap-2.5">
                                <span
                                    class="size-2.5 shrink-0 rounded-full"
                                    :class="collectorDotClass(item.score)"
                                    aria-hidden="true"
                                />
                                <div class="min-w-0">
                                    <p
                                        class="truncate text-sm font-semibold text-foreground"
                                    >
                                        {{ item.name }}
                                    </p>
                                    <p
                                        class="text-[13px] text-muted-foreground tabular-nums"
                                    >
                                        {{ formatResponsesCount(item.total) }}
                                    </p>
                                </div>
                            </div>

                            <span
                                class="shrink-0 rounded-full px-3 py-1 font-mono text-xs font-medium tabular-nums"
                                :class="npsPillClass(item.score)"
                            >
                                NPS {{ item.score ?? '—' }}
                            </span>
                        </div>
                    </div>
                    <p v-else class="text-sm text-muted-foreground">
                        Sem respostas por coletor no período.
                    </p>
                </article>

                <article
                    class="flex h-full flex-col gap-4 rounded-md border border-border bg-card p-5"
                >
                    <div class="flex items-center justify-between">
                        <h2
                            class="font-display text-base font-semibold text-foreground"
                        >
                            Por atendente
                        </h2>
                        <span class="text-xs font-medium text-muted-foreground">
                            Ranking do período
                        </span>
                    </div>

                    <div
                        v-if="byAttendant.length > 0"
                        class="flex flex-col divide-y divide-border/60"
                    >
                        <div
                            v-for="item in byAttendant"
                            :key="item.id"
                            class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0"
                        >
                            <div class="flex min-w-0 items-center gap-2.5">
                                <span
                                    class="shrink-0 rounded bg-muted px-2 py-1 font-mono text-xs font-medium text-foreground"
                                >
                                    {{ item.code ?? '—' }}
                                </span>
                                <div class="min-w-0">
                                    <p
                                        class="truncate text-sm font-semibold text-foreground"
                                    >
                                        {{ item.name }}
                                    </p>
                                    <p
                                        class="text-[13px] text-muted-foreground tabular-nums"
                                    >
                                        {{ formatResponsesCount(item.total) }}
                                    </p>
                                </div>
                            </div>

                            <span
                                class="shrink-0 rounded-full px-3 py-1 font-mono text-xs font-medium tabular-nums"
                                :class="npsPillClass(item.score)"
                            >
                                NPS {{ item.score ?? '—' }}
                            </span>
                        </div>
                    </div>
                    <p v-else class="text-sm text-muted-foreground">
                        Nenhuma avaliação vinculada a atendentes no período.
                    </p>
                </article>
            </section>

            <article
                class="flex flex-col gap-4 rounded-md border border-border bg-card p-5"
            >
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2
                            class="font-display text-base font-semibold text-foreground"
                        >
                            Últimos comentários ({{ comments.total }})
                        </h2>
                        <p class="text-[13px] text-muted-foreground">
                            Feedbacks abertos enviados junto com a nota
                        </p>
                    </div>

                    <label
                        class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-foreground select-none"
                    >
                        <input
                            type="checkbox"
                            :checked="filters.detractors_only"
                            @change="
                                applyFilters({
                                    detractors_only: !filters.detractors_only,
                                })
                            "
                            class="size-4 rounded-xs border-border bg-card text-primary accent-primary"
                        />
                        Só detratores
                    </label>
                </div>

                <div
                    v-if="comments.data.length > 0"
                    class="flex flex-col divide-y divide-border/60"
                >
                    <div
                        v-for="item in comments.data"
                        :key="item.id"
                        class="flex items-start gap-3 py-3 first:pt-0 last:pb-0"
                    >
                        <span
                            class="inline-flex size-8 shrink-0 items-center justify-center rounded font-mono text-xs font-medium tabular-nums"
                            :class="responseScoreBadgeClass(item.score)"
                        >
                            {{ item.score }}
                        </span>

                        <div class="min-w-0 flex-1">
                            <p class="text-sm text-foreground">
                                {{ item.comment }}
                            </p>
                            <p
                                class="mt-0.5 text-[13px] text-muted-foreground tabular-nums"
                            >
                                <span>{{ item.collector_name }}</span>
                                <span v-if="item.attendant_name">
                                    · {{ item.attendant_name }}
                                </span>
                                <span>
                                    · {{ formatDate(item.created_at) }}
                                </span>
                            </p>
                        </div>
                    </div>
                </div>

                <p v-else class="text-sm text-muted-foreground">
                    Nenhum comentário encontrado para os filtros selecionados.
                </p>

                <footer
                    v-if="comments.last_page > 1"
                    class="flex items-center justify-between border-t border-border/60 pt-3 text-[13px] text-muted-foreground"
                >
                    <span class="tabular-nums">
                        Página {{ comments.current_page }} de
                        {{ comments.last_page }}
                    </span>

                    <div class="flex items-center gap-2">
                        <Link
                            v-if="comments.prev_page_url"
                            :href="comments.prev_page_url"
                            preserve-scroll
                            class="rounded border border-border bg-card px-3 py-1 text-xs font-medium text-foreground transition-colors hover:bg-muted"
                        >
                            Anterior
                        </Link>
                        <Link
                            v-if="comments.next_page_url"
                            :href="comments.next_page_url"
                            preserve-scroll
                            class="rounded border border-border bg-card px-3 py-1 text-xs font-medium text-foreground transition-colors hover:bg-muted"
                        >
                            Próxima página
                        </Link>
                    </div>
                </footer>
            </article>
        </template>

        <section
            v-else
            class="grid grid-cols-1 items-start gap-4 lg:grid-cols-12"
        >
            <article
                class="flex flex-col gap-4 rounded-md border border-border bg-card p-5 lg:col-span-4"
            >
                <h2
                    class="font-display text-base font-semibold text-foreground"
                >
                    Por coletor
                </h2>

                <div
                    v-if="byCollector.length > 0"
                    class="flex flex-col divide-y divide-border/60"
                >
                    <div
                        v-for="item in byCollector"
                        :key="item.id"
                        class="flex items-center justify-between gap-2 py-3 first:pt-0 last:pb-0"
                    >
                        <div class="min-w-0">
                            <p
                                class="truncate text-sm font-semibold text-foreground"
                            >
                                {{ item.name }}
                            </p>
                            <p
                                class="text-[13px] text-muted-foreground tabular-nums"
                            >
                                {{ formatResponsesCount(item.total) }}
                            </p>
                        </div>

                        <span
                            class="shrink-0 rounded-full px-3 py-1 font-mono text-xs font-medium tabular-nums"
                            :class="npsPillClass(item.score)"
                        >
                            NPS {{ item.score ?? '—' }}
                        </span>
                    </div>
                </div>
                <p v-else class="text-sm text-muted-foreground">
                    Sem respostas por coletor no período.
                </p>
            </article>

            <article
                class="flex flex-col gap-4 rounded-md border border-border bg-card p-5 lg:col-span-8"
            >
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2
                        class="font-display text-base font-semibold text-foreground"
                    >
                        Últimos comentários ({{ comments.total }})
                    </h2>

                    <label
                        class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-foreground select-none"
                    >
                        <input
                            type="checkbox"
                            :checked="filters.detractors_only"
                            @change="
                                applyFilters({
                                    detractors_only: !filters.detractors_only,
                                })
                            "
                            class="size-4 rounded-xs border-border bg-card text-primary accent-primary"
                        />
                        Só detratores
                    </label>
                </div>

                <div
                    v-if="comments.data.length > 0"
                    class="flex flex-col divide-y divide-border/60"
                >
                    <div
                        v-for="item in comments.data"
                        :key="item.id"
                        class="flex items-start gap-3 py-3 first:pt-0 last:pb-0"
                    >
                        <span
                            class="inline-flex size-8 shrink-0 items-center justify-center rounded font-mono text-xs font-medium tabular-nums"
                            :class="responseScoreBadgeClass(item.score)"
                        >
                            {{ item.score }}
                        </span>

                        <div class="min-w-0 flex-1">
                            <p class="text-sm text-foreground">
                                {{ item.comment }}
                            </p>
                            <p
                                class="mt-0.5 text-[13px] text-muted-foreground tabular-nums"
                            >
                                <span>{{ item.collector_name }}</span>
                                <span>
                                    · {{ formatDate(item.created_at) }}
                                </span>
                            </p>
                        </div>
                    </div>
                </div>

                <p v-else class="text-sm text-muted-foreground">
                    Nenhum comentário encontrado para os filtros selecionados.
                </p>

                <footer
                    v-if="comments.last_page > 1"
                    class="flex items-center justify-between border-t border-border/60 pt-3 text-[13px] text-muted-foreground"
                >
                    <span class="tabular-nums">
                        Página {{ comments.current_page }} de
                        {{ comments.last_page }}
                    </span>

                    <div class="flex items-center gap-2">
                        <Link
                            v-if="comments.prev_page_url"
                            :href="comments.prev_page_url"
                            preserve-scroll
                            class="rounded border border-border bg-card px-3 py-1 text-xs font-medium text-foreground transition-colors hover:bg-muted"
                        >
                            Anterior
                        </Link>
                        <Link
                            v-if="comments.next_page_url"
                            :href="comments.next_page_url"
                            preserve-scroll
                            class="rounded border border-border bg-card px-3 py-1 text-xs font-medium text-foreground transition-colors hover:bg-muted"
                        >
                            Próxima página
                        </Link>
                    </div>
                </footer>
            </article>
        </section>
    </div>
</template>
