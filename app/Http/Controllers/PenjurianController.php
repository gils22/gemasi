<?php

namespace App\Http\Controllers;

use App\Models\BobotPenilaianKategori;
use App\Models\Edition;
use App\Models\KaryaPeserta;
use App\Models\LampiranKaryaPeserta;
use App\Models\PenilaianTahapDua;
use App\Models\PenugasanJuriKategori;
use App\Models\User;
use App\Models\TimelineLomba;
use App\Services\PenjurianTimelineService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class PenjurianController extends Controller
{
    private function stageEditability(Request $request, Edition $edisi): array
    {
        if ($this->isPrivileged($request)) {
            return [
                'tahap1' => true,
                'tahap2' => true,
                'tahap1Message' => null,
                'tahap2Message' => null,
            ];
        }

        $timeline = app(PenjurianTimelineService::class);

        return [
            'tahap1' => $timeline->canEdit($edisi, 'penjurian_tahap_1'),
            'tahap2' => $timeline->canEdit($edisi, 'penjurian_tahap_2'),
            'tahap1Message' => $timeline->lockMessage($edisi, 'penjurian_tahap_1'),
            'tahap2Message' => $timeline->lockMessage($edisi, 'penjurian_tahap_2'),
        ];
    }

    private function isPrivileged(Request $request): bool
    {
        $user = $request->user();
        return $user?->hasRole('admin') === true;
    }

    private function juriBolehNilaiKategori(Request $request, int $edisiId, ?int $kategoriId): bool
    {
        $user = $request->user();
        if ($this->isPrivileged($request)) {
            return true;
        }

        if (!$user->hasRole('juri') || !$kategoriId) {
            return false;
        }

        return PenugasanJuriKategori::query()
            ->where('edisi_lomba_id', $edisiId)
            ->where('kategori_lomba_id', $kategoriId)
            ->where('juri_id', (int) $user->id)
            ->whereIn('tahap', ['tahap_2', 'tahap_1_2'])
            ->exists();
    }

    private function resolveEdisiKonteks(Request $request): Edition
    {
        $user = $request->user();
        $prefix = $request->segment(1);

        $query = Edition::query()->orderByDesc('tahun');
        if ($prefix === 'juri') {
            $query->whereHas('roles', function ($q) use ($user) {
                $q->where('roles.name', 'juri')
                    ->where('edisi_lomba_user_role.user_id', $user->id);
            });
        }

        $daftar = $query->get();
        abort_if($daftar->isEmpty(), 404, 'Edisi tidak ditemukan.');

        $selectedId = (int) session('edisi_aktif_id');
        $edisi = $daftar->firstWhere('id', $selectedId)
            ?? $daftar->firstWhere('status', 'aktif')
            ?? $daftar->firstWhere('aktif', true)
            ?? $daftar->first();

        session(['edisi_aktif_id' => $edisi->id]);
        return $edisi;
    }

    private function bolehAkses(Request $request, int $edisiId): bool
    {
        $user = $request->user();
        if ($this->isPrivileged($request)) {
            return true;
        }

        if ($user->hasRole('juri')) {
            return $user->hasRoleInEdition('juri', $edisiId);
        }

        return false;
    }

    private function decodeKriteria(?string $rawCatatan): array
    {
        $decoded = $rawCatatan ? json_decode($rawCatatan, true) : null;
        if (!is_array($decoded) || !isset($decoded['kriteria']) || !is_array($decoded['kriteria'])) {
            return [];
        }

        return array_values(array_filter(array_map(function ($item) {
            if (!is_array($item)) {
                return null;
            }

            $nama = trim((string) ($item['nama'] ?? ''));
            $poin = (float) ($item['poin'] ?? 0);
            $deskripsi = trim((string) ($item['deskripsi'] ?? ''));
            if ($nama === '') {
                return null;
            }

            return [
                'nama' => $nama,
                'poin' => $poin,
                'deskripsi' => $deskripsi,
            ];
        }, $decoded['kriteria'])));
    }

    public function nominasi(Request $request)
    {
        $edisi = $this->resolveEdisiKonteks($request);
        abort_unless($this->bolehAkses($request, (int) $edisi->id), 403);
        $editability = $this->stageEditability($request, $edisi);

        $prefix = (string) $request->segment(1);
        $juriId = (int) $request->user()->id;
        $isAdmin = $this->isPrivileged($request);

        $tahap1Assignments = PenugasanJuriKategori::query()
            ->where('edisi_lomba_id', $edisi->id)
            ->where('juri_id', $juriId)
            ->whereIn('tahap', ['tahap_1', 'tahap_1_2'])
            ->pluck('kategori_lomba_id')
            ->unique()
            ->values()
            ->all();

        $tahap2Assignments = PenugasanJuriKategori::query()
            ->where('edisi_lomba_id', $edisi->id)
            ->where('juri_id', $juriId)
            ->whereIn('tahap', ['tahap_2', 'tahap_1_2'])
            ->pluck('kategori_lomba_id')
            ->unique()
            ->values()
            ->all();

        $stage1Rows = KaryaPeserta::query()
            ->with('peserta:id,name,email,avatar')
            ->where('edisi_lomba_id', $edisi->id)
            ->whereNull('archived_at')
            ->where('status', 'submitted')
            ->when(
                empty($tahap1Assignments),
                fn ($q) => $q->whereRaw('1 = 0'),
                fn ($q) => $q->whereIn('kategori_lomba_id', $tahap1Assignments)
            )
            ->orderBy('nama_kategori')
            ->orderBy('nama_karya')
            ->get()
            ->map(function (KaryaPeserta $item) use ($prefix) {
                return [
                    'id' => $item->id,
                    'nama_karya' => $item->nama_karya,
                    'nama_kategori' => $item->nama_kategori,
                    'peserta' => [
                        'name' => $item->peserta?->name,
                        'email' => $item->peserta?->email,
                        'avatar' => $item->peserta?->avatar,
                    ],
                    'sudah_dinilai' => $item->nilai_tahap_1 !== null,
                    'total_nilai' => $item->nilai_tahap_1 !== null ? (float) $item->nilai_tahap_1 : null,
                    'url_nilai' => "/{$prefix}/submission/{$item->id}",
                    'url_detail' => "/{$prefix}/submission/{$item->id}",
                    'url_lolos' => "/{$prefix}/submission/{$item->id}/lolos-nominasi",
                    'url_batalkan' => "/{$prefix}/submission/{$item->id}/batalkan-nominasi",
                    'status_label' => $item->nilai_tahap_1 !== null ? 'Sudah dinilai' : 'Belum dinilai',
                    'is_lolos_nominasi' => (bool) $item->lolos_nominasi,
                    'status_nominasi' => $item->lolos_nominasi ? 'Lolos Nominasi' : 'Belum Nominasi',
                    'nilai_tahap_1' => $item->nilai_tahap_1 !== null ? (float) $item->nilai_tahap_1 : null,
                ];
            })
            ->values();

        $penilaianGroupedAll = PenilaianTahapDua::query()
            ->where('edisi_lomba_id', $edisi->id)
            ->get(['karya_peserta_id', 'total_nilai', 'juri_id'])
            ->groupBy('karya_peserta_id');

        $penilaianGroupedSelf = $isAdmin
            ? $penilaianGroupedAll
            : PenilaianTahapDua::query()
                ->where('edisi_lomba_id', $edisi->id)
                ->where('juri_id', $juriId)
                ->get(['karya_peserta_id', 'total_nilai', 'juri_id'])
                ->groupBy('karya_peserta_id');

        $karya = KaryaPeserta::query()
            ->with('peserta:id,name,email,avatar')
            ->where('edisi_lomba_id', $edisi->id)
            ->whereNull('archived_at')
            ->where('status', 'submitted')
            ->where('lolos_nominasi', true)
            ->when(!$this->isPrivileged($request), function ($q) use ($edisi, $juriId) {
                $assignedKategoriIds = PenugasanJuriKategori::query()
                    ->where('edisi_lomba_id', $edisi->id)
                    ->where('juri_id', $juriId)
                    ->whereIn('tahap', ['tahap_2', 'tahap_1_2'])
                    ->pluck('kategori_lomba_id')
                    ->all();

                if (empty($assignedKategoriIds)) {
                    $q->whereRaw('1 = 0');
                    return;
                }

                $q->whereIn('kategori_lomba_id', $assignedKategoriIds);
            })
            ->orderBy('nama_kategori')
            ->orderBy('nama_karya')
            ->get()
            ->map(function (KaryaPeserta $item) use ($prefix, $penilaianGroupedAll, $penilaianGroupedSelf) {
                $rowsAll = $penilaianGroupedAll->get($item->id, collect());
                $countAll = $rowsAll->count();
                $avgAll = $countAll > 0 ? round((float) $rowsAll->avg('total_nilai'), 2) : null;
                $sumAll = $countAll > 0 ? round((float) $rowsAll->sum('total_nilai'), 2) : null;

                return [
                    'id' => $item->id,
                    'nama_karya' => $item->nama_karya,
                    'nama_kategori' => $item->nama_kategori,
                    'peserta' => [
                        'name' => $item->peserta?->name,
                        'email' => $item->peserta?->email,
                        'avatar' => $item->peserta?->avatar,
                    ],
                    'sudah_dinilai' => $countAll > 0,
                    'total_nilai' => $sumAll,
                    'rata_rata' => $avgAll,
                    'jumlah_penilai' => $countAll,
                    'url_nilai' => "/{$prefix}/penjurian/nilai/{$item->id}",
                    'url_detail' => "/{$prefix}/penjurian/detail/{$item->id}",
                ];
            })
            ->values();

        $kategoriOptions = $karya
            ->pluck('nama_kategori')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $stageOptions = [];
        if (!empty($tahap1Assignments)) {
            $stageOptions[] = ['value' => 'tahap_1', 'label' => 'Tahap 1'];
        }
        if (!empty($tahap2Assignments)) {
            $stageOptions[] = ['value' => 'tahap_2', 'label' => 'Tahap 2'];
        }

        $timelineAktif = TimelineLomba::query()
            ->where('edisi_lomba_id', $edisi->id)
            ->where('aktif', true)
            ->whereIn('fase_kunci', ['penjurian_tahap_1', 'penjurian_tahap_2'])
            ->orderByRaw("CASE fase_kunci WHEN 'penjurian_tahap_2' THEN 1 WHEN 'penjurian_tahap_1' THEN 2 ELSE 99 END")
            ->first();

        $timelineDefaultStage = match ($timelineAktif?->fase_kunci) {
            'penjurian_tahap_2' => 'tahap_2',
            'penjurian_tahap_1' => 'tahap_1',
            default => null,
        };

        $stage = (string) $request->query('stage', '');
        $availableStages = array_column($stageOptions, 'value');
        if (!in_array($stage, $availableStages, true)) {
            $stage = $timelineDefaultStage
                ?? $availableStages[0]
                ?? 'tahap_2';
        }

        return Inertia::render('Penjurian/Nominasi', [
            'nominasi' => $karya,
            'penilaianTahap1' => $stage1Rows,
            'kategoriOptions' => $kategoriOptions,
            'gemasiAktifLabel' => $edisi->nama . ' (' . $edisi->tahun . ')',
            'stageOptions' => $stageOptions,
            'selectedStage' => $stage,
            'stageEditability' => $editability,
        ]);
    }

    public function nilai(Request $request, KaryaPeserta $karya)
    {
        $edisi = $this->resolveEdisiKonteks($request);
        $editability = $this->stageEditability($request, $edisi);
        abort_unless($this->bolehAkses($request, (int) $edisi->id), 403);
        abort_if((int) $karya->edisi_lomba_id !== (int) $edisi->id, 404);
        abort_if($karya->archived_at !== null, 404);
        abort_unless($karya->status === 'submitted' && (bool) $karya->lolos_nominasi, 404);
        abort_unless(
            $this->juriBolehNilaiKategori($request, (int) $edisi->id, (int) $karya->kategori_lomba_id),
            403
        );

        $karya->load('peserta:id,name,email,avatar');
        $karya->load(['lampiran:id,karya_peserta_id,nama_asli,deskripsi,path_file']);

        $bobot = BobotPenilaianKategori::query()
            ->where('edisi_lomba_id', $edisi->id)
            ->where('kategori_lomba_id', $karya->kategori_lomba_id)
            ->first();

        $kriteria = $this->decodeKriteria($bobot?->catatan);
        if (empty($kriteria)) {
            $prefix = (string) $request->segment(1);
            return redirect()
                ->route("{$prefix}.penjurian.nominasi")
                ->with('error', 'Kriteria bobot kategori belum diatur pada guideline.')
                ->setStatusCode(303);
        }

        $assignedJuri = [];
        $targetJuriId = (int) $request->user()->id;
        $targetPenilaianId = null;
        if ($this->isPrivileged($request)) {
            $penilaianRows = PenilaianTahapDua::query()
                ->with('juri:id,name,email')
                ->where('edisi_lomba_id', $edisi->id)
                ->where('karya_peserta_id', $karya->id)
                ->whereHas('juri', function ($query) use ($edisi) {
                    $query->whereHas('editionRoles', function ($roleQuery) use ($edisi) {
                        $roleQuery->where('roles.name', 'juri')
                            ->where('edisi_lomba_user_role.edisi_lomba_id', $edisi->id);
                    });
                })
                ->get();

            $assignedJuri = PenugasanJuriKategori::query()
                ->with('juri:id,name,email')
                ->where('edisi_lomba_id', $edisi->id)
                ->where('kategori_lomba_id', $karya->kategori_lomba_id)
                ->whereIn('tahap', ['tahap_2', 'tahap_1_2'])
                ->whereHas('juri', function ($query) use ($edisi) {
                    $query->whereHas('editionRoles', function ($roleQuery) use ($edisi) {
                        $roleQuery->where('roles.name', 'juri')
                            ->where('edisi_lomba_user_role.edisi_lomba_id', $edisi->id);
                    });
                })
                ->get()
                ->map(function (PenugasanJuriKategori $row) use ($penilaianRows) {
                    $penilaian = $penilaianRows->firstWhere('juri_id', $row->juri_id);
                    return [
                    'id' => (int) $row->juri_id,
                    'name' => $row->juri?->name,
                    'email' => $row->juri?->email,
                    'penilaian_id' => $penilaian?->id,
                    'status' => $penilaian ? 'Sudah dinilai' : 'Belum dinilai',
                    'total_nilai' => $penilaian ? (float) $penilaian->total_nilai : null,
                    'historis' => false,
                    ];
                })
                ->values()
                ->all();

            $assignedIds = collect($assignedJuri)->pluck('id')->all();
            $assignedJuri = array_merge($assignedJuri, $penilaianRows
                ->filter(fn (PenilaianTahapDua $row) => !in_array((int) $row->juri_id, $assignedIds, true))
                ->map(fn (PenilaianTahapDua $row) => [
                    'id' => $row->juri_id ? (int) $row->juri_id : -1 * (int) $row->id,
                    'name' => $row->juri?->name ?? $row->juri_nama ?? 'Juri sebelumnya',
                    'email' => $row->juri?->email,
                    'penilaian_id' => (int) $row->id,
                    'status' => 'Sudah dinilai',
                    'total_nilai' => (float) $row->total_nilai,
                    'historis' => true,
                ])->values()->all());

            $requestedJuriId = (int) $request->query('juri_id', 0);
            $selectedOption = collect($assignedJuri)->firstWhere('id', $requestedJuriId);
            if ($selectedOption) {
                $targetJuriId = (int) ($selectedOption['id'] > 0 ? $selectedOption['id'] : 0);
                $targetPenilaianId = $selectedOption['penilaian_id'] ?? null;
            } elseif (!empty($assignedJuri)) {
                $targetJuriId = (int) $assignedJuri[0]['id'];
                $targetPenilaianId = $assignedJuri[0]['penilaian_id'] ?? null;
            }
        }

        $penilaian = PenilaianTahapDua::query()
            ->where('edisi_lomba_id', $edisi->id)
            ->where('karya_peserta_id', $karya->id)
            ->when($targetPenilaianId, fn ($query) => $query->whereKey($targetPenilaianId), fn ($query) => $query->where('juri_id', $targetJuriId))
            ->first();

        $nilaiMap = collect($penilaian?->rincian_nilai ?? [])->keyBy('nama');
        $rows = collect($kriteria)->map(function (array $item) use ($nilaiMap) {
            $nilai = (float) ($nilaiMap->get($item['nama'])['nilai'] ?? 0);
            return [
                'nama' => $item['nama'],
                'bobot' => (float) $item['poin'],
                'nilai' => $nilai,
                'deskripsi' => (string) ($item['deskripsi'] ?? ''),
            ];
        })->values();

        return Inertia::render('Penjurian/Nilai', [
            'karya' => [
                'id' => $karya->id,
                'nama_karya' => $karya->nama_karya,
                'nama_kategori' => $karya->nama_kategori,
                'peserta' => [
                    'name' => $karya->peserta?->name,
                    'email' => $karya->peserta?->email,
                ],
                'wa_ketua' => $karya->wa_ketua,
                'dosen_pembimbing' => $karya->dosen_pembimbing ?? null,
                'proposal_link' => $karya->proposal_path
                    ? Storage::disk('public')->url($karya->proposal_path)
                    : null,
                'anggota_tim' => $karya->anggota_tim ?? [],
                'lampiran' => $karya->lampiran->map(fn ($lampiran) => [
                    'id' => $lampiran->id,
                    'nama_asli' => $lampiran->nama_asli,
                    'deskripsi' => $lampiran->deskripsi,
                    'url' => Storage::disk('public')->url($lampiran->path_file),
                ])->values(),
            ],
            'kriteria' => $rows,
            'nilaiTersimpan' => $penilaian ? (float) $penilaian->total_nilai : null,
            'catatan' => $penilaian?->catatan,
            'juriOptions' => $assignedJuri,
            'selectedJuriId' => $this->isPrivileged($request)
                ? ($targetPenilaianId && $targetJuriId === 0 ? -1 * (int) $targetPenilaianId : $targetJuriId)
                : null,
            'gemasiAktifLabel' => $edisi->nama . ' (' . $edisi->tahun . ')',
            'canEdit' => $editability['tahap2'],
            'lockMessage' => $editability['tahap2Message'],
        ]);
    }

    public function detail(Request $request, KaryaPeserta $karya)
    {
        $edisi = $this->resolveEdisiKonteks($request);
        abort_unless($this->bolehAkses($request, (int) $edisi->id), 403);
        abort_if((int) $karya->edisi_lomba_id !== (int) $edisi->id, 404);
        abort_if($karya->archived_at !== null, 404);
        abort_unless($karya->status === 'submitted' && (bool) $karya->lolos_nominasi, 404);
        abort_unless(
            $this->juriBolehNilaiKategori($request, (int) $edisi->id, (int) $karya->kategori_lomba_id),
            403
        );

        $prefix = (string) $request->segment(1);
        $karya->load(['peserta:id,name,email,avatar', 'lampiran:id,karya_peserta_id,nama_asli,deskripsi']);
        $penilaianRows = PenilaianTahapDua::query()
            ->where('edisi_lomba_id', $edisi->id)
            ->where('karya_peserta_id', $karya->id)
            ->get(['total_nilai']);
        $count = $penilaianRows->count();
        $avg = $count > 0 ? round((float) $penilaianRows->avg('total_nilai'), 2) : null;
        $sum = $count > 0 ? round((float) $penilaianRows->sum('total_nilai'), 2) : null;

        return response()->json([
            'karya' => [
                'id' => $karya->id,
                'nama_karya' => $karya->nama_karya,
                'nama_kategori' => $karya->nama_kategori,
                'peserta' => [
                    'name' => $karya->peserta?->name,
                    'email' => $karya->peserta?->email,
                    'avatar' => $karya->peserta?->avatar,
                ],
                'anggota_tim' => $karya->anggota_tim ?? [],
                'total_nilai' => $sum,
                'rata_rata' => $avg,
                'lampiran' => $karya->lampiran->map(fn (LampiranKaryaPeserta $lampiran) => [
                    'id' => $lampiran->id,
                    'nama' => $lampiran->nama_asli,
                    'deskripsi' => $lampiran->deskripsi,
                    'url' => "/{$prefix}/penjurian/lampiran/{$lampiran->id}/preview",
                ])->values(),
            ],
            'gemasiAktifLabel' => $edisi->nama . ' (' . $edisi->tahun . ')',
        ]);
    }

    public function previewLampiran(Request $request, LampiranKaryaPeserta $lampiran)
    {
        $karya = $lampiran->karya;
        abort_unless($karya, 404);
        $edisi = $this->resolveEdisiKonteks($request);
        abort_unless($this->bolehAkses($request, (int) $edisi->id), 403);
        abort_if((int) $karya->edisi_lomba_id !== (int) $edisi->id, 404);
        abort_if($karya->archived_at !== null, 404);
        abort_unless($karya->status === 'submitted' && (bool) $karya->lolos_nominasi, 404);
        abort_unless(
            $this->juriBolehNilaiKategori($request, (int) $edisi->id, (int) $karya->kategori_lomba_id),
            403
        );
        abort_unless(Storage::disk('public')->exists($lampiran->path_file), 404);

        return Storage::disk('public')->response(
            $lampiran->path_file,
            $lampiran->nama_asli,
            ['Content-Type' => $lampiran->mime_type ?: 'application/octet-stream']
        );
    }

    public function simpanNilai(Request $request, KaryaPeserta $karya)
    {
        $edisi = $this->resolveEdisiKonteks($request);
        if (!$this->isPrivileged($request)) {
            $timeline = app(PenjurianTimelineService::class);
            abort_unless(
                $timeline->canEdit($edisi, 'penjurian_tahap_2'),
                422,
                $timeline->lockMessage($edisi, 'penjurian_tahap_2')
            );
        }
        abort_unless($this->bolehAkses($request, (int) $edisi->id), 403);
        abort_if((int) $karya->edisi_lomba_id !== (int) $edisi->id, 404);
        abort_if($karya->archived_at !== null, 404);
        abort_unless($karya->status === 'submitted' && (bool) $karya->lolos_nominasi, 404);
        abort_unless(
            $this->juriBolehNilaiKategori($request, (int) $edisi->id, (int) $karya->kategori_lomba_id),
            403
        );

        $validated = $request->validate([
            'kriteria' => 'required|array|min:1',
            'kriteria.*.nama' => 'required|string|max:255',
            'kriteria.*.bobot' => 'required|numeric|min:0|max:100',
            'kriteria.*.nilai' => 'required|numeric|min:0|max:100',
            'catatan' => 'nullable|string|max:4000',
            'juri_id' => 'nullable|integer|exists:users,id',
        ]);

        $targetJuriId = (int) $request->user()->id;
        if ($this->isPrivileged($request)) {
            $targetJuriId = (int) ($validated['juri_id'] ?? 0);
            if ($targetJuriId <= 0) {
                throw ValidationException::withMessages([
                    'juri_id' => 'Pilih juri untuk menyimpan nilai.',
                ]);
            }

            $validJuri = PenugasanJuriKategori::query()
                ->where('edisi_lomba_id', $edisi->id)
                ->where('kategori_lomba_id', $karya->kategori_lomba_id)
                ->where('juri_id', $targetJuriId)
                ->exists();
            if (!$validJuri) {
                throw ValidationException::withMessages([
                    'juri_id' => 'Juri tidak terdaftar untuk kategori ini.',
                ]);
            }
        }

        $bobot = BobotPenilaianKategori::query()
            ->where('edisi_lomba_id', $edisi->id)
            ->where('kategori_lomba_id', $karya->kategori_lomba_id)
            ->first();
        $kriteriaAsli = collect($this->decodeKriteria($bobot?->catatan));
        if ($kriteriaAsli->isEmpty()) {
            throw ValidationException::withMessages([
                'kriteria' => 'Kriteria bobot kategori belum diset pada guideline.',
            ]);
        }

        $namaAsli = $kriteriaAsli->pluck('nama')->values()->all();
        $namaInput = collect($validated['kriteria'])->pluck('nama')->values()->all();
        if ($namaAsli !== $namaInput) {
            throw ValidationException::withMessages([
                'kriteria' => 'Struktur kriteria tidak sesuai guideline kategori.',
            ]);
        }

        $rincian = collect($validated['kriteria'])->map(function (array $item) {
            $nilai = (float) $item['nilai'];
            $bobot = (float) $item['bobot'];
            $terbobot = ($nilai * $bobot) / 100;
            return [
                'nama' => $item['nama'],
                'bobot' => $bobot,
                'nilai' => $nilai,
                'nilai_terbobot' => round($terbobot, 2),
            ];
        })->values()->all();

        $totalNilai = round(collect($rincian)->sum('nilai_terbobot'), 2);

        PenilaianTahapDua::query()->updateOrCreate(
            [
                'edisi_lomba_id' => $edisi->id,
                'karya_peserta_id' => $karya->id,
                'juri_id' => $targetJuriId,
            ],
            [
                'juri_nama' => User::query()->whereKey($targetJuriId)->value('name'),
                'rincian_nilai' => $rincian,
                'total_nilai' => $totalNilai,
                'catatan' => $validated['catatan'] ?? null,
            ]
        );

        return redirect()->back()->with('success', 'Nilai berhasil disimpan.')->setStatusCode(303);
    }


    public function rekap(Request $request)
    {
        $edisi = $this->resolveEdisiKonteks($request);
        abort_unless($this->bolehAkses($request, (int) $edisi->id), 403);

        $karyaNominasi = KaryaPeserta::query()
            ->where('edisi_lomba_id', $edisi->id)
            ->whereNull('archived_at')
            ->where('status', 'submitted')
            ->where('lolos_nominasi', true)
            ->when(!$this->isPrivileged($request), function ($q) use ($edisi, $request) {
                $assignedKategoriIds = PenugasanJuriKategori::query()
                    ->where('edisi_lomba_id', $edisi->id)
                    ->where('juri_id', (int) $request->user()->id)
                    ->pluck('kategori_lomba_id')
                    ->all();

                if (empty($assignedKategoriIds)) {
                    $q->whereRaw('1 = 0');
                    return;
                }

                $q->whereIn('kategori_lomba_id', $assignedKategoriIds);
            })
            ->get(['id', 'nama_karya', 'nama_kategori']);

        $penilaian = PenilaianTahapDua::query()
            ->where('edisi_lomba_id', $edisi->id)
            ->get(['karya_peserta_id', 'total_nilai']);

        $rekap = $karyaNominasi->map(function (KaryaPeserta $karya) use ($penilaian) {
            $rows = $penilaian->where('karya_peserta_id', $karya->id);
            $count = $rows->count();
            $avg = $count > 0 ? round((float) $rows->avg('total_nilai'), 2) : null;
            $sum = $count > 0 ? round((float) $rows->sum('total_nilai'), 2) : null;
            return [
                'id' => $karya->id,
                'nama_karya' => $karya->nama_karya,
                'nama_kategori' => $karya->nama_kategori,
                'jumlah_penilai' => $count,
                'total_nilai' => $sum,
                'rata_rata' => $avg,
            ];
        })->sortByDesc('rata_rata')->values();

        return Inertia::render('Penjurian/Rekap', [
            'rekap' => $rekap,
            'gemasiAktifLabel' => $edisi->nama . ' (' . $edisi->tahun . ')',
        ]);
    }
}
