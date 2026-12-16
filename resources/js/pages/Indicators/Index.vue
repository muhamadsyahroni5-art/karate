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
    indicators: { type: Array, default: () => [] },
});

const deletingId = ref(null);

async function destroy(indicator) {
    const confirmed = await confirmAction({
        title: 'Hapus Indikator',
        message: `Hapus indikator ${indicator.name}?`,
        detail: 'Indikator yang sudah dipakai pada penilaian tidak dapat dihapus.',
        confirmLabel: 'Hapus Indikator',
    });

    if (!confirmed) return;

    deletingId.value = indicator.id;
    router.delete(route('indicators.destroy', indicator.id), {
        preserveScroll: true,
        onFinish: () => {
            deletingId.value = null;
        },
    });
}
</script>

<template>
    <AppLayout>
        <Head title="Indikator & Norma" />

        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Indikator & Norma</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Kelola indikator penilaian, panduan pengukuran, dan norma normalisasi 0–100.</p>
            </div>
            <Link :href="route('indicators.create')" :class="buttonClasses('primary')">
                <Plus class="h-4 w-4" /> Tambah Indikator
            </Link>
        </div>

        <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-slate-800">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm dark:divide-slate-800">
                    <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            <th class="px-5 py-3.5">Indikator</th>
                            <th class="px-4 py-3.5">Kategori</th>
                            <th class="px-4 py-3.5">Arah</th>
                            <th class="px-4 py-3.5">Tipe Input</th>
                            <th class="px-4 py-3.5">Cakupan</th>
                            <th class="px-4 py-3.5 text-center">Bobot</th>
                            <th class="px-4 py-3.5 text-center">Norma</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <tr v-for="indicator in indicators" :key="indicator.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30">
                            <td class="px-5 py-3.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-semibold text-slate-900 dark:text-white">{{ indicator.name }}</span>
                                    <Badge :tone="indicator.is_active ? 'green' : 'slate'">{{ indicator.is_active ? 'Aktif' : 'Nonaktif' }}</Badge>
                                    <Badge v-if="indicator.is_used" tone="violet">Dipakai</Badge>
                                </div>
                                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                    <span class="font-mono">{{ indicator.code }}</span> · satuan {{ indicator.unit }}
                                </p>
                            </td>
                            <td class="px-4 py-3.5 text-slate-600 dark:text-slate-300">{{ indicator.category }}</td>
                            <td class="px-4 py-3.5">
                                <Badge :tone="indicator.direction === 'lower_is_better' ? 'amber' : 'teal'">{{ indicator.direction_label }}</Badge>
                            </td>
                            <td class="px-4 py-3.5 text-slate-600 dark:text-slate-300">{{ indicator.input_type_label }}</td>
                            <td class="px-4 py-3.5 text-slate-600 dark:text-slate-300">{{ indicator.discipline_scope_label }}</td>
                            <td class="px-4 py-3.5 text-center text-slate-600 dark:text-slate-300">{{ indicator.default_weight }}</td>
                            <td class="px-4 py-3.5 text-center text-slate-600 dark:text-slate-300">{{ indicator.norms_count }}</td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center justify-end gap-2">
                                    <Link :href="route('indicators.edit', indicator.id)" :class="buttonClasses('secondary', 'sm')">
                                        <Pencil class="h-3.5 w-3.5" /> Ubah
                                    </Link>
                                    <Button variant="danger" size="sm" :disabled="deletingId === indicator.id" @click="destroy(indicator)">
                                        <Trash2 class="h-3.5 w-3.5" /> Hapus
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="indicators.length === 0">
                            <td colspan="8" class="px-5 py-12 text-center text-sm text-slate-500 dark:text-slate-400">Belum ada indikator.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
