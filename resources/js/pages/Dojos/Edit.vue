<script setup>
import { Head } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import AppLayout from '@/components/AppLayout.vue';
import DojoForm from './Partials/DojoForm.vue';

const props = defineProps({
    dojo: { type: Object, required: true },
});
</script>

<template>
    <AppLayout>
        <Head :title="`Ubah Dojo ${dojo.name}`" />

        <div class="mb-6">
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Ubah Dojo</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ dojo.name }}</p>
        </div>

        <DojoForm :dojo="dojo" method="put" :submit-url="route('dojos.update', dojo.id)" />
    </AppLayout>
</template>
