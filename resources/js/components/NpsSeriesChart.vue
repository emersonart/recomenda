<script setup lang="ts">
import { computed } from 'vue';

export type SeriesPoint = {
    period: string;
    score: number | null;
    total: number;
    promoters: number;
    passives: number;
    detractors: number;
};

const props = defineProps<{
    series: SeriesPoint[];
}>();

const svgWidth = 920;
const svgHeight = 180;
const padLeft = 40;
const padRight = 20;
const zeroY = 90;
const maxBarHeight = 70;

const bars = computed(() => {
    const count = props.series.length;

    if (count === 0) {
        return [];
    }

    const plotWidth = svgWidth - padLeft - padRight;
    const slotWidth = plotWidth / count;
    const barWidth = Math.min(20, Math.max(6, slotWidth * 0.55));

    return props.series.map((point, index) => {
        const score = point.score ?? 0;
        const height =
            point.score === null
                ? 0
                : Math.max(4, (Math.abs(score) / 100) * maxBarHeight);
        const x = padLeft + index * slotWidth + (slotWidth - barWidth) / 2;
        const y = score >= 0 ? zeroY - height : zeroY;

        return {
            point,
            x,
            y,
            width: barWidth,
            height,
            positive: score >= 0,
        };
    });
});

const middlePeriod = computed(() => {
    if (props.series.length < 3) {
        return null;
    }

    return props.series[Math.floor(props.series.length / 2)].period;
});

function formatPeriod(period: string): string {
    if (/^\d{4}-\d{2}-\d{2}$/.test(period)) {
        const [, month, day] = period.split('-');

        return `${day}/${month}`;
    }

    if (/^\d{4}-\d{2}$/.test(period)) {
        const [year, month] = period.split('-');

        return `${month}/${year}`;
    }

    return period;
}
</script>

<template>
    <div class="flex flex-col gap-2">
        <div class="w-full overflow-x-auto">
            <svg
                :viewBox="`0 0 ${svgWidth} ${svgHeight}`"
                class="h-44 w-full select-none"
                role="img"
                aria-label="Gráfico de evolução diária do NPS de -100 a +100"
            >
                <line
                    :x1="padLeft"
                    :x2="svgWidth - padRight"
                    :y1="zeroY - maxBarHeight"
                    :y2="zeroY - maxBarHeight"
                    class="stroke-border/50"
                    stroke-dasharray="3 3"
                />
                <line
                    :x1="padLeft"
                    :x2="svgWidth - padRight"
                    :y1="zeroY"
                    :y2="zeroY"
                    class="stroke-border"
                    stroke-width="1"
                />
                <line
                    :x1="padLeft"
                    :x2="svgWidth - padRight"
                    :y1="zeroY + maxBarHeight"
                    :y2="zeroY + maxBarHeight"
                    class="stroke-border/50"
                    stroke-dasharray="3 3"
                />

                <text
                    x="6"
                    :y="zeroY - maxBarHeight + 4"
                    class="fill-muted-foreground font-mono text-[11px] tabular-nums"
                >
                    +100
                </text>
                <text
                    x="22"
                    :y="zeroY + 4"
                    class="fill-muted-foreground font-mono text-[11px] tabular-nums"
                >
                    0
                </text>
                <text
                    x="6"
                    :y="zeroY + maxBarHeight + 4"
                    class="fill-muted-foreground font-mono text-[11px] tabular-nums"
                >
                    -100
                </text>

                <rect
                    v-for="bar in bars"
                    :key="bar.point.period"
                    :x="bar.x"
                    :y="bar.y"
                    :width="bar.width"
                    :height="bar.height"
                    rx="3"
                    :class="
                        bar.positive
                            ? 'fill-[#006A61] transition-opacity hover:opacity-80 dark:fill-[#6BD8CB]'
                            : 'fill-[#BA1A1A] transition-opacity hover:opacity-80 dark:fill-[#FFB4AB]'
                    "
                >
                    <title>
                        {{ formatPeriod(bar.point.period) }} — NPS
                        {{ bar.point.score ?? '—' }} ({{ bar.point.total }}
                        respostas)
                    </title>
                </rect>
            </svg>
        </div>

        <div
            v-if="series.length > 0"
            class="flex items-center justify-between font-mono text-xs text-muted-foreground tabular-nums"
        >
            <span>{{ formatPeriod(series[0].period) }}</span>
            <span v-if="middlePeriod">{{ formatPeriod(middlePeriod) }}</span>
            <span v-if="series.length > 1">{{
                formatPeriod(series[series.length - 1].period)
            }}</span>
        </div>
    </div>
</template>
