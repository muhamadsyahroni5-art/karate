<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import AppLayout from '@/components/AppLayout.vue';
import Card from '@/components/Ui/Card.vue';
import Badge from '@/components/Ui/Badge.vue';
import Button from '@/components/Ui/Button.vue';
import Input from '@/components/Ui/Input.vue';
import Select from '@/components/Ui/Select.vue';
import Textarea from '@/components/Ui/Textarea.vue';
import Modal from '@/components/Ui/Modal.vue';
import StatCard from '@/components/StatCard.vue';
import RadarChart from '@/components/Charts/RadarChart.vue';
import TrendChart from '@/components/Charts/TrendChart.vue';
import WeeklyLoadChart from '@/components/Charts/WeeklyLoadChart.vue';
import AcwrChart from '@/components/Charts/AcwrChart.vue';
import DailyLoadChart from '@/components/Charts/DailyLoadChart.vue';
import RpeCoverageChart from '@/components/Charts/RpeCoverageChart.vue';
import WellnessLoadChart from '@/components/Charts/WellnessLoadChart.vue';
import { buttonClasses, formatNumber, formatScore, statusTone } from '@/lib/ui';
import { confirmAction } from '@/lib/confirm';
import {
    Activity,
    AlertTriangle,
    Calendar,
    CheckCircle2,
    Download,
    FileText,
    HeartPulse,
    Pencil,
    Plus,
    Target,
    Trash2,
    TrendingDown,
    TrendingUp,
    User,
} from 'lucide-vue-next';

const props = defineProps({
    athlete: { type: Object, required: true },
    radar: { type: Object, required: true },
    trend: { type: Object, required: true },
    training: { type: Object, required: true },
    assessments: { type: Array, default: () => [] },
    notes: { type: Array, default: () => [] },
    events: { type: Array, default: () => [] },
    targets: { type: Object, default: () => ({}) },
    reports: { type: Array, default: () => [] },
    sessions: { type: Array, default: () => [] },
    permissions: { type: Object, default: () => ({}) },
    defaultPeriod: { type: String, default: '' },
    periodLabel: { type: String, default: '' },
    sessionTypes: { type: Object, default: () => ({}) },
    beltRanks: { type: Array, default: () => [] },
    eventTypes: { type: Array, default: () => [] },
    today: { type: String, default: '' },
});

const tabs = [
    { key: 'ringkasan', label: 'Ringkasan' },
    { key: 'tren', label: 'Tren' },
    { key: 'latihan', label: 'Latihan & Wellness' },
    { key: 'penilaian', label: 'Penilaian' },
    { key: 'catatan', label: 'Catatan Pelatih' },
    { key: 'peristiwa', label: 'Peristiwa' },
    { key: 'laporan', label: 'Laporan' },
];

const activeTab = ref('ringkasan');

const selectedPeriod = ref(props.radar?.period?.value ?? '');
const selectedCompare = ref(props.radar?.compare_period?.value ?? '');

watch(
    () => props.radar?.period?.value,
    (value) => {
        selectedPeriod.value = value ?? '';
        selectedCompare.value = props.radar?.compare_period?.value ?? '';
    },
);

function applyPeriod() {
    router.get(
        route('athletes.show', props.athlete.id),
        {
            period: selectedPeriod.value || undefined,
            compare: selectedCompare.value || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

const summary = computed(() => props.radar?.summary ?? {});
const axes = computed(() => props.radar?.axes ?? []);
const hasCategoryAverage = computed(() =>
    (props.radar?.series?.category_average ?? []).some((value) => Number(value) > 0),
);
const consentRecord = computed(() => props.athlete?.guardians?.find((guardian) => guardian.has_consent) ?? null);

const radarChartRef = ref(null);
const trendChartRef = ref(null);

function athleteSlug() {
    return (props.athlete?.full_name ?? 'atlet')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-|-$/g, '');
}

async function exportRadar() {
    const ok = await radarChartRef.value?.exportPng(`radar-${athleteSlug()}-${props.radar?.period?.value ?? 'periode'}.png`);
    if (!ok) {
        window.alert('Grafik radar gagal diekspor sebagai gambar.');
    }
}

async function exportTrend() {
    const ok = await trendChartRef.value?.exportPng(`tren-${athleteSlug()}.png`);
    if (!ok) {
        window.alert('Grafik tren gagal diekspor sebagai gambar.');
    }
}

async function giveConsent() {
    const confirmed = await confirmAction({
        title: 'Setujui Persetujuan Data',
        message: 'Setujui pemrosesan data dan penilaian untuk anak Anda?',
        detail: 'Persetujuan ini dicatat beserta waktu dan nama wali yang menyetujui.',
        confirmLabel: 'Ya, Setujui',
        tone: 'primary',
    });

    if (!confirmed) return;

    router.post(route('athletes.consent', props.athlete.id), {}, { preserveScroll: true });
}

function deltaClass(value) {
    if (value === null || value === undefined) return 'text-slate-400';
    return Number(value) > 0
        ? 'text-emerald-600 dark:text-emerald-400'
        : Number(value) < 0
          ? 'text-rose-600 dark:text-rose-400'
          : 'text-slate-500';
}

function deltaLabel(value) {
    if (value === null || value === undefined) return '—';
    const number = Number(value);
    return `${number > 0 ? '+' : ''}${number.toFixed(1)}`;
}

// Target form
const targetModal = ref(false);
const targetForm = useForm({
    valid_from: props.today,
    targets: {},
});

function openTargetModal() {
    const map = {};
    for (const axis of axes.value) {
        map[axis.indicator_id] = props.targets[axis.indicator_id]?.target_score ?? '';
    }
    targetForm.valid_from = props.today;
    targetForm.targets = map;
    targetForm.clearErrors();
    targetModal.value = true;
}

function submitTargets() {
    targetForm.post(route('targets.store', props.athlete.id), {
        preserveScroll: true,
        onSuccess: () => {
            targetModal.value = false;
        },
    });
}

// Note form
const noteForm = useForm({
    body: '',
    is_shared: false,
    training_session_id: '',
    video_url: '',
    video_timestamp: '',
});

function submitNote() {
    noteForm.post(route('notes.store', props.athlete.id), {
        preserveScroll: true,
        onSuccess: () => noteForm.reset(),
    });
}

const editingNote = ref(null);
const showNoteModal = ref(false);
const noteEditForm = useForm({
    body: '',
    is_shared: false,
    training_session_id: '',
    video_url: '',
    video_timestamp: '',
});

function openNoteEdit(note) {
    editingNote.value = note;
    noteEditForm.body = note.body;
    noteEditForm.is_shared = note.is_shared;
    noteEditForm.training_session_id = note.session_id ?? '';
    noteEditForm.video_url = note.video_url ?? '';
    noteEditForm.video_timestamp = note.video_timestamp ?? '';
    noteEditForm.clearErrors();
    showNoteModal.value = true;
}

function submitNoteEdit() {
    noteEditForm.put(route('notes.update', editingNote.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            showNoteModal.value = false;
            editingNote.value = null;
        },
    });
}

async function deleteNote(note) {
    const confirmed = await confirmAction({
        title: 'Hapus Catatan Pelatih',
        message: 'Hapus catatan pelatih ini?',
        detail: 'Catatan yang dihapus tidak dapat dipulihkan.',
        confirmLabel: 'Hapus Catatan',
    });

    if (!confirmed) return;

    router.delete(route('notes.destroy', note.id), { preserveScroll: true });
}

// Event form
const showEventModal = ref(false);
const editingEvent = ref(null);
const eventForm = useForm({
    type: 'competition',
    title: '',
    start_date: props.today,
    end_date: '',
    result: '',
    notes: '',
});

function openEventCreate() {
    editingEvent.value = null;
    eventForm.reset();
    eventForm.type = 'competition';
    eventForm.start_date = props.today;
    eventForm.clearErrors();
    showEventModal.value = true;
}

function openEventEdit(event) {
    editingEvent.value = event;
    eventForm.type = event.type;
    eventForm.title = event.title;
    eventForm.start_date = event.start_date;
    eventForm.end_date = event.end_date ?? '';
    eventForm.result = event.result ?? '';
    eventForm.notes = event.notes ?? '';
    eventForm.clearErrors();
    showEventModal.value = true;
}

function submitEvent() {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            showEventModal.value = false;
        },
    };

    if (editingEvent.value) {
        eventForm.put(route('events.update', editingEvent.value.id), options);
    } else {
        eventForm.post(route('events.store', props.athlete.id), options);
    }
}

