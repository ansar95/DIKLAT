<?php

namespace App\Livewire\Magang\Penempatan;

use App\Actions\Magang\CancelMagangPenempatanAction;
use App\Actions\Magang\CreateMagangPenempatanAction;
use App\Actions\Magang\SetMagangInternshipPeriodAction;
use App\Actions\Magang\UpdateMagangPenempatanAction;
use App\DTOs\Magang\MagangPenempatanData;
use App\Http\Requests\Magang\CancelMagangPenempatanRequest;
use App\Http\Requests\Magang\SaveMagangPenempatanRequest;
use App\Http\Requests\Magang\SetMagangInternshipPeriodRequest;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Magang\MagangPenempatan;
use App\Models\Magang\MagangPenempatanHistory;
use App\Models\Magang\MagangPeserta;
use App\Services\Magang\MagangPenempatanService;
use App\Support\Enums\MagangPenempatanStatus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Detail Penempatan Magang')]
class Show extends Component
{
    use InteractsWithToast;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $pesertaId;

    public bool $showForm = false;

    public ?string $editingId = null;

    public string $start_date = '';

    public string $end_date = '';

    public string $ruangan_id = '';

    public string $ci_id = '';

    public string $notes = '';

    public string $change_note = '';

    public bool $showCancel = false;

    public ?string $cancellingId = null;

    public string $cancel_reason = '';

    public bool $showInternship = false;

    public string $internship_start_date = '';

    public string $internship_end_date = '';

    public string $internship_note = '';

    public function mount(MagangPeserta $peserta): void
    {
        Gate::authorize('viewAny', MagangPenempatan::class);

        $this->pesertaId = $peserta->id;
    }

    public function openCreate(MagangPenempatanService $service): void
    {
        Gate::authorize('create', MagangPenempatan::class);

        $peserta = $service->findPeserta($this->pesertaId);

        if ($reason = $service->eligibilityReason($peserta)) {
            $this->toastWarning($reason);

            return;
        }

        $this->resetForm();
        $this->start_date = $service->suggestedStart($peserta) ?? '';
        $this->showForm = true;
    }

