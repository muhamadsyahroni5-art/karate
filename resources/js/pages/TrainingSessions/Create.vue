<script setup>
import { Head } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import AppLayout from '@/components/AppLayout.vue';
import SessionForm from './Partials/SessionForm.vue';

defineProps({
    options: { type: Object, default: () => ({}) },
    defaultDate: { type: String, default: '' },
});
</script>

<template>
    <AppLayout>
        <Head title="Tambah Sesi Latihan" />

        <div class="mb-6">
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Tambah Sesi Latihan</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Buat sesi baru, lalu isi kehadiran dan RPE atlet.</p>
        </div>

        <SessionForm
            :options="options"
            :default-date="defaultDate"
            method="post"
            :submit-url="route('training-sessions.store')"
            :cancel-url="route('training-sessions.index')"
        />
    </AppLayout>
</template>