async function deleteEvent(event) {
    const confirmed = await confirmAction({
        title: 'Hapus Peristiwa',
        message: `Hapus peristiwa "${event.title}"?`,
        detail: 'Peristiwa yang dihapus tidak dapat dipulihkan.',
        confirmLabel: 'Hapus Peristiwa',
    });

    if (!confirmed) return;

    router.delete(route('events.destroy', event.id), { preserveScroll: true });
}

// Wellness
const wellnessForm = useForm({
    log_date: props.today,
    sleep_hours: 7,
    sleep_quality: 4,
    fatigue: 4,
    notes: '',
});

function submitWellness() {
    wellnessForm.post(route('wellness.store', props.athlete.id), {
        preserveScroll: true,
        onSuccess: () => wellnessForm.reset('notes'),
    });
}

async function deleteWellness(log) {
    const confirmed = await confirmAction({
        title: 'Hapus Catatan Wellness',
        message: `Hapus catatan wellness tanggal ${log.date_label}?`,
        detail: 'Catatan yang dihapus tidak dapat dipulihkan.',
        confirmLabel: 'Hapus Catatan',
    });

    if (!confirmed) return;

    router.delete(route('wellness.destroy', log.id), { preserveScroll: true });
}

// Report
const reportForm = useForm({
    period: (props.defaultPeriod || props.today).slice(0, 7),
});

function submitReport() {
    reportForm.post(route('reports.generate', props.athlete.id), { preserveScroll: true });
}

// Assessments actions
async function finalizeAssessment(assessment) {
    const confirmed = await confirmAction({
        title: 'Finalkan Penilaian',
        message: `Finalkan penilaian periode ${assessment.period_label ?? ''}?`,
        detail: 'Penilaian final hanya dapat diubah oleh admin.',
        confirmLabel: 'Ya, Finalkan',
        tone: 'primary',
    });

    if (!confirmed) return;

    router.post(route('assessments.finalize', assessment.id), {}, { preserveScroll: true });
}

async function deleteAssessment(assessment) {
    const confirmed = await confirmAction({
        title: 'Hapus Penilaian',
        message: `Hapus penilaian periode ${assessment.period_label ?? ''}?`,
        detail: 'Anda dapat memulihkannya dengan membuat penilaian baru pada bulan yang sama.',
        confirmLabel: 'Hapus Penilaian',
    });

    if (!confirmed) return;

    router.delete(route('assessments.destroy', assessment.id), { preserveScroll: true });
}

async function deleteAthlete() {
    const confirmed = await confirmAction({
        title: 'Arsipkan Atlet',
        message: `Hapus atlet ${props.athlete.full_name}?`,
        detail: 'Data atlet akan diarsipkan dan dapat dipulihkan oleh admin.',
        confirmLabel: 'Hapus Atlet',
    });

    if (!confirmed) return;

    router.delete(route('athletes.destroy', props.athlete.id));
}

const attendanceMax = computed(() => Math.max(100, ...props.training.attendance.map((item) => item.total || 0)));

const rpeDrafts = reactive(
    Object.fromEntries(
        (props.training?.sessions ?? []).map((session) => [session.id, session.rpe ?? '']),
    ),
);

const rpePendingSessions = computed(() =>
    (props.training?.sessions ?? []).filter((session) => session.can_report_rpe && session.rpe === null),
);

const showRpeConfirm = ref(false);
const pendingRpeSession = ref(null);
const rpeSubmitting = ref(false);

const pendingRpeLoad = computed(() => {
    const session = pendingRpeSession.value;

    if (!session) {
        return null;
    }

    const value = rpeDrafts[session.id];

    if (value === '' || value === null || value === undefined) {
        return null;
    }

    return Number(value) * Number(session.duration_min);
});

function rpeScaleLabel(value) {
    const rpe = Number(value);

    if (!rpe) {
        return '—';
    }

    if (rpe <= 2) {
        return 'sangat ringan';
    }

    if (rpe <= 4) {
        return 'ringan';
    }

    if (rpe <= 6) {
        return 'sedang';
    }

    if (rpe <= 8) {
        return 'berat';
    }

    return 'sangat berat';
}

function openRpeConfirm(session) {
    pendingRpeSession.value = session;
    showRpeConfirm.value = true;
}

function confirmRpe() {
    const session = pendingRpeSession.value;

    if (!session) {
        return;
    }

    const value = rpeDrafts[session.id];

    rpeSubmitting.value = true;

    router.patch(
        route('attendances.rpe.update', session.id),
        { rpe: value === '' || value === null ? null : Number(value) },
        {
            preserveScroll: true,
            onSuccess: () => {
                showRpeConfirm.value = false;
                pendingRpeSession.value = null;
            },
            onFinish: () => {
                rpeSubmitting.value = false;
            },
        },
    );
}
</script>

