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

const svgWidth = 640;
const svgHeight = 200;
const padLeft = 36;
const padRight = 12;
const zeroY = 100;
const maxBarHeight = 82;

const bars = computed(() => {
    const count = props.series.length;

    if (count === 0) {
        return [];
    }

    const plotWidth = svgWidth - padLeft - padRight;
    const slotWidth = plotWidth / count;
    const barWidth = Math.min(28, Math.max(4, slotWidth * 0.65));

    return props.series.map((point, index) => {
        const score = point.score ?? 0;
        const height =
            point.score === null
                ? 0
                : Math.max(3, (Math.abs(score) / 100) * maxBarHeight);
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
    <div>
        <svg
            :viewBox="`0 0 ${svgWidth} ${svgHeight}`"
            class="h-48 w-full select-none"
            role="img"
            aria-label="Gráfico de evolução do NPS por período"
        >
            <line
                :x1="padLeft"
                :x2="svgWidth - padRight"
                :y1="zeroY - maxBarHeight"
                :y2="zeroY - maxBarHeight"
                class="stroke-border/60"
                stroke-dasharray="3 3"
            />
            <line
                :x1="padLeft"
                :x2="svgWidth - padRight"
                :y1="zeroY"
                :y2="zeroY"
                class="stroke-border"
            />
            <line
                :x1="padLeft"
                :x2="svgWidth - padRight"
                :y1="zeroY + maxBarHeight"
                :y2="zeroY + maxBarHeight"
                class="stroke-border/60"
                stroke-dasharray="3 3"
            />

            <text
                :x="padLeft - 6"
                :y="zeroY - maxBarHeight + 4"
                text-anchor="end"
                class="fill-muted-foreground text-[10px] tabular-nums"
            >
                +100
            </text>
            <text
                :x="padLeft - 6"
                :y="zeroY + 4"
                text-anchor="end"
                class="fill-muted-foreground text-[10px] tabular-nums"
            >
                0
            </text>
            <text
                :x="padLeft - 6"
                :y="zeroY + maxBarHeight + 4"
                text-anchor="end"
                class="fill-muted-foreground text-[10px] tabular-nums"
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

        <div
            v-if="series.length > 0"
            class="mt-1 flex justify-between px-9 text-xs text-muted-foreground tabular-nums"
        >
            <span>{{ formatPeriod(series[0].period) }}</span>
            <span v-if="series.length > 1">{{
                formatPeriod(series[series.length - 1].period)
            }}</span>
        </div>
    </div>
</template>
