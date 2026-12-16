<?php

namespace App\Http\Controllers;

use App\Enums\AlertType;
use App\Models\Alert;
use App\Models\User;
use App\Services\AlertService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AlertController extends Controller
{
    public function index(Request $request, AlertService $alertService): Response
    {
        $this->authorize('viewAny', Alert::class);

        $user = $request->user();
        $query = $this->scopedQuery($user)
            ->with('athlete')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($request->input('status') === 'unread') {
            $query->whereNull('read_at');
        } elseif ($request->input('status') === 'read') {
            $query->whereNotNull('read_at');
        }

        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }

        $alerts = $query->paginate(15)->withQueryString()->through(fn (Alert $alert) => [
            'id' => $alert->id,
            'athlete_id' => $alert->athlete_id,
            'athlete_name' => $alert->athlete?->full_name,
            'type' => $alert->type->value,
            'type_label' => $alert->type->label(),
            'severity' => $alert->severity->value,
            'severity_label' => $alert->severity->label(),
            'message' => $alert->message,
            'context' => $alert->context,
            'read_at' => $alert->read_at?->toISOString(),
            'is_read' => $alert->read_at !== null,
            'created_at_label' => $alert->created_at?->copy()->locale('id')->translatedFormat('d M Y H:i'),
        ]);

        return Inertia::render('Alerts/Index', [
            'alerts' => $alerts,
            'filters' => [
                'status' => $request->input('status', ''),
                'type' => $request->input('type', ''),
            ],
            'types' => collect(AlertType::cases())->map(fn ($c) => ['value' => $c->value, 'label' => $c->label()])->values()->all(),
            'unreadCount' => $alertService->unreadCountForUser($user),
        ]);
    }

    public function check(Request $request, AlertService $alertService): RedirectResponse
    {
        $this->authorize('viewAny', Alert::class);

        $created = $alertService->generateAll(null, true, $request->user());

        return back()->with(
            'success',
            $created > 0
                ? "Pemeriksaan selesai: {$created} peringatan baru ditemukan."
                : 'Pemeriksaan selesai: tidak ada peringatan baru.'
        );
    }

    public function markRead(Alert $alert): RedirectResponse
    {
        $this->authorize('update', $alert);

        if ($alert->read_at === null) {
            $alert->update(['read_at' => now()]);
        }

        return back()->with('success', 'Peringatan ditandai sudah dibaca.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', Alert::class);

        $this->scopedQuery($request->user())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('success', 'Semua peringatan ditandai sudah dibaca.');
    }

    private function scopedQuery(User $user): Builder
    {
        return Alert::query()->whereHas('athlete', function (Builder $query) use ($user): void {
            if ($user->isAdmin()) {
                if ($user->dojo_id !== null) {
                    $query->where('dojo_id', $user->dojo_id);
                }
            } else {
                $query->where('coach_id', $user->id);
            }
        });
    }
}