<template>
    <AppLayout>
        <Head :title="athlete.full_name" />

        <!-- Kepala profil -->
        <div class="mb-6 overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-slate-800">
            <div class="h-24 bg-gradient-to-r from-teal-700 via-teal-600 to-emerald-500"></div>
            <div class="relative px-5 pb-5 sm:px-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div class="flex items-end gap-4">
                        <div class="-mt-10">
                            <img v-if="athlete.photo_url" :src="athlete.photo_url" :alt="athlete.full_name" class="h-24 w-24 rounded-2xl object-cover ring-4 ring-white dark:ring-slate-900" />
                            <span v-else class="flex h-24 w-24 items-center justify-center rounded-2xl bg-teal-100 text-3xl font-extrabold text-teal-700 ring-4 ring-white dark:bg-teal-900 dark:text-teal-200 dark:ring-slate-900">
                                {{ athlete.full_name?.charAt(0) }}
                            </span>
                        </div>
                        <div class="pb-1">
                            <h1 class="text-xl font-extrabold tracking-tight text-slate-900 dark:text-white sm:text-2xl">{{ athlete.full_name }}</h1>
                            <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">
                                {{ athlete.age }} tahun · {{ athlete.gender_label }} · {{ athlete.belt_rank }} · {{ athlete.discipline_label }}
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <Badge :tone="statusTone(athlete.status)">{{ athlete.status_label }}</Badge>
                        <Link v-if="permissions.can_create_assessment" :href="route('assessments.create', athlete.id)" :class="buttonClasses('primary', 'sm')">
                            <Plus class="h-4 w-4" /> Nilai Bulanan
                        </Link>
                        <Link v-if="permissions.can_update" :href="route('athletes.edit', athlete.id)" :class="buttonClasses('secondary', 'sm')">
                            <Pencil class="h-4 w-4" /> Ubah
                        </Link>
                        <Button v-if="permissions.can_delete" variant="danger" size="sm" @click="deleteAthlete">
                            <Trash2 class="h-4 w-4" /> Hapus
                        </Button>
                    </div>
                </div>

                <dl class="mt-5 grid gap-3 border-t border-slate-100 pt-4 text-sm dark:border-slate-800 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <dt class="text-xs font-semibold uppercase text-slate-400">Berat Badan</dt>
                        <dd class="mt-0.5 font-medium text-slate-800 dark:text-slate-200">{{ athlete.weight_kg }} kg</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase text-slate-400">Dojo</dt>
                        <dd class="mt-0.5 font-medium text-slate-800 dark:text-slate-200">{{ athlete.dojo_name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase text-slate-400">Pelatih</dt>
                        <dd class="mt-0.5 font-medium text-slate-800 dark:text-slate-200">{{ athlete.coach_name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase text-slate-400">Akun Atlet</dt>
                        <dd class="mt-0.5 font-medium text-slate-800 dark:text-slate-200">{{ athlete.account_email ?? 'Belum terhubung' }}</dd>
                    </div>
                    <div v-if="athlete.guardians.length" class="sm:col-span-2 lg:col-span-4">
                        <dt class="text-xs font-semibold uppercase text-slate-400">Orang Tua / Wali</dt>
                        <dd class="mt-1 flex flex-wrap gap-2">
                            <span v-for="guardian in athlete.guardians" :key="guardian.id" class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                {{ guardian.name }} ({{ guardian.relationship }})
                                <span v-if="athlete.is_minor" :class="guardian.has_consent ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400'">
                                    · {{ guardian.has_consent ? 'Setuju' : 'Belum setuju' }}
                                </span>
                            </span>
                        </dd>
                    </div>
                    <div v-if="athlete.is_minor" class="sm:col-span-2 lg:col-span-4">
                        <dt class="text-xs font-semibold uppercase text-slate-400">Persetujuan Orang Tua/Wali</dt>
                        <dd class="mt-1 flex flex-wrap items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
                            <Badge :tone="athlete.has_guardian_consent ? 'green' : 'amber'">
                                {{ athlete.has_guardian_consent ? 'Persetujuan tercatat' : 'Belum ada persetujuan' }}
                            </Badge>
                            <span v-if="consentRecord" class="text-xs text-slate-500 dark:text-slate-400">
                                Dicatat {{ consentRecord.consent_given_at_label }} oleh {{ consentRecord.name }}
                            </span>
                            <Button v-if="permissions.can_give_consent" size="sm" @click="giveConsent">
                                Beri Persetujuan
                            </Button>
                        </dd>
                    </div>
                </dl>
            </div>
        </div>

        <!-- Tab -->
        <div class="mb-5 overflow-x-auto">
            <div class="inline-flex min-w-full gap-1 rounded-2xl bg-white p-1.5 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-slate-800">
                <button
                    v-for="tab in tabs"
                    :key="tab.key"
                    type="button"
                    class="whitespace-nowrap rounded-xl px-3.5 py-2 text-sm font-semibold transition"
                    :class="
                        activeTab === tab.key
                            ? 'bg-teal-700 text-white shadow-sm dark:bg-teal-600'
                            : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'
                    "
                    @click="activeTab = tab.key"
                >
                    {{ tab.label }}
                </button>
            </div>
        </div>

        <!-- TAB RINGKASAN -->
        <div v-if="activeTab === 'ringkasan'" class="space-y-6">
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard label="Skor Bulan Ini" :value="formatScore(summary.current_overall)" :hint="radar.period?.label" tone="teal">
                    <template #icon><Activity class="h-5 w-5" /></template>
                </StatCard>
                <StatCard label="Perubahan" :value="deltaLabel(summary.overall_delta)" :hint="`Dibanding ${radar.compare_period?.label}`" :tone="Number(summary.overall_delta) >= 0 ? 'emerald' : 'rose'">
                    <template #icon>
                        <TrendingUp v-if="Number(summary.overall_delta) >= 0" class="h-5 w-5" />
                        <TrendingDown v-else class="h-5 w-5" />
                    </template>
                </StatCard>
                <StatCard label="Indikator Naik" :value="summary.rising_indicator ? summary.rising_indicator.name : '—'" :hint="summary.rising_indicator ? `+${summary.rising_indicator.delta} poin` : 'Belum ada data pembanding'" tone="sky">
                    <template #icon><TrendingUp class="h-5 w-5" /></template>
                </StatCard>
                <StatCard label="Indikator Turun" :value="summary.falling_indicator ? summary.falling_indicator.name : '—'" :hint="summary.falling_indicator ? `${summary.falling_indicator.delta} poin` : 'Belum ada data pembanding'" tone="amber">
                    <template #icon><TrendingDown class="h-5 w-5" /></template>
                </StatCard>
            </div>

            <div class="grid gap-6 xl:grid-cols-5">
                <Card class="xl:col-span-3" :title="`Radar Performa — ${radar.profile?.name ?? 'Profil'}`" subtitle="Tiga lapisan: bulan terpilih, pembanding, dan target">
                    <template #actions>
                        <div class="flex flex-wrap items-center gap-2">
                            <select v-model="selectedPeriod" class="rounded-xl border-0 bg-white py-1.5 pl-3 pr-8 text-xs font-medium text-slate-800 shadow-sm ring-1 ring-slate-300 dark:bg-slate-950 dark:text-slate-100 dark:ring-slate-700" @change="applyPeriod">
                                <option v-for="period in radar.available_periods" :key="period.value" :value="period.value">{{ period.label }}</option>
                            </select>
                            <select v-model="selectedCompare" class="rounded-xl border-0 bg-white py-1.5 pl-3 pr-8 text-xs font-medium text-slate-800 shadow-sm ring-1 ring-slate-300 dark:bg-slate-950 dark:text-slate-100 dark:ring-slate-700" @change="applyPeriod">
                                <option value="">Bulan sebelumnya</option>
                                <option v-for="period in radar.available_periods" :key="period.value" :value="period.value">{{ period.label }}</option>
                            </select>
                            <Button variant="secondary" size="sm" :disabled="!radar.labels?.length" @click="exportRadar">
                                <Download class="h-4 w-4" /> Unduh Gambar
                            </Button>
                        </div>
                    </template>
                    <RadarChart ref="radarChartRef" :radar="radar" :height="380" />
                    <div class="mt-3 flex flex-wrap items-center gap-4 text-xs text-slate-500 dark:text-slate-400">
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-teal-700"></span>Bulan ini ({{ radar.period?.label }})</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-slate-500"></span>Pembanding ({{ radar.compare_period?.label }})</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-amber-600"></span>Target</span>
                        <span v-if="hasCategoryAverage" class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-violet-500"></span>Rata-rata kategori</span>
                    </div>
                </Card>

                <Card class="xl:col-span-2" title="Detail Indikator" subtitle="Nilai mentah, skor ternormalisasi, target, dan rata-rata kategori">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100 text-xs dark:divide-slate-800">
                            <thead>
                                <tr class="text-left font-semibold uppercase text-slate-400">
                                    <th class="py-2 pr-2">Indikator</th>
                                    <th class="px-2 py-2 text-right">Mentah</th>
                                    <th class="px-2 py-2 text-right">Skor</th>
                                    <th class="px-2 py-2 text-right">Rata Kategori</th>
                                    <th class="px-2 py-2 text-right">Target</th>
                                    <th class="py-2 pl-2 text-right">Δ</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <tr v-for="axis in axes" :key="axis.indicator_id">
                                    <td class="py-2.5 pr-2">
                                        <p class="font-semibold text-slate-800 dark:text-slate-100">{{ axis.label }}</p>
                                        <p class="text-[11px] text-slate-400">{{ axis.category }} · {{ axis.input_type_label }}</p>
                                    </td>
                                    <td class="px-2 py-2.5 text-right text-slate-600 dark:text-slate-300">
                                        {{ axis.current_raw !== null ? `${formatScore(axis.current_raw, 2)} ${axis.unit}` : '—' }}
                                    </td>
                                    <td class="px-2 py-2.5 text-right font-bold text-slate-900 dark:text-white">{{ formatScore(axis.current_score) }}</td>
                                    <td class="px-2 py-2.5 text-right font-semibold text-violet-700 dark:text-violet-300">{{ formatScore(axis.category_average) }}</td>
                                    <td class="px-2 py-2.5 text-right text-slate-600 dark:text-slate-300">{{ formatScore(axis.target_score) }}</td>
                                    <td class="py-2.5 pl-2 text-right font-semibold" :class="deltaClass(axis.delta)">{{ deltaLabel(axis.delta) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-if="radar.axes.some((axis) => axis.guidance)" class="mt-4 space-y-2 border-t border-slate-100 pt-4 dark:border-slate-800">
                        <details v-for="axis in radar.axes.filter((a) => a.guidance)" :key="axis.indicator_id" class="rounded-xl bg-slate-50 p-3 text-xs dark:bg-slate-800/50">
                            <summary class="cursor-pointer font-semibold text-slate-700 dark:text-slate-200">{{ axis.name }} — panduan pengukuran</summary>
                            <p class="mt-1.5 leading-relaxed text-slate-600 dark:text-slate-400">{{ axis.guidance }}</p>
                        </details>
                    </div>
                </Card>
            </div>

            <Card v-if="permissions.can_manage_targets" title="Target Indikator" subtitle="Atur skor target per indikator untuk periode evaluasi">
                <template #actions>
                    <Button variant="secondary" size="sm" @click="openTargetModal"><Target class="h-4 w-4" /> Ubah Target</Button>
                </template>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div v-for="axis in axes" :key="axis.indicator_id" class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/50">
                        <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ axis.label }}</p>
                        <p class="mt-1 text-lg font-extrabold text-slate-900 dark:text-white">{{ formatScore(targets[axis.indicator_id]?.target_score ?? axis.target_score) }}</p>
                    </div>
                </div>
            </Card>
        </div>

        <!-- TAB TREN -->
        <div v-if="activeTab === 'tren'" class="space-y-6">
            <Card title="Tren Skor 12 Bulan" subtitle="Skor total, indikator penilaian final, dan penanda peristiwa">
                <template #actions>
                    <Button variant="secondary" size="sm" @click="exportTrend">
                        <Download class="h-4 w-4" /> Unduh Gambar
                    </Button>
                </template>
                <TrendChart ref="trendChartRef" :trend="trend" :height="360" />
                <div v-if="trend.events.length" class="mt-3 flex flex-wrap items-center gap-4 text-xs text-slate-500 dark:text-slate-400">
                    <span class="font-semibold text-slate-600 dark:text-slate-300">Penanda peristiwa:</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-rose-500"></span>Cedera</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-sky-500"></span>Kejuaraan</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-violet-500"></span>Ujian sabuk</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-slate-500"></span>Lainnya</span>
                </div>
            </Card>

            <Card title="Tabel Tren per Periode" subtitle="Alternatif tabel dari grafik tren">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-xs dark:divide-slate-800">
                        <thead>
                            <tr class="text-left font-semibold uppercase text-slate-400">
                                <th class="sticky left-0 bg-white py-2 pr-4 dark:bg-slate-900">Periode</th>
                                <th class="px-3 py-2 text-right">Total</th>
                                <th v-for="indicator in trend.indicators" :key="indicator.indicator_id" class="px-3 py-2 text-right whitespace-nowrap">{{ indicator.name }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <tr v-for="(period, index) in trend.periods" :key="period.value">
                                <td class="sticky left-0 bg-white py-2.5 pr-4 font-semibold text-slate-700 dark:bg-slate-900 dark:text-slate-200">{{ period.label }}</td>
                                <td class="px-3 py-2.5 text-right font-bold text-slate-900 dark:text-white">{{ formatScore(trend.overall[index]) }}</td>
                                <td v-for="indicator in trend.indicators" :key="indicator.indicator_id" class="px-3 py-2.5 text-right text-slate-600 dark:text-slate-300">
                                    {{ formatScore(indicator.values[index]) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </Card>

            <Card title="Peristiwa dalam Rentang Tren" subtitle="Cedera, kejuaraan, ujian sabuk, dan lainnya">
                <div v-if="trend.events.length === 0" class="rounded-xl bg-slate-50 p-6 text-center text-sm text-slate-500 dark:bg-slate-800/50 dark:text-slate-400">
                    Belum ada peristiwa pada rentang ini.
                </div>
                <ul v-else class="space-y-2.5">
                    <li v-for="event in trend.events" :key="event.id" class="flex items-start gap-3 rounded-xl bg-slate-50 p-3 dark:bg-slate-800/50">
                        <Badge :tone="statusTone(event.type)">{{ event.type_label }}</Badge>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ event.title }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ event.start_date }}<span v-if="event.result"> · {{ event.result }}</span></p>
                        </div>
                    </li>
                </ul>
            </Card>
        </div>

        <!-- TAB LATIHAN & WELLNESS -->
        <div v-if="activeTab === 'latihan'" class="space-y-6">
            <div v-if="training.load_warning" class="flex items-start gap-3 rounded-2xl bg-rose-50 p-4 text-sm text-rose-800 ring-1 ring-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:ring-rose-800">
                <AlertTriangle class="mt-0.5 h-5 w-5 shrink-0" />
                <div>
                    <p class="font-bold">
                        {{ training.load_warning.baseline_missing ? 'Beban latihan baru terdeteksi' : 'Lonjakan beban latihan terdeteksi' }}
                    </p>
                    <p v-if="training.load_warning.baseline_missing" class="mt-0.5">
                        Beban 7 hari terakhir {{ formatNumber(training.load_warning.current_load, 0) }} AU tanpa baseline
                        28 hari sebelumnya. Pantau respons latihan dan pastikan kenaikan beban tidak terlalu mendadak.
                    </p>
                    <p v-else class="mt-0.5">
                        Beban 7 hari terakhir {{ formatNumber(training.load_warning.current_load, 0) }} AU, naik
                        {{ training.load_warning.increase_percent }}% dibanding rata-rata 28 hari sebelumnya
                        ({{ formatNumber(training.load_warning.average_load, 0) }} AU per minggu).
                    </p>
                    <p v-if="training.load_warning.active_injury" class="mt-1 font-semibold">
                        Catatan cedera aktif: {{ training.load_warning.active_injury.title }}.
                    </p>
                    <p v-if="training.load_warning.wellness_concern" class="mt-1 font-semibold">
                        Wellness terbaru: kelelahan {{ training.load_warning.wellness.fatigue }}/10,
                        kualitas tidur {{ training.load_warning.wellness.sleep_quality }}/5.
                    </p>
                </div>
            </div>

            <div v-if="training.load_metrics" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-slate-800">
                    <p class="text-xs font-semibold uppercase text-slate-400">Beban 7 Hari</p>
                    <p class="mt-1 text-2xl font-extrabold text-slate-900 dark:text-white">{{ formatNumber(training.load_metrics.acute_load, 0) }} <span class="text-sm font-semibold text-slate-400">AU</span></p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ training.load_metrics.acute_start }} s.d. {{ training.load_metrics.window_end }}</p>
                </div>
                <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-slate-800">
                    <p class="text-xs font-semibold uppercase text-slate-400">Rata-rata 28 Hari</p>
                    <p class="mt-1 text-2xl font-extrabold text-slate-900 dark:text-white">{{ formatNumber(training.load_metrics.chronic_weekly_load, 0) }} <span class="text-sm font-semibold text-slate-400">AU/minggu</span></p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Total {{ formatNumber(training.load_metrics.chronic_load, 0) }} AU</p>
                </div>
                <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-slate-800">
                    <p class="text-xs font-semibold uppercase text-slate-400">Rasio ACWR</p>
                    <p class="mt-1 text-2xl font-extrabold" :class="training.load_metrics.ratio && training.load_metrics.ratio > 1.3 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-white'">
                        {{ training.load_metrics.ratio ?? '—' }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">7 hari : rata-rata 28 hari</p>
                </div>
                <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-slate-800">
                    <p class="text-xs font-semibold uppercase text-slate-400">Monotony / Strain</p>
                    <p class="mt-1 text-2xl font-extrabold text-slate-900 dark:text-white">{{ training.load_metrics.monotony ?? '—' }} <span class="text-sm font-semibold text-slate-400">/ {{ training.load_metrics.strain ?? '—' }}</span></p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Variasi beban harian 7 hari</p>
                </div>
            </div>

            <div v-if="training.load_metrics && training.load_metrics.missing_rpe_sessions > 0" class="flex items-start gap-3 rounded-2xl bg-amber-50 p-4 text-sm text-amber-800 ring-1 ring-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:ring-amber-800">
                <AlertTriangle class="mt-0.5 h-5 w-5 shrink-0" />
                <p>
                    {{ training.load_metrics.missing_rpe_sessions }} sesi hadir dalam 28 hari terakhir belum memiliki RPE
                    (cakupan {{ training.load_metrics.rpe_coverage_percent }}%). Beban latihan bisa tampak lebih rendah dari yang sebenarnya.
                </p>
            </div>

            <div class="grid gap-6 xl:grid-cols-5">
                <Card class="xl:col-span-3" title="Beban Latihan Mingguan (sRPE)" subtitle="12 minggu terakhir, dihitung dari durasi × RPE. Batang oranye menandai minggu dengan RPE belum lengkap.">
                    <WeeklyLoadChart :weekly-loads="training.weekly_loads" :height="300" />
                </Card>
                <Card class="xl:col-span-2" title="Kehadiran 6 Bulan" subtitle="Persentase kehadiran sesi latihan per bulan">
                    <ul class="space-y-4">
                        <li v-for="item in training.attendance" :key="item.period">
                            <div class="flex items-center justify-between text-sm">
                                <span class="font-medium text-slate-700 dark:text-slate-200">{{ item.label }}</span>
                                <span class="font-bold text-slate-900 dark:text-white">{{ formatScore(item.percentage) }}%</span>
                            </div>
                            <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                <div class="h-full rounded-full bg-teal-600" :style="{ width: `${Math.min(100, item.percentage)}%` }"></div>
                            </div>
                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                Hadir {{ item.present }} dari {{ item.total }} sesi · Izin {{ item.excused }} · Cedera {{ item.injured }} · Absen {{ item.absent }}
                            </p>
                        </li>
                    </ul>
                </Card>
            </div>

            <div class="grid gap-6 xl:grid-cols-2">
                <Card title="ACWR 7 vs 28 Hari" subtitle="Beban 7 hari terakhir dibanding rata-rata mingguan 28 hari sebelumnya. Zona aman 0,8–1,3; titik merah menandai ACWR di atas 1,3.">
                    <AcwrChart :load-series="training.load_series" :height="300" />
                </Card>
                <Card title="Beban Harian & Monotony" subtitle="Beban sRPE tujuh hari terakhir. Monotony tinggi berarti variasi beban harian rendah.">
                    <div class="mb-3 flex flex-wrap gap-x-6 gap-y-2 text-sm text-slate-600 dark:text-slate-300">
                        <span>
                            Monotony:
                            <strong class="text-slate-900 dark:text-white">{{ training.load_metrics?.monotony ?? '—' }}</strong>
                        </span>
                        <span>
                            Strain:
                            <strong class="text-slate-900 dark:text-white">{{ training.load_metrics?.strain ?? '—' }}</strong>
                        </span>
                    </div>
                    <DailyLoadChart :days="training.load_metrics?.daily_loads ?? []" :height="250" />
                </Card>
            </div>

            <div class="grid gap-6 xl:grid-cols-2">
                <Card title="Kepatuhan RPE per Minggu" subtitle="Persentase sesi hadir yang sudah memiliki RPE. Cakupan di bawah 70% membuat beban tampak lebih rendah dari sebenarnya.">
                    <RpeCoverageChart :weekly-loads="training.weekly_loads" :height="280" />
                </Card>
                <Card title="Wellness & Beban Latihan" subtitle="30 hari terakhir: beban harian (batang) berdampingan dengan jam tidur, kualitas tidur, dan kelelahan (garis).">
                    <WellnessLoadChart :trend="training.wellness_trend" :height="300" />
                </Card>
            </div>

            <Card v-if="permissions.can_update_own_rpe" title="Isi RPE Sesi Anda" subtitle="Nilai persepsi usaha 1–10 sekitar 30 menit setelah sesi selesai. Jendela pengisian ditutup 24 jam setelah sesi.">
                <div v-if="rpePendingSessions.length === 0" class="rounded-xl bg-slate-50 p-6 text-center text-sm text-slate-500 dark:bg-slate-800/50 dark:text-slate-400">
                    Tidak ada sesi yang menunggu RPE saat ini.
                </div>
                <ul v-else class="space-y-3">
                    <li v-for="session in rpePendingSessions" :key="session.id" class="grid gap-3 rounded-xl bg-slate-50 p-3 dark:bg-slate-800/50 sm:grid-cols-[1fr_auto_auto] sm:items-end">
                        <div>
                            <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">
                                {{ session.date_label }} · {{ sessionTypes[session.session_type] ?? session.session_type }}
                            </p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                {{ session.duration_min }} menit · RPE dapat diisi {{ session.rpe_window_opens_at_label }} s.d. {{ session.rpe_window_closes_at_label }}
                            </p>
                        </div>
                        <Input
                            v-model="rpeDrafts[session.id]"
                            type="number"
                            min="1"
                            max="10"
                            label="RPE (1–10)"
                            :error="false"
                        />
                        <Button type="button" :disabled="rpeDrafts[session.id] === '' || rpeDrafts[session.id] === null" @click="openRpeConfirm(session)">
                            Simpan RPE
                        </Button>
                    </li>
                </ul>
                <p class="mt-3 text-xs text-slate-500 dark:text-slate-400">
                    Panduan: 1–2 sangat ringan, 3–4 ringan, 5–6 sedang, 7–8 berat, 9–10 sangat berat.
                </p>
            </Card>

            <Card title="Riwayat Sesi Latihan" subtitle="Kehadiran, RPE, dan beban sRPE per sesi">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm dark:divide-slate-800">
                        <thead>
                            <tr class="text-left text-xs font-semibold uppercase text-slate-500 dark:text-slate-400">
                                <th class="py-2 pr-4">Tanggal</th>
                                <th class="px-4 py-2">Jenis</th>
                                <th class="px-4 py-2">Durasi</th>
                                <th class="px-4 py-2">Status</th>
                                <th class="px-4 py-2 text-right">RPE</th>
                                <th class="px-4 py-2 text-right">Beban</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <tr v-for="session in training.sessions" :key="session.id">
                                <td class="py-3 pr-4 font-medium text-slate-800 dark:text-slate-100">
                                    {{ session.date_label }}
                                    <span v-if="session.start_time_label" class="block text-xs font-normal text-slate-500 dark:text-slate-400">Mulai {{ session.start_time_label }}</span>
                                </td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ sessionTypes[session.session_type] ?? session.session_type }}</td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ session.duration_min }} menit</td>
                                <td class="px-4 py-3"><Badge :tone="statusTone(session.status)">{{ session.status_label }}</Badge></td>
                                <td class="px-4 py-3 text-right text-slate-600 dark:text-slate-300">
                                    {{ session.rpe ?? '—' }}
                                    <span v-if="session.rpe_source_label" class="block text-xs text-slate-400">{{ session.rpe_source_label }}</span>
                                </td>
                                <td class="px-4 py-3 text-right font-bold text-slate-900 dark:text-white">{{ session.srpe_load ?? '—' }}</td>
                            </tr>
                            <tr v-if="training.sessions.length === 0">
                                <td colspan="6" class="py-8 text-center text-sm text-slate-500 dark:text-slate-400">Belum ada sesi latihan.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </Card>

            <div class="grid gap-6 xl:grid-cols-5">
                <Card v-if="permissions.can_record_wellness" class="xl:col-span-2" title="Isi Wellness Harian" subtitle="Catat tidur dan tingkat kelelahan Anda">
                    <form class="space-y-4" @submit.prevent="submitWellness">
                        <Input v-model="wellnessForm.log_date" type="date" label="Tanggal" :max="today" required :error="wellnessForm.errors.log_date" />
                        <div class="grid gap-4 sm:grid-cols-2">
                            <Input v-model="wellnessForm.sleep_hours" type="number" step="0.5" min="0" max="24" label="Jam tidur" :error="wellnessForm.errors.sleep_hours" />
                            <Select
                                v-model="wellnessForm.sleep_quality"
                                label="Kualitas tidur (1-5)"
                                :options="[1,2,3,4,5].map((n) => ({ value: n, label: String(n) }))"
                                :error="wellnessForm.errors.sleep_quality"
                            />
                        </div>
                        <Select
                            v-model="wellnessForm.fatigue"
                            label="Tingkat kelelahan (1-10)"
                            :options="[1,2,3,4,5,6,7,8,9,10].map((n) => ({ value: n, label: String(n) }))"
                            :error="wellnessForm.errors.fatigue"
                        />
                        <Textarea v-model="wellnessForm.notes" label="Catatan (opsional)" rows="2" :error="wellnessForm.errors.notes" />
                        <Button type="submit" :disabled="wellnessForm.processing">
                            {{ wellnessForm.processing ? 'Menyimpan...' : 'Simpan Wellness' }}
                        </Button>
                    </form>
                </Card>

                <Card :class="permissions.can_record_wellness ? 'xl:col-span-3' : 'xl:col-span-5'" title="Riwayat Wellness" subtitle="14 catatan terakhir">
                    <div v-if="training.wellness.length === 0" class="rounded-xl bg-slate-50 p-6 text-center text-sm text-slate-500 dark:bg-slate-800/50 dark:text-slate-400">
                        Belum ada catatan wellness.
                    </div>
                    <ul v-else class="divide-y divide-slate-100 dark:divide-slate-800">
                        <li v-for="log in training.wellness" :key="log.id" class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                            <div class="flex items-start gap-3">
                                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-950/50 dark:text-rose-300">
                                    <HeartPulse class="h-4 w-4" />
                                </span>
                                <div>
                                    <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ log.date_label }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                        Tidur {{ log.sleep_hours ?? '—' }} jam · kualitas {{ log.sleep_quality }}/5 · kelelahan {{ log.fatigue }}/10
                                    </p>
                                    <p v-if="log.notes" class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ log.notes }}</p>
                                </div>
                            </div>
                            <Button v-if="permissions.can_record_wellness" variant="ghost" size="sm" @click="deleteWellness(log)">
                                <Trash2 class="h-4 w-4" />
                            </Button>
                        </li>
                    </ul>
                </Card>
            </div>
        </div>

        <!-- TAB PENILAIAN -->
        <div v-if="activeTab === 'penilaian'" class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-slate-900 dark:text-white">Riwayat Penilaian Bulanan</h2>
                    <p class="text-sm text-slate-500 dark:text-slate-400">Draf dapat diubah pelatih; penilaian final hanya dapat diubah admin.</p>
                </div>
                <Link v-if="permissions.can_create_assessment" :href="route('assessments.create', athlete.id)" :class="buttonClasses('primary', 'sm')">
                    <Plus class="h-4 w-4" /> Buat Penilaian
                </Link>
            </div>

            <div v-if="assessments.length === 0" class="rounded-2xl bg-white p-10 text-center text-sm text-slate-500 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:text-slate-400 dark:ring-slate-800">
                Belum ada penilaian untuk atlet ini.
            </div>

            <Card v-for="assessment in assessments" :key="assessment.id">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-base font-extrabold text-slate-900 dark:text-white">{{ assessment.period_label }}</h3>
                            <Badge :tone="statusTone(assessment.status)">{{ assessment.status_label }}</Badge>
                            <Badge v-if="assessment.phase" tone="violet">{{ assessment.phase_label }}</Badge>
                        </div>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            Dinilai oleh {{ assessment.assessed_by ?? '—' }} · Skor total:
                            <span class="font-bold text-slate-800 dark:text-slate-200">{{ formatScore(assessment.overall_score) }}</span>
                        </p>
                        <p v-if="assessment.notes" class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ assessment.notes }}</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <Link v-if="assessment.can_edit" :href="route('assessments.edit', assessment.id)" :class="buttonClasses('secondary', 'sm')">
                            <Pencil class="h-4 w-4" /> Ubah
                        </Link>
                        <Button v-if="assessment.status === 'draft' && assessment.can_edit" variant="primary" size="sm" @click="finalizeAssessment(assessment)">
                            <CheckCircle2 class="h-4 w-4" /> Finalkan
                        </Button>
                        <Button v-if="assessment.can_delete" variant="danger" size="sm" @click="deleteAssessment(assessment)">
                            <Trash2 class="h-4 w-4" /> Hapus
                        </Button>
                    </div>
                </div>

                <details class="mt-4 rounded-xl bg-slate-50 p-3 dark:bg-slate-800/50">
                    <summary class="cursor-pointer text-sm font-semibold text-slate-700 dark:text-slate-200">Lihat rincian skor indikator</summary>
                    <div class="mt-3 overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-xs dark:divide-slate-700">
                            <thead>
                                <tr class="text-left font-semibold uppercase text-slate-500 dark:text-slate-400">
                                    <th class="py-2 pr-4">Indikator</th>
                                    <th class="px-3 py-2 text-right">Nilai Mentah</th>
                                    <th class="px-3 py-2 text-right">Skor Ternormalisasi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                                <tr v-for="score in assessment.scores" :key="score.indicator_id">
                                    <td class="py-2 pr-4 font-medium text-slate-700 dark:text-slate-200">{{ score.indicator_name }}</td>
                                    <td class="px-3 py-2 text-right text-slate-600 dark:text-slate-300">{{ formatScore(score.raw_value, 2) }} {{ score.unit }}</td>
                                    <td class="px-3 py-2 text-right font-bold text-slate-900 dark:text-white">{{ formatScore(score.normalized_score) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </details>
            </Card>
        </div>

        <!-- TAB CATATAN -->
        <div v-if="activeTab === 'catatan'" class="space-y-6">
            <Card v-if="permissions.can_create_notes" title="Tambah Catatan Pelatih" subtitle="Catatan privat hanya terlihat staf; centang bagikan agar terlihat atlet/orang tua">
                <form class="space-y-4" @submit.prevent="submitNote">
                    <Textarea v-model="noteForm.body" label="Isi catatan" rows="3" required :error="noteForm.errors.body" placeholder="Evaluasi teknik, taktik, mental, atau hal lain..." />
                    <div class="grid gap-4 md:grid-cols-3">
                        <Select
                            v-model="noteForm.training_session_id"
                            label="Sesi latihan terkait (opsional)"
                            placeholder="— Tidak terkait sesi —"
                            :options="sessions.map((s) => ({ value: s.id, label: s.label }))"
                            :error="noteForm.errors.training_session_id"
                        />
                        <Input v-model="noteForm.video_url" type="url" label="Tautan video (opsional)" placeholder="https://..." :error="noteForm.errors.video_url" />
                        <Input v-model="noteForm.video_timestamp" label="Penanda waktu (opsional)" placeholder="01:25" :error="noteForm.errors.video_timestamp" />
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
                            <input v-model="noteForm.is_shared" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-teal-700 focus:ring-teal-600" />
                            Bagikan catatan ini kepada atlet / orang tua
                        </label>
                        <Button type="submit" :disabled="noteForm.processing">
                            <Plus class="h-4 w-4" /> {{ noteForm.processing ? 'Menyimpan...' : 'Simpan Catatan' }}
                        </Button>
                    </div>
                </form>
            </Card>

            <div v-if="notes.length === 0" class="rounded-2xl bg-white p-10 text-center text-sm text-slate-500 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:text-slate-400 dark:ring-slate-800">
                Belum ada catatan untuk atlet ini.
            </div>

            <Card v-for="note in notes" :key="note.id">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-teal-100 text-teal-700 dark:bg-teal-900/60 dark:text-teal-300">
                            <User class="h-4 w-4" />
                        </span>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ note.author_name ?? 'Pelatih' }}</p>
                                <Badge :tone="note.is_shared ? 'green' : 'slate'">{{ note.is_shared ? 'Dibagikan' : 'Privat' }}</Badge>
                                <span v-if="note.session_label" class="text-xs text-slate-400">{{ note.session_label }}</span>
                            </div>
                            <p class="mt-2 whitespace-pre-line text-sm text-slate-700 dark:text-slate-300">{{ note.body }}</p>
                            <a v-if="note.video_url" :href="note.video_url" target="_blank" rel="noopener" class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-teal-700 hover:underline dark:text-teal-300">
                                Lihat video <span v-if="note.video_timestamp">({{ note.video_timestamp }})</span>
                            </a>
                            <p class="mt-2 text-xs text-slate-400">{{ note.created_at_label }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-1">
                        <Button v-if="note.can_edit" variant="ghost" size="sm" @click="openNoteEdit(note)"><Pencil class="h-4 w-4" /></Button>
                        <Button v-if="note.can_delete" variant="ghost" size="sm" @click="deleteNote(note)"><Trash2 class="h-4 w-4" /></Button>
                    </div>
                </div>
            </Card>
        </div>

        <!-- TAB PERISTIWA -->
        <div v-if="activeTab === 'peristiwa'" class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-slate-900 dark:text-white">Peristiwa Konteks</h2>
                    <p class="text-sm text-slate-500 dark:text-slate-400">Cedera, kejuaraan, ujian sabuk, atau peristiwa lain yang memengaruhi tren.</p>
                </div>
                <Button v-if="permissions.can_manage_events" size="sm" @click="openEventCreate"><Plus class="h-4 w-4" /> Tambah Peristiwa</Button>
            </div>

            <div v-if="events.length === 0" class="rounded-2xl bg-white p-10 text-center text-sm text-slate-500 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:text-slate-400 dark:ring-slate-800">
                Belum ada peristiwa tercatat.
            </div>

            <Card v-for="event in events" :key="event.id">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                            <Calendar class="h-4 w-4" />
                        </span>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <Badge :tone="statusTone(event.type)">{{ event.type_label }}</Badge>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-white">{{ event.title }}</h3>
                            </div>
                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                {{ event.start_date_label }}<span v-if="event.end_date_label"> – {{ event.end_date_label }}</span>
                                <span v-if="event.result" class="font-semibold text-slate-700 dark:text-slate-200"> · {{ event.result }}</span>
                            </p>
                            <p v-if="event.notes" class="mt-1.5 text-sm text-slate-600 dark:text-slate-300">{{ event.notes }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-1">
                        <Button v-if="event.can_edit" variant="ghost" size="sm" @click="openEventEdit(event)"><Pencil class="h-4 w-4" /></Button>
                        <Button v-if="event.can_delete" variant="ghost" size="sm" @click="deleteEvent(event)"><Trash2 class="h-4 w-4" /></Button>
                    </div>
                </div>
            </Card>
        </div>

        <!-- TAB LAPORAN -->
        <div v-if="activeTab === 'laporan'" class="space-y-6">
            <Card title="Buat Laporan PDF Bulanan" subtitle="Laporan berisi profil radar, tren, kehadiran, beban latihan, peristiwa, dan catatan yang dibagikan">
                <form class="flex flex-wrap items-end gap-3" @submit.prevent="submitReport">
                    <Input v-model="reportForm.period" type="month" label="Bulan laporan" required :error="reportForm.errors.period" class="w-52" />
                    <Button type="submit" :disabled="reportForm.processing">
                        <FileText class="h-4 w-4" /> {{ reportForm.processing ? 'Membuat PDF...' : 'Buat Laporan' }}
                    </Button>
                </form>
            </Card>

            <Card title="Arsip Laporan" subtitle="Laporan yang pernah dibuat">
                <div v-if="reports.length === 0" class="rounded-xl bg-slate-50 p-6 text-center text-sm text-slate-500 dark:bg-slate-800/50 dark:text-slate-400">
                    Belum ada laporan yang dibuat.
                </div>
                <div v-else class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm dark:divide-slate-800">
                        <thead>
                            <tr class="text-left text-xs font-semibold uppercase text-slate-500 dark:text-slate-400">
                                <th class="py-2 pr-4">Periode</th>
                                <th class="px-4 py-2">Dibuat</th>
                                <th class="px-4 py-2 text-right">Unduh</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <tr v-for="report in reports" :key="report.id">
                                <td class="py-3 pr-4 font-semibold text-slate-800 dark:text-slate-100">{{ report.period_label }}</td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ report.generated_at_label }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a :href="report.download_url" class="inline-flex items-center gap-1 text-sm font-semibold text-teal-700 hover:underline dark:text-teal-300">
                                        <Download class="h-4 w-4" /> Unduh PDF
                                    </a>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </Card>
        </div>

        <!-- Modal Konfirmasi RPE -->
        <Modal v-model:show="showRpeConfirm" title="Konfirmasi Simpan RPE" max-width="max-w-md">
            <div v-if="pendingRpeSession" class="space-y-4">
                <p class="text-sm text-slate-600 dark:text-slate-300">
                    Pastikan nilai RPE di bawah ini sudah sesuai dengan persepsi usaha Anda selama sesi latihan.
                </p>

                <dl class="space-y-2 rounded-xl bg-slate-50 p-4 text-sm dark:bg-slate-800/50">
                    <div class="flex items-start justify-between gap-4">
                        <dt class="text-slate-500 dark:text-slate-400">Sesi</dt>
                        <dd class="text-right font-semibold text-slate-800 dark:text-slate-100">
                            {{ pendingRpeSession.date_label }} · {{ sessionTypes[pendingRpeSession.session_type] ?? pendingRpeSession.session_type }}
                        </dd>
                    </div>
                    <div class="flex items-start justify-between gap-4">
                        <dt class="text-slate-500 dark:text-slate-400">Durasi</dt>
                        <dd class="font-semibold text-slate-800 dark:text-slate-100">{{ pendingRpeSession.duration_min }} menit</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4">
                        <dt class="text-slate-500 dark:text-slate-400">RPE</dt>
                        <dd class="text-right font-semibold text-slate-800 dark:text-slate-100">
                            {{ rpeDrafts[pendingRpeSession.id] }} / 10
                            <span class="block text-xs font-normal text-slate-500 dark:text-slate-400">
                                {{ rpeScaleLabel(rpeDrafts[pendingRpeSession.id]) }}
                            </span>
                        </dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 border-t border-slate-200 pt-2 dark:border-slate-700">
                        <dt class="text-slate-500 dark:text-slate-400">Beban sRPE</dt>
                        <dd class="font-bold text-slate-900 dark:text-white">{{ formatNumber(pendingRpeLoad, 0) }} AU</dd>
                    </div>
                </dl>

                <p class="rounded-xl bg-amber-50 p-3 text-xs text-amber-800 ring-1 ring-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:ring-amber-800">
                    Setelah disimpan, RPE ini akan dipakai untuk menghitung beban latihan dan bisa memengaruhi peringatan lonjakan beban.
                </p>

                <div class="flex justify-end gap-2">
                    <Button type="button" variant="secondary" :disabled="rpeSubmitting" @click="showRpeConfirm = false">
                        Batal
                    </Button>
                    <Button type="button" :disabled="rpeSubmitting" @click="confirmRpe">
                        {{ rpeSubmitting ? 'Menyimpan...' : 'Ya, Simpan RPE' }}
                    </Button>
                </div>
            </div>
        </Modal>

        <!-- Modal Target -->
        <Modal v-model:show="targetModal" title="Atur Target Indikator">
            <form class="space-y-4" @submit.prevent="submitTargets">
                <Input v-model="targetForm.valid_from" type="date" label="Berlaku mulai" required :error="targetForm.errors.valid_from" />
                <div class="max-h-72 space-y-2 overflow-y-auto pr-1">
                    <div v-for="axis in axes" :key="axis.indicator_id" class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 p-3 dark:bg-slate-800/50">
                        <div>
                            <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ axis.label }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Skor target 0-100</p>
                        </div>
                        <input
                            v-model="targetForm.targets[axis.indicator_id]"
                            type="number"
                            min="0"
                            max="100"
                            step="0.1"
                            placeholder="—"
                            class="w-24 rounded-xl border-0 bg-white px-3 py-2 text-right text-sm text-slate-900 shadow-sm ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-teal-600 dark:bg-slate-950 dark:text-white dark:ring-slate-700"
                        />
                    </div>
                </div>
                <p v-if="targetForm.errors.targets" class="text-xs font-medium text-rose-600">{{ targetForm.errors.targets }}</p>
                <div class="flex justify-end gap-2">
                    <Button type="button" variant="secondary" @click="targetModal = false">Batal</Button>
                    <Button type="submit" :disabled="targetForm.processing">Simpan Target</Button>
                </div>
            </form>
        </Modal>

        <!-- Modal Edit Catatan -->
        <Modal v-model:show="showNoteModal" title="Ubah Catatan Pelatih" max-width="max-w-xl">
            <form class="space-y-4" @submit.prevent="submitNoteEdit">
                <Textarea v-model="noteEditForm.body" label="Isi catatan" rows="4" required :error="noteEditForm.errors.body" />
                <div class="grid gap-4 md:grid-cols-2">
                    <Input v-model="noteEditForm.video_url" type="url" label="Tautan video" :error="noteEditForm.errors.video_url" />
                    <Input v-model="noteEditForm.video_timestamp" label="Penanda waktu" :error="noteEditForm.errors.video_timestamp" />
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
                    <input v-model="noteEditForm.is_shared" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-teal-700 focus:ring-teal-600" />
                    Bagikan kepada atlet / orang tua
                </label>
                <div class="flex justify-end gap-2">
                    <Button type="button" variant="secondary" @click="showNoteModal = false">Batal</Button>
                    <Button type="submit" :disabled="noteEditForm.processing">Simpan Perubahan</Button>
                </div>
            </form>
        </Modal>

        <!-- Modal Peristiwa -->
        <Modal v-model:show="showEventModal" :title="editingEvent ? 'Ubah Peristiwa' : 'Tambah Peristiwa'" max-width="max-w-xl">
            <form class="space-y-4" @submit.prevent="submitEvent">
                <div class="grid gap-4 sm:grid-cols-2">
                    <Select v-model="eventForm.type" label="Jenis peristiwa" required :options="eventTypes" :error="eventForm.errors.type" />
                    <Input v-model="eventForm.title" label="Judul" required :error="eventForm.errors.title" />
                    <Input v-model="eventForm.start_date" type="date" label="Tanggal mulai" required :error="eventForm.errors.start_date" />
                    <Input v-model="eventForm.end_date" type="date" label="Tanggal selesai (opsional)" :error="eventForm.errors.end_date" />
                </div>
                <Input v-model="eventForm.result" label="Hasil (opsional)" placeholder="Juara 1 / Lulus" :error="eventForm.errors.result" />
                <Textarea v-model="eventForm.notes" label="Catatan (opsional)" rows="3" :error="eventForm.errors.notes" />
                <div class="flex justify-end gap-2">
                    <Button type="button" variant="secondary" @click="showEventModal = false">Batal</Button>
                    <Button type="submit" :disabled="eventForm.processing">Simpan Peristiwa</Button>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>
