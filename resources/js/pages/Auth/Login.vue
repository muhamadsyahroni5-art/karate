<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import GuestLayout from '@/components/GuestLayout.vue';
import Input from '@/components/Ui/Input.vue';
import Button from '@/components/Ui/Button.vue';
import { Mail, Lock } from 'lucide-vue-next';

defineProps({
    status: { type: String, default: '' },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit() {
    form.post(route('login.store'), {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <GuestLayout>
        <Head title="Masuk" />

        <h2 class="text-lg font-bold text-slate-900 dark:text-white">Masuk ke akun</h2>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Gunakan email dan kata sandi yang terdaftar.</p>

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

            <Input
                v-model="form.password"
                type="password"
                label="Kata sandi"
                placeholder="••••••••"
                autocomplete="current-password"
                required
                :error="form.errors.password"
            />

            <div class="flex items-center justify-between gap-3">
                <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
                    <input v-model="form.remember" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-teal-700 focus:ring-teal-600" />
                    Ingat saya
                </label>
                <Link :href="route('password.request')" class="text-sm font-semibold text-teal-700 hover:text-teal-800 dark:text-teal-300">
                    Lupa kata sandi?
                </Link>
            </div>

            <Button type="submit" class="w-full" size="lg" :disabled="form.processing">
                {{ form.processing ? 'Memproses...' : 'Masuk' }}
            </Button>
        </form>

        <div class="mt-6 rounded-xl bg-slate-50 p-4 text-xs leading-relaxed text-slate-500 ring-1 ring-slate-200/70 dark:bg-slate-800/50 dark:text-slate-400 dark:ring-slate-700">
            <p class="font-semibold text-slate-700 dark:text-slate-200">Akun demo:</p>
            <p class="mt-1">Admin: admin@karate.test · Pelatih: pelatih@karate.test</p>
            <p>Atlet: atlet@karate.test · Orang tua: ortu@karate.test</p>
            <p>Kata sandi semua akun: <span class="font-mono font-semibold">password</span></p>
        </div>
    </GuestLayout>
</template>
