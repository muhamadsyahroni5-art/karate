<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import AppLayout from '@/components/AppLayout.vue';
import Card from '@/components/Ui/Card.vue';
import Badge from '@/components/Ui/Badge.vue';
import Button from '@/components/Ui/Button.vue';
import { buttonClasses, formatScore, statusTone } from '@/lib/ui';
import { confirmAction } from '@/lib/confirm';
import { ClipboardList, Download, FileText, Info, Upload, Users } from 'lucide-vue-next';

const props = defineProps({
    period: { type: String, required: true },
    period_label: { type: String, required: true },
    selected_indicator_id: { type: Number, default: null },
    indicators: { type: Array, default: () => [] },
    athletes: { type: Array, default: () => [] },
    template_url: { type: String, default: '' },
});

const page = usePage();
const importErrors = computed(() => page.props.flash?.import_errors ?? []);

const filters = reactive({
    period: props.period.slice(0, 7),
    indicator_id: props.selected_indicator_id ?? '',
});

const selectedIndicator = computed(
    () => props.indicators.find((indicator) => indicator.id === props.selected_indicator_id) ?? null,
);

function initialValues() {
    const map = {};
    for (const athlete of props.athletes) {
        map[athlete.id] = athlete.existing_raw ?? '';
    }
    return map;
}

const bulkForm = useForm({
    period: props.period,
    indicator_id: props.selected_indicator_id ?? '',
    values: initialValues(),
});

const importForm = useForm({
    period: props.period,
    file: null,
});

const fileInput = ref(null);

function applyFilters() {
    router.get(
        route('bulk-assessments.index'),
        {
            period: filters.period || undefined,
            indicator_id: filters.indicator_id || undefined,
        },
        { preserveState: false, preserveScroll: true },
    );
}

async function submitBulk() {
    const filled = filledCount();

    const confirmed = await confirmAction({
        title: 'Simpan Nilai Massal',
        message: `Simpan nilai untuk ${filled} atlet?`,
        detail: `Nilai akan disimpan sebagai draf untuk periode ${props.period_label}. Penilaian final dilewati.`,
        confirmLabel: 'Ya, Simpan',
        tone: 'primary',
    });

    if (!confirmed) return;

    bulkForm.post(route('bulk-assessments.store'), {
        preserveScroll: true,
    });
}

function onFileChange(event) {
    importForm.file = event.target.files?.[0] ?? null;
}

async function submitImport() {
    const confirmed = await confirmAction({
        title: 'Impor Nilai dari CSV',
        message: `Impor nilai dari berkas ${importForm.file?.name ?? 'CSV'}?`,
        detail: `Nilai akan disimpan sebagai draf untuk periode ${props.period_label}. Penilaian final dilewati.`,
        confirmLabel: 'Ya, Impor',
        tone: 'primary',
    });

    if (!confirmed) return;

    importForm.post(route('bulk-assessments.import'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            importForm.file = null;
            if (fileInput.value) {
                fileInput.value.value = '';
            }
        },
    });
}

watch(
    () => [props.period, props.selected_indicator_id, props.athletes],
    () => {
        filters.period = props.period.slice(0, 7);
        filters.indicator_id = props.selected_indicator_id ?? '';
        bulkForm.period = props.period;
        bulkForm.indicator_id = props.selected_indicator_id ?? '';
        bulkForm.values = initialValues();
        bulkForm.clearErrors();
        importForm.period = props.period;
        importForm.file = null;
        importForm.clearErrors();
    },
);

function assessmentTone(status) {
    return (
        {
            final: 'green',
            draft: 'amber',
            deleted: 'red',
            none: 'slate',
        }[status] ?? 'slate'
    );
}

function filledCount() {
    return props.athletes.filter((athlete) => {
        const value = bulkForm.values[athlete.id];
        return value !== '' && value !== null && value !== undefined;
    }).length;
}
</script>

