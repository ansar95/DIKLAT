<?php

namespace App\Livewire\Magang\Pemantauan;

use App\Actions\Magang\CompleteMagangPemantauanAction;
use App\Actions\Magang\CreateMagangPemantauanSheetAction;
use App\Actions\Magang\SaveMagangPemantauanEntryAction;
use App\Http\Requests\Magang\SaveMagangPemantauanEntryRequest;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Magang\MagangLembarPemantauan;
use App\Models\Magang\MagangPemantauanEntry;
use App\Models\Magang\MagangPenempatan;
use App\Services\Magang\MagangPemantauanService;
use App\Support\Enums\MagangPenempatanStatus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Lembar Pemantauan Magang')]
class Show extends Component
{
    use InteractsWithToast;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $penempatanId;

    public bool $showForm = false;

    public ?string $editingEntryId = null;

    public string $monitoring_date = '';

    /** @var array<string, string|null> */
    public array $values = [];

    /** @var array<string, string|null> */
    public array $value_notes = [];

    public string $result_notes = '';

    public bool $needs_follow_up = false;

    public string $follow_up = '';

    public bool $showComplete = false;

    public function mount(MagangPenempatan $penempatan): void
    {
        $penempatan->loadMissing('ci');
        Gate::authorize('view', [MagangLembarPemantauan::class, $penempatan]);

        $this->penempatanId = $penempatan->id;

        $date = request()->query('catat');

        if (is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $this->openCreate(app(MagangPemantauanService::class), $date);
        }
    }

    public function createSheet(CreateMagangPemantauanSheetAction $action): void
    {
        $this->authorizeFor('record');

        $action->execute($this->penempatanId);
        $this->toastSuccess('Lembar pemantauan dibuat. Aspek penilaian disalin dari master aspek aktif.');
    }

    public function openCreate(MagangPemantauanService $service, ?string $date = null): void
    {
        $penempatan = $service->find($this->penempatanId);

        if ($reason = $this->lockReason($penempatan)) {
            $this->toastWarning($reason);

            return;
        }

        if (! Gate::allows('record', [MagangLembarPemantauan::class, $penempatan])) {
            $this->toastWarning('Anda tidak memiliki izin mencatat monitoring pada periode ini.');

            return;
        }

        $this->resetForm($service, $penempatan);
        $this->monitoring_date = $date ?? $this->defaultDate($penempatan);
        $this->showForm = true;
    }

    public function openEdit(string $entryId, MagangPemantauanService $service): void
    {
        $penempatan = $service->find($this->penempatanId);

        if ($reason = $this->lockReason($penempatan)) {
            $this->toastWarning($reason);

            return;
        }

        if (! Gate::allows('edit', [MagangLembarPemantauan::class, $penempatan])) {
            $this->toastWarning('Anda tidak memiliki izin mengubah monitoring.');

            return;
        }

        /** @var MagangPemantauanEntry $entry */
        $entry = $penempatan->lembarPemantauan->entries->firstWhere('id', $entryId) ?? abort(404);

        $this->resetForm($service, $penempatan);
        $this->editingEntryId = $entry->id;
        $this->monitoring_date = $entry->monitoring_date->toDateString();

        foreach ($entry->nilai as $nilai) {
            if (array_key_exists($nilai->aspect_code, $this->values)) {
                $this->values[$nilai->aspect_code] = $nilai->value;
                $this->value_notes[$nilai->aspect_code] = $nilai->notes;
            }
        }

        $this->result_notes = (string) $entry->result_notes;
        $this->needs_follow_up = $entry->needs_follow_up;
        $this->follow_up = (string) $entry->follow_up;
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->editingEntryId = null;
        $this->resetValidation();
    }

    public function closePanels(): void
    {
        $this->closeForm();
        $this->showComplete = false;
    }

    public function saveDraft(SaveMagangPemantauanEntryAction $action): void
    {
        $this->persist($action, false);
    }

    public function saveAndComplete(SaveMagangPemantauanEntryAction $action): void
    {
        $this->authorizeFor('complete');
        $this->persist($action, true);
    }

    public function openComplete(): void
    {
        $this->authorizeFor('complete');
        $this->resetValidation();
        $this->showComplete = true;
    }

    public function closeComplete(): void
    {
        $this->showComplete = false;
        $this->resetValidation();
    }

    public function complete(CompleteMagangPemantauanAction $action): void
    {
        $this->authorizeFor('complete');
        $this->resetValidation();

        $action->execute($this->penempatanId);

        $this->showComplete = false;
        $this->toastSuccess('Lembar pemantauan diselesaikan dan dikunci.');
    }

