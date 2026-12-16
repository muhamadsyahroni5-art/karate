<script setup>
import { computed } from 'vue';
import BaseChart from './BaseChart.vue';
import { formatNumber } from '@/lib/ui';

const props = defineProps({
    loadSeries: { type: Array, default: () => [] },
    height: { type: Number, default: 300 },
});

const maxRatio = computed(() => {
    const ratios = props.loadSeries
        .map((row) => row.ratio)
        .filter((value) => value !== null && value !== undefined);

    return Math.max(2, Math.ceil(Math.max(0, ...ratios) * 10) / 10);
});

const series = computed(() => [
    {
        name: 'ACWR',
        data: props.loadSeries.map((row) => row.ratio),
    },
]);

const riskMarkers = computed(() =>
    props.loadSeries
        .map((row, index) => ({ row, index }))
        .filter(({ row }) => row.ratio !== null && row.ratio > 1.3)
        .map(({ index }) => ({
            seriesIndex: 0,
            dataPointIndex: index,
            size: 4,
            fillColor: '#ef4444',
            strokeColor: '#ffffff',
            strokeWidth: 1,
        })),
);

function tooltipHtml(row) {
    if (!row) {
        return '';
    }

    return `
        <div style="padding:8px 10px;font-size:12px;line-height:1.5;color:#0f172a;background:#ffffff;border-radius:8px;box-shadow:0 6px 16px rgba(15,23,42,0.18);">
            <p style="margin:0;font-weight:700;">${row.label}</p>
            <p style="margin:2px 0 0;">ACWR: <strong>${row.ratio === null ? '—' : formatNumber(row.ratio, 2)}</strong></p>
            <p style="margin:2px 0 0;">Beban 7 hari: ${formatNumber(row.acute_load, 0)} AU</p>
            <p style="margin:2px 0 0;">Rata-rata 28 hari: ${formatNumber(row.chronic_weekly_load, 0)} AU/minggu</p>
        </div>
    `;
}

const options = computed(() => ({
    chart: { type: 'line' },
    colors: ['#0f766e'],
    stroke: { curve: 'smooth', width: 3 },
    markers: {
        size: 0,
        hover: { size: 5 },
        discrete: riskMarkers.value,
    },
    xaxis: {
        categories: props.loadSeries.map((row) => row.label),
        tickAmount: 6,
        labels: {
            style: { fontSize: '10px' },
            rotate: -45,
            hideOverlappingLabels: true,
        },
    },
    yaxis: {
        min: 0,
        max: maxRatio.value,
        tickAmount: 4,
        labels: { formatter: (value) => Number(value).toFixed(1) },
    },
    annotations: {
        yaxis: [
            {
                y: 0.8,
                y2: 1.3,
                fillColor: '#10b981',
                opacity: 0.1,
                label: {
                    text: 'Zona aman 0,8–1,3',
                    style: {
                        background: 'transparent',
                        color: '#047857',
                        fontSize: '10px',
                        fontWeight: 600,
                    },
                },
            },
            {
                y: 1.3,
                borderColor: '#f59e0b',
                strokeDashArray: 4,
                label: {
                    text: '1,3',
                    style: {
                        background: '#f59e0b',
                        color: '#ffffff',
                        fontSize: '10px',
                        fontWeight: 600,
                    },
                },
            },
        ],
    },
    tooltip: {
        custom: ({ dataPointIndex }) => tooltipHtml(props.loadSeries[dataPointIndex]),
    },
}));
</script>

<template>
    <BaseChart type="line" :height="height" :series="series" :options="options" />
</template>
