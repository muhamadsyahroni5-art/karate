<script setup>
import { computed } from 'vue';
import BaseChart from './BaseChart.vue';
import { formatNumber } from '@/lib/ui';

const props = defineProps({
    weeklyLoads: { type: Array, default: () => [] },
    height: { type: Number, default: 280 },
});

const categories = computed(() => props.weeklyLoads.map((week) => week.label));

const series = computed(() => [
    {
        name: 'Cakupan RPE',
        data: props.weeklyLoads.map((week) => week.rpe_coverage_percent ?? 0),
    },
]);

const colors = computed(() =>
    props.weeklyLoads.map((week) => {
        if (!week.sessions) {
            return '#cbd5e1';
        }

        if (week.rpe_coverage_percent >= 90) {
            return '#0f766e';
        }

        if (week.rpe_coverage_percent >= 70) {
            return '#f59e0b';
        }

        return '#ef4444';
    }),
);

function tooltipHtml(week) {
    if (!week) {
        return '';
    }

    const withRpe = week.sessions - week.missing_rpe;

    return `
        <div style="padding:8px 10px;font-size:12px;line-height:1.5;color:#0f172a;background:#ffffff;border-radius:8px;box-shadow:0 6px 16px rgba(15,23,42,0.18);">
            <p style="margin:0;font-weight:700;">Minggu ${week.label}</p>
            <p style="margin:2px 0 0;">Cakupan: <strong>${formatNumber(week.rpe_coverage_percent, 1)}%</strong></p>
            <p style="margin:2px 0 0;">Sesi hadir: ${week.sessions}</p>
            <p style="margin:2px 0 0;">RPE terisi: ${withRpe}</p>
            ${
                week.missing_rpe > 0
                    ? `<p style="margin:2px 0 0;color:#b45309;font-weight:600;">${week.missing_rpe} sesi tanpa RPE</p>`
                    : ''
            }
        </div>
    `;
}

const options = computed(() => ({
    chart: { type: 'bar' },
    colors: colors.value,
    plotOptions: {
        bar: {
            distributed: true,
            borderRadius: 6,
            columnWidth: '55%',
        },
    },
    legend: { show: false },
    xaxis: {
        categories: categories.value,
        labels: { style: { fontSize: '11px' } },
    },
    yaxis: {
        min: 0,
        max: 100,
        tickAmount: 4,
        labels: { formatter: (value) => `${Math.round(value)}%` },
    },
    tooltip: {
        custom: ({ dataPointIndex }) => tooltipHtml(props.weeklyLoads[dataPointIndex]),
    },
}));
</script>

<template>
    <BaseChart type="bar" :height="height" :series="series" :options="options" />
</template>
