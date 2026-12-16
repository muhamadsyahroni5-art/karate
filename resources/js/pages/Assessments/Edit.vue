<script setup>
import { Head } from '@inertiajs/vue3';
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
    assessment: { type: Object, required: true },
});
</script>

<template>
    <AppLayout>
        <Head :title="`Ubah Penilaian ${assessment.period_label}`" />

        <div class="mb-6">
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Ubah Penilaian Bulanan</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                {{ assessment.period_label }} · {{ athlete.full_name }} · Status saat ini:
                {{ assessment.status_label }}
            </p>
        </div>

        <AssessmentForm
            mode="edit"
            :athlete="athlete"
            :indicators="indicators"
            :period="period"
            :period-label="period_label"
            :phases="phases"
            :statuses="statuses"
            :will-restore="will_restore"
            :previous-assessment="previous_assessment"
            :assessment="assessment"
        />
    </AppLayout>
</template>
