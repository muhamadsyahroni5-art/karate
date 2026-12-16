<?php

namespace App\Http\Middleware;

use App\Services\AlertService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            'auth' => [
                'user' => $user ? $this->serializeUser($user) : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'download_url' => fn () => $request->session()->get('download_url'),
                'import_errors' => fn () => $request->session()->get('import_errors', []),
            ],
            'unreadAlertsCount' => fn () => $user ? app(AlertService::class)->unreadCountForUser($user) : 0,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeUser($user): array
    {
        $user->loadMissing(['roles', 'dojo', 'athlete', 'children']);

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'dojo_id' => $user->dojo_id,
            'dojo_name' => $user->dojo?->name,
            'role' => $user->primaryRole()?->value,
            'role_label' => $user->primaryRole()?->label(),
            'athlete_id' => $user->athlete?->id,
            'children' => $user->isParent()
                ? $user->children->map(fn ($child) => [
                    'id' => $child->id,
                    'full_name' => $child->full_name,
                    'photo_url' => $child->photo_url,
                ])->values()->all()
                : [],
        ];
    }
}
