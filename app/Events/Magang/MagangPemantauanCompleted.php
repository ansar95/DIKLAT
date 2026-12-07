<?php

namespace App\Events\Magang;

use App\Events\Concerns\BaseEvent;
use App\Models\Magang\MagangLembarPemantauan;

/**
 * Dikirim setelah lembar pemantauan satu periode diselesaikan (sumber agregasi penilaian akhir di tahap berikutnya).
 */
class MagangPemantauanCompleted extends BaseEvent
{
    public function __construct(
        public MagangLembarPemantauan $lembar,
    ) {}
}
