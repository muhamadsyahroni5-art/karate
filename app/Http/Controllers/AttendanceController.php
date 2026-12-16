<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Enums\RpeSource;
use App\Models\SessionAttendance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AttendanceController extends Controller
{
    public function updateRpe(Request $request, SessionAttendance $attendance): RedirectResponse
    {
        $this->authorize('updateRpe', $attendance);

        $validated = $request->validate([
            'rpe' => ['nullable', 'integer', 'min:1', 'max:10'],
        ], [
            'rpe.integer' => 'RPE harus berupa angka bulat.',
            'rpe.min' => 'RPE minimal 1.',
            'rpe.max' => 'RPE maksimal 10.',
        ]);

        $user = $request->user();
        $reportedByAthlete = ! $user->isStaff();

        if ($reportedByAthlete) {
            $attendance->loadMissing('session');
            $session = $attendance->session;

            if ($attendance->status !== AttendanceStatus::Present) {
                throw ValidationException::withMessages([
                    'rpe' => 'RPE hanya dapat diisi untuk sesi latihan yang Anda hadiri.',
                ]);
            }

            if ($session === null) {
                throw ValidationException::withMessages([
                    'rpe' => 'Sesi latihan untuk data kehadiran ini tidak ditemukan.',
                ]);
            }

            $window = $session->rpeWindow();
            $reportedAt = now();

            if ($reportedAt->lt($window['opens_at'])) {
                throw ValidationException::withMessages([
                    'rpe' => 'RPE baru dapat diisi 30 menit setelah sesi selesai ('
                        .$window['opens_at']->copy()->locale('id')->translatedFormat('d M Y H:i').').',
                ]);
            }

            if ($reportedAt->gt($window['closes_at'])) {
                throw ValidationException::withMessages([
                    'rpe' => 'Batas pengisian RPE sudah lewat ('
                        .$window['closes_at']->copy()->locale('id')->translatedFormat('d M Y H:i')
                        .'). Hubungi pelatih untuk mencatat RPE.',
                ]);
            }
        }

        $rpe = $validated['rpe'] ?? null;

        $attendance->update([
            'rpe' => $rpe,
            'rpe_source' => $rpe === null
                ? null
                : ($reportedByAthlete ? RpeSource::Athlete : RpeSource::Staff),
            'rpe_reported_at' => $rpe === null ? null : now(),
        ]);

        return back()->with('success', 'RPE berhasil disimpan.');
    }
}
