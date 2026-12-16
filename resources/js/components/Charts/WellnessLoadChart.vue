<script setup>
import { computed } from 'vue';
import BaseChart from './BaseChart.vue';
import { formatNumber } from '@/lib/ui';

const props = defineProps({
    trend: { type: Array, default: () => [] },
    height: { type: Number, default: 320 },
});

const categories = computed(() => props.trend.map((row) => row.label));

const series = computed(() => [
    {
        name: 'Beban harian',
        type: 'bar',
        data: props.trend.map((row) => row.load),
    },
    {
        name: 'Jam tidur',
        type: 'line',
        data: props.trend.map((row) => row.sleep_hours),
    },
    {
        name: 'Kualitas tidur',
        type: 'line',
        data: props.trend.map((row) => row.sleep_quality),
    },
    {
        name: 'Kelelahan',
        type: 'line',
        data: props.trend.map((row) => row.fatigue),
    },
]);

function wellnessAxis(seriesName, visible) {
    return {
        seriesName,
        opposite: true,
        min: 0,
        max: 12,
        tickAmount: 6,
        show: visible,
        labels: { formatter: (value) => Math.round(value) },
        title: visible
            ? { text: 'Wellness (0–12)', style: { fontSize: '11px', fontWeight: 600 } }
            : undefined,
    };
}

function tooltipHtml(row) {
    if (!row) {
        return '';
    }

    const value = (input, suffix = '') =>
        input === null || input === undefined ? '—' : `${formatNumber(input, 1)}${suffix}`;

    return `
        <div style="padding:8px 10px;font-size:12px;line-height:1.5;color:#0f172a;background:#ffffff;border-radius:8px;box-shadow:0 6px 16px rgba(15,23,42,0.18);">
            <p style="margin:0;font-weight:700;">${row.label}</p>
            <p style="margin:2px 0 0;">Beban: <strong>${formatNumber(row.load, 0)} AU</strong></p>
            <p style="margin:2px 0 0;">Jam tidur: ${value(row.sleep_hours, ' jam')}</p>
            <p style="margin:2px 0 0;">Kualitas tidur: ${value(row.sleep_quality, '/5')}</p>
            <p style="margin:2px 0 0;">Kelelahan: ${value(row.fatigue, '/10')}</p>
        </div>
    `;
}

const options = computed(() => ({
    chart: { type: 'line' },
    colors: ['#0f766e', '#0ea5e9', '#8b5cf6', '#f59e0b'],
    stroke: { width: [0, 2, 2, 2], curve: 'smooth' },
    plotOptions: {
        bar: {
            borderRadius: 4,
            columnWidth: '45%',
        },
    },
    xaxis: {
        categories: categories.value,
        tickAmount: 6,
        labels: {
            style: { fontSize: '10px' },
            rotate: -45,
            hideOverlappingLabels: true,
        },
    },
    yaxis: [
        {
            seriesName: 'Beban harian',
            labels: { formatter: (value) => formatNumber(value, 0) },
            title: { text: 'Beban (AU)', style: { fontSize: '11px', fontWeight: 600 } },
        },
        wellnessAxis('Jam tidur', true),
        wellnessAxis('Kualitas tidur', false),
        wellnessAxis('Kelelahan', false),
    ],
    tooltip: {
        shared: true,
        intersect: false,
        custom: ({ dataPointIndex }) => tooltipHtml(props.trend[dataPointIndex]),
    },
}));
</script>

<template>
    <BaseChart type="line" :height="height" :series="series" :options="options" />
</template>
