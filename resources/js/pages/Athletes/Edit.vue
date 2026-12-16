<script setup>
import { Head } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import AppLayout from '@/components/AppLayout.vue';
import AthleteForm from './Partials/AthleteForm.vue';

const props = defineProps({
    athlete: { type: Object, required: true },
    options: { type: Object, default: () => ({}) },
});
</script>

<template>
    <AppLayout>
        <Head :title="`Ubah Atlet ${athlete.full_name}`" />

        <div class="mb-6">
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Ubah Data Atlet</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ athlete.full_name }}</p>
        </div>

        <AthleteForm
            :athlete="athlete"
            :options="options"
            method="put"
            :submit-url="route('athletes.update', athlete.id)"
            :cancel-url="route('athletes.show', athlete.id)"
        />
    </AppLayout>
</template>
