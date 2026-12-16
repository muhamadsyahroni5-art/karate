<?php

namespace App\Http\Controllers;

use App\Models\Dojo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DojoController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Dojo::class);

        $user = $request->user();

        $dojos = Dojo::query()
            ->withCount(['users', 'athletes', 'trainingSessions', 'radarProfiles'])
            ->when($user->dojo_id !== null, fn ($q) => $q->whereKey($user->dojo_id))
            ->orderBy('name')
            ->get()
            ->map(fn (Dojo $dojo) => [
                'id' => $dojo->id,
                'name' => $dojo->name,
                'city' => $dojo->city,
                'users_count' => $dojo->users_count,
                'athletes_count' => $dojo->athletes_count,
                'training_sessions_count' => $dojo->training_sessions_count,
                'radar_profiles_count' => $dojo->radar_profiles_count,
            ])
            ->values()
            ->all();

        return Inertia::render('Dojos/Index', [
            'dojos' => $dojos,
            'canCreate' => $user->dojo_id === null,
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', Dojo::class);

        if ($request->user()->dojo_id !== null) {
            abort(403);
        }

        return Inertia::render('Dojos/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Dojo::class);

        if ($request->user()->dojo_id !== null) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Nama dojo wajib diisi.',
        ]);

        Dojo::create($validated);

        return redirect()->route('dojos.index')->with('success', 'Dojo berhasil ditambahkan.');
    }

    public function edit(Request $request, Dojo $dojo): Response
    {
        $this->authorize('update', $dojo);

        $this->ensureScope($request, $dojo);

        return Inertia::render('Dojos/Edit', [
            'dojo' => [
                'id' => $dojo->id,
                'name' => $dojo->name,
                'city' => $dojo->city,
            ],
        ]);
    }

    public function update(Request $request, Dojo $dojo): RedirectResponse
    {
        $this->authorize('update', $dojo);

        $this->ensureScope($request, $dojo);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Nama dojo wajib diisi.',
        ]);

        $dojo->update($validated);

        return redirect()->route('dojos.index')->with('success', 'Dojo berhasil diperbarui.');
    }

    public function destroy(Request $request, Dojo $dojo): RedirectResponse
    {
        $this->authorize('delete', $dojo);

        $this->ensureScope($request, $dojo);

        $relatedData = [
            'athletes' => 'data atlet',
            'users' => 'pengguna',
            'trainingSessions' => 'sesi latihan',
            'radarProfiles' => 'profil radar',
        ];

        foreach ($relatedData as $relation => $label) {
            if ($dojo->{$relation}()->exists()) {
                return back()->with('error', "Dojo tidak dapat dihapus karena masih memiliki {$label}.");
            }
        }

        $dojo->delete();

        return redirect()->route('dojos.index')->with('success', 'Dojo berhasil dihapus.');
    }

    private function ensureScope(Request $request, Dojo $dojo): void
    {
        $user = $request->user();

        if ($user->dojo_id !== null && $dojo->id !== $user->dojo_id) {
            abort(403);
        }
    }
}
