<?php

namespace App\Models\Magang;

use App\Models\BaseModel;
use App\Models\Master\EducationLevel;
use App\Models\Master\Major;
use App\Models\Master\StudyProgram;
use App\Models\User;
use App\Support\Enums\Gender;
use App\Support\Enums\MagangDataStatus;
use App\Support\Enums\MagangDokumenStatus;
use App\Support\Enums\MagangKehadiranStatus;
use App\Support\Enums\MagangOrientasiStatus;
use App\Support\Enums\MagangPenempatanStatus;
use App\Support\Enums\MagangPenilaianAkhirStatus;
use App\Support\Enums\MagangPesertaOrientasiStatus;
use App\Support\Enums\MagangPesertaStatus;
use App\Support\Enums\MagangTagihanStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class MagangPeserta extends BaseModel
{
    protected $table = 'magang_peserta';

    protected $fillable = [
        'surat_masuk_id',
        'registration_number',
        'full_name',
        'nim',
        'birth_place',
        'birth_date',
        'gender',
        'address',
        'phone',
        'email',
        'education_level_id',
        'study_program_id',
        'major_id',
        'status',
        'data_status',
        'data_notes',
        'verification_notes',
        'submitted_at',
        'verified_by',
        'verified_at',
        'orientation_status',
        'orientation_completed_at',
        'internship_start_date',
        'internship_end_date',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'gender' => Gender::class,
            'status' => MagangPesertaStatus::class,
            'data_status' => MagangDataStatus::class,
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
            'orientation_status' => MagangPesertaOrientasiStatus::class,
            'orientation_completed_at' => 'datetime',
            'internship_start_date' => 'date',
            'internship_end_date' => 'date',
        ];
    }

    public function histories(): HasMany
    {
        return $this->hasMany(MagangVerifikasiHistory::class, 'peserta_id')
            ->orderBy('occurred_at')
            ->orderBy('created_at');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function dataStatusOrPending(): MagangDataStatus
    {
        return $this->data_status ?? MagangDataStatus::Pending;
    }

    /**
     * Data pribadi boleh diubah: sebelum diverifikasi (dan belum dinyatakan sesuai),
     * atau saat revisi bila data memang diminta diperbaiki.
     */
    public function canEditData(): bool
    {
        return match ($this->status) {
            MagangPesertaStatus::AwaitingVerification => $this->dataStatusOrPending() !== MagangDataStatus::Approved,
            MagangPesertaStatus::RevisionRequired => $this->dataStatusOrPending() === MagangDataStatus::RevisionRequired,
            default => false,
        };
    }

    /**
     * Dokumen yang sudah disetujui/ditolak tidak boleh diganti; saat revisi hanya
     * dokumen yang diminta revisi (atau yang belum ada) yang boleh diunggah.
     */
    public function canReplaceDocument(?MagangDokumenPeserta $current): bool
    {
        $status = $current?->statusOrPending();

        return match ($this->status) {
            MagangPesertaStatus::AwaitingVerification => $current === null
                || in_array($status, [MagangDokumenStatus::Pending, MagangDokumenStatus::RevisionRequired], true),
            MagangPesertaStatus::RevisionRequired => $current === null || $status === MagangDokumenStatus::RevisionRequired,
            default => false,
        };
    }

    public function isLockedForRegistrationEdit(): bool
    {
        return $this->status !== null && $this->status !== MagangPesertaStatus::AwaitingVerification;
    }

    public function suratMasuk(): BelongsTo
    {
        return $this->belongsTo(MagangSuratMasuk::class, 'surat_masuk_id');
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(MagangDokumenPeserta::class, 'peserta_id')->orderByDesc('version');
    }

    public function dokumenAktif(): HasMany
    {
        return $this->hasMany(MagangDokumenPeserta::class, 'peserta_id')->where('is_current', true);
    }

    public function tagihan(): HasMany
    {
        return $this->hasMany(MagangTagihan::class, 'peserta_id')->orderByDesc('issued_at');
    }

    /**
     * Tagihan yang berlaku (bukan dibatalkan). Hanya satu per peserta, dijaga di service.
     */
    public function tagihanAktif(): HasOne
    {
        return $this->hasOne(MagangTagihan::class, 'peserta_id')
            ->where('magang_tagihan.status', '!=', MagangTagihanStatus::Cancelled->value)
            ->latest('issued_at');
    }

    public function isTariffDetermined(): bool
    {
        return $this->tagihanAktif !== null;
    }

    /**
     * Syarat administrasi orientasi terpenuhi: lolos verifikasi dan tagihan lunas.
     */
    public function isReadyForOrientation(): bool
    {
        return $this->status === MagangPesertaStatus::Verified
            && $this->tagihanAktif?->status === MagangTagihanStatus::Paid;
    }

    public function orientationStatus(): MagangPesertaOrientasiStatus
    {
        return $this->orientation_status ?? MagangPesertaOrientasiStatus::NotScheduled;
    }

    /**
     * Boleh ditambahkan ke jadwal orientasi: syarat terpenuhi dan belum terjadwal/selesai.
     */
    public function canBeScheduledForOrientation(): bool
    {
        return $this->isReadyForOrientation() && $this->orientationStatus()->isSchedulable();
    }

    public function isOrientationCompleted(): bool
    {
        return $this->orientationStatus() === MagangPesertaOrientasiStatus::Completed;
    }

    /**
     * Status SIAP DITEMPATKAN untuk tahap penempatan magang berikutnya.
     */
    public function isReadyForPlacement(): bool
    {
        return $this->isOrientationCompleted();
    }

    public function scopeReadyForPlacement(Builder $query): Builder
    {
        return $query->where('orientation_status', MagangPesertaOrientasiStatus::Completed->value);
    }

    /**
     * Seluruh keikutsertaan orientasi (termasuk yang dikeluarkan/dipindahkan).
     */
    public function orientasiPeserta(): HasMany
    {
        return $this->hasMany(MagangOrientasiPeserta::class, 'peserta_id')->latest('created_at');
    }

    public function orientasi(): BelongsToMany
    {
        return $this->belongsToMany(MagangOrientasi::class, 'magang_orientasi_peserta', 'peserta_id', 'orientasi_id')
            ->wherePivotNull('removed_at')
            ->wherePivotNull('deleted_at')
            ->withPivot(['id', 'attendance_status', 'attended_at', 'notes'])
            ->withTimestamps();
    }

    /**
     * Keikutsertaan orientasi yang paling relevan untuk ditampilkan: jadwal aktif, lalu orientasi
     * selesai dengan kehadiran Hadir, lalu keikutsertaan terakhir. Membutuhkan relasi orientasiPeserta.orientasi.
     */
    public function currentOrientasiPeserta(): ?MagangOrientasiPeserta
    {
        $rows = $this->orientasiPeserta->filter(fn (MagangOrientasiPeserta $row) => $row->isActive() && $row->orientasi);

        return $rows->first(fn (MagangOrientasiPeserta $row) => $row->orientasi->isActive())
            ?? $rows->first(fn (MagangOrientasiPeserta $row) => $row->orientasi->status === MagangOrientasiStatus::Completed
                && $row->attendance() === MagangKehadiranStatus::Present)
            ?? $rows->sortByDesc(fn (MagangOrientasiPeserta $row) => $row->orientasi->date?->format('Y-m-d').$row->orientasi->startTime())->first();
    }

    public function hasInternshipPeriod(): bool
    {
        return $this->internship_start_date !== null && $this->internship_end_date !== null;
    }

    public function internshipPeriodLabel(): string
    {
        return $this->hasInternshipPeriod()
            ? MagangPenempatan::formatRange($this->internship_start_date, $this->internship_end_date)
            : 'Belum ditentukan';
    }

    /**
     * Seluruh periode penempatan (termasuk yang dibatalkan) berurutan berdasarkan tanggal.
     */
    public function penempatan(): HasMany
    {
        return $this->hasMany(MagangPenempatan::class, 'peserta_id')
            ->orderBy('start_date')
            ->orderBy('created_at');
    }

    /**
     * Lembar pemantauan seluruh periode; sumber data penilaian akhir pada modul berikutnya.
     */
    public function lembarPemantauan(): HasMany
    {
        return $this->hasMany(MagangLembarPemantauan::class, 'peserta_id');
    }

    public function penilaianAkhir(): HasOne
    {
        return $this->hasOne(MagangPenilaianAkhir::class, 'peserta_id');
    }

    /**
     * Penilaian akhir sudah difinalisasi; syarat masuk tahap Seminar / Surat Keterangan Selesai.
     * Membutuhkan relasi penilaianAkhir.
     */
    public function hasCompletedFinalAssessment(): bool
    {
        return $this->penilaianAkhir?->isFinal() === true;
    }

    public function scopeFinalAssessmentCompleted(Builder $query): Builder
    {
        return $query->whereHas('penilaianAkhir', fn (Builder $penilaian) => $penilaian->where('status', MagangPenilaianAkhirStatus::Completed->value));
    }

    /**
     * Seluruh pilihan/pengajuan seminar, termasuk yang sudah tidak berlaku (mis. ditolak lalu diajukan baru).
     */
    public function seminarPengajuan(): HasMany
    {
        return $this->hasMany(MagangSeminarPengajuan::class, 'peserta_id')->latest('created_at');
    }

    /**
     * Pilihan/pengajuan seminar yang berlaku; null bila peserta belum memilih.
     */
    public function seminarAktif(): HasOne
    {
        return $this->hasOne(MagangSeminarPengajuan::class, 'peserta_id')->where('magang_seminar_pengajuan.is_current', true);
    }

    /**
     * Seluruh Surat Keterangan Selesai Magang, termasuk yang dibatalkan/diterbitkan ulang.
     */
    public function suratSelesai(): HasMany
    {
        return $this->hasMany(MagangSuratSelesai::class, 'magang_peserta_id')->orderByDesc('version')->latest('created_at');
    }

    /**
     * Surat Keterangan Selesai yang berlaku (draft/siap/terbit); paling banyak satu per peserta.
     */
    public function suratSelesaiAktif(): HasOne
    {
        return $this->hasOne(MagangSuratSelesai::class, 'magang_peserta_id')->whereNotNull('magang_surat_selesai.active_key');
    }

    public function seminarJadwalPeserta(): HasMany
    {
        return $this->hasMany(MagangSeminarJadwalPeserta::class, 'peserta_id')->latest('created_at');
    }

    public function penempatanHistories(): HasMany
    {
        return $this->hasMany(MagangPenempatanHistory::class, 'peserta_id')
            ->orderBy('occurred_at')
            ->orderBy('created_at');
    }

    /**
     * Penempatan yang berlaku pada tanggal tertentu: periode, ruangan, dan CI untuk Lembar Pemantauan.
     */
    public function placementOn(Carbon|string|null $date = null): ?MagangPenempatan
    {
        return $this->penempatan()
            ->valid()
            ->coveringDate($date ?? Carbon::today())
            ->with(['ruangan', 'ci'])
            ->first();
    }

    /**
     * Penempatan aktif hari ini dari relasi penempatan yang sudah dimuat.
     */
    public function currentPenempatan(): ?MagangPenempatan
    {
        return $this->penempatan->first(fn (MagangPenempatan $item) => $item->effectiveStatus() === MagangPenempatanStatus::Active);
    }

    public function nextPenempatan(): ?MagangPenempatan
    {
        return $this->penempatan->first(fn (MagangPenempatan $item) => $item->effectiveStatus() === MagangPenempatanStatus::Scheduled);
    }

    /**
     * Status penempatan peserta untuk daftar. Membutuhkan relasi penempatan.
     *
     * @return array{label: string, color: string, valid_count: int, needs_next: bool}
     */
    public function placementSummary(): array
    {
        $valid = $this->penempatan->reject(fn (MagangPenempatan $item) => $item->isCancelled());
        $statuses = $valid->map(fn (MagangPenempatan $item) => $item->effectiveStatus());
        $lastEnd = $valid->max(fn (MagangPenempatan $item) => $item->end_date->toDateString());
        $needsNext = $valid->isNotEmpty()
            && ! $statuses->contains(MagangPenempatanStatus::Scheduled)
            && $this->internship_end_date !== null
            && $lastEnd < $this->internship_end_date->toDateString();

        [$label, $color] = match (true) {
            $statuses->contains(MagangPenempatanStatus::Active) => ['Aktif', 'success'],
            $statuses->contains(MagangPenempatanStatus::Scheduled) => ['Terjadwal', 'info'],
            $statuses->isNotEmpty() => ['Selesai', 'gray'],
            default => ['Belum Ditempatkan', 'warning'],
        };

        return ['label' => $label, 'color' => $color, 'valid_count' => $valid->count(), 'needs_next' => $needsNext];
    }

    /**
     * Ringkasan posisi peserta: pendaftaran, tarif, tagihan, pembayaran, orientasi, dan tahap selanjutnya.
     * Membutuhkan relasi tagihanAktif.
     *
     * @return array{registration: array{label: string, color: string}, tariff: array{label: string, color: string}, invoice: ?MagangTagihan, payment: array{label: string, color: string}, orientation: array{label: string, color: string}, next: array{label: string, color: string, ready: bool, placement_ready: bool}}
     */
    public function progressSummary(): array
    {
        $tagihan = $this->tagihanAktif;
        $verified = $this->status === MagangPesertaStatus::Verified;

        $tariff = match (true) {
            $tagihan !== null => ['label' => 'Sudah Ditetapkan', 'color' => 'success'],
            $verified => ['label' => 'Belum Ditetapkan', 'color' => 'warning'],
            default => ['label' => '—', 'color' => 'gray'],
        };

        $payment = $tagihan
            ? ['label' => $tagihan->status->label(), 'color' => $tagihan->status->color()]
            : ['label' => '—', 'color' => 'gray'];

        $next = match (true) {
            $this->status === MagangPesertaStatus::Rejected => ['label' => 'Pendaftaran ditolak', 'color' => 'danger'],
            $this->status === MagangPesertaStatus::RevisionRequired => ['label' => 'Menunggu perbaikan pendaftaran', 'color' => 'warning'],
            $this->status === MagangPesertaStatus::AwaitingVerification => ['label' => 'Menunggu verifikasi pendaftaran', 'color' => 'gray'],
            ! $verified => ['label' => $this->status?->label() ?? '—', 'color' => $this->status?->color() ?? 'gray'],
            $tagihan === null => ['label' => 'Menunggu penetapan tarif', 'color' => 'warning'],
            default => match ($tagihan->status) {
                MagangTagihanStatus::Paid => match ($this->orientationStatus()) {
                    MagangPesertaOrientasiStatus::Scheduled => ['label' => 'Terjadwal orientasi', 'color' => 'info'],
                    MagangPesertaOrientasiStatus::Absent => ['label' => 'Tidak hadir orientasi — perlu dijadwalkan ulang', 'color' => 'warning'],
                    MagangPesertaOrientasiStatus::Completed => ['label' => 'Siap Ditempatkan', 'color' => 'success'],
                    default => ['label' => 'Siap Dijadwalkan Orientasi', 'color' => 'success'],
                },
                MagangTagihanStatus::AwaitingVerification => ['label' => 'Menunggu verifikasi pembayaran', 'color' => 'info'],
                MagangTagihanStatus::RevisionRequired => ['label' => 'Perbaikan bukti pembayaran', 'color' => 'warning'],
                MagangTagihanStatus::Rejected => ['label' => 'Pembayaran ditolak — unggah ulang bukti', 'color' => 'danger'],
                default => ['label' => 'Menunggu pembayaran', 'color' => 'warning'],
            },
        };

        return [
            'registration' => ['label' => $this->status?->label() ?? '—', 'color' => $this->status?->color() ?? 'gray'],
            'tariff' => $tariff,
            'invoice' => $tagihan,
            'payment' => $payment,
            'orientation' => $this->isReadyForOrientation() || $this->orientationStatus() !== MagangPesertaOrientasiStatus::NotScheduled
                ? ['label' => $this->orientationStatus()->label(), 'color' => $this->orientationStatus()->color()]
                : ['label' => '—', 'color' => 'gray'],
            'next' => $next + [
                'ready' => $this->isReadyForOrientation() && $this->orientationStatus() === MagangPesertaOrientasiStatus::NotScheduled,
                'placement_ready' => $this->isReadyForPlacement(),
            ],
        ];
    }

    public function educationLevel(): BelongsTo
    {
        return $this->belongsTo(EducationLevel::class);
    }

    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }

    public function major(): BelongsTo
    {
        return $this->belongsTo(Major::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $builder) use ($term) {
            $builder->where('full_name', 'like', "%{$term}%")
                ->orWhere('nim', 'like', "%{$term}%")
                ->orWhere('registration_number', 'like', "%{$term}%")
                ->orWhereHas('suratMasuk', fn (Builder $surat) => $surat
                    ->where('letter_number', 'like', "%{$term}%")
                    ->orWhereHas('campus', fn (Builder $campus) => $campus->where('name', 'like', "%{$term}%")));
        });
    }
}
