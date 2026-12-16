<script setup>
import { reactive } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import AppLayout from '@/components/AppLayout.vue';
import Badge from '@/components/Ui/Badge.vue';
import Button from '@/components/Ui/Button.vue';
import Pagination from '@/components/Ui/Pagination.vue';
import { buttonClasses } from '@/lib/ui';
import { Calendar, Plus, Users } from 'lucide-vue-next';

const props = defineProps({
    sessions: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    options: { type: Object, default: () => ({}) },
    can: { type: Object, default: () => ({}) },
});

const filter = reactive({
    type: props.filters.type ?? '',
    month: props.filters.month ?? '',
});

function applyFilters() {
    const params = Object.fromEntries(
        Object.entries(filter).filter(([, value]) => value !== '' && value !== null && value !== undefined),
    );
    router.get(route('training-sessions.index'), params, { preserveState: true, replace: true, preserveScroll: true });
}

function resetFilters() {
    filter.type = '';
    filter.month = '';
    applyFilters();
}
</script>

<template>
    <AppLayout>
        <Head title="Sesi Latihan" />

        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Sesi Latihan</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    Kelola sesi latihan, kehadiran atlet, RPE, dan beban sRPE.
                </p>
            </div>
            <Link v-if="can.create" :href="route('training-sessions.create')" :class="buttonClasses('primary')">
                <Plus class="h-4 w-4" /> Tambah Sesi
            </Link>
        </div>

        <div class="mb-5 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-slate-800">
            <form class="flex flex-wrap items-end gap-3" @submit.prevent="applyFilters">
                <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400">
                    Jenis latihan
                    <select
                        v-model="filter.type"
                        class="mt-1 block rounded-xl border-0 bg-white py-2.5 pl-3 pr-8 text-sm text-slate-800 shadow-sm ring-1 ring-inset ring-slate-300/80 focus:ring-2 focus:ring-teal-600 dark:bg-slate-950 dark:text-slate-100 dark:ring-slate-700"
                        @change="applyFilters"
                    >
                        <option value="">Semua jenis</option>
                        <option v-for="item in options.sessionTypes ?? []" :key="item.value" :value="item.value">{{ item.label }}</option>
                    </select>
                </label>
                <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400">
                    Bulan
                    <input
                        v-model="filter.month"
                        type="month"
                        class="mt-1 block rounded-xl border-0 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm ring-1 ring-inset ring-slate-300/80 focus:ring-2 focus:ring-teal-600 dark:bg-slate-950 dark:text-slate-100 dark:ring-slate-700"
                        @change="applyFilters"
                    />
                </label>
                <Button type="button" variant="ghost" size="sm" @click="resetFilters">Reset</Button>
            </form>
        </div>

        <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-slate-800">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm dark:divide-slate-800">
                    <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            <th class="px-5 py-3.5">Tanggal</th>
                            <th class="px-4 py-3.5">Jenis</th>
                            <th class="px-4 py-3.5">Durasi</th>
                            <th class="px-4 py-3.5">Pelatih</th>
                            <th class="px-4 py-3.5">Kehadiran</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <tr v-for="session in sessions.data" :key="session.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-2.5">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-teal-700 dark:bg-teal-950/60 dark:text-teal-300">
                                        <Calendar class="h-4 w-4" />
                                    </span>
                                    <div>
                                        <Link :href="route('training-sessions.show', session.id)" class="font-semibold text-slate-900 hover:text-teal-700 dark:text-white dark:hover:text-teal-300">
                                            {{ session.session_date_label }}
                                        </Link>
                                        <p v-if="session.start_time" class="text-xs text-slate-500 dark:text-slate-400">Mulai {{ session.start_time }}</p>
                                        <p v-if="session.notes" class="line-clamp-1 max-w-xs text-xs text-slate-500 dark:text-slate-400">{{ session.notes }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5"><Badge tone="teal">{{ session.session_type_label }}</Badge></td>
                            <td class="px-4 py-3.5 text-slate-600 dark:text-slate-300">{{ session.duration_min }} menit</td>
                            <td class="px-4 py-3.5 text-slate-600 dark:text-slate-300">{{ session.coach_name ?? '—' }}</td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                                    <Users class="h-4 w-4 text-slate-400" />
                                    {{ session.present_count }} / {{ session.attendances_count }} hadir
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <Link :href="route('training-sessions.show', session.id)" :class="buttonClasses('secondary', 'sm')">
                                    Detail &amp; Absensi
                                </Link>
                            </td>
                        </tr>
                        <tr v-if="sessions.data.length === 0">
                            <td colspan="6" class="px-5 py-12 text-center text-sm text-slate-500 dark:text-slate-400">
                                Belum ada sesi latihan yang sesuai filter.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="px-5 pb-5">
                <Pagination :paginator="sessions" />
            </div>
        </div>
    </AppLayout>
</template>
