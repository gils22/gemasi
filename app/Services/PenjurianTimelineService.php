<?php

namespace App\Services;

use App\Models\Edition;
use App\Models\TimelineLomba;

class PenjurianTimelineService
{
    public function canEdit(Edition $edition, string $fase): bool
    {
        if ($edition->status === 'arsip') {
            return false;
        }

        $timeline = TimelineLomba::query()
            ->where('edisi_lomba_id', $edition->id)
            ->where('fase_kunci', $fase)
            ->orderByDesc('id')
            ->first();

        if (!$timeline || $timeline->is_tba || !$timeline->selesai_pada) {
            return true;
        }

        return $timeline->selesai_pada->isFuture();
    }

    public function lockMessage(Edition $edition, string $fase): string
    {
        if ($edition->status === 'arsip') {
            return 'Edisi sudah diarsipkan. Data hanya dapat dilihat melalui riwayat penjurian.';
        }

        $label = $fase === 'penjurian_tahap_1'
            ? 'Penjurian tahap 1'
            : 'Penjurian tahap 2';

        return "{$label} sudah selesai. Data tidak dapat diubah lagi.";
    }
}
