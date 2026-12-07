<?php

namespace App\Events\Magang;

use App\Events\Concerns\BaseEvent;
use App\Models\Magang\MagangPenilaianAkhir;

/**
 * Dikirim setelah penilaian akhir difinalisasi; titik masuk tahap Seminar / Surat Keterangan Selesai.
 */
class MagangPenilaianAkhirFinalized extends BaseEvent
{
    public function __construct(
        public MagangPenilaianAkhir $penilaian,
    ) {}
}