<template>
    <AppLayout>
        <Head title="Input Massal & Impor CSV" />

        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-100 text-teal-700 dark:bg-teal-900/60 dark:text-teal-300">
                        <ClipboardList class="h-5 w-5" />
                    </span>
                    <div>
                        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Input Massal & Impor CSV</h1>
                        <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">
                            Isi satu indikator untuk banyak atlet sekaligus, atau impor nilai dari berkas CSV.
                        </p>
                    </div>
                </div>
            </div>
            <Link :href="route('athletes.index')" :class="buttonClasses('secondary', 'sm')">
                <Users class="h-4 w-4" /> Data Atlet
            </Link>
        </div>

        <Card class="mb-6" title="Pilih Periode & Indikator" subtitle="Data di bawah dimuat untuk periode dan indikator yang dipilih">
            <form class="grid gap-3 md:grid-cols-[200px_1fr_auto] md:items-end" @submit.prevent="applyFilters">
                <label class="block text-sm">
                    <span class="mb-1.5 block font-medium text-slate-700 dark:text-slate-300">Periode penilaian</span>
                    <input
                        v-model="filters.period"
                        type="month"
                        required
                        class="w-full rounded-xl border-0 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm ring-1 ring-inset ring-slate-300/80 focus:ring-2 focus:ring-teal-600 dark:bg-slate-950 dark:text-white dark:ring-slate-700"
                    />
                </label>
                <label class="block text-sm">
                    <span class="mb-1.5 block font-medium text-slate-700 dark:text-slate-300">Indikator</span>
                    <select
                        v-model="filters.indicator_id"
                        required
                        class="w-full rounded-xl border-0 bg-white py-2.5 pl-3 pr-8 text-sm text-slate-800 shadow-sm ring-1 ring-inset ring-slate-300/80 focus:ring-2 focus:ring-teal-600 dark:bg-slate-950 dark:text-slate-100 dark:ring-slate-700"
                    >
                        <option v-if="indicators.length === 0" value="">Belum ada indikator manual</option>
                        <option v-for="indicator in indicators" :key="indicator.id" :value="indicator.id">
                            {{ indicator.code }} — {{ indicator.name }} ({{ indicator.unit }})
                        </option>
                    </select>
                </label>
                <Button type="submit" :disabled="indicators.length === 0">Tampilkan</Button>
            </form>
        </Card>

        <div
            v-if="indicators.length === 0"
            class="rounded-2xl bg-white p-10 text-center text-sm text-slate-500 shadow-sm ring-1 ring-slate-200/70 dark:bg-slate-900 dark:text-slate-400 dark:ring-slate-800"
        >
            Belum ada indikator manual aktif yang dapat diisi.
        </div>

        <div v-else class="space-y-6">
            <Card
                :title="`Input Massal — ${selectedIndicator?.name ?? 'Pilih indikator'}`"
                :subtitle="`Periode ${period_label} · ${selectedIndicator ? `${selectedIndicator.unit} · ${selectedIndicator.category ?? 'Tanpa kategori'}` : ''}`"
            >
                <template #actions>
                    <Badge tone="teal">{{ filledCount() }} atlet terisi</Badge>
                </template>

                <div
                    class="mb-4 flex items-start gap-3 rounded-xl bg-sky-50 p-3 text-xs text-sky-800 ring-1 ring-sky-200 dark:bg-sky-950/40 dark:text-sky-300 dark:ring-sky-800"
                >
                    <Info class="mt-0.5 h-4 w-4 shrink-0" />
                    <p>
                        Nilai baru disimpan sebagai <strong>draf</strong>. Penilaian yang sudah <strong>final</strong> terkunci dan dilewati.
                        Skor indikator lain pada draf yang sama tetap dipertahankan. Kosongkan nilai bila tidak ingin mengubah atlet tersebut.
                    </p>
                </div>

                <form class="space-y-4" @submit.prevent="submitBulk">
                    <p v-if="bulkForm.errors.period" class="text-sm font-medium text-rose-600">{{ bulkForm.errors.period }}</p>
                    <p v-if="bulkForm.errors.indicator_id" class="text-sm font-medium text-rose-600">{{ bulkForm.errors.indicator_id }}</p>
                    <p v-if="bulkForm.errors.values" class="text-sm font-medium text-rose-600">{{ bulkForm.errors.values }}</p>

                    <div class="max-h-[32rem] overflow-auto rounded-xl ring-1 ring-slate-200 dark:ring-slate-800">
                        <table class="min-w-full divide-y divide-slate-100 text-sm dark:divide-slate-800">
                            <thead class="sticky top-0 z-10 bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                                <tr>
                                    <th class="px-4 py-3">Atlet</th>
                                    <th class="px-4 py-3">Profil</th>
                                    <th class="px-4 py-3">Status Penilaian</th>
                                    <th class="px-4 py-3 text-right">Nilai Tersimpan</th>
                                    <th class="px-4 py-3 text-right">Nilai Baru ({{ selectedIndicator?.unit }})</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <tr v-for="athlete in athletes" :key="athlete.id" :class="athlete.locked || !athlete.applicable ? 'bg-slate-50/60 dark:bg-slate-800/30' : ''">
                                    <td class="px-4 py-3">
                                        <Link :href="route('athletes.show', athlete.id)" class="font-semibold text-slate-800 hover:text-teal-700 dark:text-slate-100 dark:hover:text-teal-300">
                                            {{ athlete.full_name }}
                                        </Link>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">ID {{ athlete.id }} · {{ athlete.age }} tahun · {{ athlete.gender_label }}</p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <Badge :tone="statusTone(athlete.status)">{{ athlete.status_label }}</Badge>
                                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ athlete.belt_rank }}</p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <Badge :tone="assessmentTone(athlete.assessment_status)">{{ athlete.assessment_status_label }}</Badge>
                                        <p v-if="!athlete.applicable" class="mt-1 text-xs font-medium text-slate-400">Indikator tidak berlaku untuk profil ini</p>
                                        <p v-else-if="athlete.locked" class="mt-1 text-xs font-medium text-amber-600 dark:text-amber-400">Terkunci karena penilaian sudah final</p>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <p class="font-semibold text-slate-800 dark:text-slate-100">
                                            {{ athlete.existing_raw !== null ? `${formatScore(athlete.existing_raw, 2)} ${selectedIndicator?.unit}` : '—' }}
                                        </p>
                                        <p v-if="athlete.existing_score !== null" class="text-xs text-slate-500 dark:text-slate-400">
                                            Skor {{ formatScore(athlete.existing_score) }}
                                        </p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <input
                                            v-model="bulkForm.values[athlete.id]"
                                            type="number"
                                            step="any"
                                            :disabled="athlete.locked || !athlete.applicable"
                                            :placeholder="athlete.locked ? 'Terkunci' : !athlete.applicable ? 'Tidak berlaku' : '—'"
                                            class="ml-auto block w-36 rounded-xl border-0 bg-white px-3 py-2 text-right text-sm text-slate-900 shadow-sm ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-teal-600 disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400 dark:bg-slate-950 dark:text-white dark:ring-slate-700 dark:disabled:bg-slate-800"
                                        />
                                        <p v-if="bulkForm.errors[`values.${athlete.id}`]" class="mt-1 text-right text-xs font-medium text-rose-600 dark:text-rose-400">
                                            {{ bulkForm.errors[`values.${athlete.id}`] }}
                                        </p>
                                    </td>
                                </tr>
                                <tr v-if="athletes.length === 0">
                                    <td colspan="5" class="px-4 py-10 text-center text-sm text-slate-500 dark:text-slate-400">
                                        Tidak ada atlet dalam cakupan akses Anda.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-3">
                        <Link :href="route('athletes.index')" :class="buttonClasses('ghost', 'sm')">Batal</Link>
                        <Button type="submit" :disabled="bulkForm.processing || athletes.length === 0">
                            <Upload class="h-4 w-4" />
                            {{ bulkForm.processing ? 'Menyimpan...' : 'Simpan Nilai sebagai Draf' }}
                        </Button>
                    </div>
                </form>
            </Card>

            <Card title="Impor Nilai dari CSV" subtitle="Unggah berkas CSV berisi nilai mentah untuk periode terpilih">
                <div class="grid gap-6 lg:grid-cols-2">
                    <form class="space-y-4" @submit.prevent="submitImport">
                        <div class="rounded-xl bg-slate-50 p-4 text-xs text-slate-600 dark:bg-slate-800/50 dark:text-slate-300">
                            <p class="flex items-center gap-2 font-semibold text-slate-800 dark:text-slate-100">
                                <FileText class="h-4 w-4" /> Format berkas
                            </p>
                            <p class="mt-1.5">Gunakan pemisah koma atau titik koma dengan baris header:</p>
                            <pre class="mt-2 overflow-x-auto rounded-lg bg-slate-900 p-2.5 text-[11px] text-slate-100">athlete_id,indicator_code,raw_value
