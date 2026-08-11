<?php

namespace App\Livewire\Applicants;

use App\Actions\Applicant\DeleteApplicantAction;
use App\Actions\Applicant\ToggleApplicantActiveAction;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Services\Applicant\ApplicantService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Detail Pemohon')]
class Show extends Component
{
    use InteractsWithToast;
    use WithPageMeta;

    public string $applicantId;

    public string $title = 'Detail Pemohon';

    public string $description = 'Informasi lengkap pemohon dan riwayat aktivitas.';

    public bool $confirmingDelete = false;

    public function mount(string $applicant): void
    {
        $this->applicantId = $applicant;
    }

    public function render(ApplicantService $service)
    {
        $applicant = $service->find($this->applicantId);
        $this->title = $applicant->full_name;

        return view('livewire.applicants.show', [
            'applicant' => $applicant,
        ])->layout('components.layouts.app', ['title' => $applicant->full_name]);
    }

    public function toggleActive(ToggleApplicantActiveAction $toggle): void
    {
        $toggle->execute($this->applicantId);
        $this->toastSuccess('Status pemohon berhasil diubah.');
    }

    public function confirmDelete(): void
    {
        $this->confirmingDelete = true;
    }

    public function closePanels(): void
    {
        $this->confirmingDelete = false;
    }

    public function delete(DeleteApplicantAction $delete): void
    {
        $delete->execute($this->applicantId);
        $this->toastSuccess('Pemohon berhasil dihapus.');
        $this->redirect(route('applicants.index'), navigate: true);
    }
}
