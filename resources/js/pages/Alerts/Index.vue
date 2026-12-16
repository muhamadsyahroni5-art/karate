<script setup>
import { reactive } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import AppLayout from '@/components/AppLayout.vue';
import Badge from '@/components/Ui/Badge.vue';
import Button from '@/components/Ui/Button.vue';
import Pagination from '@/components/Ui/Pagination.vue';
import { statusTone } from '@/lib/ui';
import { confirmAction } from '@/lib/confirm';
import { AlertTriangle, Bell, CheckCheck, RefreshCw } from 'lucide-vue-next';

const props = defineProps({
    alerts: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    types: { type: Array, default: () => [] },
    unreadCount: { type: Number, default: 0 },
});

const filter = reactive({
    status: props.filters.status ?? '',
    type: props.filters.type ?? '',
});

function applyFilters() {
    const params = Object.fromEntries(
        Object.entries(filter).filter(([, value]) => value !== '' && value !== null && value !== undefined),
    );
    router.get(route('alerts.index'), params, { preserveState: true, replace: true, preserveScroll: true });
}

function runCheck() {
    router.post(route('alerts.check'), {}, { preserveScroll: true });
}

async function markAllRead() {
    const confirmed = await confirmAction({
        title: 'Tandai Semua Dibaca',
        message: 'Tandai semua peringatan sebagai sudah dibaca?',
        detail: 'Tindakan ini berlaku untuk semua peringatan yang tampil, bukan hanya halaman ini.',
        confirmLabel: 'Ya, Tandai Semua',
        tone: 'primary',
    });

    if (!confirmed) return;

    router.post(route('alerts.read-all'), {}, { preserveScroll: true });
}

function markRead(alert) {
    if (alert.is_read) return;
    router.patch(route('alerts.read', alert.id), {}, { preserveScroll: true });
}
</script>

<template>
    <AppLayout>
        <Head title="Peringatan" />

        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Peringatan</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    Pantau lonjakan beban latihan, penurunan skor, dan penilaian yang belum diisi.
                    <span v-if="unreadCount > 0" class="font-semibold text-rose-600 dark:text-rose-400">{{ unreadCount }} belum dibaca.</span>
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <Button variant="secondary" size="sm" @click="runCheck"><RefreshCw class="h-4 w-4" /> Periksa Sekarang</Button>
                <Button v-if="unreadCount > 0" size="sm" @click="markAllRead"><CheckCheck class="h-4 w-4" /> Tandai Semua Dibaca</Button>
            </div>
        </div>

        <div class="mb-5 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-slate-800">
            <form class="flex flex-wrap items-center gap-3" @submit.prevent="applyFilters">
                <select
                    v-model="filter.status"
                    class="rounded-xl border-0 bg-white py-2.5 pl-3 pr-8 text-sm text-slate-800 shadow-sm ring-1 ring-inset ring-slate-300/80 focus:ring-2 focus:ring-teal-600 dark:bg-slate-950 dark:text-slate-100 dark:ring-slate-700"
                    @change="applyFilters"
                >
                    <option value="">Semua status</option>
                    <option value="unread">Belum dibaca</option>
                    <option value="read">Sudah dibaca</option>
                </select>
                <select
                    v-model="filter.type"
                    class="rounded-xl border-0 bg-white py-2.5 pl-3 pr-8 text-sm text-slate-800 shadow-sm ring-1 ring-inset ring-slate-300/80 focus:ring-2 focus:ring-teal-500 dark:bg-slate-950 dark:text-slate-100 dark:ring-slate-700"
                    @change="applyFilters"
                >
                    <option value="">Semua jenis</option>
                    <option v-for="type in types" :key="type.value" :value="type.value">{{ type.label }}</option>
                </select>
            </form>
        </div>

        <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-slate-800">
            <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                <li
                    v-for="alert in alerts.data"
                    :key="alert.id"
                    class="flex flex-wrap items-start gap-3 px-5 py-4 sm:flex-nowrap"
                    :class="!alert.is_read ? 'bg-rose-50/40 dark:bg-rose-950/10' : ''"
                >
                    <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl" :class="statusTone(alert.severity) === 'red' ? 'bg-rose-100 text-rose-600 dark:bg-rose-950/60 dark:text-rose-300' : 'bg-amber-100 text-amber-600 dark:bg-amber-950/60 dark:text-amber-300'">
                        <AlertTriangle class="h-4 w-4" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <Link
                                v-if="alert.athlete_id"
                                :href="route('athletes.show', alert.athlete_id)"
                                class="text-sm font-bold text-slate-900 hover:text-teal-700 dark:text-white dark:hover:text-teal-300"
                            >
                                {{ alert.athlete_name }}
                            </Link>
                            <Badge :tone="statusTone(alert.severity)">{{ alert.severity_label }}</Badge>
                            <Badge tone="slate">{{ alert.type_label }}</Badge>
                            <span v-if="!alert.is_read" class="text-[11px] font-bold uppercase text-rose-600 dark:text-rose-400">Baru</span>
                        </div>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ alert.message }}</p>
                        <p class="mt-0.5 text-xs text-slate-400">{{ alert.created_at_label }}</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <Button v-if="!alert.is_read" variant="ghost" size="sm" @click="markRead(alert)">
                            <Bell class="h-3.5 w-3.5" /> Tandai dibaca
                        </Button>
                    </div>
                </li>
                <li v-if="alerts.data.length === 0" class="px-5 py-12 text-center text-sm text-slate-500 dark:text-slate-400">
                    Tidak ada peringatan yang sesuai filter.
                </li>
            </ul>
            <div class="px-5 pb-5">
                <Pagination :paginator="alerts" />
            </div>
        </div>
    </AppLayout>
</template>
