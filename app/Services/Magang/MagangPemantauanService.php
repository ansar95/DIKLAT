<?php

namespace App\Services\Magang;

use App\Contracts\Repositories\MagangPemantauanRepositoryInterface;
use App\DTOs\Magang\MagangPemantauanEntryData;
use App\Events\Magang\MagangPemantauanCompleted;
use App\Models\Magang\MagangLembarPemantauan;
use App\Models\Magang\MagangPemantauanEntry;
use App\Models\Magang\MagangPemantauanNilai;
use App\Models\Magang\MagangPenempatan;
use App\Models\Magang\MagangPeserta;
use App\Models\Master\MonitoringAspect;
use App\Models\User;
use App\Services\Concerns\BaseService;
use App\Services\Magang\Concerns\RunsAfterCommit;
use App\Support\Enums\MagangPemantauanEvent;
use App\Support\Enums\MagangPemantauanStatus;
use App\Support\Enums\MonitoringAssessmentType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Lembar Pemantauan Magang: satu lembar per periode penempatan, berisi banyak entry monitoring bertanggal.
 * Peserta, ruangan, CI, dan rentang tanggal selalu diambil dari penempatan dan tidak dapat diubah dari modul ini.
 */
class MagangPemantauanService extends BaseService
{
    use RunsAfterCommit;

    public function __construct(
        protected MagangPemantauanRepositoryInterface $repository,
        protected MagangPemantauanHistoryRecorder $history,
    ) {}

    public function canViewAll(User $user): bool
    {
        return $user->hasEffectivePermission('magang_monitoring.view_all');
    }

    /**
     * Pengguna pembatas daftar: null bila boleh melihat semua periode.
     */
    public function scopeUser(User $user): ?User
    {
        return $this->canViewAll($user) ? null : $user;
    }

