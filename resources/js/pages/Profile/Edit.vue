<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import AppLayout from '@/components/AppLayout.vue';
import Card from '@/components/Ui/Card.vue';
import Input from '@/components/Ui/Input.vue';
import Button from '@/components/Ui/Button.vue';

const props = defineProps({
    user: { type: Object, required: true },
});

const profileForm = useForm({
    name: props.user.name ?? '',
    email: props.user.email ?? '',
    phone: props.user.phone ?? '',
});

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

function updateProfile() {
    profileForm.put(route('profile.update'), { preserveScroll: true });
}

function updatePassword() {
    passwordForm.put(route('profile.password'), {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
    });
}
</script>

<template>
    <AppLayout>
        <Head title="Profil Saya" />

        <div class="mb-6">
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Profil Saya</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                {{ user.role_label ?? 'Pengguna' }}<span v-if="user.dojo_name"> · {{ user.dojo_name }}</span>
            </p>
        </div>

        <div class="grid gap-6 xl:grid-cols-2">
            <Card title="Informasi Akun" subtitle="Perbarui nama, email, dan nomor telepon">
                <form class="space-y-4" @submit.prevent="updateProfile">
                    <Input v-model="profileForm.name" label="Nama lengkap" required :error="profileForm.errors.name" />
                    <Input v-model="profileForm.email" type="email" label="Email" required :error="profileForm.errors.email" />
                    <Input v-model="profileForm.phone" label="Telepon (opsional)" :error="profileForm.errors.phone" />
                    <div class="flex justify-end">
                        <Button type="submit" :disabled="profileForm.processing">
                            {{ profileForm.processing ? 'Menyimpan...' : 'Simpan Profil' }}
                        </Button>
                    </div>
                </form>
            </Card>

            <Card title="Ubah Kata Sandi" subtitle="Gunakan minimal 8 karakter">
                <form class="space-y-4" @submit.prevent="updatePassword">
                    <Input v-model="passwordForm.current_password" type="password" label="Kata sandi saat ini" required autocomplete="current-password" :error="passwordForm.errors.current_password" />
                    <Input v-model="passwordForm.password" type="password" label="Kata sandi baru" required autocomplete="new-password" :error="passwordForm.errors.password" />
                    <Input v-model="passwordForm.password_confirmation" type="password" label="Konfirmasi kata sandi baru" required autocomplete="new-password" :error="passwordForm.errors.password_confirmation" />
                    <div class="flex justify-end">
                        <Button type="submit" :disabled="passwordForm.processing">
                            {{ passwordForm.processing ? 'Menyimpan...' : 'Ubah Kata Sandi' }}
                        </Button>
                    </div>
                </form>
            </Card>
        </div>
    </AppLayout>
</template>
