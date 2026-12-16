<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Athlete;
use App\Models\AthleteGuardian;
use App\Models\Dojo;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', User::class);

        $actor = $request->user();

        $query = User::query()
            ->with(['roles', 'dojo'])
            ->when($actor->dojo_id !== null, fn ($q) => $q->where('dojo_id', $actor->dojo_id))
            ->orderBy('name');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($inner) use ($search): void {
                $inner->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($role = $request->input('role')) {
            $query->whereHas('roles', fn ($q) => $q->where('name', $role));
        }

        $users = $query->paginate(12)->withQueryString()->through(fn (User $user) => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->primaryRole()?->value,
            'role_label' => $user->primaryRole()?->label(),
            'dojo_name' => $user->dojo?->name,
            'is_self' => $user->id === $actor->id,
            'created_at_label' => $user->created_at?->copy()->locale('id')->translatedFormat('d M Y'),
        ]);

        return Inertia::render('Users/Index', [
            'users' => $users,
            'filters' => [
                'search' => $request->input('search', ''),
                'role' => $request->input('role', ''),
            ],
            'roles' => collect(UserRole::cases())->map(fn ($c) => ['value' => $c->value, 'label' => $c->label()])->values()->all(),
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', User::class);

        return Inertia::render('Users/Create', $this->formOptions($request->user()));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $actor = $request->user();
        $dojoId = $this->resolveDojoId($request, $actor);
        $validated = $this->validated($request, null, $actor, $dojoId);

        $user = DB::transaction(function () use ($validated, $dojoId, $request): User {
            $user = User::create([
                'dojo_id' => $dojoId,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => $validated['password'],
            ]);

            $user->syncRoles([$validated['role']]);
            $this->syncRoleLinks($user, $validated['role'], $request);

            return $user;
        });

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil dibuat.');
    }

    public function edit(Request $request, User $user): Response
    {
        $this->authorize('update', $user);

        $this->ensureSameDojoScope($request->user(), $user);

        $user->load(['roles', 'dojo', 'athlete', 'children']);

        return Inertia::render('Users/Edit', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->primaryRole()?->value,
                'dojo_id' => $user->dojo_id,
                'athlete_id' => $user->athlete?->id,
                'guardianships' => $user->children->map(fn (Athlete $athlete) => [
                    'athlete_id' => $athlete->id,
                    'relationship' => $athlete->pivot->relationship,
                ])->values()->all(),
                'is_self' => $user->id === $request->user()->id,
            ],
            ...$this->formOptions($request->user()),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $actor = $request->user();
        $this->ensureSameDojoScope($actor, $user);

        $dojoId = $this->resolveDojoId($request, $actor, $user);
        $validated = $this->validated($request, $user, $actor, $dojoId);

        if ($user->is($actor) && $validated['role'] !== UserRole::Admin->value) {
            throw ValidationException::withMessages(['role' => 'Anda tidak dapat mengubah peran akun sendiri.']);
        }

        DB::transaction(function () use ($user, $validated, $dojoId, $request): void {
            $data = [
                'dojo_id' => $dojoId,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
            ];

            if (! empty($validated['password'])) {
                $data['password'] = $validated['password'];
            }

            $user->update($data);
            $user->syncRoles([$validated['role']]);
            $this->syncRoleLinks($user, $validated['role'], $request);
        });

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        $actor = $request->user();

        if ($user->is($actor)) {
            return back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        $this->ensureSameDojoScope($actor, $user);

        $tombstone = 'deleted-'.$user->id.'-'.$user->email;
        if (strlen($tombstone) > 255) {
            $tombstone = substr($tombstone, 0, 255);
        }

        DB::transaction(function () use ($user, $tombstone): void {
            Athlete::withTrashed()->where('user_id', $user->id)->update(['user_id' => null]);
            Athlete::withTrashed()->where('coach_id', $user->id)->update(['coach_id' => null]);
            AthleteGuardian::where('user_id', $user->id)->delete();

            $user->forceFill(['email' => $tombstone])->save();
            $user->delete();
        });

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(User $actor): array
    {
        $dojoQuery = Dojo::query()->orderBy('name');
        if ($actor->dojo_id !== null) {
            $dojoQuery->whereKey($actor->dojo_id);
        }

        $athleteQuery = Athlete::query()->orderBy('full_name');
        if ($actor->dojo_id !== null) {
            $athleteQuery->where('dojo_id', $actor->dojo_id);
        }

        return [
            'options' => [
                'roles' => collect(UserRole::cases())->map(fn ($c) => ['value' => $c->value, 'label' => $c->label()])->values()->all(),
                'dojos' => $dojoQuery->get()->map(fn (Dojo $d) => ['value' => $d->id, 'label' => $d->name])->values()->all(),
                'athletes' => $athleteQuery->get()->map(fn (Athlete $a) => [
                    'value' => $a->id,
                    'label' => $a->full_name,
                    'user_id' => $a->user_id,
                ])->values()->all(),
                'default_dojo_id' => $actor->dojo_id ?? Dojo::query()->value('id'),
                'requires_dojo' => $actor->isAdmin() && $actor->dojo_id === null,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?User $user, User $actor, ?int $targetDojoId): array
    {
        $roleValues = UserRole::values();
        $isGlobalAdmin = $actor->dojo_id === null;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8'],
            'role' => ['required', Rule::in($roleValues)],
            'dojo_id' => [
                $isGlobalAdmin && $user === null ? 'required' : 'nullable',
                'integer',
                'exists:dojos,id',
            ],
            'athlete_id' => ['nullable', 'integer', 'exists:athletes,id'],
            'guardianships' => ['nullable', 'array'],
            'guardianships.*.athlete_id' => ['required', 'integer', 'distinct', 'exists:athletes,id'],
            'guardianships.*.relationship' => ['required', 'string', 'max:50'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan pengguna lain.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'role.required' => 'Peran wajib dipilih.',
            'role.in' => 'Peran tidak valid.',
            'dojo_id.required' => 'Dojo wajib dipilih.',
            'guardianships.*.athlete_id.required' => 'Atlet wajib dipilih.',
            'guardianships.*.athlete_id.distinct' => 'Atlet tidak boleh dipilih lebih dari satu kali.',
            'guardianships.*.relationship.required' => 'Hubungan wajib diisi.',
        ]);

        if ($validated['role'] === UserRole::Athlete->value && filled($validated['athlete_id'] ?? null)) {
            $athlete = Athlete::find($validated['athlete_id']);

            if (! $athlete) {
                throw ValidationException::withMessages(['athlete_id' => 'Atlet tidak ditemukan.']);
            }

            if ($athlete->user_id !== null && $athlete->user_id !== $user?->id) {
                throw ValidationException::withMessages(['athlete_id' => 'Atlet tersebut sudah terhubung dengan akun lain.']);
            }

            if ($targetDojoId !== null && (int) $athlete->dojo_id !== $targetDojoId) {
                throw ValidationException::withMessages(['athlete_id' => 'Atlet berada di dojo yang berbeda.']);
            }
        }

        if ($validated['role'] === UserRole::Parent->value) {
            foreach ($request->input('guardianships', []) as $index => $guardianship) {
                $athlete = Athlete::find($guardianship['athlete_id'] ?? null);

                if (! $athlete) {
                    throw ValidationException::withMessages(["guardianships.{$index}.athlete_id" => 'Atlet tidak ditemukan.']);
                }

                if ($targetDojoId !== null && (int) $athlete->dojo_id !== $targetDojoId) {
                    throw ValidationException::withMessages(["guardianships.{$index}.athlete_id" => 'Atlet berada di dojo yang berbeda.']);
                }
            }
        }

        return $validated;
    }

    private function resolveDojoId(Request $request, User $actor, ?User $user = null): ?int
    {
        if ($actor->dojo_id !== null) {
            return (int) $actor->dojo_id;
        }

        if ($request->filled('dojo_id')) {
            return $request->integer('dojo_id');
        }

        if ($user !== null) {
            return $user->dojo_id;
        }

        throw ValidationException::withMessages(['dojo_id' => 'Dojo wajib dipilih.']);
    }

    private function syncRoleLinks(User $user, string $role, Request $request): void
    {
        if ($role === UserRole::Parent->value) {
            $incoming = collect($request->input('guardianships', []))
                ->filter(fn ($item) => ! empty($item['athlete_id']))
                ->mapWithKeys(fn ($item) => [(int) $item['athlete_id'] => $item['relationship'] ?? 'Wali']);
            if ($user->dojo_id !== null) {
                $incoming = $incoming->filter(fn ($relation, $athleteId) => Athlete::whereKey($athleteId)->where('dojo_id', $user->dojo_id)->exists());
            }
            AthleteGuardian::where('user_id', $user->id)->whereNotIn('athlete_id', $incoming->keys()->all() ?: [0])->delete();
            foreach ($incoming as $athleteId => $relationship) {
                AthleteGuardian::updateOrCreate(
                    ['athlete_id' => $athleteId, 'user_id' => $user->id],
                    ['relationship' => $relationship],
                );
            }
        } else {
            AthleteGuardian::where('user_id', $user->id)->delete();
        }

        $currentLinked = Athlete::where('user_id', $user->id)->first();

        if ($role === UserRole::Athlete->value) {
            $athleteId = $request->integer('athlete_id');
            if ($athleteId) {
                $athlete = Athlete::find($athleteId);
                if ($athlete && ($athlete->user_id === null || $athlete->user_id === $user->id)) {
                    if ($currentLinked && $currentLinked->id !== $athlete->id) {
                        $currentLinked->update(['user_id' => null]);
                    }

                    $athlete->update(['user_id' => $user->id]);
                }
            } elseif ($currentLinked) {
                $currentLinked->update(['user_id' => null]);
            }
        } elseif ($currentLinked) {
            $currentLinked->update(['user_id' => null]);
        }

        $canCoach = in_array($role, [UserRole::Admin->value, UserRole::Coach->value], true);
        $coachedQuery = Athlete::query()->where('coach_id', $user->id);

        if ($canCoach) {
            if ($user->dojo_id !== null) {
                $coachedQuery->where('dojo_id', '!=', $user->dojo_id);
            } else {
                return;
            }
        }

        $coachedQuery->update(['coach_id' => null]);
    }

    private function ensureSameDojoScope(User $actor, User $target): void
    {
        if ($actor->dojo_id !== null && $target->dojo_id !== $actor->dojo_id) {
            abort(403);
        }
    }
}
