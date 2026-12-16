<?php

namespace App\Http\Controllers;

use App\Enums\InputType;
use App\Models\Assessment;
use App\Models\Athlete;
use App\Models\Indicator;
use App\Models\User;
use App\Services\AnalyticsService;
use App\Services\AssessmentService;
use App\Services\NormalizationService;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BulkAssessmentController extends Controller
{
    public function __construct(
        private readonly AssessmentService $assessmentService,
        private readonly NormalizationService $normalization,
        private readonly AnalyticsService $analytics,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Assessment::class);

        $user = $request->user();
        $period = $this->resolvePeriod($request->input('period'));
        $indicators = $this->manualIndicators();
        $selected = $indicators->firstWhere('id', $request->integer('indicator_id')) ?? $indicators->first();

        $athletes = $this->accessibleAthletesQuery($user)
            ->orderBy('full_name')
            ->get();

        $rows = [];

        if ($selected && $athletes->isNotEmpty()) {
            $assessments = Assessment::withTrashed()
                ->whereIn('athlete_id', $athletes->pluck('id'))
                ->whereDate('period', $period->toDateString())
                ->with('scores')
                ->get()
                ->keyBy('athlete_id');

            foreach ($athletes as $athlete) {
                $applicableIds = $this->assessmentService->indicatorsForAthlete($athlete)->pluck('id')->all();
                $assessment = $assessments->get($athlete->id);
                $score = $assessment?->scores->firstWhere('indicator_id', $selected->id);
                $isDeleted = $assessment?->trashed() ?? false;
                $isFinal = $assessment !== null && ! $isDeleted && $assessment->isFinal();

                $status = match (true) {
                    $assessment === null => 'none',
                    $isDeleted => 'deleted',
                    default => $assessment->status->value,
                };

                $rows[] = [
                    'id' => $athlete->id,
                    'full_name' => $athlete->full_name,
                    'age' => $athlete->ageAt($period),
                    'gender_label' => $athlete->gender->label(),
                    'belt_rank' => $athlete->belt_rank,
                    'status' => $athlete->status->value,
                    'status_label' => $athlete->status->label(),
                    'applicable' => in_array($selected->id, $applicableIds, true),
                    'assessment_status' => $status,
                    'assessment_status_label' => match ($status) {
                        'none' => 'Belum ada',
                        'deleted' => 'Terhapus (dipulihkan)',
                        'draft' => 'Draf',
                        'final' => 'Final',
                        default => $status,
                    },
                    'locked' => $isFinal,
                    'existing_raw' => $score ? (float) $score->raw_value : null,
                    'existing_score' => $score ? (float) $score->normalized_score : null,
                ];
            }
        }

        return Inertia::render('Assessments/Bulk', [
            'period' => $period->toDateString(),
            'period_label' => $this->analytics->periodLabel($period),
            'selected_indicator_id' => $selected?->id,
            'indicators' => $indicators->map(fn (Indicator $indicator) => [
                'id' => $indicator->id,
                'code' => $indicator->code,
                'name' => $indicator->name,
                'unit' => $indicator->unit,
                'category' => $indicator->category?->name,
                'default_weight' => (float) $indicator->default_weight,
            ])->values()->all(),
            'athletes' => $rows,
            'template_url' => route('bulk-assessments.template', ['period' => $period->toDateString()]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', Assessment::class);

        $this->normalizePeriodPayload($request);

        $validated = $request->validate([
            'period' => ['required', 'date_format:Y-m-d'],
            'indicator_id' => ['required', 'integer', 'exists:indicators,id'],
            'values' => ['nullable', 'array'],
            'values.*' => ['nullable', 'numeric'],
        ], [
            'period.required' => 'Periode penilaian wajib dipilih.',
            'period.date_format' => 'Format periode penilaian tidak valid.',
            'indicator_id.required' => 'Indikator wajib dipilih.',
            'indicator_id.exists' => 'Indikator yang dipilih tidak ditemukan.',
            'values.*.numeric' => 'Nilai indikator harus berupa angka.',
        ]);

        $period = Carbon::parse($validated['period'])->startOfMonth();
        $indicator = Indicator::query()->with('category')->findOrFail($validated['indicator_id']);

        if ($indicator->input_type === InputType::Computed) {
            throw ValidationException::withMessages([
                'indicator_id' => 'Indikator yang dihitung otomatis tidak dapat diisi melalui input massal.',
            ]);
        }

        $user = $request->user();
        $values = $validated['values'] ?? [];
        $athleteIds = collect(array_keys($values))->map(fn ($id) => (int) $id)->filter()->values();
        $athletes = $this->accessibleAthletesQuery($user)
            ->whereIn('id', $athleteIds)
            ->get()
            ->keyBy('id');

        $errors = [];
        $pending = [];

        foreach ($values as $rawAthleteId => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $athleteId = (int) $rawAthleteId;
            $errorKey = "values.{$athleteId}";
            $athlete = $athletes->get($athleteId);

            if (! $athlete) {
                $errors[$errorKey] = 'Atlet tidak ditemukan atau berada di luar akses Anda.';

                continue;
            }

            if (! $this->isIndicatorApplicable($athlete, $indicator)) {
                $errors[$errorKey] = "Indikator {$indicator->name} tidak berlaku untuk profil atlet ini.";

                continue;
            }

            if (! is_numeric($value)) {
                $errors[$errorKey] = 'Nilai indikator harus berupa angka.';

                continue;
            }

            try {
                $this->normalization->score($indicator, $athlete, $period, (float) $value);
            } catch (DomainException $e) {
                $errors[$errorKey] = $e->getMessage();

                continue;
            }

            $pending[$athleteId] = [
                'athlete' => $athlete,
                'value' => (float) $value,
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        if ($pending === []) {
            throw ValidationException::withMessages([
                'values' => 'Isi minimal satu nilai atlet sebelum menyimpan.',
            ]);
        }

        $saved = 0;
        $locked = 0;

        foreach ($pending as $item) {
            $result = $this->assessmentService->saveDraftScore(
                $item['athlete'],
                $indicator,
                $period,
                $item['value'],
                $user,
            );

            if ($result === 'final_locked') {
                $locked++;

                continue;
            }

            $saved++;
        }

        $message = "Nilai {$indicator->name} tersimpan sebagai draf untuk {$saved} atlet.";
        if ($locked > 0) {
            $message .= " {$locked} penilaian final dilewati dan tidak diubah.";
        }

        return redirect()
            ->route('bulk-assessments.index', [
                'period' => $period->toDateString(),
                'indicator_id' => $indicator->id,
            ])
            ->with('success', $message);
    }

    public function import(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', Assessment::class);

        $this->normalizePeriodPayload($request);

        $validated = $request->validate([
            'period' => ['required', 'date_format:Y-m-d'],
            'file' => ['required', 'file', 'max:2048'],
        ], [
            'period.required' => 'Periode penilaian wajib dipilih.',
            'period.date_format' => 'Format periode penilaian tidak valid.',
            'file.required' => 'Berkas CSV wajib dipilih.',
            'file.file' => 'Berkas CSV tidak valid.',
            'file.max' => 'Ukuran berkas CSV maksimal 2 MB.',
        ]);

        $file = $request->file('file');
        $extension = strtolower((string) $file->getClientOriginalExtension());

        if (! in_array($extension, ['csv', 'txt'], true)) {
            throw ValidationException::withMessages([
                'file' => 'Format berkas harus CSV.',
            ]);
        }

        $period = Carbon::parse($validated['period'])->startOfMonth();
        $rows = $this->parseCsv($file->getRealPath());

        if ($rows === []) {
            throw ValidationException::withMessages([
                'file' => 'Berkas CSV tidak memiliki baris data.',
            ]);
        }

        $user = $request->user();
        $athletes = $this->accessibleAthletesQuery($user)
            ->get()
            ->keyBy('id');
        $indicatorsByCode = $this->manualIndicators()
            ->keyBy(fn (Indicator $indicator) => strtolower($indicator->code));
        $applicability = [];
        $errors = [];
        $saved = 0;
        $locked = 0;

        foreach ($rows as $row) {
            $line = $row['line'];
            $athleteId = filter_var($row['athlete_id'], FILTER_VALIDATE_INT);

            if ($athleteId === false || $athleteId <= 0) {
                $errors[] = "Baris {$line}: athlete_id tidak valid.";

                continue;
            }

            $athlete = $athletes->get($athleteId);

            if (! $athlete) {
                $errors[] = "Baris {$line}: atlet dengan ID {$athleteId} tidak ditemukan atau di luar akses Anda.";

                continue;
            }

            $indicator = $indicatorsByCode->get(strtolower(trim($row['indicator_code'])));

            if (! $indicator) {
                $errors[] = "Baris {$line}: kode indikator \"{$row['indicator_code']}\" tidak ditemukan atau tidak dapat diisi manual.";

                continue;
            }

            if (! is_numeric($row['raw_value'])) {
                $errors[] = "Baris {$line}: nilai mentah harus berupa angka.";

                continue;
            }

            $applicability[$athleteId] ??= $this->assessmentService
                ->indicatorsForAthlete($athlete)
                ->pluck('id')
                ->all();

            if (! in_array($indicator->id, $applicability[$athleteId], true)) {
                $errors[] = "Baris {$line}: indikator {$indicator->name} tidak berlaku untuk profil {$athlete->full_name}.";

                continue;
            }

            $rawValue = (float) $row['raw_value'];

            try {
                $this->normalization->score($indicator, $athlete, $period, $rawValue);
            } catch (DomainException $e) {
                $errors[] = "Baris {$line}: {$e->getMessage()}";

                continue;
            }

            $result = $this->assessmentService->saveDraftScore($athlete, $indicator, $period, $rawValue, $user);

            if ($result === 'final_locked') {
                $locked++;

                continue;
            }

            $saved++;
        }

        $message = "Impor CSV selesai: {$saved} nilai disimpan sebagai draf.";
        if ($locked > 0) {
            $message .= " {$locked} baris dilewati karena penilaian final.";
        }
        if ($errors !== []) {
            $message .= ' '.count($errors).' baris memiliki kesalahan.';
        }

        return redirect()
            ->route('bulk-assessments.index', ['period' => $period->toDateString()])
            ->with('success', $message)
            ->with('import_errors', $errors);
    }

    public function template(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', Assessment::class);

        $user = $request->user();
        $period = $this->resolvePeriod($request->input('period'));
        $athletes = $this->accessibleAthletesQuery($user)
            ->orderBy('full_name')
            ->get();
        $indicators = $this->manualIndicators();
        $drafts = Assessment::query()
            ->whereIn('athlete_id', $athletes->pluck('id'))
            ->whereDate('period', $period->toDateString())
            ->where('status', 'draft')
            ->with('scores')
            ->get()
            ->keyBy('athlete_id');

        return response()->streamDownload(function () use ($athletes, $indicators, $drafts): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['athlete_id', 'indicator_code', 'raw_value'], ',', '"', '');

            foreach ($athletes as $athlete) {
                $applicableIds = $this->assessmentService->indicatorsForAthlete($athlete)->pluck('id')->all();
                $scores = $drafts->get($athlete->id)?->scores ?? collect();

                foreach ($indicators as $indicator) {
                    if (! in_array($indicator->id, $applicableIds, true)) {
                        continue;
                    }

                    $score = $scores->firstWhere('indicator_id', $indicator->id);
                    $raw = $score
                        ? rtrim(rtrim(number_format((float) $score->raw_value, 2, '.', ''), '0'), '.')
                        : '';

                    fputcsv($out, [$athlete->id, $indicator->code, $raw], ',', '"', '');
                }
            }

            fclose($out);
        }, 'template-penilaian-massal.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return Builder<Athlete>
     */
    private function accessibleAthletesQuery(User $user): Builder
    {
        return Athlete::query()
            ->when($user->isAdmin() && $user->dojo_id !== null, fn (Builder $query) => $query->where('dojo_id', $user->dojo_id))
            ->when($user->isCoach() && ! $user->isAdmin(), fn (Builder $query) => $query->where('coach_id', $user->id));
    }

    /**
     * @return EloquentCollection<int, Indicator>|Collection<int, Indicator>
     */
    private function manualIndicators(): Collection
    {
        return Indicator::query()
            ->active()
            ->where('input_type', '!=', InputType::Computed->value)
            ->with('category')
            ->orderBy('category_id')
            ->orderBy('id')
            ->get();
    }

    private function isIndicatorApplicable(Athlete $athlete, Indicator $indicator): bool
    {
        return $this->assessmentService
            ->indicatorsForAthlete($athlete)
            ->contains('id', $indicator->id);
    }

    /**
     * @return list<array{line: int, athlete_id: string, indicator_code: string, raw_value: string}>
     */
    private function parseCsv(string $path): array
    {
        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw ValidationException::withMessages(['file' => 'Berkas CSV tidak dapat dibaca.']);
        }

        $firstLine = (string) fgets($handle);
        rewind($handle);
        $delimiter = str_contains($firstLine, ';') ? ';' : ',';

        $rawHeader = fgetcsv($handle, null, $delimiter, '"', '');

        if ($rawHeader === false) {
            fclose($handle);

            throw ValidationException::withMessages(['file' => 'Berkas CSV kosong atau tidak valid.']);
        }

        $headers = array_map(
            fn ($header) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $header))),
            $rawHeader,
        );
        $required = ['athlete_id', 'indicator_code', 'raw_value'];
        $missing = array_diff($required, $headers);

        if ($missing !== []) {
            fclose($handle);

            throw ValidationException::withMessages([
                'file' => 'Header CSV tidak valid. Kolom wajib: athlete_id, indicator_code, raw_value.',
            ]);
        }

        $indexes = array_flip($headers);
        $rows = [];
        $line = 1;

        while (($data = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
            $line++;

            if ($data === [null] || collect($data)->every(fn ($value) => trim((string) $value) === '')) {
                continue;
            }

            $rows[] = [
                'line' => $line,
                'athlete_id' => trim((string) ($data[$indexes['athlete_id']] ?? '')),
                'indicator_code' => trim((string) ($data[$indexes['indicator_code']] ?? '')),
                'raw_value' => trim((string) ($data[$indexes['raw_value']] ?? '')),
            ];
        }

        fclose($handle);

        return $rows;
    }

    private function normalizePeriodPayload(Request $request): void
    {
        $value = $request->input('period');

        if (is_string($value) && preg_match('/^\d{4}-\d{2}$/', $value)) {
            $request->merge(['period' => $value.'-01']);
        }
    }

    private function resolvePeriod(mixed $value): Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return now()->startOfMonth();
        }

        try {
            if (preg_match('/^\d{4}-\d{2}$/', $value)) {
                $value .= '-01';
            }

            return Carbon::parse($value)->startOfMonth();
        } catch (\Throwable) {
            return now()->startOfMonth();
        }
    }
}
