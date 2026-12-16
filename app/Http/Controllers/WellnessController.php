<?php

namespace App\Http\Controllers;

use App\Models\Athlete;
use App\Models\WellnessLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WellnessController extends Controller
{
    public function store(Request $request, Athlete $athlete): RedirectResponse
    {
        $this->authorize('create', [WellnessLog::class, $athlete]);

        $validated = $request->validate([
            'log_date' => ['required', 'date', 'before_or_equal:today'],
            'sleep_hours' => ['nullable', 'numeric', 'min:0', 'max:24'],
            'sleep_quality' => ['required', 'integer', 'min:1', 'max:5'],
            'fatigue' => ['required', 'integer', 'min:1', 'max:10'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'log_date.required' => 'Tanggal wajib diisi.',
            'log_date.before_or_equal' => 'Tanggal tidak boleh melewati hari ini.',
            'sleep_quality.required' => 'Kualitas tidur wajib diisi (1-5).',
            'sleep_quality.min' => 'Kualitas tidur minimal 1.',
            'sleep_quality.max' => 'Kualitas tidur maksimal 5.',
            'fatigue.required' => 'Tingkat kelelahan wajib diisi (1-10).',
            'fatigue.min' => 'Tingkat kelelahan minimal 1.',
            'fatigue.max' => 'Tingkat kelelahan maksimal 10.',
        ]);

        WellnessLog::updateOrCreate(
            [
                'athlete_id' => $athlete->id,
                'log_date' => $validated['log_date'],
            ],
            [
                'sleep_hours' => $validated['sleep_hours'] ?? null,
                'sleep_quality' => $validated['sleep_quality'],
                'fatigue' => $validated['fatigue'],
                'notes' => $validated['notes'] ?? null,
            ],
        );

        return back()->with('success', 'Catatan wellness berhasil disimpan.');
    }

    public function destroy(WellnessLog $log): RedirectResponse
    {
        $this->authorize('delete', $log);

        $log->delete();

        return back()->with('success', 'Catatan wellness berhasil dihapus.');
    }
}
