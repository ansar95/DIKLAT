<?php

namespace App\Livewire\Applicants;

use App\Actions\Applicant\CreateApplicantAction;
use App\Actions\Applicant\UpdateApplicantAction;
use App\Http\Requests\Applicant\StoreApplicantRequest;
use App\Http\Requests\Applicant\UpdateApplicantRequest;
use App\Livewire\Applicants\Concerns\HasApplicantForm;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Services\Applicant\ApplicantService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Form Pemohon')]
class Form extends Component
{
    use HasApplicantForm;
    use InteractsWithToast;
    use WithPageMeta;

    public ?string $applicantId = null;

    public string $title = 'Tambah Pemohon';

    public string $description = 'Lengkapi data pemohon melalui wizard empat langkah.';

    public function mount(?string $applicant = null): void
    {
        if ($applicant) {
            $this->applicantId = $applicant;
            $this->title = 'Ubah Pemohon';
            $this->description = 'Perbarui data pemohon melalui wizard empat langkah.';
            $this->fillFromApplicant($applicant);
        }
    }

    public function render()
    {
        return view('livewire.applicants.form', $this->formLookups())
            ->layout('components.layouts.app', ['title' => $this->title]);
    }

    public function save(CreateApplicantAction $create, UpdateApplicantAction $update): void
    {
        $this->validateStep(1);
        $this->validateStep(2);
        $this->validateStep(3);

        $payload = $this->formPayload();
        $maxKb = (int) config('diklat.uploads.max_kb', 5120);
        $this->validate([
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:'.$maxKb],
        ], [
            'image' => 'Pas foto harus berupa gambar.',
            'mimes' => 'Pas foto harus berformat JPG, JPEG, atau PNG.',
            'max' => 'Ukuran pas foto melebihi batas yang diizinkan.',
        ], [
            'photo' => 'Pas foto',
        ]);

        if ($this->applicantId) {
            $validated = $this->validateFormRequest(
                UpdateApplicantRequest::class,
                array_merge($payload, ['id' => $this->applicantId, 'remove_photo' => $this->remove_photo]),
            );
            $update->execute($this->applicantId, $validated, $this->photo, $this->remove_photo);
            $this->toastSuccess('Data pemohon berhasil diperbarui.');
            $this->redirect(route('applicants.show', $this->applicantId), navigate: true);

            return;
        }

        $validated = $this->validateFormRequest(StoreApplicantRequest::class, $payload);
        $applicant = $create->execute($validated, $this->photo);
        $this->toastSuccess('Pemohon berhasil ditambahkan.');
        $this->redirect(route('applicants.show', $applicant->id), navigate: true);
    }

    protected function fillFromApplicant(string $id): void
    {
        $applicant = app(ApplicantService::class)->find($id);

        $this->full_name = $applicant->full_name;
        $this->birth_place = $applicant->birth_place;
        $this->birth_date = $applicant->birth_date?->format('Y-m-d') ?? '';
        $this->gender = $applicant->gender?->value ?? '';
        $this->domicile_address = $applicant->domicile_address;
        $this->identity_address = $applicant->identity_address;
        $this->campus_id = $applicant->campus_id;
        $this->education_level_id = $applicant->education_level_id;
        $this->study_program_id = $applicant->study_program_id;
        $this->major_id = $applicant->major_id;
        $this->email = $applicant->email;
        $this->phone = $applicant->phone;
        $this->is_active = $applicant->is_active;
        $this->internal_notes = $applicant->internal_notes ?? '';
        $this->existingPhotoUrl = $applicant->photoUrl();
        $this->remove_photo = false;
    }
}
