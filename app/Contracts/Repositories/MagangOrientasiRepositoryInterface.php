<?php

namespace App\Contracts\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

interface MagangOrientasiRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $params
     */
    public function paginate(array $params = []): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<string, int>
     */
    public function statusCounts(array $filters = []): Collection;

    /**
     * present/not_present dihitung dari orientasi yang dilaksanakan hari ini.
     *
     * @return array{today: int, upcoming: int, scheduled_participants: int, present: int, not_present: int, ready: int}
     */
    public function summary(): array;

    /**
     * Jadwal (selain dihapus) dalam rentang tanggal untuk tampilan kalender.
     */
    public function calendar(Carbon $from, Carbon $to): Collection;

    /**
     * Peserta yang siap dijadwalkan: lolos verifikasi, lunas, belum terjadwal/selesai orientasi.
     *
     * @param  array<string, mixed>  $params
     */
    public function paginateReadyPeserta(array $params = []): LengthAwarePaginator;

    /**
     * Kandidat peserta untuk ditambahkan ke jadwal. $all = seluruh peserta lolos verifikasi
     * (termasuk yang belum memenuhi syarat) agar alasan dapat ditampilkan.
     */
    public function candidates(?string $search = null, bool $all = false, int $limit = 100): Collection;

    /**
     * Jadwal aktif lain sebagai tujuan penjadwalan ulang.
     */
    public function activeOptions(?string $exceptId = null): Collection;

    public function findDetailed(string $id): Model;

    public function lockForUpdate(string $id): Model;
}
