<script setup>
import { Head } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import AppLayout from '@/components/AppLayout.vue';
import IndicatorForm from './Partials/IndicatorForm.vue';

const props = defineProps({
    indicator: { type: Object, required: true },
    categories: { type: Array, default: () => [] },
    options: { type: Object, default: () => ({}) },
});
</script>

<template>
    <AppLayout>
        <Head :title="`Ubah Indikator ${indicator.name}`" />

        <div class="mb-6">
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Ubah Indikator</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ indicator.name }} ({{ indicator.code }})</p>
        </div>

        <IndicatorForm
            :indicator="indicator"
            :categories="categories"
            :options="options"
            method="put"
            :submit-url="route('indicators.update', indicator.id)"
        />
    </AppLayout>
</template>
