<script setup>
import { Head } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import AppLayout from '@/components/AppLayout.vue';
import UserForm from './Partials/UserForm.vue';

defineProps({
    options: { type: Object, default: () => ({}) },
});
</script>

<template>
    <AppLayout>
        <Head title="Tambah Pengguna" />

        <div class="mb-6">
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Tambah Pengguna</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Buat akun baru dan tetapkan perannya.</p>
        </div>

        <UserForm
            :options="options"
            method="post"
            :submit-url="route('users.store')"
            :cancel-url="route('users.index')"
        />
    </AppLayout>
</template>
