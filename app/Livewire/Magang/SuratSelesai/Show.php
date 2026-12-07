<?php

namespace App\Livewire\Magang\SuratSelesai;

use App\Actions\Magang\CancelMagangSuratSelesaiAction;
use App\Actions\Magang\IssueMagangSuratSelesaiAction;
use App\Actions\Magang\ReissueMagangSuratSelesaiAction;
use App\Actions\Magang\SaveMagangSuratSelesaiDraftAction;
use App\Http\Requests\Magang\CancelMagangSuratSelesaiRequest;
use App\Http\Requests\Magang\IssueMagangSuratSelesaiRequest;
use App\Http\Requests\Magang\ReissueMagangSuratSelesaiRequest;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Magang\MagangSuratSelesai;
use App\Models\Magang\MagangSuratSelesaiHistory;
use App\Services\Magang\MagangCompletionEligibilityService;
use App\Services\Magang\MagangSeminarService;
use App\Services\Magang\MagangSuratSelesaiRenderer;
use App\Services\Magang\MagangSuratSelesaiService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Layout('components.layouts.app')]
#[Title('Surat Keterangan Selesai Magang')]
class Show extends Component
{
    use InteractsWithToast;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $pesertaId;

    public string $penandatangan_id = '';

    public bool $previewOpen = false;

    public string $previewHtml = '';

    public bool $confirmOpen = false;

    public bool $reissueOpen = false;

    public bool $cancelOpen = false;

    public string $reason = '';

    public string $targetUuid = '';

    public function mount(string $peserta, MagangSuratSelesaiService $service): void
    {
        Gate::authorize('viewAny', MagangSuratSelesai::class);

        $record = $service->findPeserta($peserta);
        $this->pesertaId = $record->id;
        $this->penandatangan_id = (string) ($record->suratSelesaiAktif?->penandatangan_id
            ?? $service->signatoryOptions()->first()?->id
            ?? '');
    }

    public function saveDraft(SaveMagangSuratSelesaiDraftAction $action): void
    {
        Gate::authorize('create', MagangSuratSelesai::class);
        $validated = $this->validateFormRequest(IssueMagangSuratSelesaiRequest::class, ['penandatangan_id' => $this->penandatangan_id]);

        $surat = $action->execute($this->pesertaId, $validated['penandatangan_id']);

        $this->toastSuccess('Draft surat disimpan', 'Status: '.$surat->status->label().'.');
    }

    public function openPreview(MagangSuratSelesaiService $service): void
    {
        Gate::authorize('create', MagangSuratSelesai::class);
        $validated = $this->validateFormRequest(IssueMagangSuratSelesaiRequest::class, ['penandatangan_id' => $this->penandatangan_id]);

        $this->previewHtml = $service->preview($this->pesertaId, $validated['penandatangan_id'])['html'];
        $this->previewOpen = true;
    }

    public function closePreview(): void
    {
        $this->previewOpen = false;
    }

    public function openConfirm(MagangSuratSelesaiService $service): void
    {
        Gate::authorize('issue', MagangSuratSelesai::class);
        $this->validateFormRequest(IssueMagangSuratSelesaiRequest::class, ['penandatangan_id' => $this->penandatangan_id]);

        $check = $service->eligibility($service->findPeserta($this->pesertaId));

        if (! $check['eligible']) {
            $this->toastError(MagangSuratSelesaiService::MSG_NOT_ELIGIBLE, $check['reason']);

            return;
        }

        $this->previewOpen = false;
        $this->confirmOpen = true;
    }

    public function closeConfirm(): void
    {
        $this->confirmOpen = false;
    }

    public function issue(IssueMagangSuratSelesaiAction $action, MagangSuratSelesaiService $service): void
    {
        Gate::authorize('issue', MagangSuratSelesai::class);
        $validated = $this->validateFormRequest(IssueMagangSuratSelesaiRequest::class, ['penandatangan_id' => $this->penandatangan_id]);

        $surat = $this->guard(fn () => $action->execute($this->pesertaId, $validated['penandatangan_id']));

        if (! $surat) {
            $this->confirmOpen = false;

            return;
        }

        $this->confirmOpen = false;
        $this->toastSuccess('Surat Keterangan Selesai Magang diterbitkan', 'Nomor '.$surat->nomor_surat.'.');
        $this->warnEmail($service->lastEmailStatus());
    }

    public function openReissue(string $uuid): void
    {
        Gate::authorize('reissue', MagangSuratSelesai::class);
        $this->resetErrorBag();
        $this->targetUuid = $uuid;
        $this->reason = '';
        $this->reissueOpen = true;
    }

    public function closeReissue(): void
    {
        $this->reissueOpen = false;
    }

    public function reissue(ReissueMagangSuratSelesaiAction $action, MagangSuratSelesaiService $service): void
    {
        Gate::authorize('reissue', $service->findByUuid($this->targetUuid));
        $validated = $this->validateFormRequest(ReissueMagangSuratSelesaiRequest::class, [
            'penandatangan_id' => $this->penandatangan_id,
            'reason' => $this->reason,
        ]);

        $surat = $this->guard(fn () => $action->execute($this->targetUuid, $validated['penandatangan_id'], $validated['reason']));

        if (! $surat) {
            return;
        }

        $this->reissueOpen = false;
        $this->reason = '';
        $this->toastSuccess('Surat diterbitkan ulang', 'Nomor baru '.$surat->nomor_surat.' (versi '.$surat->version.'). Surat lama tetap tersimpan.');
        $this->warnEmail($service->lastEmailStatus());
    }

