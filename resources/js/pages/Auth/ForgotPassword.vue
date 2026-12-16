<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import GuestLayout from '@/components/GuestLayout.vue';
import Input from '@/components/Ui/Input.vue';
import Button from '@/components/Ui/Button.vue';

defineProps({
    status: { type: String, default: '' },
});

const form = useForm({
    email: '',
});

function submit() {
    form.post(route('password.email'));
}
</script>

<template>
    <GuestLayout>
        <Head title="Lupa Kata Sandi" />

        <h2 class="text-lg font-bold text-slate-900 dark:text-white">Lupa kata sandi</h2>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
            Masukkan email akun Anda. Kami akan mengirimkan tautan untuk mengatur ulang kata sandi.
        </p>

        <div v-if="status" class="mt-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 ring-1 ring-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:ring-emerald-800">
            {{ status }}
        </div>

        <form class="mt-6 space-y-4" @submit.prevent="submit">
            <Input
                v-model="form.email"
                type="email"
                label="Email"
                placeholder="nama@dojo.test"
                autocomplete="username"
                required
                :error="form.errors.email"
            />

            <Button type="submit" class="w-full" size="lg" :disabled="form.processing">
                {{ form.processing ? 'Mengirim...' : 'Kirim tautan reset' }}
            </Button>

            <Link :href="route('login')" class="block text-center text-sm font-semibold text-teal-700 hover:text-teal-800 dark:text-teal-300">
                Kembali ke halaman masuk
            </Link>
        </form>
    </GuestLayout>
</template>
