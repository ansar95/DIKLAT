<?php

namespace App\Repositories;

use App\Contracts\Repositories\MagangSuratSelesaiRepositoryInterface;
use App\Models\Magang\MagangPeserta;
use App\Models\Magang\MagangSuratSelesai;
use App\Models\Master\Campus;
use App\Models\Master\StudyProgram;
use App\Services\Magang\MagangCompletionEligibilityService;
use App\Support\Enums\MagangPenilaianAkhirStatus;
use App\Support\Enums\MagangSuratSelesaiStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Daftar Surat Keterangan Selesai Magang berbasis peserta: peserta yang Penilaian Akhirnya selesai
 * atau yang sudah memiliki surat (termasuk yang dibatalkan).
 */
class MagangSuratSelesaiRepository implements MagangSuratSelesaiRepositoryInterface
{
    public const LETTER_FILTERS = ['none', 'draft', 'ready', 'issued', 'cancelled'];

    public const ELIGIBILITY_FILTERS = ['eligible', 'not_eligible'];

    public function __construct(
        protected MagangCompletionEligibilityService $eligibility,
    ) {}

    public function paginatePeserta(array $params = []): LengthAwarePaginator
    {
        $filters = $params['filters'] ?? [];

        $query = $this->baseQuery()
            ->select('magang_peserta.*')
            ->with([
                'suratMasuk:id,campus_id',
                'suratMasuk.campus:id,name',
                'studyProgram:id,name',
                'tagihanAktif',
                'penempatan.lembarPemantauan:id,penempatan_id,status',
                'penilaianAkhir',
                'seminarAktif',
                'suratSelesaiAktif',
                'suratSelesai',
            ])
            ->search($params['search'] ?? null);

        $query
            ->when($filters['registration_number'] ?? null, fn (Builder $q, $value) => $q->where('magang_peserta.registration_number', 'like', '%'.$value.'%'))
            ->when($filters['name'] ?? null, fn (Builder $q, $value) => $q->where('magang_peserta.full_name', 'like', '%'.$value.'%'))
            ->when($filters['campus_id'] ?? null, fn (Builder $q, $value) => $q->whereHas('suratMasuk', fn (Builder $surat) => $surat->where('campus_id', $value)))
            ->when($filters['study_program_id'] ?? null, fn (Builder $q, $value) => $q->where('magang_peserta.study_program_id', $value))
            ->when($filters['year'] ?? null, fn (Builder $q, $value) => $q->whereHas('suratSelesai', fn (Builder $s) => $s->whereYear('tanggal_surat', (int) $value)))
            ->when($filters['date_from'] ?? null, fn (Builder $q, $value) => $q->whereHas('suratSelesai', fn (Builder $s) => $s->whereDate('tanggal_surat', '>=', $value)))
            ->when($filters['date_to'] ?? null, fn (Builder $q, $value) => $q->whereHas('suratSelesai', fn (Builder $s) => $s->whereDate('tanggal_surat', '<=', $value)));

        match ($filters['eligibility'] ?? null) {
            'eligible' => $this->eligibility->scopeEligible($query),
            'not_eligible' => $this->eligibility->scopeNotEligible($query),
            default => null,
        };

        if (in_array($filters['letter_status'] ?? null, self::LETTER_FILTERS, true)) {
            $this->applyLetterFilter($query, (string) $filters['letter_status']);
        }

        $sort = (string) ($params['sort'] ?? 'registration_number');
        $direction = strtolower((string) ($params['direction'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $sort = in_array($sort, ['registration_number', 'full_name'], true) ? $sort : 'registration_number';

        return $query->orderBy("magang_peserta.{$sort}", $direction)
            ->paginate((int) ($params['per_page'] ?? config('diklat.pagination.default', 15)));
    }

    public function summary(): array
    {
        $withoutIssued = fn (Builder $query) => $query->whereDoesntHave('suratSelesaiAktif', fn (Builder $s) => $s->where('status', MagangSuratSelesaiStatus::Issued->value));

        return [
            'total' => MagangSuratSelesai::query()->whereNotNull('nomor_surat')->count(),
            'waiting' => $withoutIssued($this->eligibility->scopeEligible($this->baseQuery()))->count(),
            'issued' => MagangSuratSelesai::query()->issued()->count(),
            'not_eligible' => $withoutIssued($this->eligibility->scopeNotEligible($this->baseQuery()))->count(),
        ];
    }

    public function findPesertaDetailed(string $pesertaId): MagangPeserta
    {
        return MagangPeserta::query()
            ->with([
                'suratMasuk.campus',
                'suratMasuk.portalUser',
                'educationLevel',
                'studyProgram',
                'major',
                'tagihanAktif',
                'penempatan.ruangan',
                'penempatan.ci',
                'penempatan.lembarPemantauan',
                'penilaianAkhir.predikat',
                'penilaianAkhir.finalizer',
                'seminarAktif.keikutsertaan.jadwal',
                'suratSelesaiAktif.penandatangan',
                'suratSelesai.issuer',
                'suratSelesai.canceller',
                'suratSelesai.replaces',
                'suratSelesai.replacedBy',
            ])
            ->findOrFail($pesertaId);
    }

    public function findByUuid(string $uuid): ?MagangSuratSelesai
    {
        return MagangSuratSelesai::query()
            ->with(['peserta.suratMasuk.campus', 'peserta.studyProgram', 'replacedBy'])
            ->where('uuid', $uuid)
            ->first();
    }

    public function lockPeserta(string $pesertaId): MagangPeserta
    {
        return MagangPeserta::query()->lockForUpdate()->findOrFail($pesertaId);
    }

    public function lockActive(string $pesertaId): ?MagangSuratSelesai
    {
        return MagangSuratSelesai::query()
            ->where('magang_peserta_id', $pesertaId)
            ->whereNotNull('active_key')
            ->lockForUpdate()
            ->first();
    }

    public function lockByUuid(string $uuid): MagangSuratSelesai
    {
        return MagangSuratSelesai::query()->where('uuid', $uuid)->lockForUpdate()->firstOrFail();
    }

    public function campusOptions(): Collection
    {
        return Campus::query()
            ->select(['id', 'name'])
            ->whereIn('id', $this->baseQuery()->join('magang_surat_masuk', 'magang_surat_masuk.id', '=', 'magang_peserta.surat_masuk_id')->select('magang_surat_masuk.campus_id'))
            ->orderBy('name')
            ->get();
    }

    public function studyProgramOptions(): Collection
    {
        return StudyProgram::query()
            ->select(['id', 'name'])
            ->whereIn('id', $this->baseQuery()->whereNotNull('study_program_id')->select('study_program_id'))
            ->orderBy('name')
            ->get();
    }

    public function yearOptions(): array
    {
        return MagangSuratSelesai::query()
            ->whereNotNull('tanggal_surat')
            ->pluck('tanggal_surat')
            ->map(fn ($date) => (int) $date->year)
            ->push((int) now()->year)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }

    protected function baseQuery(): Builder
    {
        return MagangPeserta::query()->where(fn (Builder $q) => $q
            ->whereHas('penilaianAkhir', fn (Builder $p) => $p->where('status', MagangPenilaianAkhirStatus::Completed->value))
            ->orWhereHas('suratSelesai'));
    }

    protected function applyLetterFilter(Builder $query, string $status): Builder
    {
        $active = fn (MagangSuratSelesaiStatus $value) => fn (Builder $s) => $s->where('status', $value->value);

        return match ($status) {
            'none' => $query->whereDoesntHave('suratSelesai'),
            'draft' => $query->whereHas('suratSelesaiAktif', $active(MagangSuratSelesaiStatus::Draft)),
            'ready' => $query->whereHas('suratSelesaiAktif', $active(MagangSuratSelesaiStatus::ReadyToIssue)),
            'issued' => $query->whereHas('suratSelesaiAktif', $active(MagangSuratSelesaiStatus::Issued)),
            'cancelled' => $query->whereDoesntHave('suratSelesaiAktif')->whereHas('suratSelesai', $active(MagangSuratSelesaiStatus::Cancelled)),
            default => $query,
        };
    }
}
