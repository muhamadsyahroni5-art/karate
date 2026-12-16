<script setup>
import { computed, ref } from 'vue';
import BaseChart from './BaseChart.vue';

const props = defineProps({
    trend: { type: Object, required: true },
    height: { type: Number, default: 320 },
});

const chartRef = ref(null);

const categories = computed(() => (props.trend?.periods ?? []).map((period) => period.label));

function eventColor(type) {
    return (
        {
            injury: '#ef4444',
            competition: '#0ea5e9',
            belt_exam: '#8b5cf6',
            other: '#64748b',
        }[type] ?? '#64748b'
    );
}

const annotations = computed(() => {
    const periods = props.trend?.periods ?? [];
    const indexByPeriod = new Map(periods.map((period, index) => [period.value, index]));
    const grouped = new Map();

    for (const event of props.trend?.events ?? []) {
        const index = indexByPeriod.get(event.period);

        if (index === undefined) {
            continue;
        }

        if (!grouped.has(index)) {
            grouped.set(index, []);
        }

        grouped.get(index).push(event);
    }

    return {
        xaxis: [...grouped.entries()].map(([x, events]) => {
            const first = events[0];
            const color = eventColor(first.type);
            const text = events.length > 1 ? `${first.title} +${events.length - 1}` : first.title;

            return {
                x,
                borderColor: color,
                strokeDashArray: 4,
                label: {
                    text: text.length > 28 ? `${text.slice(0, 27)}…` : text,
                    borderColor: color,
                    orientation: 'horizontal',
                    style: {
                        background: color,
                        color: '#ffffff',
                        fontSize: '10px',
                        fontWeight: 600,
                    },
                },
            };
        }),
    };
});

const options = computed(() => {
    const series = (props.trend?.indicators ?? []).map((indicator, index) => ({
        name: indicator.name,
        data: indicator.values,
        color: ['#0ea5e9', '#8b5cf6', '#f59e0b', '#10b981', '#ef4444', '#ec4899', '#14b8a6', '#6366f1'][index % 8],
    }));

    return {
        chart: { type: 'line' },
        xaxis: {
            categories: categories.value,
            labels: { style: { fontSize: '11px' } },
        },
        yaxis: {
            min: 0,
            max: 100,
            tickAmount: 5,
            labels: { formatter: (value) => Math.round(value) },
        },
        colors: ['#0f766e'].concat(series.map((item) => item.color)),
        stroke: { curve: 'smooth', width: series.length > 0 ? [3.5].concat(series.map(() => 1.6)) : 3.5 },
        markers: { size: 0, hover: { size: 5 } },
        tooltip: { shared: true, intersect: false },
        annotations: annotations.value,
    };
});

const series = computed(() => {
    const indicatorSeries = (props.trend?.indicators ?? []).map((indicator) => ({
        name: indicator.name,
        data: indicator.values,
    }));

    return [{ name: 'Skor total', data: props.trend?.overall ?? [] }, ...indicatorSeries];
});

function exportPng(filename) {
    return chartRef.value?.exportPng(filename);
}

defineExpose({ exportPng });
</script>

<template>
    <BaseChart ref="chartRef" type="line" :height="height" :series="series" :options="options" />
</template>
