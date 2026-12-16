<script setup>
import { Head } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import AppLayout from '@/components/AppLayout.vue';
import SessionForm from './Partials/SessionForm.vue';

const props = defineProps({
    session: { type: Object, required: true },
    options: { type: Object, default: () => ({}) },
});
</script>

<template>
    <AppLayout>
        <Head title="Ubah Sesi Latihan" />

        <div class="mb-6">
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Ubah Sesi Latihan</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Perbarui detail sesi latihan.</p>
        </div>

        <SessionForm
            :session="session"
            :options="options"
            method="put"
            :submit-url="route('training-sessions.update', session.id)"
            :cancel-url="route('training-sessions.show', session.id)"
        />
    </AppLayout>
</template>
