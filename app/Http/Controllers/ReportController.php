<?php

namespace App\Http\Controllers;

use App\Models\Athlete;
use App\Models\MonthlyReport;
use App\Services\ReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
    ) {}

    public function generate(Request $request, Athlete $athlete): RedirectResponse
    {
        $this->authorize('generate', [MonthlyReport::class, $athlete]);

        if (is_string($request->input('period')) && preg_match('/^\d{4}-\d{2}$/', $request->input('period'))) {
            $request->merge(['period' => $request->input('period').'-01']);
        }

        $validated = $request->validate([
            'period' => ['required', 'date_format:Y-m-d'],
        ], [
            'period.required' => 'Bulan laporan wajib dipilih.',
            'period.date_format' => 'Format bulan laporan tidak valid.',
        ]);

        $period = Carbon::parse($validated['period'])->startOfMonth();
        $report = $this->reportService->generate($athlete, $period->toDateString());

        return back()
            ->with('success', 'Laporan PDF '.$period->copy()->locale('id')->translatedFormat('F Y').' berhasil dibuat.')
            ->with('download_url', route('reports.download', $report));
    }

    public function download(MonthlyReport $report): StreamedResponse
    {
        $this->authorize('view', $report);

        $athlete = $report->athlete;
        abort_if(! $athlete, 404);

        if (! Storage::disk('local')->exists($report->file_path)) {
            $report = $this->reportService->generate($athlete, $report->period->toDateString());
        }

        $filename = 'laporan-'.Str::slug($athlete->full_name).'-'.$report->period->format('Y-m').'.pdf';

        return Storage::disk('local')->download($report->file_path, $filename);
    }
}
