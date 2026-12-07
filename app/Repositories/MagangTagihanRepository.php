<?php

namespace App\Repositories;

use App\Contracts\Repositories\MagangTagihanRepositoryInterface;
use App\Models\Magang\MagangPeserta;
use App\Models\Magang\MagangTagihan;
use App\Support\Enums\MagangPesertaStatus;
use App\Support\Enums\MagangTagihanStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MagangTagihanRepository implements MagangTagihanRepositoryInterface
{
    public const TARIFF_PENDING = 'pending';

    public const TARIFF_DETERMINED = 'determined';

    public function paginateTariffCandidates(array $params = []): LengthAwarePaginator
    {
        $filters = $params['filters'] ?? [];
        $query = $this->candidateQuery($filters)
            ->with([
                'suratMasuk:id,letter_number,campus_id,portal_user_id',
                'suratMasuk.campus:id,name',
                'educationLevel:id,name',
                'studyProgram:id,name',
                'tagihanAktif',
            ])
            ->search($params['search'] ?? null);

        match ($filters['tariff_status'] ?? null) {
            self::TARIFF_PENDING => $query->whereDoesntHave('tagihan', fn (Builder $tagihan) => $tagihan->active()),
            self::TARIFF_DETERMINED => $query->whereHas('tagihan', fn (Builder $tagihan) => $tagihan->active()),
            default => null,
        };

        $sort = (string) ($params['sort'] ?? 'verified_at');
        $direction = strtolower((string) ($params['direction'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $allowed = ['registration_number', 'full_name', 'verified_at'];

        $query->orderBy('magang_peserta.'.(in_array($sort, $allowed, true) ? $sort : 'verified_at'), $direction);

        return $query->paginate((int) ($params['per_page'] ?? config('diklat.pagination.default', 15)));
    }

    public function tariffCounts(array $filters = []): array
    {
        $base = fn () => $this->candidateQuery($filters)->search($filters['search'] ?? null);

        return [
            self::TARIFF_PENDING => $base()->whereDoesntHave('tagihan', fn (Builder $tagihan) => $tagihan->active())->count(),
            self::TARIFF_DETERMINED => $base()->whereHas('tagihan', fn (Builder $tagihan) => $tagihan->active())->count(),
        ];
    }

    public function paginatePayments(array $params = []): LengthAwarePaginator
    {
        $query = $this->paymentQuery($params['filters'] ?? [])
            ->with([
                'peserta',
                'peserta.suratMasuk:id,campus_id,letter_number,portal_user_id',
                'peserta.suratMasuk.campus:id,name',
                'latestPembayaran',
            ])
            ->search($params['search'] ?? null);

        if (! empty($params['status'])) {
            $query->where('magang_tagihan.status', $params['status']);
        }

        $sort = (string) ($params['sort'] ?? 'updated_at');
        $direction = strtolower((string) ($params['direction'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $allowed = ['invoice_number', 'amount', 'issued_at', 'updated_at', 'status'];

        $query->orderBy('magang_tagihan.'.(in_array($sort, $allowed, true) ? $sort : 'updated_at'), $direction);

        return $query->paginate((int) ($params['per_page'] ?? config('diklat.pagination.default', 15)));
    }

    public function paymentCounts(array $filters = []): Collection
    {
        return $this->paymentQuery($filters)
            ->search($filters['search'] ?? null)
            ->select('magang_tagihan.status', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('magang_tagihan.status')
            ->pluck('aggregate', 'status')
            ->map(fn ($value) => (int) $value);
    }

    public function findDetailed(string $id): MagangTagihan
    {
        return MagangTagihan::query()
            ->with([
                'peserta.suratMasuk.campus',
                'peserta.suratMasuk.portalUser',
                'peserta.educationLevel',
                'peserta.studyProgram',
                'peserta.tagihanAktif',
                'tariff',
                'bankAccount',
                'determiner',
                'overrider',
                'verifier',
                'canceller',
                'pembayaran.submitter',
                'pembayaran.verifier',
                'histories.actor',
            ])
            ->findOrFail($id);
    }

    public function lockForUpdate(string $id): MagangTagihan
    {
        return MagangTagihan::query()->lockForUpdate()->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function candidateQuery(array $filters): Builder
    {
        $query = MagangPeserta::query()->where('magang_peserta.status', MagangPesertaStatus::Verified->value);

        if (! empty($filters['campus_id'])) {
            $query->whereHas('suratMasuk', fn (Builder $surat) => $surat->where('campus_id', $filters['campus_id']));
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function paymentQuery(array $filters): Builder
    {
        $query = MagangTagihan::query()->where('magang_tagihan.status', '!=', MagangTagihanStatus::Cancelled->value);

        if (! empty($filters['campus_id'])) {
            $query->whereHas('peserta.suratMasuk', fn (Builder $surat) => $surat->where('campus_id', $filters['campus_id']));
        }

        if (! empty($filters['date_from']) || ! empty($filters['date_to'])) {
            $query->whereHas('latestPembayaran', function (Builder $pembayaran) use ($filters) {
                if (! empty($filters['date_from'])) {
                    $pembayaran->whereDate('transfer_date', '>=', $filters['date_from']);
                }

                if (! empty($filters['date_to'])) {
                    $pembayaran->whereDate('transfer_date', '<=', $filters['date_to']);
                }
            });
        }

        if (isset($filters['amount_min']) && is_numeric($filters['amount_min'])) {
            $query->where('magang_tagihan.amount', '>=', (float) $filters['amount_min']);
        }

        if (isset($filters['amount_max']) && is_numeric($filters['amount_max'])) {
            $query->where('magang_tagihan.amount', '<=', (float) $filters['amount_max']);
        }

        return $query;
    }
}
