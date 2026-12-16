<script setup>
import { computed } from 'vue';
import BaseChart from './BaseChart.vue';

const props = defineProps({
    weeklyLoads: { type: Array, default: () => [] },
    height: { type: Number, default: 280 },
});

const categories = computed(() => props.weeklyLoads.map((week) => week.label));

const series = computed(() => [
    {
        name: 'Beban sRPE',
        data: props.weeklyLoads.map((week) => week.load),
    },
]);

const options = computed(() => ({
    chart: { type: 'bar' },
    colors: ['#0f766e'],
    plotOptions: {
        bar: {
            borderRadius: 6,
            columnWidth: '55%',
        },
    },
    xaxis: {
        categories: categories.value,
        labels: { style: { fontSize: '11px' } },
    },
    yaxis: {
        labels: { formatter: (value) => Math.round(value) },
    },
    tooltip: {
        y: { formatter: (value) => `${new Intl.NumberFormat('id-ID').format(value)} AU` },
    },
}));
</script>

<template>
    <BaseChart type="bar" :height="height" :series="series" :options="options" />
</template>
