<?php

namespace App\Http\Controllers;

use App\Models\Athlete;
use App\Models\AthleteTarget;
use App\Models\Indicator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class TargetController extends Controller
{
    public function store(Request $request, Athlete $athlete): RedirectResponse
    {
        $this->authorize('create', [AthleteTarget::class, $athlete]);

        $validated = $request->validate([
            'valid_from' => ['required', 'date'],
            'targets' => ['required', 'array'],
            'targets.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], [
            'valid_from.required' => 'Tanggal berlaku target wajib diisi.',
            'targets.*.numeric' => 'Target harus berupa angka.',
            'targets.*.min' => 'Target minimal 0.',
            'targets.*.max' => 'Target maksimal 100.',
        ]);

        $validFrom = Carbon::parse($validated['valid_from'])->startOfDay();
        $indicatorIds = $athlete->targets()->pluck('indicator_id')
            ->merge(array_keys($validated['targets']))
            ->unique()
            ->filter(fn ($id) => is_numeric($id));

        $validIndicatorIds = Indicator::query()
            ->whereIn('id', $indicatorIds)
            ->pluck('id')
            ->all();

        DB::transaction(function () use ($athlete, $validated, $validFrom, $validIndicatorIds): void {
            foreach ($validated['targets'] as $indicatorId => $value) {
                if (! in_array((int) $indicatorId, $validIndicatorIds, true)) {
                    continue;
                }

                $indicatorId = (int) $indicatorId;

                $active = AthleteTarget::query()
                    ->where('athlete_id', $athlete->id)
                    ->where('indicator_id', $indicatorId)
                    ->whereDate('valid_from', '<=', $validFrom->toDateString())
                    ->where(function ($query) use ($validFrom): void {
                        $query->whereNull('valid_until')
                            ->orWhereDate('valid_until', '>=', $validFrom->toDateString());
                    })
                    ->orderByDesc('valid_from')
                    ->first();

                if ($value === null || $value === '') {
                    if ($active) {
                        if ($active->valid_from->isSameDay($validFrom)) {
                            $active->delete();
                        } else {
                            $active->update(['valid_until' => $validFrom->copy()->subDay()->toDateString()]);
                        }
                    }

                    continue;
                }

                if ($active && $active->valid_from->isSameDay($validFrom)) {
                    $active->update(['target_score' => $value]);

                    continue;
                }

                if ($active) {
                    $active->update(['valid_until' => $validFrom->copy()->subDay()->toDateString()]);
                }

                AthleteTarget::create([
                    'athlete_id' => $athlete->id,
                    'indicator_id' => $indicatorId,
                    'valid_from' => $validFrom->toDateString(),
                    'target_score' => $value,
                ]);
            }
        });

        return back()->with('success', 'Target atlet berhasil disimpan.');
    }
}
