<script setup>
import { computed, ref } from 'vue';
import BaseChart from './BaseChart.vue';
import { formatScore } from '@/lib/ui';

const props = defineProps({
    radar: { type: Object, required: true },
    height: { type: Number, default: 360 },
});

const chartRef = ref(null);

const visibleRows = computed(() => {
    const data = props.radar?.series ?? {};
    const rows = [
        { name: 'Bulan ini', data: data.current ?? [], color: '#0f766e', dashArray: 0, fillOpacity: 0.22 },
        { name: 'Pembanding', data: data.compare ?? [], color: '#64748b', dashArray: 5, fillOpacity: 0.05 },
        { name: 'Target', data: data.target ?? [], color: '#d97706', dashArray: 5, fillOpacity: 0.05 },
        { name: 'Rata-rata kategori', data: data.category_average ?? [], color: '#8b5cf6', dashArray: 2, fillOpacity: 0.03 },
    ];

    return rows.filter((item, index) => index === 0 || item.data.some((value) => value !== null && value !== undefined));
});

const series = computed(() => visibleRows.value.map(({ name, data }) => ({ name, data })));

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (character) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;',
    })[character]);
}

function tooltipRow(label, value, color) {
    return `<div style="display:flex;justify-content:space-between;gap:16px;"><span>${escapeHtml(label)}</span><span style="font-weight:700;${color ? `color:${color};` : ''}">${escapeHtml(value)}</span></div>`;
}

function tooltipHtml(dataPointIndex) {
    const axis = props.radar?.axes?.[dataPointIndex];

    if (!axis) {
        return '';
    }

    const isDark = document.documentElement.classList.contains('dark');
    const labelColor = isDark ? '#f1f5f9' : '#0f172a';
    const mutedColor = isDark ? '#94a3b8' : '#64748b';
    const raw = axis.current_raw !== null && axis.current_raw !== undefined
        ? `${formatScore(axis.current_raw, 2)} ${axis.unit ?? ''}`.trim()
        : '—';
    const delta = axis.delta !== null && axis.delta !== undefined
        ? `${Number(axis.delta) > 0 ? '+' : ''}${formatScore(axis.delta)}`
        : '—';
    const deltaColor = axis.delta === null || axis.delta === undefined
        ? mutedColor
        : Number(axis.delta) > 0
          ? '#34d399'
          : Number(axis.delta) < 0
            ? '#fb7185'
            : mutedColor;

    const rows = [
        tooltipRow('Nilai mentah', raw),
        tooltipRow('Skor', formatScore(axis.current_score)),
        tooltipRow('Pembanding', axis.compare_score !== null && axis.compare_score !== undefined ? formatScore(axis.compare_score) : '—', '#94a3b8'),
        tooltipRow('Selisih', delta, deltaColor),
    ];

    if (axis.target_score !== null && axis.target_score !== undefined) {
        rows.push(tooltipRow('Target', formatScore(axis.target_score), '#f59e0b'));
    }

    if (axis.category_average !== null && axis.category_average !== undefined) {
        rows.push(tooltipRow('Rata-rata kategori', formatScore(axis.category_average), '#a78bfa'));
    }

    return `<div style="min-width:210px;padding:2px 2px 4px;font-size:12px;line-height:1.6;color:${labelColor};">
        <div style="margin-bottom:6px;font-weight:700;">${escapeHtml(axis.label)}</div>
        <div style="color:${mutedColor};">${rows.join('')}</div>
    </div>`;
}

const options = computed(() => ({
    chart: { type: 'radar' },
    labels: props.radar?.labels ?? [],
    colors: visibleRows.value.map((row) => row.color),
    stroke: {
        width: 2.5,
        dashArray: visibleRows.value.map((row) => row.dashArray),
    },
    fill: { opacity: visibleRows.value.map((row) => row.fillOpacity) },
    markers: { size: 4, hover: { size: 6 } },
    yaxis: { show: false, min: 0, max: 100, tickAmount: 4 },
    plotOptions: {
        radar: {
            polygons: {
                strokeColors: '#cbd5e1',
                connectorColors: '#cbd5e1',
                fill: { colors: ['transparent'] },
            },
            size: undefined,
        },
    },
    xaxis: {
        labels: {
            style: {
                fontSize: '11px',
                fontWeight: 600,
            },
        },
    },
    tooltip: {
        custom: ({ dataPointIndex }) => tooltipHtml(dataPointIndex),
    },
}));

function exportPng(filename) {
    return chartRef.value?.exportPng(filename);
}

defineExpose({ exportPng });
</script>

<template>
    <div>
        <BaseChart
            v-if="(radar?.labels ?? []).length >= 3"
            ref="chartRef"
            type="radar"
            :height="height"
            :series="series"
            :options="options"
        />
        <div v-else class="flex h-64 items-center justify-center rounded-xl bg-slate-50 text-sm text-slate-500 dark:bg-slate-800/50 dark:text-slate-400">
            Data indikator belum cukup untuk menampilkan radar.
        </div>
    </div>
</template>
