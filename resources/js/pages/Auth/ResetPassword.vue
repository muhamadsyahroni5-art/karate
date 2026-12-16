<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import GuestLayout from '@/components/GuestLayout.vue';
import Input from '@/components/Ui/Input.vue';
import Button from '@/components/Ui/Button.vue';

const props = defineProps({
    token: { type: String, required: true },
    email: { type: String, default: '' },
    status: { type: String, default: '' },
});

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

function submit() {
    form.post(route('password.update'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <GuestLayout>
        <Head title="Atur Ulang Kata Sandi" />

        <h2 class="text-lg font-bold text-slate-900 dark:text-white">Atur ulang kata sandi</h2>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Buat kata sandi baru untuk akun Anda.</p>

        <div v-if="status" class="mt-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 ring-1 ring-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:ring-emerald-800">
            {{ status }}
        </div>

        <form class="mt-6 space-y-4" @submit.prevent="submit">
            <Input v-model="form.email" type="email" label="Email" autocomplete="username" required :error="form.errors.email" />
            <Input v-model="form.password" type="password" label="Kata sandi baru" autocomplete="new-password" required :error="form.errors.password" />
            <Input v-model="form.password_confirmation" type="password" label="Konfirmasi kata sandi baru" autocomplete="new-password" required :error="form.errors.password_confirmation" />

            <Button type="submit" class="w-full" size="lg" :disabled="form.processing">
                {{ form.processing ? 'Menyimpan...' : 'Simpan kata sandi' }}
            </Button>
        </form>
    </GuestLayout>
</template>
