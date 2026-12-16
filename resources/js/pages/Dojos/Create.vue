<script setup>
import { Head } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import AppLayout from '@/components/AppLayout.vue';
import DojoForm from './Partials/DojoForm.vue';
</script>

<template>
    <AppLayout>
        <Head title="Tambah Dojo" />

        <div class="mb-6">
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Tambah Dojo</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Tambahkan cabang dojo baru.</p>
        </div>

        <DojoForm method="post" :submit-url="route('dojos.store')" />
    </AppLayout>
</template>