1,speed,4.4</pre>
                            <p class="mt-2">
                                Impor memakai periode <strong>{{ period_label }}</strong>. Nilai disimpan sebagai draf; penilaian final dilewati.
                                Kode indikator dan ID atlet dapat dilihat pada tabel input massal dan template di samping.
                            </p>
                        </div>

                        <label class="block text-sm">
                            <span class="mb-1.5 block font-medium text-slate-700 dark:text-slate-300">Berkas CSV (maks. 2 MB)</span>
                            <input
                                ref="fileInput"
                                type="file"
                                accept=".csv,text/csv,text/plain"
                                class="block w-full cursor-pointer rounded-xl border-0 bg-white text-sm text-slate-700 shadow-sm ring-1 ring-inset ring-slate-300 file:mr-3 file:cursor-pointer file:rounded-l-xl file:border-0 file:bg-slate-100 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200 dark:bg-slate-950 dark:text-slate-200 dark:ring-slate-700 dark:file:bg-slate-800 dark:file:text-slate-200"
                                @change="onFileChange"
                            />
                        </label>
                        <p v-if="importForm.errors.file" class="text-xs font-medium text-rose-600 dark:text-rose-400">{{ importForm.errors.file }}</p>
                        <p v-if="importForm.errors.period" class="text-xs font-medium text-rose-600 dark:text-rose-400">{{ importForm.errors.period }}</p>

                        <Button type="submit" :disabled="importForm.processing || !importForm.file">
                            <Upload class="h-4 w-4" />
                            {{ importForm.processing ? 'Mengimpor...' : 'Impor CSV' }}
                        </Button>
                    </form>

                    <div class="space-y-4">
                        <div class="rounded-xl bg-teal-50 p-4 text-xs text-teal-800 ring-1 ring-teal-200 dark:bg-teal-950/40 dark:text-teal-300 dark:ring-teal-800">
                            <p class="font-semibold">Template siap isi</p>
                            <p class="mt-1 leading-relaxed">
                                Template berisi seluruh pasangan atlet dan indikator yang berlaku untuk cakupan akses Anda pada periode
                                <strong>{{ period_label }}</strong>, lengkap dengan nilai draf yang sudah tersimpan.
                            </p>
                            <a
                                :href="route('bulk-assessments.template', { period })"
                                :class="buttonClasses('secondary', 'sm') + ' mt-3'"
                            >
                                <Download class="h-4 w-4" /> Unduh Template CSV
                            </a>
                        </div>

                        <div
                            v-if="importErrors.length"
                            class="rounded-xl bg-rose-50 p-4 text-xs text-rose-800 ring-1 ring-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:ring-rose-800"
                        >
                            <p class="font-semibold">Kesalahan impor ({{ importErrors.length }})</p>
                            <ul class="mt-2 list-disc space-y-1 pl-4">
                                <li v-for="(error, index) in importErrors" :key="index">{{ error }}</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </Card>
        </div>
    </AppLayout>
</template>