    public function openCancel(string $uuid): void
    {
        Gate::authorize('cancel', MagangSuratSelesai::class);
        $this->resetErrorBag();
        $this->targetUuid = $uuid;
        $this->reason = '';
        $this->cancelOpen = true;
    }

    public function closeCancel(): void
    {
        $this->cancelOpen = false;
    }

    public function cancel(CancelMagangSuratSelesaiAction $action, MagangSuratSelesaiService $service): void
    {
        Gate::authorize('cancel', $service->findByUuid($this->targetUuid));
        $validated = $this->validateFormRequest(CancelMagangSuratSelesaiRequest::class, ['reason' => $this->reason]);

        $surat = $this->guard(fn () => $action->execute($this->targetUuid, $validated['reason']));

        if (! $surat) {
            return;
        }

        $this->cancelOpen = false;
        $this->reason = '';
        $this->toastSuccess('Surat dibatalkan', $surat->nomor_surat ? 'Nomor '.$surat->nomor_surat.' tidak lagi berlaku.' : 'Draft surat dibatalkan.');
    }

    public function resendEmail(string $uuid, MagangSuratSelesaiService $service): void
    {
        Gate::authorize('issue', MagangSuratSelesai::class);

        $status = $this->guard(fn () => $service->resendEmail($uuid) ?? 'skipped');

        if ($status === 'sent') {
            $this->toastSuccess('Email surat dikirim ulang.');
        } elseif ($status) {
            $this->warnEmail($status);
        }
    }

    public function render(MagangSuratSelesaiService $service, MagangSeminarService $seminarService, MagangSuratSelesaiRenderer $renderer)
    {
        $peserta = $service->findPeserta($this->pesertaId);
        $check = $service->eligibility($peserta);
        $active = $peserta->suratSelesaiAktif;
        $letters = $peserta->suratSelesai;
        $template = $service->activeTemplate();
        $display = app(MagangCompletionEligibilityService::class)->displayStatus($check['eligible'], $active, $letters->first());
        $histories = MagangSuratSelesaiHistory::query()
            ->with(['actor:id,name', 'surat:id,nomor_surat,version'])
            ->where('peserta_id', $peserta->id)
            ->orderByDesc('occurred_at')
            ->limit(100)
            ->get();

        return view('livewire.magang.surat-selesai.show', [
            'peserta' => $peserta,
            'check' => $check,
            'active' => $active,
            'letters' => $letters,
            'template' => $template,
            'signatories' => $service->signatoryOptions(),
            'display' => $display,
            'period' => $renderer->period($peserta),
            'seminar' => $seminarService->card($peserta),
            'histories' => $histories,
            'timeline' => $this->timeline($active ?? $letters->first(), $histories),
        ])->layout('components.layouts.app', ['title' => 'Surat Selesai Magang · '.$peserta->full_name]);
    }

    /**
     * Alur: Dibuat → Template dipilih → Preview → Diterbitkan → PDF dibuat → Diunduh → Dikirim → Diverifikasi → Penerbitan ulang.
     *
     * @param  Collection<int, MagangSuratSelesaiHistory>  $histories
     * @return list<array{title: string, description: string, time: ?string, status: string}>
     */
    protected function timeline(?MagangSuratSelesai $surat, $histories): array
    {
        $steps = [
            'created' => 'Dibuat',
            'template_selected' => 'Template dipilih',
            'previewed' => 'Preview',
            'issued' => 'Diterbitkan',
            'pdf_generated' => 'PDF dibuat',
            'downloaded' => 'Diunduh',
            'emailed' => 'Dikirim',
            'verified' => 'Diverifikasi',
            'reissued' => 'Penerbitan ulang',
        ];

        $relevant = $surat
            ? $histories->filter(fn (MagangSuratSelesaiHistory $h) => $h->surat_id === $surat->id || ($h->surat_id === null && $h->event->value === 'previewed'))
            : $histories->where('event.value', 'previewed');

        $items = [];
        $currentAssigned = false;

        foreach ($steps as $event => $title) {
            $last = $relevant->first(fn (MagangSuratSelesaiHistory $h) => $h->event->value === $event);

            if ($last) {
                $status = 'completed';
            } elseif (! $currentAssigned && $event !== 'reissued') {
                $status = 'current';
                $currentAssigned = true;
            } else {
                $status = 'pending';
            }

            $items[] = [
                'title' => $title,
                'description' => $last ? trim(($last->subject ?? '').($last->actor ? ' · '.$last->actor->name : '')) : '—',
                'time' => $last?->occurred_at?->translatedFormat('d M Y H:i'),
                'status' => $status,
            ];
        }

        return $items;
    }

    /**
     * Jalankan aksi; pesan validasi ditampilkan apa adanya, error teknis disamarkan.
     */
    protected function guard(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (ValidationException $e) {
            $this->toastError(collect($e->errors())->flatten()->first() ?? MagangSuratSelesaiService::MSG_NOT_ELIGIBLE,
                collect($e->errors())->flatten()->skip(1)->first());

            throw $e;
        } catch (Throwable $e) {
            report($e);
            $this->toastError('Proses belum dapat diselesaikan. Silakan coba kembali atau hubungi administrator.');

            return null;
        }
    }

    protected function warnEmail(?string $status): void
    {
        match ($status) {
            'failed' => $this->toastWarning('Email belum terkirim', 'Surat tetap diterbitkan. Pengiriman email gagal dan telah dicatat; silakan kirim ulang atau unduh PDF.'),
            'skipped' => $this->toastWarning('Email tidak dikirim', 'Peserta/akun portal tidak memiliki alamat email atau template email nonaktif.'),
            default => null,
        };
    }
}
