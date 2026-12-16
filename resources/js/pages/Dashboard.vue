<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import AppLayout from '@/components/AppLayout.vue';
import Card from '@/components/Ui/Card.vue';
import Badge from '@/components/Ui/Badge.vue';
import Button from '@/components/Ui/Button.vue';
import StatCard from '@/components/StatCard.vue';
import RadarChart from '@/components/Charts/RadarChart.vue';
import TrendChart from '@/components/Charts/TrendChart.vue';
import { badgeClasses, buttonClasses, formatScore, statusTone } from '@/lib/ui';
import {
    Activity,
    AlertTriangle,
    Bell,
    CheckCircle2,
    ClipboardList,
    TrendingDown,
    TrendingUp,
    User,
    Users,
} from 'lucide-vue-next';

const props = defineProps({
    mode: { type: String, default: 'staff' },
    currentMonthLabel: { type: String, default: '' },
    stats: { type: Object, default: () => ({}) },
    alerts: { type: Array, default: () => [] },
    pendingAthletes: { type: Array, default: () => [] },
    athleteSummaries: { type: Array, default: () => [] },
    viewerRole: { type: String, default: '' },
    athlete: { type: Object, default: null },
    children: { type: Array, default: () => [] },
    radar: { type: Object, default: null },
    trend: { type: Object, default: null },
    recentAssessments: { type: Array, default: () => [] },
});

const selectedChild = ref(props.athlete?.id ?? '');
const selectedPeriod = ref(props.radar?.period?.value ?? '');
const selectedCompare = ref(props.radar?.compare_period?.value ?? '');

watch(
    () => props.athlete?.id,
    (id) => {
        selectedChild.value = id ?? '';
    },
);

watch(
    () => props.radar?.period?.value,
    (value) => {
        selectedPeriod.value = value ?? '';
        selectedCompare.value = props.radar?.compare_period?.value ?? '';
    },
);

function applyFilters() {
    const params = {};
    if (selectedChild.value) params.child = selectedChild.value;
    if (selectedPeriod.value) params.period = selectedPeriod.value;
    if (selectedCompare.value) params.compare = selectedCompare.value;

    router.get(route('dashboard'), params, { preserveState: true, preserveScroll: true });
}

const summary = computed(() => props.radar?.summary ?? {});
const availablePeriods = computed(() => props.radar?.available_periods ?? []);
const axes = computed(() => props.radar?.axes ?? []);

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

function runCheck() {
    router.post(route('alerts.check'), {}, { preserveScroll: true });
}
</script>

