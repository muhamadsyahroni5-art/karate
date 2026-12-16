<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import AppLayout from '@/components/AppLayout.vue';
import Card from '@/components/Ui/Card.vue';
import Badge from '@/components/Ui/Badge.vue';
import Button from '@/components/Ui/Button.vue';
import { buttonClasses, statusTone } from '@/lib/ui';
import { ArrowLeft, CheckCircle2, Pencil, Save, User } from 'lucide-vue-next';

const props = defineProps({
    session: { type: Object, required: true },
    rows: { type: Array, default: () => [] },
    statuses: { type: Array, default: () => [] },
    can: { type: Object, default: () => ({}) },
});

const form = useForm({
    attendances: props.rows.map((row) => ({
        athlete_id: row.athlete_id,
        status: row.status,
        rpe: row.rpe ?? '',
    })),
});

function srpe(row) {
    if (row.rpe === '' || row.rpe === null || row.rpe === undefined) {
        return '—';
    }

    return Number(row.rpe) * Number(props.session.duration_min);
}

function submit() {
    form.transform((data) => ({
        attendances: data.attendances.map((row) => ({
            athlete_id: row.athlete_id,
            status: row.status,
            rpe: row.rpe === '' || row.rpe === null ? null : Number(row.rpe),
        })),
    }));

    form.post(route('training-sessions.attendance.update', props.session.id), {
        preserveScroll: true,
    });
}

const summary = computed(() => {
    const counts = { present: 0, absent: 0, excused: 0, injured: 0 };
    for (const row of form.attendances) {
        if (counts[row.status] !== undefined) {
            counts[row.status] += 1;
        }
    }
    return counts;
});
</script>

