<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import AppLayout from '@/components/AppLayout.vue';
import Button from '@/components/Ui/Button.vue';
import { confirmAction } from '@/lib/confirm';
import { buttonClasses } from '@/lib/ui';
import { Building2, Plus, Trash2, Users } from 'lucide-vue-next';

defineProps({
    dojos: { type: Array, default: () => [] },
    canCreate: { type: Boolean, default: false },
});

const deletingId = ref(null);

async function destroy(dojo) {
    const confirmed = await confirmAction({
        title: 'Hapus Dojo',
        message: `Hapus dojo ${dojo.name}?`,
        detail: 'Dojo yang masih memiliki data terkait mungkin tidak dapat dihapus.',
        confirmLabel: 'Hapus Dojo',
    });

    if (!confirmed) return;

    deletingId.value = dojo.id;
    router.delete(route('dojos.destroy', dojo.id), {
        preserveScroll: true,
        onFinish: () => {
            deletingId.value = null;
        },
    });
}
</script>

<template>
    <AppLayout>
        <Head title="Dojo" />

        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Dojo</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Kelola cabang dojo dan ringkasan datanya.</p>
            </div>
            <Link v-if="canCreate" :href="route('dojos.create')" :class="buttonClasses('primary')">
                <Plus class="h-4 w-4" /> Tambah Dojo
            </Link>
        </div>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <div
                v-for="dojo in dojos"
                :key="dojo.id"
                class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-slate-800"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-teal-700 dark:bg-teal-950/60 dark:text-teal-300">
                            <Building2 class="h-5 w-5" />
                        </span>
                        <div>
                            <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ dojo.name }}</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ dojo.city || 'Kota belum diisi' }}</p>
                        </div>
                    </div>
                </div>

                <dl class="mt-4 grid grid-cols-2 gap-2 text-xs">
                    <div class="rounded-xl bg-slate-50 p-2.5 dark:bg-slate-800/50">
                        <dt class="text-slate-500 dark:text-slate-400">Pengguna</dt>
                        <dd class="mt-0.5 text-base font-extrabold text-slate-900 dark:text-white">{{ dojo.users_count }}</dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-2.5 dark:bg-slate-800/50">
                        <dt class="text-slate-500 dark:text-slate-400">Atlet</dt>
                        <dd class="mt-0.5 text-base font-extrabold text-slate-900 dark:text-white">{{ dojo.athletes_count }}</dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-2.5 dark:bg-slate-800/50">
                        <dt class="text-slate-500 dark:text-slate-400">Sesi Latihan</dt>
                        <dd class="mt-0.5 text-base font-extrabold text-slate-900 dark:text-white">{{ dojo.training_sessions_count }}</dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-2.5 dark:bg-slate-800/50">
                        <dt class="text-slate-500 dark:text-slate-400">Profil Radar</dt>
                        <dd class="mt-0.5 text-base font-extrabold text-slate-900 dark:text-white">{{ dojo.radar_profiles_count }}</dd>
                    </div>
                </dl>

                <div class="mt-4 flex items-center justify-end gap-2 border-t border-slate-100 pt-4 dark:border-slate-800">
                    <Link :href="route('dojos.edit', dojo.id)" :class="buttonClasses('secondary', 'sm')">Ubah</Link>
                    <Button variant="danger" size="sm" :disabled="deletingId === dojo.id" @click="destroy(dojo)">
                        <Trash2 class="h-3.5 w-3.5" />
                    </Button>
                </div>
            </div>

            <div
                v-if="dojos.length === 0"
                class="rounded-2xl bg-white p-10 text-center text-sm text-slate-500 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:text-slate-400 dark:ring-slate-800 md:col-span-2 xl:col-span-3"
            >
                Belum ada dojo.
            </div>
        </div>
    </AppLayout>
</template>