<template>
    <AppLayout>
        <Head title="Dasbor" />

        <!-- Dasbor staf -->
        <template v-if="mode === 'staff'">
            <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Dasbor Pemantauan</h1>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        Ringkasan kondisi atlet periode {{ currentMonthLabel }}.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <Link :href="route('athletes.index')" :class="buttonClasses('secondary')">Lihat Semua Atlet</Link>
                    <Link :href="route('alerts.index')" :class="buttonClasses('primary')">
                        <Bell class="h-4 w-4" /> Peringatan
                    </Link>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard label="Total Atlet" :value="stats.total_athletes ?? 0" :hint="`${stats.active_athletes ?? 0} aktif · ${stats.injured_athletes ?? 0} cedera`" tone="teal">
                    <template #icon><Users class="h-5 w-5" /></template>
                </StatCard>
                <StatCard label="Dinilai Bulan Ini" :value="stats.assessed_this_month ?? 0" :hint="`${stats.pending_this_month ?? 0} atlet belum final`" tone="emerald">
                    <template #icon><CheckCircle2 class="h-5 w-5" /></template>
                </StatCard>
                <StatCard label="Rata-rata Skor" :value="formatScore(stats.average_score)" hint="Skor total final terbaru semua atlet" tone="sky">
                    <template #icon><Activity class="h-5 w-5" /></template>
                </StatCard>
                <StatCard label="Peringatan Belum Dibaca" :value="stats.unread_alerts ?? 0" hint="Lonjakan beban, penurunan skor, penilaian tertunda" tone="rose">
                    <template #icon><AlertTriangle class="h-5 w-5" /></template>
                </StatCard>
            </div>

            <div class="mt-6 grid gap-6 xl:grid-cols-3">
                <Card class="xl:col-span-2" title="Peringatan Terbaru" subtitle="Pantau atlet yang membutuhkan perhatian khusus">
                    <template #actions>
                        <Button variant="ghost" size="sm" @click="runCheck">Jalankan Pemeriksaan</Button>
                        <Link :href="route('alerts.index')" class="text-xs font-semibold text-teal-700 hover:underline dark:text-teal-300">Lihat semua</Link>
                    </template>

                    <div v-if="alerts.length === 0" class="rounded-xl bg-slate-50 p-6 text-center text-sm text-slate-500 dark:bg-slate-800/50 dark:text-slate-400">
                        Belum ada peringatan. Semua atlet terpantau baik.
                    </div>
                    <ul v-else class="divide-y divide-slate-100 dark:divide-slate-800">
                        <li v-for="alert in alerts" :key="alert.id" class="flex items-start gap-3 py-3 first:pt-0 last:pb-0">
                            <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg" :class="badgeClasses(statusTone(alert.severity))">
                                <AlertTriangle class="h-4 w-4" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <Link v-if="alert.athlete_id" :href="route('athletes.show', alert.athlete_id)" class="text-sm font-bold text-slate-900 hover:text-teal-700 dark:text-white dark:hover:text-teal-300">
                                        {{ alert.athlete_name }}
                                    </Link>
                                    <Badge :tone="statusTone(alert.severity)">{{ alert.severity_label }}</Badge>
                                    <Badge tone="slate">{{ alert.type_label }}</Badge>
                                    <span v-if="!alert.read_at" class="text-[11px] font-bold uppercase text-rose-600 dark:text-rose-400">Baru</span>
                                </div>
                                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ alert.message }}</p>
                                <p class="mt-0.5 text-xs text-slate-400">{{ alert.created_at_label }}</p>
                            </div>
                        </li>
                    </ul>
                </Card>

                <Card title="Penilaian Belum Final" :subtitle="`Atlet aktif yang belum dinilai bulan ${currentMonthLabel}`">
                    <div v-if="pendingAthletes.length === 0" class="rounded-xl bg-emerald-50 p-5 text-center text-sm font-medium text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                        Semua atlet aktif sudah dinilai bulan ini.
                    </div>
                    <ul v-else class="space-y-3">
                        <li v-for="athlete in pendingAthletes" :key="athlete.id" class="flex items-center gap-3 rounded-xl bg-slate-50 p-3 dark:bg-slate-800/50">
                            <img v-if="athlete.photo_url" :src="athlete.photo_url" alt="" class="h-10 w-10 rounded-full object-cover" />
                            <span v-else class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-teal-100 text-teal-700 dark:bg-teal-900/60 dark:text-teal-300">
                                <User class="h-5 w-5" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-slate-800 dark:text-slate-100">{{ athlete.full_name }}</p>
                                <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                    {{ athlete.discipline_label }} · {{ athlete.belt_rank }}<span v-if="athlete.coach_name"> · {{ athlete.coach_name }}</span>
                                </p>
                            </div>
                            <Link :href="route('assessments.create', athlete.id)" :class="buttonClasses('primary', 'sm')">Nilai</Link>
                        </li>
                    </ul>
                </Card>
            </div>

            <Card class="mt-6" title="Peringkat Atlet Terbaru" subtitle="Berdasarkan skor total penilaian final terakhir">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm dark:divide-slate-800">
                        <thead>
                            <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                <th class="py-2 pr-4">Atlet</th>
                                <th class="px-4 py-2">Disiplin</th>
                                <th class="px-4 py-2">Status</th>
                                <th class="px-4 py-2">Periode</th>
                                <th class="px-4 py-2">Skor</th>
                                <th class="px-4 py-2">Perubahan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <tr v-for="athlete in athleteSummaries" :key="athlete.id" class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                <td class="py-3 pr-4">
                                    <Link :href="route('athletes.show', athlete.id)" class="font-semibold text-slate-900 hover:text-teal-700 dark:text-white dark:hover:text-teal-300">
                                        {{ athlete.full_name }}
                                    </Link>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ athlete.age }} tahun · {{ athlete.belt_rank }}</p>
                                </td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ athlete.discipline_label }}</td>
                                <td class="px-4 py-3"><Badge :tone="statusTone(athlete.status)">{{ athlete.status_label }}</Badge></td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ athlete.latest_period_label ?? '—' }}</td>
                                <td class="px-4 py-3 font-bold text-slate-900 dark:text-white">{{ formatScore(athlete.latest_overall) }}</td>
                                <td class="px-4 py-3 font-semibold" :class="deltaClass(athlete.delta)">
                                    <span class="inline-flex items-center gap-1">
                                        <TrendingUp v-if="Number(athlete.delta) > 0" class="h-3.5 w-3.5" />
                                        <TrendingDown v-if="Number(athlete.delta) < 0" class="h-3.5 w-3.5" />
                                        {{ deltaLabel(athlete.delta) }}
                                    </span>
                                </td>
                            </tr>
                            <tr v-if="athleteSummaries.length === 0">
                                <td colspan="6" class="py-8 text-center text-sm text-slate-500 dark:text-slate-400">Belum ada data atlet.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </Card>
        </template>

        <!-- Dasbor personal (atlet / orang tua) -->
        <template v-else-if="mode === 'personal'">
            <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                        {{ viewerRole === 'parent' ? 'Dasbor Anak' : 'Dasbor Atlet' }}
                    </h1>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Perkembangan performa dan beban latihan.</p>
                </div>

                <div class="flex flex-wrap items-end gap-3">
                    <label v-if="viewerRole === 'parent' && children.length > 1" class="block text-xs font-semibold text-slate-500 dark:text-slate-400">
                        Pilih Anak
                        <select v-model="selectedChild" class="mt-1 block rounded-xl border-0 bg-white py-2 pl-3 pr-8 text-sm font-medium text-slate-800 shadow-sm ring-1 ring-slate-300 dark:bg-slate-900 dark:text-slate-100 dark:ring-slate-700" @change="applyFilters">
                            <option v-for="child in children" :key="child.id" :value="child.id">{{ child.full_name }}</option>
                        </select>
                    </label>
                    <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400">
                        Periode
                        <select v-model="selectedPeriod" class="mt-1 block rounded-xl border-0 bg-white py-2 pl-3 pr-8 text-sm font-medium text-slate-800 shadow-sm ring-1 ring-slate-300 dark:bg-slate-900 dark:text-slate-100 dark:ring-slate-700" @change="applyFilters">
                            <option v-for="period in availablePeriods" :key="period.value" :value="period.value">{{ period.label }}</option>
                        </select>
                    </label>
                    <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400">
                        Pembanding
                        <select v-model="selectedCompare" class="mt-1 block rounded-xl border-0 bg-white py-2 pl-3 pr-8 text-sm font-medium text-slate-800 shadow-sm ring-1 ring-slate-300 dark:bg-slate-900 dark:text-slate-100 dark:ring-slate-700" @change="applyFilters">
                            <option value="">Bulan sebelumnya</option>
                            <option v-for="period in availablePeriods" :key="period.value" :value="period.value">{{ period.label }}</option>
                        </select>
                    </label>
                </div>
            </div>

            <div v-if="athlete" class="mb-6 flex flex-wrap items-center gap-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-slate-800">
                <img v-if="athlete.photo_url" :src="athlete.photo_url" :alt="athlete.full_name" class="h-16 w-16 rounded-2xl object-cover ring-2 ring-teal-100 dark:ring-teal-900" />
                <span v-else class="flex h-16 w-16 items-center justify-center rounded-2xl bg-teal-700 text-2xl font-extrabold text-white dark:bg-teal-600">
                    {{ athlete.full_name?.charAt(0) }}
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">{{ athlete.full_name }}</h2>
                    <p class="text-sm text-slate-500 dark:text-slate-400">
                        {{ athlete.age }} tahun · {{ athlete.gender_label }} · {{ athlete.belt_rank }} · {{ athlete.discipline_label }}
                    </p>
                    <p class="text-xs text-slate-400">{{ athlete.dojo_name }} · {{ athlete.weight_kg }} kg</p>
                </div>
                <div class="flex items-center gap-2">
                    <Badge :tone="statusTone(athlete.status)">{{ athlete.status_label }}</Badge>
                    <Link :href="route('athletes.show', athlete.id)" :class="buttonClasses('secondary', 'sm')">Profil Lengkap</Link>
                </div>
            </div>

            <div class="grid gap-6 xl:grid-cols-5">
                <Card class="xl:col-span-3" :title="`Profil Radar ${radar?.profile?.name ?? ''}`" :subtitle="`Periode ${radar?.period?.label ?? ''} dibanding ${radar?.compare_period?.label ?? ''}`">
                    <RadarChart v-if="radar" :radar="radar" />
                    <div class="mt-5 grid gap-4 border-t border-slate-100 pt-5 dark:border-slate-800 sm:grid-cols-3">
                        <div>
                            <p class="text-xs font-semibold uppercase text-slate-400">Skor Bulan Ini</p>
                            <p class="mt-1 text-2xl font-extrabold text-slate-900 dark:text-white">{{ formatScore(summary.current_overall) }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-semibold uppercase text-slate-400">Perubahan</p>
                            <p class="mt-1 text-2xl font-extrabold" :class="deltaClass(summary.overall_delta)">{{ deltaLabel(summary.overall_delta) }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-semibold uppercase text-slate-400">Pembanding</p>
                            <p class="mt-1 text-2xl font-extrabold text-slate-900 dark:text-white">{{ formatScore(summary.compare_overall) }}</p>
                        </div>
                    </div>
                    <div v-if="!summary.has_current" class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-800 ring-1 ring-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:ring-amber-800">
                        Belum ada penilaian final untuk periode ini.
                    </div>
                </Card>

                <Card class="xl:col-span-2" title="Ringkasan Indikator" :subtitle="`Periode ${radar?.period?.label ?? ''}`">
                    <ul class="space-y-3">
                        <li v-for="axis in axes" :key="axis.indicator_id" class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/50">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ axis.label }}</p>
                                <p class="text-sm font-bold text-slate-900 dark:text-white">{{ formatScore(axis.current_score) }}</p>
                            </div>
                            <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700">
                                <div class="h-full rounded-full bg-teal-600" :style="{ width: `${Math.max(0, Math.min(100, axis.current_score ?? 0))}%` }"></div>
                            </div>
                            <div class="mt-1.5 flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                                <span>Target: {{ formatScore(axis.target_score) }}</span>
                                <span class="font-semibold" :class="deltaClass(axis.delta)">{{ deltaLabel(axis.delta) }}</span>
                            </div>
                        </li>
                    </ul>
                    <div class="mt-4 flex flex-wrap gap-3 text-xs">
                        <span v-if="summary.rising_indicator" class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 px-2 py-1 font-semibold text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">
                            <TrendingUp class="h-3.5 w-3.5" /> Naik: {{ summary.rising_indicator.name }} (+{{ summary.rising_indicator.delta }})
                        </span>
                        <span v-if="summary.falling_indicator" class="inline-flex items-center gap-1 rounded-lg bg-rose-50 px-2 py-1 font-semibold text-rose-700 dark:bg-rose-950/50 dark:text-rose-300">
                            <TrendingDown class="h-3.5 w-3.5" /> Turun: {{ summary.falling_indicator.name }} ({{ summary.falling_indicator.delta }})
                        </span>
                    </div>
                </Card>
            </div>

            <Card class="mt-6" title="Tren Skor 6 Bulan" subtitle="Skor total dan seluruh indikator penilaian final">
                <TrendChart v-if="trend" :trend="trend" />
            </Card>

            <Card class="mt-6" title="Riwayat Penilaian" subtitle="Penilaian final terakhir">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm dark:divide-slate-800">
                        <thead>
                            <tr class="text-left text-xs font-semibold uppercase text-slate-500 dark:text-slate-400">
                                <th class="py-2 pr-4">Periode</th>
                                <th class="px-4 py-2">Fase</th>
                                <th class="px-4 py-2">Skor Total</th>
                                <th class="px-4 py-2">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <tr v-for="assessment in recentAssessments" :key="assessment.id">
                                <td class="py-3 pr-4 font-semibold text-slate-800 dark:text-slate-100">{{ assessment.period_label }}</td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ assessment.phase_label ?? '—' }}</td>
                                <td class="px-4 py-3 font-bold text-slate-900 dark:text-white">{{ formatScore(assessment.overall_score) }}</td>
                                <td class="px-4 py-3"><Badge :tone="statusTone('final')">{{ assessment.status_label }}</Badge></td>
                            </tr>
                            <tr v-if="recentAssessments.length === 0">
                                <td colspan="4" class="py-8 text-center text-sm text-slate-500 dark:text-slate-400">Belum ada penilaian final.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </Card>
        </template>

        <!-- Mode kosong -->
        <template v-else>
            <Card title="Belum ada data atlet">
                <div class="flex flex-col items-center justify-center py-10 text-center">
                    <ClipboardList class="h-10 w-10 text-slate-300 dark:text-slate-600" />
                    <p class="mt-3 text-sm text-slate-600 dark:text-slate-300">
                        Akun Anda belum terhubung dengan data atlet. Silakan hubungi admin dojo.
                    </p>
                </div>
            </Card>
        </template>
    </AppLayout>
</template>
