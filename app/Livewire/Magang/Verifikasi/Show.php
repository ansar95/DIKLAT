<?php

namespace App\Livewire\Magang\Verifikasi;

use App\Actions\Magang\DecideMagangRegistrationAction;
use App\Actions\Magang\VerifyMagangItemAction;
use App\Http\Requests\Magang\DecideMagangRegistrationRequest;
use App\Http\Requests\Magang\VerifyMagangItemRequest;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Magang\MagangDokumenPeserta;
use App\Models\Magang\MagangPeserta;
use App\Services\Magang\MagangVerificationService;
use App\Support\Enums\MagangDataStatus;
use App\Support\Enums\MagangDokumenStatus;
use App\Support\Enums\MagangHistoryEvent;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Verifikasi Pendaftaran Magang')]
class Show extends Component
{
    use InteractsWithToast;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $title = 'Verifikasi Pendaftaran Magang';

    public string $pesertaId;

    public bool $showItemDrawer = false;

    public string $itemTarget = '';

    public ?string $itemId = null;

    public string $itemLabel = '';

    public string $itemStatus = '';

    public string $itemNotes = '';

    public bool $showDecisionDrawer = false;

    public string $decision = '';

    public string $decisionNotes = '';

    public function mount(string $peserta, MagangVerificationService $service): void
    {
        $record = $service->find($peserta);
        Gate::authorize('viewVerification', MagangPeserta::class);
        Gate::authorize('view', $record);

        $this->pesertaId = $record->id;
    }

    public function openDataDecision(string $status): void
    {
        $this->authorizeVerify();

        if (! MagangDataStatus::tryFrom($status)) {
            return;
        }

        $this->openItem(VerifyMagangItemAction::TARGET_DATA, $this->pesertaId, 'Data Peserta', $status);
    }

    public function openDocumentDecision(string $dokumenId, string $status): void
    {
        $this->authorizeVerify();

        $dokumen = MagangDokumenPeserta::query()
            ->with('persyaratan')
            ->where('peserta_id', $this->pesertaId)
            ->findOrFail($dokumenId);

        if (! MagangDokumenStatus::tryFrom($status)) {
            return;
        }

        $this->openItem(VerifyMagangItemAction::TARGET_DOCUMENT, $dokumen->id, $dokumen->persyaratan?->name ?? 'Dokumen', $status);
    }

    public function closeItemDrawer(): void
    {
        $this->showItemDrawer = false;
        $this->reset('itemTarget', 'itemId', 'itemLabel', 'itemStatus', 'itemNotes');
        $this->resetValidation();
    }

    public function submitItemDecision(VerifyMagangItemAction $action): void
    {
        $this->authorizeVerify();

        if ($this->itemTarget === VerifyMagangItemAction::TARGET_DOCUMENT) {
            MagangDokumenPeserta::query()->where('peserta_id', $this->pesertaId)->findOrFail($this->itemId);
        }

        $validated = $this->validateFormRequest(VerifyMagangItemRequest::class, [
            'target' => $this->itemTarget,
            'status' => $this->itemStatus,
            'notes' => $this->itemNotes,
        ]);

        $action->execute($this->itemTarget, (string) $this->itemId, $validated);

        $label = $this->itemLabel;
        $this->closeItemDrawer();
        $this->toastSuccess('Verifikasi "'.$label.'" disimpan.');
    }

    public function openDecision(string $decision): void
    {
        $ability = $this->decisionAbility($decision);

        if (! $ability) {
            return;
        }

        Gate::authorize($ability, $this->peserta());

        $this->decision = $decision;
        $this->decisionNotes = '';
        $this->resetValidation();
        $this->showDecisionDrawer = true;
    }

    public function closeDecision(): void
    {
        $this->showDecisionDrawer = false;
        $this->reset('decision', 'decisionNotes');
        $this->resetValidation();
    }

    public function submitDecision(DecideMagangRegistrationAction $action): void
    {
        $ability = $this->decisionAbility($this->decision);
        abort_unless($ability !== null, 422);
        Gate::authorize($ability, $this->peserta());

        $validated = $this->validateFormRequest(DecideMagangRegistrationRequest::class, [
            'status' => $this->decision,
            'notes' => $this->decisionNotes,
        ]);

        $record = $action->execute($this->pesertaId, $validated);

        $this->closeDecision();
        $this->toastSuccess('Status pendaftaran diperbarui menjadi "'.$record->status->label().'".');
    }

    public function render(MagangVerificationService $service)
    {
        $record = $service->find($this->pesertaId);
        $requirements = $service->requirements();
        $checklist = $service->checklist($record, $requirements);
        $verifiable = $record->status?->isVerifiable() === true;
        $hasRejectedDocument = $checklist->contains(fn ($item) => $item['status'] === MagangDokumenStatus::Rejected);
        $verificationEvents = [
            MagangHistoryEvent::DataVerified,
            MagangHistoryEvent::DocumentVerified,
            MagangHistoryEvent::RevisionRequested,
            MagangHistoryEvent::Resubmitted,
            MagangHistoryEvent::Approved,
            MagangHistoryEvent::Rejected,
            MagangHistoryEvent::StatusChanged,
        ];

        return view('livewire.magang.verifikasi.show', [
            'record' => $record,
            'checklist' => $checklist,
            'readiness' => $service->readiness($record, $checklist),
            'revisionItems' => $service->revisionItems($record, $checklist),
            'verifiable' => $verifiable,
            'hasRejectedDocument' => $hasRejectedDocument,
            'verificationHistories' => $record->histories->filter(fn ($history) => in_array($history->event, $verificationEvents, true))->sortByDesc('occurred_at')->values(),
            'timeline' => $this->timeline($record),
            'approvedCount' => $checklist->filter(fn ($item) => $item['status'] === MagangDokumenStatus::Approved)->count(),
            'dataStatuses' => MagangDataStatus::class,
            'documentStatuses' => MagangDokumenStatus::class,
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function openItem(string $target, string $id, string $label, string $status): void
    {
        $this->resetValidation();
        $this->itemTarget = $target;
        $this->itemId = $id;
        $this->itemLabel = $label;
        $this->itemStatus = $status;
        $this->itemNotes = '';
        $this->showItemDrawer = true;
    }

    protected function authorizeVerify(): void
    {
        Gate::authorize('verify', $this->peserta());
    }

    protected function decisionAbility(string $decision): ?string
    {
        return match ($decision) {
            DecideMagangRegistrationAction::APPROVE => 'approveRegistration',
            DecideMagangRegistrationAction::REVISION => 'requestRevision',
            DecideMagangRegistrationAction::REJECT => 'rejectRegistration',
            default => null,
        };
    }

    protected function peserta(): MagangPeserta
    {
        return MagangPeserta::query()->findOrFail($this->pesertaId);
    }

    /**
     * @return list<array{title: string, time: string, description: string, status: string}>
     */
    protected function timeline(MagangPeserta $record): array
    {
        return $record->histories
            ->map(function ($history) {
                $status = $history->newStatusLabel();
                $description = collect([
                    $history->subject,
                    $status ? 'Status: '.$status : null,
                    $history->notes ? 'Catatan: '.str($history->notes)->squish()->limit(160) : null,
                    'Oleh: '.($history->actor?->name ?? 'Sistem'),
                ])->filter()->implode(' · ');

                return [
                    'title' => $history->event->label(),
                    'time' => $history->occurred_at?->translatedFormat('d M Y H:i') ?? '',
                    'description' => $description,
                    'status' => $history->event->timelineStatus(),
                ];
            })
            ->values()
            ->all();
    }
}
