<script setup>
import { Head } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import AppLayout from '@/components/AppLayout.vue';
import RadarProfileForm from './Partials/RadarProfileForm.vue';

const props = defineProps({
    profile: { type: Object, required: true },
    options: { type: Object, default: () => ({}) },
});
</script>

<template>
    <AppLayout>
        <Head :title="`Ubah Profil ${profile.name}`" />

        <div class="mb-6">
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Ubah Profil Radar</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ profile.name }}</p>
        </div>

        <RadarProfileForm
            :profile="profile"
            :options="options"
            method="put"
            :submit-url="route('radar-profiles.update', profile.id)"
        />
    </AppLayout>
</template>