    public function openEdit(string $id): void
    {
        $penempatan = $this->findPenempatan($id);
        Gate::authorize('update', $penempatan);

        if (! $penempatan->isEditable()) {
            $this->toastWarning('Penempatan berstatus '.$penempatan->effectiveStatus()->label().' tidak dapat diubah.');

            return;
        }

        $this->resetForm();
        $this->editingId = $penempatan->id;
        $this->start_date = $penempatan->start_date->toDateString();
        $this->end_date = $penempatan->end_date->toDateString();
        $this->ruangan_id = $penempatan->ruangan_id;
        $this->ci_id = $penempatan->ci_id;
        $this->notes = (string) $penempatan->notes;
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    public function closePanels(): void
    {
        $this->closeForm();
    }

    public function save(CreateMagangPenempatanAction $create, UpdateMagangPenempatanAction $update): void
    {
        $this->resetValidation();

        $validated = $this->validateFormRequest(SaveMagangPenempatanRequest::class, [
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'ruangan_id' => $this->ruangan_id,
            'ci_id' => $this->ci_id,
            'notes' => $this->notes,
            'change_note' => $this->change_note,
        ]);

        $data = MagangPenempatanData::fromArray($validated);

        if ($this->editingId) {
            Gate::authorize('update', $this->findPenempatan($this->editingId));
            $penempatan = $update->execute($this->editingId, $data);
            $message = $penempatan->periodLabel().' berhasil diperbarui.';
        } else {
            Gate::authorize('create', MagangPenempatan::class);
            $penempatan = $create->execute($this->pesertaId, $data);
            $message = $penempatan->periodLabel().' berhasil ditambahkan. Email pemberitahuan dikirim ke peserta.';
        }

        $this->showForm = false;
        $this->resetForm();
        $this->toastSuccess($message);
    }

    public function openCancel(string $id): void
    {
        $penempatan = $this->findPenempatan($id);
        Gate::authorize('cancel', $penempatan);

        if (! $penempatan->isCancellable()) {
            $this->toastWarning('Penempatan berstatus '.$penempatan->effectiveStatus()->label().' tidak dapat dibatalkan.');

            return;
        }

        $this->resetValidation();
        $this->cancellingId = $id;
        $this->cancel_reason = '';
        $this->showCancel = true;
    }

    public function closeCancel(): void
    {
        $this->showCancel = false;
        $this->cancellingId = null;
        $this->cancel_reason = '';
        $this->resetValidation();
    }

    public function cancel(CancelMagangPenempatanAction $action): void
    {
        if (! $this->cancellingId) {
            return;
        }

        Gate::authorize('cancel', $this->findPenempatan($this->cancellingId));

        $this->resetValidation();
        $validated = $this->validateFormRequest(CancelMagangPenempatanRequest::class, ['reason' => $this->cancel_reason]);

        $penempatan = $action->execute($this->cancellingId, $validated['reason']);

        $this->closeCancel();
        $this->toastSuccess($penempatan->periodLabel().' dibatalkan. Data tetap tersimpan sebagai riwayat.');
    }

    public function openInternship(MagangPenempatanService $service): void
    {
        Gate::authorize('create', MagangPenempatan::class);

        $peserta = $service->findPeserta($this->pesertaId);

        $this->resetValidation();
        $this->internship_start_date = $peserta->internship_start_date?->toDateString() ?? '';
        $this->internship_end_date = $peserta->internship_end_date?->toDateString() ?? '';
        $this->internship_note = '';
        $this->showInternship = true;
    }

    public function closeInternship(): void
    {
        $this->showInternship = false;
        $this->resetValidation();
    }

    public function saveInternship(SetMagangInternshipPeriodAction $action): void
    {
        Gate::authorize('create', MagangPenempatan::class);

        $this->resetValidation();

        $validated = $this->validateFormRequest(SetMagangInternshipPeriodRequest::class, [
            'peserta_ids' => [$this->pesertaId],
            'internship_start_date' => $this->internship_start_date,
            'internship_end_date' => $this->internship_end_date,
            'note' => $this->internship_note,
        ]);

        $action->execute([$this->pesertaId], $validated['internship_start_date'], $validated['internship_end_date'], $validated['note'] ?? null);

        $this->showInternship = false;
        $this->toastSuccess('Masa magang peserta berhasil disimpan.');
    }

    public function render(MagangPenempatanService $service)
    {
        $peserta = $service->findPeserta($this->pesertaId);
        $placements = $peserta->penempatan;
        $editing = $this->editingId ? $placements->firstWhere('id', $this->editingId) : null;

        $check = null;

        if ($this->showForm && $this->start_date !== '' && $this->end_date !== '') {
            $check = $service->checkPeriod($peserta, $this->start_date, $this->end_date, $this->editingId);
        }

        return view('livewire.magang.penempatan.show', [
            'peserta' => $peserta,
            'placements' => $placements,
            'current' => $peserta->currentPenempatan(),
            'next' => $peserta->nextPenempatan(),
            'summary' => $peserta->placementSummary(),
            'eligibilityReason' => $service->eligibilityReason($peserta),
            'gaps' => $this->gaps($peserta, $placements),
            'check' => $check,
            'editing' => $editing,
            'cancelling' => $this->cancellingId ? $placements->firstWhere('id', $this->cancellingId) : null,
            'rooms' => $this->showForm ? $service->roomOptions($editing?->ruangan_id) : collect(),
            'instructors' => $this->showForm ? $service->instructorOptions($editing?->ci_id) : collect(),
            'histories' => $peserta->penempatanHistories->sortByDesc(fn (MagangPenempatanHistory $item) => $item->occurred_at?->format('Y-m-d H:i:s.u'))->values(),
            'canCreate' => Gate::allows('create', MagangPenempatan::class),
        ])->layout('components.layouts.app', ['title' => 'Penempatan · '.$peserta->full_name]);
    }

    /**
     * Jeda tanggal dalam masa magang yang belum tercakup periode penempatan.
     *
     * @param  Collection<int, MagangPenempatan>  $placements
     * @return list<string>
     */
    protected function gaps(MagangPeserta $peserta, Collection $placements): array
    {
        $valid = $placements->reject(fn (MagangPenempatan $item) => $item->isCancelled())
            ->sortBy(fn (MagangPenempatan $item) => $item->start_date->toDateString())
            ->values();

        if ($valid->isEmpty() || ! $peserta->hasInternshipPeriod()) {
            return [];
        }

        $gaps = [];
        $cursor = $peserta->internship_start_date->copy();

        foreach ($valid as $item) {
            if ($item->start_date->gt($cursor)) {
                $gaps[] = MagangPenempatan::formatRange($cursor, $item->start_date->copy()->subDay());
            }

            if ($item->end_date->copy()->addDay()->gt($cursor)) {
                $cursor = $item->end_date->copy()->addDay();
            }
        }

        if ($cursor->lte($peserta->internship_end_date)) {
            $gaps[] = MagangPenempatan::formatRange($cursor, $peserta->internship_end_date);
        }

        return $gaps;
    }

    protected function findPenempatan(string $id): MagangPenempatan
    {
        return MagangPenempatan::query()->where('peserta_id', $this->pesertaId)->findOrFail($id);
    }

    protected function resetForm(): void
    {
        $this->reset('editingId', 'start_date', 'end_date', 'ruangan_id', 'ci_id', 'notes', 'change_note');
        $this->resetValidation();
    }

    /**
     * Nilai perubahan audit yang mudah dibaca.
     */
    public static function formatChange(string $field, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return match ($field) {
            'start_date', 'end_date', 'internship_start_date', 'internship_end_date' => Carbon::parse($value)->translatedFormat('d M Y'),
            'status' => MagangPenempatanStatus::tryFrom((string) $value)?->label() ?? (string) $value,
            default => (string) $value,
        };
    }
}
