<script setup>
import { Head } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import AppLayout from '@/components/AppLayout.vue';
import RadarProfileForm from './Partials/RadarProfileForm.vue';

defineProps({
    options: { type: Object, default: () => ({}) },
});
</script>

<template>
    <AppLayout>
        <Head title="Tambah Profil Radar" />

        <div class="mb-6">
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Tambah Profil Radar</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Pilih 6–8 indikator yang akan menjadi sumbu radar.</p>
        </div>

        <RadarProfileForm :options="options" method="post" :submit-url="route('radar-profiles.store')" />
    </AppLayout>
</template>
