<script setup>
import { Head } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import AppLayout from '@/components/AppLayout.vue';
import AthleteForm from './Partials/AthleteForm.vue';

defineProps({
    options: { type: Object, default: () => ({}) },
});
</script>

<template>
    <AppLayout>
        <Head title="Tambah Atlet" />

        <div class="mb-6">
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Tambah Atlet</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Lengkapi data profil atlet baru.</p>
        </div>

        <AthleteForm
            :options="options"
            method="post"
            :submit-url="route('athletes.store')"
            :cancel-url="route('athletes.index')"
        />
    </AppLayout>
</template>
