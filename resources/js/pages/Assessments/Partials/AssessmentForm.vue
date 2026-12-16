<script setup>
import { computed, ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import Card from '@/components/Ui/Card.vue';
import Badge from '@/components/Ui/Badge.vue';
import Button from '@/components/Ui/Button.vue';
import Input from '@/components/Ui/Input.vue';
import Select from '@/components/Ui/Select.vue';
import Textarea from '@/components/Ui/Textarea.vue';
import { buttonClasses, formatScore, statusTone } from '@/lib/ui';
import { confirmAction } from '@/lib/confirm';
import { AlertTriangle, Calculator, CheckCircle2, Info, RotateCcw } from 'lucide-vue-next';

const props = defineProps({
    athlete: { type: Object, required: true },
    indicators: { type: Array, required: true },
    period: { type: String, required: true },
    periodLabel: { type: String, required: true },
    phases: { type: Array, default: () => [] },
    statuses: { type: Array, default: () => [] },
    willRestore: { type: Boolean, default: false },
    previousAssessment: { type: Object, default: null },
    assessment: { type: Object, default: null },
    mode: { type: String, default: 'create' },
});

const initialScores = {};
for (const indicator of props.indicators) {
    if (!indicator.is_computed) {
        initialScores[indicator.id] = props.assessment?.scores?.[indicator.id]?.raw_value ?? indicator.existing_raw ?? '';
    }
}

const form = useForm({
    period: (props.assessment?.period ?? props.period).slice(0, 7),
    phase: props.assessment?.phase ?? '',
    status: props.assessment?.status ?? 'draft',
    notes: props.assessment?.notes ?? '',
    scores: initialScores,
});

const serverError = ref('');

function previewScore(indicator) {
    if (indicator.is_computed) {
        return Math.max(0, Math.min(100, Number(indicator.computed_value ?? 0)));
    }

    const raw = form.scores[indicator.id];
    if (raw === '' || raw === null || raw === undefined || Number.isNaN(Number(raw))) {
        return null;
    }

    const norm = indicator.preview_norm;
    if (!norm) {
        return null;
    }

    const worst = Number(norm.worst);
    const best = Number(norm.best);

    if (best === worst) {
        return null;
    }

    const value = ((Number(raw) - worst) / (best - worst)) * 100;
    return Math.round(Math.max(0, Math.min(100, value)) * 100) / 100;
}

const overallPreview = computed(() => {
    let total = 0;
    let weightSum = 0;

    for (const indicator of props.indicators) {
        const score = previewScore(indicator);
        if (score === null) continue;
        const weight = Number(indicator.default_weight ?? 1);
        if (weight <= 0) continue;
        total += score * weight;
        weightSum += weight;
    }

    return weightSum > 0 ? Math.round((total / weightSum) * 100) / 100 : null;
});

const missingIndicators = computed(() =>
    props.indicators
        .filter((indicator) => !indicator.is_computed && (form.scores[indicator.id] === '' || form.scores[indicator.id] === null || form.scores[indicator.id] === undefined))
        .map((indicator) => indicator.name),
);

const filledCount = computed(() => {
    const manual = props.indicators.filter((indicator) => !indicator.is_computed);
    const filled = manual.filter((indicator) => {
        const value = form.scores[indicator.id];
        return value !== '' && value !== null && value !== undefined;
    });
    return { filled: filled.length, total: manual.length };
});

const groupedIndicators = computed(() => {
    const groups = [];
    const map = new Map();

    for (const indicator of props.indicators) {
        const key = indicator.category ?? 'Lainnya';
        if (!map.has(key)) {
            map.set(key, []);
            groups.push({ category: key, items: map.get(key) });
        }
        map.get(key).push(indicator);
    }

    return groups;
});

function previewTone(score) {
    if (score === null) return 'slate';
    if (score >= 75) return 'green';
    if (score >= 50) return 'amber';
    return 'red';
}

async function submit() {
    serverError.value = '';

    if (form.status === 'final' && missingIndicators.value.length > 0) {
        serverError.value = `Penilaian final membutuhkan nilai untuk semua indikator: ${missingIndicators.value.join(', ')}.`;
        return;
    }

    if (form.status === 'final') {
        const confirmed = await confirmAction({
            title: 'Finalkan Penilaian',
            message: `Simpan dan finalkan penilaian ${props.periodLabel}?`,
            detail: 'Setelah final, penilaian hanya dapat diubah oleh admin.',
            confirmLabel: 'Ya, Finalkan',
            tone: 'primary',
        });

        if (!confirmed) {
            return;
        }
    }

    const payload = {};
    for (const indicator of props.indicators) {
        if (indicator.is_computed) continue;
        const value = form.scores[indicator.id];
        if (value !== '' && value !== null && value !== undefined) {
            payload[indicator.id] = value;
        }
    }

    form.scores = payload;

    const options = { preserveScroll: true };
    if (props.mode === 'edit' && props.assessment?.id) {
        form.put(route('assessments.update', props.assessment.id), options);
    } else {
        form.post(route('assessments.store', props.athlete.id), options);
    }
}

const previousScores = computed(() => props.previousAssessment?.scores ?? {});
</script>

<template>
    <form class="space-y-6" @submit.prevent="submit">
        <div
            v-if="willRestore"
            class="flex items-start gap-3 rounded-2xl bg-amber-50 p-4 text-sm text-amber-800 ring-1 ring-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:ring-amber-800"
        >
            <RotateCcw class="mt-0.5 h-4 w-4 shrink-0" />
            <p>
                Ada penilaian terhapus untuk atlet dan periode ini. Menyimpan penilaian akan <strong>memulihkan</strong> data penilaian
                yang terhapus, bukan membuat penilaian baru.
            </p>
        </div>

        <div
            v-if="assessment?.is_final && !assessment?.can_edit_final"
            class="flex items-start gap-3 rounded-2xl bg-rose-50 p-4 text-sm text-rose-800 ring-1 ring-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:ring-rose-800"
        >
            <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0" />
            <p>Penilaian ini sudah final dan hanya dapat diubah oleh admin.</p>
        </div>

        <div
            v-if="willRestore === false && mode === 'create' && previousAssessment"
            class="flex items-start gap-3 rounded-2xl bg-sky-50 p-4 text-sm text-sky-800 ring-1 ring-sky-200 dark:bg-sky-950/40 dark:text-sky-300 dark:ring-sky-800"
        >
            <Info class="mt-0.5 h-4 w-4 shrink-0" />
            <p>
                Penilaian final sebelumnya ({{ previousAssessment.period_label }}) memiliki skor total
                <strong>{{ formatScore(previousAssessment.overall_score) }}</strong>. Skor sebelumnya ditampilkan di setiap indikator sebagai referensi.
            </p>
        </div>

        <div class="grid gap-6 xl:grid-cols-3">
            <div class="space-y-6 xl:col-span-2">
                <Card>
                    <template #header>
                        <div class="flex items-center gap-3">
                            <img v-if="athlete.photo_url" :src="athlete.photo_url" :alt="athlete.full_name" class="h-12 w-12 rounded-xl object-cover" />
                            <span v-else class="flex h-12 w-12 items-center justify-center rounded-xl bg-teal-100 text-lg font-extrabold text-teal-700 dark:bg-teal-900 dark:text-teal-200">
                                {{ athlete.full_name?.charAt(0) }}
                            </span>
                            <div>
                                <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ athlete.full_name }}</h2>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    {{ athlete.age }} tahun saat periode ini · {{ athlete.gender_label }} · {{ athlete.belt_rank }} ·
                                    {{ athlete.discipline_label }} · {{ athlete.weight_kg }} kg
                                </p>
                            </div>
                        </div>
                    </template>

                    <div class="grid gap-4 md:grid-cols-2">
                        <Input v-model="form.period" type="month" label="Periode penilaian" required :error="form.errors.period" />
                        <Select v-model="form.phase" label="Fase latihan" placeholder="— Tidak ditentukan —" :options="phases" :error="form.errors.phase" />
                        <div class="md:col-span-2">
                            <Textarea v-model="form.notes" label="Catatan penilaian (opsional)" rows="2" :error="form.errors.notes" />
                        </div>
                    </div>
                </Card>

                <div v-for="group in groupedIndicators" :key="group.category" class="space-y-3">
                    <h3 class="px-1 text-xs font-bold uppercase tracking-wider text-slate-400">{{ group.category }}</h3>

                    <Card v-for="indicator in group.items" :key="indicator.id">
                        <div class="grid gap-4 md:grid-cols-[1fr_190px]">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h4 class="text-sm font-bold text-slate-900 dark:text-white">{{ indicator.name }}</h4>
                                    <Badge :tone="indicator.is_computed ? 'violet' : 'slate'">{{ indicator.input_type_label }}</Badge>
                                    <Badge :tone="indicator.direction === 'lower_is_better' ? 'amber' : 'teal'">{{ indicator.direction_label }}</Badge>
                                    <span class="text-xs text-slate-400">Bobot {{ indicator.default_weight }}</span>
                                </div>
                                <p v-if="indicator.guidance" class="mt-1.5 text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ indicator.guidance }}</p>

                                <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                                    <span v-if="indicator.preview_norm" class="rounded-lg bg-slate-100 px-2 py-1 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                        Norma: terburuk {{ formatScore(indicator.preview_norm.worst, 2) }} · terbaik {{ formatScore(indicator.preview_norm.best, 2) }}
                                        <span v-if="indicator.preview_norm.gender !== 'ALL'"> · {{ indicator.preview_norm.gender === 'M' ? 'Laki-laki' : 'Perempuan' }}</span>
                                        <span> · usia {{ indicator.preview_norm.age_min }}–{{ indicator.preview_norm.age_max }}</span>
                                    </span>
                                    <span v-else-if="!indicator.is_computed" class="rounded-lg bg-rose-50 px-2 py-1 font-semibold text-rose-700 dark:bg-rose-950/40 dark:text-rose-300">
                                        Norma belum diatur untuk kategori atlet ini
                                    </span>
                                    <span v-if="previousScores[indicator.id] !== undefined" class="rounded-lg bg-sky-50 px-2 py-1 text-sky-700 dark:bg-sky-950/40 dark:text-sky-300">
                                        Skor bulan lalu: {{ formatScore(previousScores[indicator.id]) }}
                                    </span>
                                </div>
                            </div>

                            <div class="flex flex-col justify-center">
                                <div v-if="indicator.is_computed" class="rounded-xl bg-violet-50 p-3 text-center ring-1 ring-violet-200 dark:bg-violet-950/40 dark:ring-violet-800">
                                    <p class="text-[11px] font-semibold uppercase text-violet-500 dark:text-violet-300">Dihitung otomatis</p>
                                    <p class="mt-1 text-xl font-extrabold text-violet-800 dark:text-violet-200">{{ formatScore(indicator.computed_value, 2) }}%</p>
                                    <p class="mt-0.5 text-[11px] text-violet-500 dark:text-violet-300">Kehadiran bulan ini</p>
                                </div>
                                <div v-else>
                                    <Input
                                        v-model="form.scores[indicator.id]"
                                        type="number"
                                        step="any"
                                        :label="`Nilai mentah (${indicator.unit})`"
                                        :error="form.errors[`scores.${indicator.id}`]"
                                    />
                                    <div class="mt-2 flex items-center justify-between rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs dark:bg-slate-800/60">
                                        <span class="font-medium text-slate-500 dark:text-slate-400">Pratinjau skor</span>
                                        <span class="font-bold text-slate-900 dark:text-white">{{ formatScore(previewScore(indicator)) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </Card>
                </div>
            </div>

            <div class="space-y-4">
                <div class="sticky top-24 space-y-4">
                    <Card title="Ringkasan Penilaian">
                        <div class="rounded-2xl bg-gradient-to-br from-teal-700 to-emerald-600 p-5 text-white">
                            <p class="text-xs font-semibold uppercase tracking-wide text-teal-100">Pratinjau Skor Total</p>
                            <p class="mt-1 text-4xl font-extrabold">{{ formatScore(overallPreview) }}</p>
                            <p class="mt-1 text-xs text-teal-100">Rata-rata berbobot skor ternormalisasi 0–100</p>
                        </div>

                        <div class="mt-4 space-y-3">
                            <Select v-model="form.status" label="Status penilaian" required :options="statuses" :error="form.errors.status" />
                            <p class="flex items-start gap-2 rounded-xl bg-slate-50 p-3 text-xs text-slate-500 dark:bg-slate-800/50 dark:text-slate-400">
                                <Calculator class="mt-0.5 h-4 w-4 shrink-0" />
                                <span>
                                    Terisi {{ filledCount.filled }} dari {{ filledCount.total }} indikator manual. Draf boleh sebagian;
                                    final wajib semua indikator terisi.
                                </span>
                            </p>
                            <p v-if="form.status === 'final' && missingIndicators.length > 0" class="rounded-xl bg-amber-50 p-3 text-xs font-medium text-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                                Belum terisi: {{ missingIndicators.join(', ') }}
                            </p>
                        </div>

                        <p v-if="serverError || form.errors.scores" class="mt-3 rounded-xl bg-rose-50 p-3 text-xs font-medium text-rose-700 dark:bg-rose-950/40 dark:text-rose-300">
                            {{ serverError || form.errors.scores }}
                        </p>

                        <div class="mt-5 flex flex-col gap-2">
                            <Button type="submit" size="lg" :disabled="form.processing">
                                <CheckCircle2 class="h-4 w-4" />
                                {{ form.processing ? 'Menyimpan...' : form.status === 'final' ? 'Simpan & Finalkan' : 'Simpan Draf' }}
                            </Button>
                            <Link :href="route('athletes.show', athlete.id)" :class="buttonClasses('secondary') + ' w-full'">Batal</Link>
                        </div>
                    </Card>

                    <div class="rounded-2xl bg-white p-4 text-xs text-slate-500 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:text-slate-400 dark:ring-slate-800">
                        <p class="font-semibold text-slate-700 dark:text-slate-200">Cara perhitungan</p>
                        <p class="mt-1 leading-relaxed">
                            Setiap nilai mentah dinormalisasi ke 0–100 memakai norma yang paling sesuai (jenis kelamin, usia,
                            kelas berat). Skor total adalah rata-rata berbobot dari indikator yang terisi.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </form>
</template>
