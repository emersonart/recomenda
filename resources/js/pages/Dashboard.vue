<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Download } from '@lucide/vue';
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
        return 'bg-amber-500/15 text-[#9A4D00] dark:text-[#FFB77C]';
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

function npsBadgeClass(score: number | null): string {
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
}

function responseScoreBadgeClass(score: number): string {
    if (score >= 9) {
        return 'bg-[#86F2E4]/60 text-[#006F66] dark:bg-[#29A195]/25 dark:text-[#6BD8CB]';
    }

    if (score >= 7) {
        return 'bg-amber-500/15 text-[#9A4D00] dark:text-[#FFB77C]';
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

    <div
        class="mx-auto flex w-full max-w-[1200px] flex-1 flex-col gap-6 p-4 md:p-6"
    >
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-2xl font-bold tracking-tight">
                    {{ organization.name }}
                </h1>
                <span
                    v-if="!isAdmin"
                    class="rounded-full border border-border bg-card px-2.5 py-0.5 text-xs font-medium text-muted-foreground"
                >
                    Visão do atendente
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div
                    class="inline-flex rounded-md border border-border bg-card p-0.5"
                    role="group"
                    aria-label="Período"
                >
                    <button
                        v-for="option in periodOptions"
                        :key="option.value"
                        type="button"
                        @click="applyFilters({ period: option.value })"
                        :class="[
                            'rounded px-3 py-1.5 text-xs font-medium transition-colors',
                            filters.period === option.value
                                ? 'bg-primary text-primary-foreground'
                                : 'text-muted-foreground hover:text-foreground',
                        ]"
                    >
                        {{ option.label }}
                    </button>
                </div>

                <select
                    :value="filters.collector ?? ''"
                    @change="handleCollectorChange"
                    aria-label="Filtrar por coletor"
                    class="h-8 rounded-md border border-border bg-card px-2.5 text-xs text-foreground focus:ring-2 focus:ring-ring focus:outline-none"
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
                    class="inline-flex h-8 items-center gap-1.5 rounded-md border border-border bg-card px-3 text-xs font-medium text-foreground transition-colors hover:bg-muted"
                >
                    <Download class="size-3.5" />
                    Exportar CSV
                </a>
            </div>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <div
                class="flex flex-col justify-between gap-3 rounded-lg border border-border bg-card p-5"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-medium text-muted-foreground">
                        NPS geral
                    </p>
                    <span
                        class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium"
                        :class="zoneBadgeClass"
                    >
                        {{ scoreZoneLabel }}
                    </span>
                </div>
                <p
                    class="font-display text-4xl font-bold tracking-tight tabular-nums"
                    :class="scoreTone"
                >
                    {{ summary.score ?? '—' }}
                </p>
            </div>

            <div
                class="flex flex-col justify-between gap-3 rounded-lg border border-border bg-card p-5"
            >
                <p class="text-xs font-medium text-muted-foreground">
                    Total de respostas
                </p>
                <div>
                    <p
                        class="font-display text-4xl font-bold tracking-tight tabular-nums"
                    >
                        {{ summary.total }}
                    </p>
                    <p class="mt-1 text-xs text-muted-foreground tabular-nums">
                        {{ summary.promoters }} promotores ·
                        {{ summary.passives }} neutros ·
                        {{ summary.detractors }} detratores
                    </p>
                </div>
            </div>

            <div
                class="flex flex-col justify-between gap-3 rounded-lg border border-border bg-card p-5"
            >
                <p class="text-xs font-medium text-muted-foreground">
                    Distribuição das notas
                </p>
                <div>
                    <div
                        class="flex h-3 w-full overflow-hidden rounded-full bg-muted"
                    >
                        <div
                            v-if="summary.promoters_percentage > 0"
                            class="bg-[#006A61] dark:bg-[#6BD8CB]"
                            :style="{
                                width: `${summary.promoters_percentage}%`,
                            }"
                        />
                        <div
                            v-if="summary.passives_percentage > 0"
                            class="bg-[#9A4D00] dark:bg-[#FFB77C]"
                            :style="{
                                width: `${summary.passives_percentage}%`,
                            }"
                        />
                        <div
                            v-if="summary.detractors_percentage > 0"
                            class="bg-[#BA1A1A] dark:bg-[#FFB4AB]"
                            :style="{
                                width: `${summary.detractors_percentage}%`,
                            }"
                        />
                    </div>
                    <div
                        class="mt-3 grid grid-cols-3 gap-2 text-xs tabular-nums"
                    >
                        <div>
                            <span
                                class="font-medium text-[#006A61] dark:text-[#6BD8CB]"
                                >Promotores</span
                            >
                            <p class="text-sm font-semibold">
                                {{ summary.promoters_percentage }}%
                            </p>
                        </div>
                        <div>
                            <span
                                class="font-medium text-[#9A4D00] dark:text-[#FFB77C]"
                                >Neutros</span
                            >
                            <p class="text-sm font-semibold">
                                {{ summary.passives_percentage }}%
                            </p>
                        </div>
                        <div>
                            <span
                                class="font-medium text-[#BA1A1A] dark:text-[#FFB4AB]"
                                >Detratores</span
                            >
                            <p class="text-sm font-semibold">
                                {{ summary.detractors_percentage }}%
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="rounded-lg border border-border bg-card p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-semibold">Evolução do NPS</h2>
                    <p class="text-xs text-muted-foreground">
                        Saldo entre promotores e detratores no período
                    </p>
                </div>
                <div
                    class="flex items-center gap-4 text-xs text-muted-foreground"
                >
                    <span class="inline-flex items-center gap-1.5">
                        <span
                            class="size-2.5 rounded-xs bg-[#006A61] dark:bg-[#6BD8CB]"
                        />
                        Positivo
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span
                            class="size-2.5 rounded-xs bg-[#BA1A1A] dark:bg-[#FFB4AB]"
                        />
                        Negativo
                    </span>
                </div>
            </div>
            <div v-if="series.length > 0" class="mt-4">
                <NpsSeriesChart :series="series" />
            </div>
            <p v-else class="mt-4 text-sm text-muted-foreground">
                Nenhuma resposta registrada neste período.
            </p>
        </div>

        <div
            class="grid gap-4"
            :class="isAdmin ? 'lg:grid-cols-2' : 'grid-cols-1'"
        >
            <div class="rounded-lg border border-border bg-card p-5">
                <h2 class="text-base font-semibold">Por coletor</h2>
                <div v-if="byCollector.length > 0" class="mt-3 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr
                                class="border-b border-border text-left text-xs text-muted-foreground"
                            >
                                <th class="pb-2 font-medium">Coletor</th>
                                <th class="pb-2 text-right font-medium">
                                    Respostas
                                </th>
                                <th class="pb-2 text-right font-medium">NPS</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/60 tabular-nums">
                            <tr v-for="item in byCollector" :key="item.id">
                                <td class="py-2.5 font-medium">
                                    {{ item.name }}
                                </td>
                                <td
                                    class="py-2.5 text-right text-muted-foreground"
                                >
                                    {{ item.total }}
                                </td>
                                <td
                                    class="py-2.5 text-right font-semibold"
                                    :class="npsBadgeClass(item.score)"
                                >
                                    {{ item.score ?? '—' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p v-else class="mt-3 text-sm text-muted-foreground">
                    Sem respostas por coletor no período.
                </p>
            </div>

            <div
                v-if="isAdmin"
                class="rounded-lg border border-border bg-card p-5"
            >
                <h2 class="text-base font-semibold">Por atendente</h2>
                <div v-if="byAttendant.length > 0" class="mt-3 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr
                                class="border-b border-border text-left text-xs text-muted-foreground"
                            >
                                <th class="pb-2 font-medium">Atendente</th>
                                <th class="pb-2 font-medium">Código</th>
                                <th class="pb-2 text-right font-medium">
                                    Respostas
                                </th>
                                <th class="pb-2 text-right font-medium">NPS</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/60 tabular-nums">
                            <tr v-for="item in byAttendant" :key="item.id">
                                <td class="py-2.5 font-medium">
                                    {{ item.name }}
                                </td>
                                <td
                                    class="py-2.5 font-mono text-xs text-muted-foreground"
                                >
                                    {{ item.code ?? '—' }}
                                </td>
                                <td
                                    class="py-2.5 text-right text-muted-foreground"
                                >
                                    {{ item.total }}
                                </td>
                                <td
                                    class="py-2.5 text-right font-semibold"
                                    :class="npsBadgeClass(item.score)"
                                >
                                    {{ item.score ?? '—' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p v-else class="mt-3 text-sm text-muted-foreground">
                    Nenhuma avaliação vinculada a atendentes no período.
                </p>
            </div>
        </div>

        <div class="rounded-lg border border-border bg-card p-5">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-semibold">
                    Últimos comentários ({{ comments.total }})
                </h2>

                <label
                    class="flex cursor-pointer items-center gap-2 text-xs text-muted-foreground select-none"
                >
                    <input
                        type="checkbox"
                        :checked="filters.detractors_only"
                        @change="
                            applyFilters({
                                detractors_only: !filters.detractors_only,
                            })
                        "
                        class="size-3.5 rounded border-border accent-primary"
                    />
                    Só detratores
                </label>
            </div>

            <div
                v-if="comments.data.length > 0"
                class="mt-4 divide-y divide-border/60"
            >
                <div
                    v-for="item in comments.data"
                    :key="item.id"
                    class="flex items-start gap-3 py-3 first:pt-0 last:pb-0"
                >
                    <span
                        class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-xs font-semibold tabular-nums"
                        :class="responseScoreBadgeClass(item.score)"
                    >
                        {{ item.score }}
                    </span>

                    <div class="min-w-0 flex-1">
                        <p class="text-sm">{{ item.comment }}</p>
                        <p
                            class="mt-1 text-xs text-muted-foreground tabular-nums"
                        >
                            <span>{{ item.collector_name }}</span>
                            <span v-if="item.attendant_name">
                                · {{ item.attendant_name }}
                            </span>
                            <span> · {{ formatDate(item.created_at) }}</span>
                        </p>
                    </div>
                </div>
            </div>

            <p v-else class="mt-4 text-sm text-muted-foreground">
                Nenhum comentário encontrado para os filtros selecionados.
            </p>

            <div
                v-if="comments.last_page > 1"
                class="mt-4 flex items-center justify-between border-t border-border pt-3 text-xs text-muted-foreground"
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
                        class="rounded-md border border-border px-2.5 py-1 text-foreground hover:bg-muted"
                    >
                        Anterior
                    </Link>
                    <Link
                        v-if="comments.next_page_url"
                        :href="comments.next_page_url"
                        preserve-scroll
                        class="rounded-md border border-border px-2.5 py-1 text-foreground hover:bg-muted"
                    >
                        Próxima
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>
