<?php

namespace App\Http\Middleware;

use App\Models\Edition;
use App\Models\LandingSetting;
use App\Services\EditionStatusSynchronizer;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Illuminate\Support\Str;

class HandleInertiaRequests extends Middleware
{
    private function resolveRoleKonteks(Request $request): ?string
    {
        $segmenPertama = $request->segment(1);
        if (in_array($segmenPertama, ['admin', 'juri', 'peserta'], true)) {
            return $segmenPertama;
        }

        return null;
    }

    private function daftarEdisiSesuaiRole(Request $request, ?string $roleKonteks)
    {
        $user = $request->user();
        if (!$user) {
            return collect();
        }

        $query = Edition::query()->orderByDesc('tahun');

        if ($roleKonteks === null && method_exists($user, 'isSuperadmin') && $user->isSuperadmin()) {
            return $query->get(['id', 'nama', 'tahun', 'status', 'aktif']);
        }

        if ($roleKonteks === 'admin') {
            return $query->get(['id', 'nama', 'tahun', 'status', 'aktif']);
        }

        if (in_array($roleKonteks, ['juri', 'peserta'], true)) {
            $query = $query
                ->whereHas('roles', function ($q) use ($user, $roleKonteks) {
                    $q->where('roles.name', $roleKonteks)
                        ->where('edisi_lomba_user_role.user_id', $user->id);
                });

            if ($roleKonteks === 'peserta') {
                $query->whereIn('status', ['aktif', 'arsip']);
            }

            return $query->get(['id', 'nama', 'tahun', 'status', 'aktif']);
        }

        return collect();
    }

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
        app(EditionStatusSynchronizer::class)->archiveExpiredEditions();

        $roleKonteks = $this->resolveRoleKonteks($request);
        $daftarEdisi = $this->daftarEdisiSesuaiRole($request, $roleKonteks);
        $user = $request->user();

        $tahunSekarang = (int) now()->format('Y');
        $selectedId = (int) session('edisi_aktif_id');
        $edisiAktif = $daftarEdisi->firstWhere('id', $selectedId)
            ?? $daftarEdisi->firstWhere('status', 'aktif')
            ?? $daftarEdisi->firstWhere('aktif', true)
            ?? $daftarEdisi->firstWhere('tahun', $tahunSekarang)
            ?? $daftarEdisi->first();

        if ($edisiAktif && session('edisi_aktif_id') !== $edisiAktif->id) {
            session(['edisi_aktif_id' => $edisiAktif->id]);
        }

        $resolvedName = $user?->name ?: Str::before($user?->email ?? '', '@');
        $isSuperadmin = $user && method_exists($user, 'isSuperadmin') && $user->isSuperadmin();
        $originalSuperadminId = (int) $request->session()->get('superadmin_original_user_id', 0);
        $isImpersonating = $originalSuperadminId > 0;
        $originalSuperadmin = null;
        if ($isImpersonating) {
            $original = User::query()->find($originalSuperadminId);
            if ($original && method_exists($original, 'isSuperadmin') && $original->isSuperadmin()) {
                $originalSuperadmin = [
                    'id' => $original->id,
                    'name' => $original->name ?: Str::before($original->email ?? '', '@'),
                    'email' => $original->email,
                    'avatar' => $original->avatar,
                ];
            } else {
                // Defensive: clear invalid session.
                $request->session()->forget('superadmin_original_user_id');
                $isImpersonating = false;
                $originalSuperadminId = 0;
            }
        }
        return [
            ...parent::share($request),

            'app' => [
                'logo' => asset('favicon.ico'),
            ],
            'landing_logo_url' => ($landingSetting = LandingSetting::query()->first())?->navbar_logo_path
                ? route('landing.navbar.logo.preview')
                : null,
            'auth' => [
                'user' => $user
                    ? [
                        'id' => $user->id,
                        'name' => $resolvedName,
                        'email' => $user->email,
                        'avatar' => $user->avatar,
                    ]
                    : null,

                'role' => $roleKonteks ?? $user?->roles()->value('name'),
                'is_superadmin' => $isSuperadmin,
                'impersonating' => $isImpersonating,
                'superadmin_original' => $originalSuperadmin,
            ],

            'edisi' => [
                'aktif' => $edisiAktif
                    ? [
                        'id' => $edisiAktif->id,
                        'nama' => $edisiAktif->nama,
                        'tahun' => $edisiAktif->tahun,
                        'status' => $edisiAktif->status,
                        'aktif' => (bool) $edisiAktif->aktif,
                    ]
                    : null,
                'daftar' => $daftarEdisi->values(),
            ],
            'flash' => [
                'success' => fn() => $request->session()->get('success'),
                'error' => fn() => $request->session()->get('error'),
                'welcome' => fn() => $request->session()->get('welcome'),
                'karya_id' => fn() => $request->session()->get('karya_id'),
            ],
        ];
    }
}