    public function canAccess(MagangPenempatan $penempatan, User $user): bool
    {
        if ($this->canViewAll($user)) {
            return true;
        }

        return $penempatan->ci !== null
            && $penempatan->ci->user_id !== null
            && (string) $penempatan->ci->user_id === (string) $user->getKey();
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function list(array $params, User $user): LengthAwarePaginator
    {
        return $this->repository->paginatePlacements($params, $this->scopeUser($user));
    }

    /**
     * @return array{total: int, not_assessed: int, in_progress: int, completed: int, follow_up: int}
     */
    public function summary(User $user): array
    {
        return $this->repository->summary($this->scopeUser($user));
    }

    public function find(string $penempatanId): MagangPenempatan
    {
        return $this->repository->findPlacement($penempatanId);
    }

    public function searchPeserta(?string $term, User $user): Collection
    {
        return $this->repository->searchPeserta($term, $this->scopeUser($user));
    }

    /**
     * Aspek untuk form: snapshot lembar bila sudah ada, jika belum aspek aktif saat ini.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function aspectsFor(MagangPenempatan $penempatan): Collection
    {
        if ($penempatan->lembarPemantauan) {
            return $penempatan->lembarPemantauan->aspectDefinitions();
        }

        return (new MagangLembarPemantauan(['aspects' => $this->snapshotAspects()]))->aspectDefinitions();
    }

    /**
     * Penempatan yang mencakup tanggal monitoring (05 Okt → Periode 1, 15 Okt → Periode 2).
     */
    public function resolvePlacementForDate(string $pesertaId, string $date, User $user): MagangPenempatan
    {
        $day = $this->parseDate($date);
        $peserta = MagangPeserta::query()->findOrFail($pesertaId);
        $penempatan = $peserta->placementOn($day);

        if ($penempatan === null) {
            throw ValidationException::withMessages([
                'monitoring_date' => 'Tidak ada periode penempatan aktif untuk '.$peserta->full_name.' pada tanggal '.$day->translatedFormat('d F Y').'.',
            ]);
        }

        $this->assertAccess($penempatan, $user);

        return $penempatan;
    }

    public function createSheet(string $penempatanId): MagangLembarPemantauan
    {
        return $this->transaction(function () use ($penempatanId) {
            $penempatan = $this->repository->lockPenempatan($penempatanId);
            $this->assertPlacementUsable($penempatan);

            return $this->ensureSheet($penempatan);
        }, 'Magang monitoring sheet created', ['penempatan_id' => $penempatanId]);
    }

    /**
     * Simpan monitoring baru ($entryId null) atau perbarui monitoring. Bila $complete, lembar langsung diselesaikan
     * dalam transaksi yang sama sehingga gagal validasi penyelesaian membatalkan seluruh penyimpanan.
     */
    public function saveEntry(string $penempatanId, MagangPemantauanEntryData $data, ?string $entryId = null, bool $complete = false): MagangPemantauanEntry
    {
        return $this->transaction(function () use ($penempatanId, $data, $entryId, $complete) {
            $penempatan = $this->repository->lockPenempatan($penempatanId);
            $this->assertPlacementUsable($penempatan);

            $lembar = $this->ensureSheet($penempatan);
            $this->assertSheetOpen($lembar);

            $entry = $entryId
                ? MagangPemantauanEntry::query()->with('nilai')->where('lembar_id', $lembar->id)->lockForUpdate()->findOrFail($entryId)
                : null;

            $day = $this->assertDateInPeriod($penempatan, $data->monitoringDate);
            $this->assertUniqueDate($lembar, $day, $entry?->id);

            if ($entry === null) {
                $this->assertEntryLimit($lembar);
            }

            $rows = $this->validatedValues($lembar, $data, $complete);
            $this->assertEntryContent($rows, $data);

            $before = $entry ? $this->entrySnapshot($entry) : null;

            $attributes = [
                'monitoring_date' => $day->toDateString(),
                'ci_id' => $penempatan->ci_id,
                'result_notes' => $data->resultNotes,
                'needs_follow_up' => $data->needsFollowUp,
                'follow_up' => $data->followUp,
                'updated_by' => Auth::id(),
            ];

            if ($entry) {
                $entry->update($attributes);
            } else {
                $entry = MagangPemantauanEntry::query()->create($attributes + [
                    'lembar_id' => $lembar->id,
                    'created_by' => Auth::id(),
                ]);
            }

            foreach ($rows as $row) {
                MagangPemantauanNilai::query()->updateOrCreate(
                    ['entry_id' => $entry->id, 'aspect_code' => $row['aspect_code']],
                    $row,
                );
            }

            if ($lembar->status === MagangPemantauanStatus::NotAssessed) {
                $lembar->update(['status' => MagangPemantauanStatus::InProgress->value]);
            }

            $entry->load('nilai');
            $subject = 'Monitoring '.$day->translatedFormat('d F Y');

            if ($before === null) {
                $this->history->record($lembar->id, MagangPemantauanEvent::EntryCreated, $entry->id, $subject, $this->entryNotes($entry));
            } else {
                $changes = $this->diffSnapshots($before, $this->entrySnapshot($entry));
                $this->history->record($lembar->id, MagangPemantauanEvent::EntryUpdated, $entry->id, $subject, null, $changes);
            }

            if ($complete) {
                $this->completeLocked($penempatan, $lembar->refresh());
            }

            return $entry;
        }, $entryId ? 'Magang monitoring entry updated' : 'Magang monitoring entry created', ['penempatan_id' => $penempatanId, 'complete' => $complete]);
    }

    public function completeSheet(string $penempatanId): MagangLembarPemantauan
    {
        return $this->transaction(function () use ($penempatanId) {
            $penempatan = $this->repository->lockPenempatan($penempatanId);
            $this->assertAccess($penempatan, Auth::user());

            $lembar = $this->repository->lockLembarForPenempatan($penempatan->id);

            if ($lembar === null) {
                throw ValidationException::withMessages(['complete' => 'Lembar pemantauan belum dibuat. Catat minimal satu monitoring terlebih dahulu.']);
            }

            $this->assertSheetOpen($lembar);

            return $this->completeLocked($penempatan, $lembar);
        }, 'Magang monitoring sheet completed', ['penempatan_id' => $penempatanId]);
    }

    /**
     * Masalah yang menghalangi penyelesaian lembar (kosong = boleh diselesaikan). Membutuhkan relasi entries.nilai.
     *
     * @return list<string>
     */
    public function completionIssues(MagangLembarPemantauan $lembar): array
    {
        if ($lembar->entries->isEmpty()) {
            return ['Belum ada monitoring yang dicatat.'];
        }

        $required = $lembar->aspectDefinitions()->where('required', true);
        $issues = [];

        foreach ($lembar->entries as $entry) {
            $values = $entry->valuesByCode();
            $label = 'Monitoring '.$entry->monitoring_date->translatedFormat('d F Y');
            $missing = $required
                ->filter(fn (array $aspect) => blank($values->get($aspect['code'])?->value))
                ->pluck('name');

            if ($missing->isNotEmpty()) {
                $issues[] = $label.': aspek wajib '.$missing->join(', ', ' dan ').' belum diisi.';
            }

            if ($entry->needs_follow_up && blank($entry->follow_up)) {
                $issues[] = $label.': tindak lanjut belum diisi.';
            }
        }

        return $issues;
    }

    protected function completeLocked(MagangPenempatan $penempatan, MagangLembarPemantauan $lembar): MagangLembarPemantauan
    {
        $lembar->load('entries.nilai');
        $issues = $this->completionIssues($lembar);

        if ($issues !== []) {
            throw ValidationException::withMessages(['complete' => $issues]);
        }

        $lembar->update([
            'status' => MagangPemantauanStatus::Completed->value,
            'completed_at' => Carbon::now(),
            'completed_by' => Auth::id(),
        ]);

        $count = $lembar->entries->count();
        $this->history->record(
            $lembar->id,
            MagangPemantauanEvent::SheetCompleted,
            null,
            $penempatan->periodLabel().' · '.$penempatan->dateRange(),
            $count.' monitoring tercatat'.($lembar->needsFollowUp() ? ', terdapat catatan tindak lanjut' : '').'.',
        );

        $this->afterCommit(fn () => event(new MagangPemantauanCompleted($lembar->fresh())));

        return $lembar;
    }

    /**
     * Ambil lembar periode atau buat baru dengan snapshot aspek aktif. Harus dipanggil di dalam transaksi
     * setelah penempatan dikunci agar tidak terjadi dua lembar untuk satu periode.
     */
    protected function ensureSheet(MagangPenempatan $penempatan): MagangLembarPemantauan
    {
        $existing = $this->repository->lockLembarForPenempatan($penempatan->id);

        if ($existing) {
            return $existing;
        }

        $aspects = $this->snapshotAspects();

        if ($aspects === []) {
            throw ValidationException::withMessages([
                'penempatan' => 'Belum ada aspek pemantauan aktif. Tambahkan aspek pada Master Data › Aspek Pemantauan.',
            ]);
        }

        $lembar = MagangLembarPemantauan::query()->create([
            'penempatan_id' => $penempatan->id,
            'peserta_id' => $penempatan->peserta_id,
            'status' => MagangPemantauanStatus::NotAssessed->value,
            'aspects' => $aspects,
            'created_by' => Auth::id(),
        ]);

        $this->history->record(
            $lembar->id,
            MagangPemantauanEvent::SheetCreated,
            null,
            $penempatan->periodLabel().' · '.$penempatan->dateRange(),
            count($aspects).' aspek: '.collect($aspects)->pluck('name')->join(', ').'.',
        );

        return $lembar;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function snapshotAspects(): array
    {
        return $this->repository->activeAspects()
            ->map(fn (MonitoringAspect $aspect) => $aspect->toSnapshot())
            ->values()
            ->all();
    }

    protected function assertPlacementUsable(MagangPenempatan $penempatan): void
    {
        if ($penempatan->isCancelled()) {
            throw ValidationException::withMessages([
                'penempatan' => 'Penempatan periode ini sudah dibatalkan sehingga tidak dapat dipantau.',
            ]);
        }

        if ($penempatan->ci_id === null) {
            throw ValidationException::withMessages(['penempatan' => 'Penempatan belum memiliki Clinical Instructor (CI).']);
        }

        $this->assertAccess($penempatan, Auth::user());
    }

    protected function assertAccess(MagangPenempatan $penempatan, ?User $user): void
    {
        if ($user === null || ! $this->canAccess($penempatan->loadMissing('ci'), $user)) {
            throw ValidationException::withMessages([
                'penempatan' => 'Anda bukan Clinical Instructor pada penempatan ini.',
            ]);
        }
    }

    protected function assertSheetOpen(MagangLembarPemantauan $lembar): void
    {
        if ($lembar->isCompleted()) {
            throw ValidationException::withMessages([
                'complete' => 'Lembar pemantauan sudah diselesaikan dan terkunci.',
            ]);
        }
    }

    protected function parseDate(string $date): Carbon
    {
        try {
            return Carbon::createFromFormat('!Y-m-d', $date);
        } catch (\Throwable) {
            throw ValidationException::withMessages(['monitoring_date' => 'Format tanggal pemantauan tidak valid.']);
        }
    }

    protected function assertDateInPeriod(MagangPenempatan $penempatan, string $date): Carbon
    {
        $day = $this->parseDate($date);

        if ($day->gt(Carbon::today())) {
            throw ValidationException::withMessages(['monitoring_date' => 'Tanggal pemantauan tidak boleh melebihi hari ini.']);
        }

        if (! $penempatan->covers($day)) {
            $other = MagangPenempatan::query()
                ->where('peserta_id', $penempatan->peserta_id)
                ->whereKeyNot($penempatan->id)
                ->valid()
                ->coveringDate($day)
                ->with('ruangan')
                ->first();

            $message = 'Tanggal '.$day->translatedFormat('d F Y').' berada di luar '.$penempatan->periodLabel().' ('.$penempatan->dateRange().').';

            if ($other) {
                $message .= ' Tanggal tersebut termasuk '.$other->periodLabel().' ('.($other->ruangan?->name ?? '-').'); catat pada lembar periode tersebut.';
            }

            throw ValidationException::withMessages(['monitoring_date' => $message]);
        }

        return $day;
    }

    protected function assertUniqueDate(MagangLembarPemantauan $lembar, Carbon $day, ?string $ignoreId): void
    {
        $exists = MagangPemantauanEntry::query()
            ->where('lembar_id', $lembar->id)
            ->whereDate('monitoring_date', $day->toDateString())
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'monitoring_date' => 'Monitoring tanggal '.$day->translatedFormat('d F Y').' sudah dicatat. Ubah monitoring tersebut atau pilih tanggal lain.',
            ]);
        }
    }

    protected function assertEntryLimit(MagangLembarPemantauan $lembar): void
    {
        $max = config('diklat.magang.monitoring.max_entries_per_period');

        if ($max !== null && MagangPemantauanEntry::query()->where('lembar_id', $lembar->id)->count() >= (int) $max) {
            throw ValidationException::withMessages([
                'monitoring_date' => 'Jumlah monitoring per periode dibatasi '.$max.' kali.',
            ]);
        }
    }

    /**
     * Validasi nilai terhadap snapshot aspek lembar dan susun baris nilai.
     *
     * @return list<array<string, mixed>>
     */
    protected function validatedValues(MagangLembarPemantauan $lembar, MagangPemantauanEntryData $data, bool $requireAll): array
    {
        $errors = [];
        $rows = [];

        foreach ($lembar->aspectDefinitions() as $aspect) {
            $code = $aspect['code'];
            $value = $data->values[$code] ?? null;
            $key = "values.{$code}";

            if ($value !== null) {
                $error = match ($aspect['type']) {
                    MonitoringAssessmentType::YesNo => in_array($value, ['yes', 'no'], true) ? null : 'Pilih Ya atau Tidak.',
                    MonitoringAssessmentType::Numeric => $this->numericError($value, $aspect['min'], $aspect['max']),
                    MonitoringAssessmentType::Choice => in_array($value, $aspect['options'], true) ? null : 'Pilihan tidak valid.',
                    MonitoringAssessmentType::Note => mb_strlen($value) > 2000 ? 'Maksimal 2000 karakter.' : null,
                };

                if ($error) {
                    $errors[$key] = $aspect['name'].': '.$error;
                }
            } elseif ($requireAll && $aspect['required']) {
                $errors[$key] = $aspect['name'].' wajib diisi sebelum lembar diselesaikan.';
            }

            if ($aspect['type'] === MonitoringAssessmentType::Numeric && $value !== null && ! isset($errors[$key])) {
                $value = rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
            }

            $rows[] = [
                'aspek_id' => $aspect['aspek_id'],
                'aspect_code' => $code,
                'aspect_name' => $aspect['name'],
                'assessment_type' => $aspect['type']->value,
                'value' => $value,
                'notes' => $data->valueNotes[$code] ?? null,
                'sort_order' => $aspect['sort_order'],
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $rows;
    }

    protected function numericError(string $value, ?float $min, ?float $max): ?string
    {
        if (! is_numeric($value)) {
            return 'Harus berupa angka.';
        }

        $number = (float) $value;

        if (($min !== null && $number < $min) || ($max !== null && $number > $max)) {
            return 'Nilai harus antara '.($min ?? '-').' dan '.($max ?? '-').'.';
        }

        return null;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    protected function assertEntryContent(array $rows, MagangPemantauanEntryData $data): void
    {
        $hasValue = collect($rows)->contains(fn (array $row) => filled($row['value']));

        if (! $hasValue && blank($data->resultNotes)) {
            throw ValidationException::withMessages([
                'values' => 'Isi minimal satu aspek atau catatan hasil monitoring.',
            ]);
        }

        if ($data->needsFollowUp && blank($data->followUp)) {
            throw ValidationException::withMessages([
                'follow_up' => 'Tindak lanjut wajib diisi karena monitoring ditandai perlu tindak lanjut.',
            ]);
        }
    }

    /**
     * @return array<string, string>
     */
    protected function entrySnapshot(MagangPemantauanEntry $entry): array
    {
        $snapshot = [
            'Tanggal' => $entry->monitoring_date->translatedFormat('d F Y'),
        ];

        foreach ($entry->nilai as $nilai) {
            $snapshot[$nilai->aspect_name] = $nilai->displayValue();
        }

        return $snapshot + [
            'Catatan hasil' => $entry->result_notes ?? '—',
            'Perlu tindak lanjut' => $entry->needs_follow_up ? 'Ya' : 'Tidak',
            'Tindak lanjut' => $entry->follow_up ?? '—',
        ];
    }

    /**
     * @param  array<string, string>  $before
     * @param  array<string, string>  $after
     * @return array<string, array{from: string, to: string}>
     */
    protected function diffSnapshots(array $before, array $after): array
    {
        $changes = [];

        foreach ($after as $label => $value) {
            $old = $before[$label] ?? '—';

            if ($old !== $value) {
                $changes[$label] = ['from' => $old, 'to' => $value];
            }
        }

        return $changes;
    }

    protected function entryNotes(MagangPemantauanEntry $entry): string
    {
        $filled = $entry->nilai->filter(fn (MagangPemantauanNilai $nilai) => filled($nilai->value));
        $unmet = $filled->filter(fn (MagangPemantauanNilai $nilai) => $nilai->assessment_type === MonitoringAssessmentType::YesNo && $nilai->value === 'no');

        $note = $filled->count().' dari '.$entry->nilai->count().' aspek diisi';

        if ($unmet->isNotEmpty()) {
            $note .= '; belum terpenuhi: '.$unmet->pluck('aspect_name')->join(', ');
        }

        return $note.($entry->needs_follow_up ? '. Perlu tindak lanjut.' : '.');
    }
}
