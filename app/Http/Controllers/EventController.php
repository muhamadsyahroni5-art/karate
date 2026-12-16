<?php

namespace App\Http\Controllers;

use App\Enums\EventType;
use App\Models\Athlete;
use App\Models\AthleteEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EventController extends Controller
{
    public function store(Request $request, Athlete $athlete): RedirectResponse
    {
        $this->authorize('create', [AthleteEvent::class, $athlete]);

        $validated = $this->validated($request);

        $athlete->events()->create($validated);

        return back()->with('success', 'Peristiwa berhasil ditambahkan.');
    }

    public function update(Request $request, AthleteEvent $event): RedirectResponse
    {
        $this->authorize('update', $event);

        $event->update($this->validated($request));

        return back()->with('success', 'Peristiwa berhasil diperbarui.');
    }

    public function destroy(AthleteEvent $event): RedirectResponse
    {
        $this->authorize('delete', $event);

        $event->delete();

        return back()->with('success', 'Peristiwa berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'type' => ['required', Rule::in(array_column(EventType::cases(), 'value'))],
            'title' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'result' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ], [
            'type.required' => 'Jenis peristiwa wajib dipilih.',
            'title.required' => 'Judul peristiwa wajib diisi.',
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ]);
    }
}
