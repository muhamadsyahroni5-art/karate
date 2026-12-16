<script setup>
import { computed } from 'vue';
import BaseChart from './BaseChart.vue';
import { formatNumber } from '@/lib/ui';

const props = defineProps({
    days: { type: Array, default: () => [] },
    height: { type: Number, default: 260 },
});

const categories = computed(() => props.days.map((day) => day.label ?? day.date));

const series = computed(() => [
    {
        name: 'Beban harian',
        data: props.days.map((day) => day.load),
    },
]);

const colors = computed(() =>
    props.days.map((day) => (day.sessions > 0 ? '#0f766e' : '#cbd5e1')),
);

function tooltipHtml(day) {
    if (!day) {
        return '';
    }

    return `
        <div style="padding:8px 10px;font-size:12px;line-height:1.5;color:#0f172a;background:#ffffff;border-radius:8px;box-shadow:0 6px 16px rgba(15,23,42,0.18);">
            <p style="margin:0;font-weight:700;">${day.label ?? day.date}</p>
            <p style="margin:2px 0 0;">Beban: <strong>${formatNumber(day.load, 0)} AU</strong></p>
            <p style="margin:2px 0 0;">Sesi: ${day.sessions}</p>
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
            columnWidth: '52%',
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
    tooltip: {
        custom: ({ dataPointIndex }) => tooltipHtml(props.days[dataPointIndex]),
    },
}));
</script>

<template>
    <BaseChart type="bar" :height="height" :series="series" :options="options" />
</template>
