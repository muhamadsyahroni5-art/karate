<script setup>
import { Head } from '@inertiajs/vue3';
import { AlertTriangle } from 'lucide-vue-next';
import AppLayout from '@/components/AppLayout.vue';
import AssessmentForm from './Partials/AssessmentForm.vue';

defineProps({
    athlete: { type: Object, required: true },
    indicators: { type: Array, default: () => [] },
    period: { type: String, required: true },
    period_label: { type: String, required: true },
    phases: { type: Array, default: () => [] },
    statuses: { type: Array, default: () => [] },
    will_restore: { type: Boolean, default: false },
    previous_assessment: { type: Object, default: null },
    period_notice: { type: String, default: null },
});
</script>

<template>
    <AppLayout>
        <Head :title="`Penilaian ${athlete.full_name}`" />

        <div class="mb-6">
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Buat Penilaian Bulanan</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Periode {{ period_label }} · {{ athlete.full_name }}</p>
        </div>

        <div
            v-if="period_notice"
            class="mb-6 flex items-start gap-3 rounded-2xl bg-amber-50 p-4 text-sm text-amber-800 ring-1 ring-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:ring-amber-800"
        >
            <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0" />
            <p>{{ period_notice }}</p>
        </div>

        <AssessmentForm
            mode="create"
            :athlete="athlete"
            :indicators="indicators"
            :period="period"
            :period-label="period_label"
            :phases="phases"
            :statuses="statuses"
            :will-restore="will_restore"
            :previous-assessment="previous_assessment"
        />
    </AppLayout>
</template>
