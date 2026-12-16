<script setup>
import { computed } from 'vue';
import BaseChart from './BaseChart.vue';
import { formatNumber } from '@/lib/ui';

const props = defineProps({
    weeklyLoads: { type: Array, default: () => [] },
    height: { type: Number, default: 280 },
});

const categories = computed(() => props.weeklyLoads.map((week) => week.label));

const average = computed(() => {
    const weeks = props.weeklyLoads.filter((week) => week.load > 0);

    if (weeks.length === 0) {
        return 0;
    }

    return Math.round(weeks.reduce((sum, week) => sum + week.load, 0) / weeks.length);
});

const barColors = computed(() =>
    props.weeklyLoads.map((week) => (week.missing_rpe > 0 ? '#f59e0b' : '#0f766e')),
);

const series = computed(() => [
    {
        name: 'Beban sRPE',
        data: props.weeklyLoads.map((week) => week.load),
    },
]);

function tooltipHtml(week) {
    if (!week) {
        return '';
    }

    const coverage = week.rpe_coverage_percent ?? null;

    return `
        <div style="padding:8px 10px;font-size:12px;line-height:1.5;color:#0f172a;background:#ffffff;border-radius:8px;box-shadow:0 6px 16px rgba(15,23,42,0.18);">
            <p style="margin:0;font-weight:700;">Minggu ${week.label}</p>
            <p style="margin:2px 0 0;">Beban: <strong>${formatNumber(week.load, 0)} AU</strong></p>
            <p style="margin:2px 0 0;">Sesi hadir: ${week.sessions}</p>
            <p style="margin:2px 0 0;">RPE terisi: ${coverage === null ? '—' : `${formatNumber(coverage, 1)}%`}</p>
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
    colors: barColors.value,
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
        labels: { formatter: (value) => Math.round(value) },
    },
    annotations:
        average.value > 0
            ? {
                  yaxis: [
                      {
                          y: average.value,
                          borderColor: '#0ea5e9',
                          strokeDashArray: 4,
                          label: {
                              text: `Rata-rata ${formatNumber(average.value, 0)} AU`,
                              position: 'left',
                              textAnchor: 'start',
                              style: {
                                  background: '#0ea5e9',
                                  color: '#ffffff',
                                  fontSize: '10px',
                                  fontWeight: 600,
                              },
                          },
                      },
                  ],
              }
            : {},
    tooltip: {
        custom: ({ dataPointIndex }) => tooltipHtml(props.weeklyLoads[dataPointIndex]),
    },
}));
</script>

<template>
    <BaseChart type="bar" :height="height" :series="series" :options="options" />
</template>
