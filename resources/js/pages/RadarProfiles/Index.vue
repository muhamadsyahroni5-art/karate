<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import AppLayout from '@/components/AppLayout.vue';
import Badge from '@/components/Ui/Badge.vue';
import Button from '@/components/Ui/Button.vue';
import { confirmAction } from '@/lib/confirm';
import { buttonClasses } from '@/lib/ui';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';

defineProps({
    profiles: { type: Array, default: () => [] },
});

const deletingId = ref(null);

async function destroy(profile) {
    const confirmed = await confirmAction({
        title: 'Hapus Profil Radar',
        message: `Hapus profil radar ${profile.name}?`,
        detail: 'Profil radar yang dihapus tidak dapat dipulihkan.',
        confirmLabel: 'Hapus Profil',
    });

    if (!confirmed) return;

    deletingId.value = profile.id;
    router.delete(route('radar-profiles.destroy', profile.id), {
        preserveScroll: true,
        onFinish: () => {
            deletingId.value = null;
        },
    });
}
</script>

<template>
    <AppLayout>
        <Head title="Profil Radar" />

        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Profil Radar</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    Atur sumbu radar (6–8 indikator) per disiplin dan dojo.
                </p>
            </div>
            <Link :href="route('radar-profiles.create')" :class="buttonClasses('primary')">
                <Plus class="h-4 w-4" /> Tambah Profil
            </Link>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <div
                v-for="profile in profiles"
                :key="profile.id"
                class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-slate-800"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ profile.name }}</h2>
                            <Badge v-if="profile.is_default" tone="green">Default</Badge>
                            <Badge tone="slate">{{ profile.axes_count }} sumbu</Badge>
                        </div>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            {{ profile.discipline_label }}<span v-if="profile.dojo_name"> · {{ profile.dojo_name }}</span>
                        </p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <Link :href="route('radar-profiles.edit', profile.id)" :class="buttonClasses('secondary', 'sm')">
                            <Pencil class="h-3.5 w-3.5" /> Ubah
                        </Link>
                        <Button variant="danger" size="sm" :disabled="deletingId === profile.id" @click="destroy(profile)">
                            <Trash2 class="h-3.5 w-3.5" />
                        </Button>
                    </div>
                </div>

                <ol class="mt-4 flex flex-wrap gap-2">
                    <li
                        v-for="(label, index) in profile.axes_labels"
                        :key="index"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-300"
                    >
                        <span class="text-[10px] font-bold text-slate-400">{{ index + 1 }}</span>
                        {{ label }}
                    </li>
                </ol>
            </div>

            <div
                v-if="profiles.length === 0"
                class="rounded-2xl bg-white p-10 text-center text-sm text-slate-500 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:text-slate-400 dark:ring-slate-800 lg:col-span-2"
            >
                Belum ada profil radar.
            </div>
        </div>
    </AppLayout>
</template>
