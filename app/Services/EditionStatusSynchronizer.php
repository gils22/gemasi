<?php

namespace App\Services;

use App\Models\Edition;
use App\Models\KaryaPeserta;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class EditionStatusSynchronizer
{
    public function archiveExpiredEditions(): void
    {
        Edition::query()
            ->where('status', 'aktif')
            ->whereNotNull('selesai_pada')
            ->where('selesai_pada', '<=', now())
            ->update([
                'status' => 'arsip',
                'aktif' => false,
            ]);

        $this->purgeArchivedRegistrationsFromPreviousEditions();
    }

    private function purgeArchivedRegistrationsFromPreviousEditions(): void
    {
        $edisiBerjalan = Edition::query()
            ->where('status', 'aktif')
            ->orderByDesc('tahun')
            ->orderByDesc('id')
            ->first(['id', 'tahun']);

        if (!$edisiBerjalan) {
            return;
        }

        $karyaArsip = KaryaPeserta::query()
            ->with(['lampiran', 'edisi'])
            ->whereNotNull('archived_at')
            ->whereHas('edisi', function ($query) use ($edisiBerjalan) {
                $query->where(function ($query) use ($edisiBerjalan) {
                    $query->where('tahun', '<', $edisiBerjalan->tahun)
                        ->orWhere(function ($query) use ($edisiBerjalan) {
                            $query->where('tahun', $edisiBerjalan->tahun)
                                ->where('id', '<', $edisiBerjalan->id);
                    });
                });
            })
            ->get();

        if ($karyaArsip->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($karyaArsip): void {
            foreach ($karyaArsip as $karya) {
                foreach ($karya->lampiran as $lampiran) {
                    $this->deleteStorageFile($lampiran->path_file);
                }

                $this->deleteStorageFile($karya->pameran_logo_path);
                $this->deleteStorageFile($karya->proposal_path);
                $karya->delete();
            }
        });
    }

    private function deleteStorageFile(?string $path): void
    {
        if (!$path || str_starts_with($path, 'http')) {
            return;
        }

        Storage::disk('public')->delete($path);
    }
}
