<?php

namespace App\Http\Controllers;

use App\Models\Athlete;
use App\Models\CoachNote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NoteController extends Controller
{
    public function store(Request $request, Athlete $athlete): RedirectResponse
    {
        $this->authorize('create', [CoachNote::class, $athlete]);

        $validated = $this->validated($request, $athlete);

        $athlete->coachNotes()->create([
            ...$validated,
            'author_id' => $request->user()->id,
        ]);

        return back()->with('success', 'Catatan pelatih berhasil ditambahkan.');
    }

    public function update(Request $request, CoachNote $note): RedirectResponse
    {
        $this->authorize('update', $note);

        $validated = $this->validated($request, $note->athlete);

        $note->update($validated);

        return back()->with('success', 'Catatan pelatih berhasil diperbarui.');
    }

    public function destroy(CoachNote $note): RedirectResponse
    {
        $this->authorize('delete', $note);

        $note->delete();

        return back()->with('success', 'Catatan pelatih berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, Athlete $athlete): array
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'is_shared' => ['nullable', 'boolean'],
            'training_session_id' => [
                'nullable',
                'integer',
                Rule::exists('training_sessions', 'id')
                    ->where(fn ($query) => $query->where('dojo_id', $athlete->dojo_id)),
            ],
            'video_url' => ['nullable', 'url', 'max:500'],
            'video_timestamp' => ['nullable', 'string', 'max:20'],
        ], [
            'body.required' => 'Isi catatan wajib diisi.',
            'video_url.url' => 'Tautan video harus berupa URL yang valid.',
        ]);

        $validated['is_shared'] = (bool) ($validated['is_shared'] ?? false);
        $validated['video_url'] = $validated['video_url'] ?? null;
        $validated['video_timestamp'] = $validated['video_timestamp'] ?? null;
        $validated['training_session_id'] = $validated['training_session_id'] ?? null;

        return $validated;
    }
}