<template>
    <AppLayout>
        <Head :title="`Sesi ${session.session_date_label}`" />

        <div class="mb-6">
            <Link :href="route('training-sessions.index')" class="inline-flex items-center gap-1.5 text-sm font-semibold text-teal-700 hover:underline dark:text-teal-300">
                <ArrowLeft class="h-4 w-4" /> Kembali ke daftar sesi
            </Link>
            <div class="mt-3 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">{{ session.session_date_label }}</h1>
                    <p class="mt-1 flex flex-wrap items-center gap-2 text-sm text-slate-500 dark:text-slate-400">
                        <Badge tone="teal">{{ session.session_type_label }}</Badge>
                        <span>{{ session.duration_min }} menit</span>
                        <span v-if="session.start_time_label">· Mulai {{ session.start_time_label }}</span>
                        <span>· Pelatih: {{ session.coach_name ?? '—' }}</span>
                        <span v-if="session.dojo_name">· {{ session.dojo_name }}</span>
                    </p>
                </div>
                <div v-if="can.manage" class="flex items-center gap-2">
                    <Link :href="route('training-sessions.edit', session.id)" :class="buttonClasses('secondary', 'sm')">
                        <Pencil class="h-3.5 w-3.5" /> Ubah Sesi
                    </Link>
                </div>
            </div>
            <p v-if="session.notes" class="mt-3 rounded-xl bg-white p-4 text-sm text-slate-600 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:text-slate-300 dark:ring-slate-800">
                {{ session.notes }}
            </p>
        </div>

        <div v-if="can.manage" class="mb-5 grid gap-3 sm:grid-cols-4">
            <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-slate-800">
                <p class="text-xs font-semibold uppercase text-slate-400">Hadir</p>
                <p class="mt-1 text-2xl font-extrabold text-emerald-600 dark:text-emerald-400">{{ summary.present }}</p>
            </div>
            <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-slate-800">
                <p class="text-xs font-semibold uppercase text-slate-400">Absen</p>
                <p class="mt-1 text-2xl font-extrabold text-rose-600 dark:text-rose-400">{{ summary.absent }}</p>
            </div>
            <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-slate-800">
                <p class="text-xs font-semibold uppercase text-slate-400">Izin</p>
                <p class="mt-1 text-2xl font-extrabold text-sky-600 dark:text-sky-400">{{ summary.excused }}</p>
            </div>
            <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-slate-800">
                <p class="text-xs font-semibold uppercase text-slate-400">Cedera</p>
                <p class="mt-1 text-2xl font-extrabold text-amber-600 dark:text-amber-400">{{ summary.injured }}</p>
            </div>
        </div>

        <Card
            :title="can.manage ? 'Kehadiran & RPE Atlet' : 'Daftar Atlet'"
            :subtitle="`Beban sRPE = durasi (${session.duration_min} menit) × RPE (1–10). Skala: 1–2 sangat ringan, 3–4 ringan, 5–6 sedang, 7–8 berat, 9–10 sangat berat.`"
        >
            <form v-if="can.manage" @submit.prevent="submit">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm dark:divide-slate-800">
                        <thead>
                            <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                <th class="py-2 pr-4">Atlet</th>
                                <th class="px-3 py-2">Status Kehadiran</th>
                                <th class="px-3 py-2">RPE (1–10)</th>
                                <th class="py-2 pl-3 text-right">Beban sRPE</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <tr v-for="(row, index) in form.attendances" :key="row.athlete_id">
                                <td class="py-3 pr-4">
                                    <div class="flex items-center gap-3">
                                        <img v-if="rows[index]?.photo_url" :src="rows[index].photo_url" :alt="rows[index].full_name" class="h-9 w-9 rounded-full object-cover" />
                                        <span v-else class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-teal-100 text-teal-700 dark:bg-teal-900/60 dark:text-teal-300">
                                            <User class="h-4 w-4" />
                                        </span>
                                        <div>
                                            <p class="font-semibold text-slate-900 dark:text-white">{{ rows[index]?.full_name }}</p>
                                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ rows[index]?.belt_rank }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-3">
                                    <select
                                        v-model="row.status"
                                        class="w-full max-w-40 rounded-xl border-0 bg-white py-2 pl-3 pr-8 text-sm text-slate-800 shadow-sm ring-1 ring-inset ring-slate-300/80 focus:ring-2 focus:ring-teal-600 dark:bg-slate-950 dark:text-slate-100 dark:ring-slate-700"
                                        :class="form.errors[`attendances.${index}.status`] ? 'ring-rose-500' : ''"
                                    >
                                        <option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                                    </select>
                                    <p v-if="form.errors[`attendances.${index}.status`]" class="mt-1 text-xs text-rose-600">{{ form.errors[`attendances.${index}.status`] }}</p>
                                </td>
                                <td class="px-3 py-3">
                                    <input
                                        v-model="row.rpe"
                                        type="number"
                                        min="1"
                                        max="10"
                                        placeholder="—"
                                        class="w-24 rounded-xl border-0 bg-white px-3 py-2 text-sm text-slate-800 shadow-sm ring-1 ring-inset ring-slate-300/80 focus:ring-2 focus:ring-teal-600 dark:bg-slate-950 dark:text-slate-100 dark:ring-slate-700"
                                        :class="form.errors[`attendances.${index}.rpe`] ? 'ring-rose-500' : ''"
                                    />
                                    <p v-if="form.errors[`attendances.${index}.rpe`]" class="mt-1 text-xs text-rose-600">{{ form.errors[`attendances.${index}.rpe`] }}</p>
                                    <p v-else-if="rows[index]?.rpe_source_label" class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                        Diisi {{ rows[index].rpe_source_label.toLowerCase() }}
                                    </p>
                                </td>
                                <td class="py-3 pl-3 text-right font-bold text-slate-900 dark:text-white">{{ srpe(row) }}</td>
                            </tr>
                            <tr v-if="form.attendances.length === 0">
                                <td colspan="4" class="py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                                    Tidak ada atlet pada dojo sesi ini.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4 dark:border-slate-800">
                    <p v-if="form.recentlySuccessful" class="inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-600 dark:text-emerald-400">
                        <CheckCircle2 class="h-4 w-4" /> Tersimpan
                    </p>
                    <span v-else class="text-xs text-slate-500 dark:text-slate-400">
                        Status default adalah hadir. Idealnya atlet mengisi RPE sendiri 30 menit setelah sesi; isian staf ditandai sebagai “Staf”.
                    </span>
                    <Button type="submit" :disabled="form.processing || form.attendances.length === 0">
                        <Save class="h-4 w-4" /> {{ form.processing ? 'Menyimpan...' : 'Simpan Kehadiran' }}
                    </Button>
                </div>
            </form>

            <div v-else class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm dark:divide-slate-800">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            <th class="py-2 pr-4">Atlet</th>
                            <th class="px-3 py-2">Status</th>
                            <th class="px-3 py-2">RPE</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <tr v-for="row in rows" :key="row.athlete_id">
                            <td class="py-3 pr-4 font-semibold text-slate-900 dark:text-white">{{ row.full_name }}</td>
                            <td class="px-3 py-3"><Badge :tone="statusTone(row.status)">{{ row.status }}</Badge></td>
                            <td class="px-3 py-3">
                                <span class="text-slate-600 dark:text-slate-300">{{ row.rpe ?? '—' }}</span>
                                <span v-if="row.rpe_source_label" class="ml-1 text-xs text-slate-400">({{ row.rpe_source_label }})</span>
                            </td>
                        </tr>
                        <tr v-if="rows.length === 0">
                            <td colspan="3" class="py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                                Belum ada data kehadiran untuk ditampilkan.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Card>
    </AppLayout>
</template>
