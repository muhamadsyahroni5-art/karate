<script setup>
import { reactive, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import AppLayout from '@/components/AppLayout.vue';
import Badge from '@/components/Ui/Badge.vue';
import Button from '@/components/Ui/Button.vue';
import Pagination from '@/components/Ui/Pagination.vue';
import { buttonClasses, formatScore, statusTone } from '@/lib/ui';
import { confirmAction } from '@/lib/confirm';
import { ClipboardList, Plus, Search, User } from 'lucide-vue-next';

const props = defineProps({
    athletes: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    options: { type: Object, default: () => ({}) },
    can: { type: Object, default: () => ({}) },
});

const filters = reactive({
    search: props.filters.search ?? '',
    belt: props.filters.belt ?? '',
    discipline: props.filters.discipline ?? '',
    status: props.filters.status ?? '',
    sort: props.filters.sort ?? 'name_asc',
});

function applyFilters() {
    const params = Object.fromEntries(
        Object.entries(filters).filter(([, value]) => value !== '' && value !== null && value !== undefined),
    );

    router.get(route('athletes.index'), params, { preserveState: true, replace: true, preserveScroll: true });
}

function resetFilters() {
    filters.search = '';
    filters.belt = '';
    filters.discipline = '';
    filters.status = '';
    filters.sort = 'name_asc';
    applyFilters();
}

const deletingId = ref(null);

async function destroy(athlete) {
    const confirmed = await confirmAction({
        title: 'Arsipkan Atlet',
        message: `Hapus atlet ${athlete.full_name}?`,
        detail: 'Data akan diarsipkan dan dapat dipulihkan oleh admin.',
        confirmLabel: 'Hapus Atlet',
    });

    if (!confirmed) {
        return;
    }

    deletingId.value = athlete.id;
    router.delete(route('athletes.destroy', athlete.id), {
        preserveScroll: true,
        onFinish: () => {
            deletingId.value = null;
        },
    });
}
</script>

<template>
    <AppLayout>
        <Head title="Data Atlet" />

        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Data Atlet</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Kelola profil atlet, filter berdasarkan sabuk, disiplin, dan status.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <Link v-if="can.create" :href="route('bulk-assessments.index')" :class="buttonClasses('secondary')">
                    <ClipboardList class="h-4 w-4" /> Input Massal
                </Link>
                <Link v-if="can.create" :href="route('athletes.create')" :class="buttonClasses('primary')">
                    <Plus class="h-4 w-4" /> Tambah Atlet
                </Link>
            </div>
        </div>

        <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-slate-800 sm:p-5">
            <form class="grid gap-3 md:grid-cols-2 xl:grid-cols-6" @submit.prevent="applyFilters">
                <div class="relative md:col-span-2">
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        v-model="filters.search"
                        type="search"
                        placeholder="Cari nama atau sabuk..."
                        class="w-full rounded-xl border-0 bg-white py-2.5 pl-9 pr-3.5 text-sm text-slate-900 shadow-sm ring-1 ring-inset ring-slate-300/80 focus:ring-2 focus:ring-teal-600 dark:bg-slate-950 dark:text-white dark:ring-slate-700"
                        @keyup.enter="applyFilters"
                    />
                </div>
                <select v-model="filters.belt" class="rounded-xl border-0 bg-white py-2.5 pl-3 pr-8 text-sm text-slate-800 shadow-sm ring-1 ring-inset ring-slate-300/80 focus:ring-2 focus:ring-teal-600 dark:bg-slate-950 dark:text-slate-100 dark:ring-slate-700" @change="applyFilters">
                    <option value="">Semua sabuk</option>
                    <option v-for="belt in options.belts ?? []" :key="belt" :value="belt">{{ belt }}</option>
                </select>
                <select v-model="filters.discipline" class="rounded-xl border-0 bg-white py-2.5 pl-3 pr-8 text-sm text-slate-800 shadow-sm ring-1 ring-inset ring-slate-300/80 focus:ring-2 focus:ring-teal-600 dark:bg-slate-950 dark:text-slate-100 dark:ring-slate-700" @change="applyFilters">
                    <option value="">Semua disiplin</option>
                    <option v-for="item in options.disciplines ?? []" :key="item.value" :value="item.value">{{ item.label }}</option>
                </select>
                <select v-model="filters.status" class="rounded-xl border-0 bg-white py-2.5 pl-3 pr-8 text-sm text-slate-800 shadow-sm ring-1 ring-inset ring-slate-300/80 focus:ring-2 focus:ring-teal-600 dark:bg-slate-950 dark:text-slate-100 dark:ring-slate-700" @change="applyFilters">
                    <option value="">Semua status</option>
                    <option v-for="item in options.statuses ?? []" :key="item.value" :value="item.value">{{ item.label }}</option>
                </select>
                <select v-model="filters.sort" class="rounded-xl border-0 bg-white py-2.5 pl-3 pr-8 text-sm text-slate-800 shadow-sm ring-1 ring-inset ring-slate-300/80 focus:ring-2 focus:ring-teal-600 dark:bg-slate-950 dark:text-slate-100 dark:ring-slate-700" @change="applyFilters">
                    <option v-for="item in options.sorts ?? []" :key="item.value" :value="item.value">{{ item.label }}</option>
                </select>
                <div class="flex items-center gap-2 md:col-span-2 xl:col-span-6">
                    <Button type="submit" size="sm">Terapkan</Button>
                    <Button type="button" variant="ghost" size="sm" @click="resetFilters">Reset</Button>
                </div>
            </form>
        </div>

        <div class="mt-5 overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-slate-800">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm dark:divide-slate-800">
                    <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            <th class="px-5 py-3.5">Atlet</th>
                            <th class="px-4 py-3.5">Profil</th>
                            <th class="px-4 py-3.5">Disiplin</th>
                            <th class="px-4 py-3.5">Status</th>
                            <th class="px-4 py-3.5">Skor Terakhir</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <tr v-for="athlete in athletes.data" :key="athlete.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <img v-if="athlete.photo_url" :src="athlete.photo_url" :alt="athlete.full_name" class="h-10 w-10 rounded-full object-cover" />
                                    <span v-else class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-teal-100 text-teal-700 dark:bg-teal-900/60 dark:text-teal-300">
                                        <User class="h-5 w-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <Link :href="route('athletes.show', athlete.id)" class="font-semibold text-slate-900 hover:text-teal-700 dark:text-white dark:hover:text-teal-300">
                                            {{ athlete.full_name }}
                                        </Link>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ athlete.age }} tahun · {{ athlete.gender_label }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-medium text-slate-700 dark:text-slate-200">{{ athlete.belt_rank }} · {{ athlete.weight_kg }} kg</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">Pelatih: {{ athlete.coach_name ?? '—' }}</p>
                            </td>
                            <td class="px-4 py-3.5 text-slate-600 dark:text-slate-300">{{ athlete.discipline_label }}</td>
                            <td class="px-4 py-3.5"><Badge :tone="statusTone(athlete.status)">{{ athlete.status_label }}</Badge></td>
                            <td class="px-4 py-3.5">
                                <p class="font-bold text-slate-900 dark:text-white">{{ formatScore(athlete.latest_score) }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ athlete.latest_period ?? 'Belum dinilai' }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center justify-end gap-2">
                                    <Link :href="route('athletes.show', athlete.id)" :class="buttonClasses('secondary', 'sm')">Detail</Link>
                                    <Link :href="route('athletes.edit', athlete.id)" :class="buttonClasses('ghost', 'sm')">Ubah</Link>
                                    <button
                                        v-if="can.create || $page.props.auth.user.role !== 'coach'"
                                        type="button"
                                        class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-50 disabled:opacity-50 dark:text-rose-400 dark:hover:bg-rose-950/40"
                                        :disabled="deletingId === athlete.id"
                                        @click="destroy(athlete)"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="athletes.data.length === 0">
                            <td colspan="6" class="px-5 py-12 text-center text-sm text-slate-500 dark:text-slate-400">
                                Tidak ada atlet yang sesuai dengan filter.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="px-5 pb-5">
                <Pagination :paginator="athletes" />
            </div>
        </div>
    </AppLayout>
</template>