    public function render(MagangPemantauanService $service)
    {
        $penempatan = $service->find($this->penempatanId);
        $lembar = $penempatan->lembarPemantauan;
        $user = auth()->user();
        $lockReason = $this->lockReason($penempatan);
        $entries = $lembar?->entries ?? collect();
        $today = Carbon::today();

        $elapsed = $penempatan->start_date->gt($today)
            ? 0
            : (int) $penempatan->start_date->diffInDays($today->min($penempatan->end_date)) + 1;

        return view('livewire.magang.pemantauan.show', [
            'penempatan' => $penempatan,
            'peserta' => $penempatan->peserta,
            'lembar' => $lembar,
            'aspects' => $service->aspectsFor($penempatan),
            'entries' => $entries->sortByDesc(fn (MagangPemantauanEntry $entry) => $entry->monitoring_date->format('Ymd').$entry->created_at?->format('His'))->values(),
            'histories' => $lembar?->histories->sortByDesc('occurred_at')->values() ?? collect(),
            'issues' => $lembar && ! $lembar->isCompleted() ? $service->completionIssues($lembar) : [],
            'editingEntry' => $this->editingEntryId ? $entries->firstWhere('id', $this->editingEntryId) : null,
            'placementState' => $penempatan->effectiveStatus(),
            'lockReason' => $lockReason,
            'elapsedDays' => $elapsed,
            'canRecord' => $lockReason === null && Gate::forUser($user)->allows('record', [MagangLembarPemantauan::class, $penempatan]),
            'canEdit' => $lockReason === null && Gate::forUser($user)->allows('edit', [MagangLembarPemantauan::class, $penempatan]),
            'canComplete' => $lockReason === null && $lembar !== null && Gate::forUser($user)->allows('complete', [MagangLembarPemantauan::class, $penempatan]),
            'maxDate' => $today->min($penempatan->end_date)->toDateString(),
        ])->layout('components.layouts.app', ['title' => 'Lembar Pemantauan · '.$penempatan->peserta->full_name]);
    }

    protected function persist(SaveMagangPemantauanEntryAction $action, bool $complete): void
    {
        $this->authorizeFor($this->editingEntryId ? 'edit' : 'record');
        $this->resetValidation();

        $validated = $this->validateFormRequest(SaveMagangPemantauanEntryRequest::class, [
            'monitoring_date' => $this->monitoring_date,
            'values' => $this->values,
            'value_notes' => $this->value_notes,
            'result_notes' => $this->result_notes,
            'needs_follow_up' => $this->needs_follow_up,
            'follow_up' => $this->follow_up,
        ]);

        $wasEditing = $this->editingEntryId !== null;
        $action->execute($this->penempatanId, $validated, $this->editingEntryId, $complete);

        $this->showForm = false;
        $this->editingEntryId = null;

        $this->toastSuccess(match (true) {
            $complete => 'Monitoring disimpan dan lembar pemantauan diselesaikan.',
            $wasEditing => 'Perubahan monitoring disimpan.',
            default => 'Monitoring disimpan sebagai draft. Lembar masih dapat diubah.',
        });
    }

    protected function resetForm(MagangPemantauanService $service, MagangPenempatan $penempatan): void
    {
        $codes = $service->aspectsFor($penempatan)->pluck('code')->all();

        $this->editingEntryId = null;
        $this->monitoring_date = '';
        $this->values = array_fill_keys($codes, null);
        $this->value_notes = array_fill_keys($codes, null);
        $this->result_notes = '';
        $this->needs_follow_up = false;
        $this->follow_up = '';
        $this->resetValidation();
    }

    protected function defaultDate(MagangPenempatan $penempatan): string
    {
        $today = Carbon::today();

        return $penempatan->covers($today) ? $today->toDateString() : '';
    }

    protected function lockReason(MagangPenempatan $penempatan): ?string
    {
        return match (true) {
            $penempatan->isCancelled() => 'Penempatan periode ini dibatalkan; lembar pemantauan hanya dapat dilihat.',
            $penempatan->lembarPemantauan?->isCompleted() === true => 'Lembar pemantauan sudah diselesaikan dan terkunci.',
            $penempatan->effectiveStatus() === MagangPenempatanStatus::Scheduled => 'Periode belum dimulai. Monitoring dapat dicatat mulai '.$penempatan->start_date->translatedFormat('d F Y').'.',
            default => null,
        };
    }

    protected function authorizeFor(string $ability): void
    {
        $penempatan = MagangPenempatan::query()->with('ci')->findOrFail($this->penempatanId);
        Gate::authorize($ability, [MagangLembarPemantauan::class, $penempatan]);
    }
}
