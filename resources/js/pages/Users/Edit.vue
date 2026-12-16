<script setup>
import { Head } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import AppLayout from '@/components/AppLayout.vue';
import UserForm from './Partials/UserForm.vue';

const props = defineProps({
    user: { type: Object, required: true },
    options: { type: Object, default: () => ({}) },
});
</script>

<template>
    <AppLayout>
        <Head :title="`Ubah Pengguna ${user.name}`" />

        <div class="mb-6">
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Ubah Pengguna</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ user.name }} · {{ user.email }}</p>
        </div>

        <UserForm
            :user="user"
            :options="options"
            method="put"
            :submit-url="route('users.update', user.id)"
            :cancel-url="route('users.index')"
        />
    </AppLayout>
</template>
