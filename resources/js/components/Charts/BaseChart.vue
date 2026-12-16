<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import ApexCharts from 'apexcharts';
import 'apexcharts/features/exports';
import 'apexcharts/features/annotations';

const props = defineProps({
    type: { type: String, default: 'line' },
    height: { type: Number, default: 320 },
    series: { type: Array, required: true },
    options: { type: Object, default: () => ({}) },
});

const el = ref(null);
let chart = null;

function baseOptions() {
    const isDark = document.documentElement.classList.contains('dark');
    const overrides = props.options ?? {};

    return {
        theme: { mode: isDark ? 'dark' : 'light' },
        grid: {
            borderColor: isDark ? '#1e293b' : '#e2e8f0',
            strokeDashArray: 4,
        },
        dataLabels: { enabled: false },
        ...overrides,
        chart: {
            type: props.type,
            height: props.height,
            fontFamily: 'Plus Jakarta Sans, ui-sans-serif, system-ui, sans-serif',
            foreColor: isDark ? '#cbd5e1' : '#475569',
            toolbar: { show: false },
            zoom: { enabled: false },
            animations: { speed: 350 },
            background: 'transparent',
            ...(overrides.chart ?? {}),
        },
        tooltip: {
            theme: isDark ? 'dark' : 'light',
            ...(overrides.tooltip ?? {}),
        },
        legend: {
            position: 'bottom',
            horizontalAlign: 'center',
            fontSize: '12px',
            labels: { colors: isDark ? '#cbd5e1' : '#475569' },
            ...(overrides.legend ?? {}),
        },
    };
}

function render() {
    if (!el.value) {
        return;
    }

    if (chart) {
        chart.destroy();
        chart = null;
    }

    chart = new ApexCharts(el.value, {
        ...baseOptions(),
        series: props.series,
    });
    chart.render();
}

async function exportPng(filename = 'grafik.png') {
    if (!chart) {
        return false;
    }

    const result = await chart.dataURI({ scale: 2 });
    const uri = result?.imgURI;

    if (!uri) {
        return false;
    }

    const link = document.createElement('a');
    link.href = uri;
    link.download = filename.endsWith('.png') ? filename : `${filename}.png`;
    document.body.appendChild(link);
    link.click();
    link.remove();

    return true;
}

defineExpose({ exportPng });

onMounted(render);
watch(() => [props.series, props.options], render, { deep: true });
onBeforeUnmount(() => {
    if (chart) {
        chart.destroy();
        chart = null;
    }
});
</script>

<template>
    <div ref="el" class="w-full"></div>
</template>
