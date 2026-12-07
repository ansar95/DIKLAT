<?php

namespace App\Livewire\Applications;

use App\Actions\Application\SaveDraftApplicationAction;
use App\Actions\Application\SubmitApplicationAction;
use App\Http\Requests\Application\StoreApplicationRequest;
use App\Http\Requests\Application\UpdateApplicationRequest;
use App\Livewire\Applications\Concerns\HasApplicationForm;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Models\Master\Service;
use App\Models\Master\ServiceRequirement;
use App\Services\Application\ApplicationService;
use App\Support\Enums\ApplicationType;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Form Pengajuan')]
class Form extends Component
{
    use HasApplicationForm;
    use InteractsWithToast;
    use WithPageMeta;

    public ?string $applicationId = null;

    public string $title = 'Tambah Pengajuan';

    public string $description = 'Buat pengajuan izin melalui wizard empat langkah.';

    public function mount(?string $application = null): void
    {
        $user = auth()->user();
        $this->skipApplicantStep = (bool) ($user?->isPemohon() && $user->applicant);

        if ($application) {
            $record = app(ApplicationService::class)->find($application);

            if (! $record->isDraft()) {
                $this->toastError('Hanya draft yang dapat diubah.');
                $this->redirect(route('applications.show', $record), navigate: true);

                return;
            }

            $this->applicationId = $record->id;
            $this->title = 'Ubah Draft Pengajuan';
            $this->description = $this->skipApplicantStep
                ? 'Perbarui draft pengajuan Anda sebelum dikirim.'
                : 'Perbarui draft pengajuan sebelum dikirim.';
            $this->fillFromApplication($record);

            if ($this->skipApplicantStep) {
                $this->step = max(2, $this->step);
            }

            return;
        }

        if ($this->skipApplicantStep) {
            $this->applicant_id = (string) $user->applicant->id;
            $this->step = 2;
            $this->description = 'Buat pengajuan izin melalui wizard tiga langkah.';
            $this->lead_researcher_name = $user->applicant->full_name;
        }

        $preset = request()->query('type');
        if (is_string($preset) && ApplicationType::tryFrom($preset)) {
            $service = Service::query()
                ->where('code', ApplicationType::from($preset)->serviceCode())
                ->active()
                ->first();

            if ($service) {
                $this->service_id = $service->id;
                $this->type = $preset;
            }
        }
    }

    public function render()
    {
        return view('livewire.applications.form', $this->formLookups())
            ->layout('components.layouts.app', ['title' => $this->title]);
    }

    public function saveDraft(SaveDraftApplicationAction $action): void
    {
        $this->validateStep(1);
        $this->validateStep(2);

        if (blank($this->application_title) && $this->type === ApplicationType::DataCollectionPermit->value) {
            $this->application_title = $this->purpose ?: 'Draft Pengambilan Data';
        }

        if (blank($this->application_title)) {
            $this->application_title = 'Draft Pengajuan';
        }

        try {
            $this->validateDocumentNumbersForUploads();

            $payload = $this->formPayload(submit: false);
            $requestClass = $this->applicationId
                ? UpdateApplicationRequest::class
                : StoreApplicationRequest::class;

            if ($this->applicationId) {
                $payload['id'] = $this->applicationId;
            }

            $validated = $this->validateFormRequest($requestClass, $payload);
            $record = $action->execute($validated, $this->documentUploads(), $this->applicationId);

            $this->toastSuccess('Draft pengajuan berhasil disimpan.');
            $this->redirect(route('applications.show', $record), navigate: true);
        } catch (ValidationException $e) {
            throw $e;
        }
    }

    public function submit(SubmitApplicationAction $action): void
    {
        $this->validateStep(1);
        $this->validateStep(2);
        $this->validateStep(3);
        $this->validateDocumentsForSubmit();

        if ($this->type === ApplicationType::DataCollectionPermit->value && blank($this->application_title)) {
            $this->application_title = $this->purpose;
        }

        $payload = $this->formPayload(submit: true);
        $requestClass = $this->applicationId
            ? UpdateApplicationRequest::class
            : StoreApplicationRequest::class;

        if ($this->applicationId) {
            $payload['id'] = $this->applicationId;
        }

        $validated = $this->validateFormRequest($requestClass, $payload);
        $record = $action->execute($validated, $this->documentUploads(), $this->applicationId);

        $this->toastSuccess('Pengajuan berhasil dikirim. Nomor: '.$record->registration_number);
        $this->redirect(route('applications.show', $record), navigate: true);
    }

    protected function validateDocumentNumbersForUploads(): void
    {
        $errors = [];

        foreach ($this->uploads as $requirementId => $file) {
            if (! $file) {
                continue;
            }

            if (trim((string) ($this->documentNumbers[$requirementId] ?? '')) === '') {
                $errors['documentNumbers.'.$requirementId] = 'Nomor surat/dokumen wajib diisi saat mengunggah file.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    protected function validateDocumentsForSubmit(): void
    {
        if (! $this->service_id) {
            return;
        }

        $requirements = ServiceRequirement::query()
            ->where('service_id', $this->service_id)
            ->forApplication()
            ->active()
            ->orderBy('sort_order')
            ->get();

        $errors = [];

        foreach ($requirements as $requirement) {
            $hasExisting = isset($this->existingDocuments[$requirement->id]);
            $hasUpload = isset($this->uploads[$requirement->id]) && $this->uploads[$requirement->id];
            $documentNumber = trim((string) ($this->documentNumbers[$requirement->id] ?? ''));

            if ($requirement->is_required && ! $hasExisting && ! $hasUpload) {
                $errors['uploads.'.$requirement->id] = 'Dokumen wajib "'.$requirement->name.'" belum diunggah.';
            }

            if (($hasExisting || $hasUpload) && $documentNumber === '') {
                $errors['documentNumbers.'.$requirement->id] = 'Nomor surat/dokumen untuk "'.$requirement->name.'" wajib diisi.';
            }

            if ($hasUpload) {
                $mimes = collect(explode(',', (string) $requirement->allowed_mimes))
                    ->map(fn ($m) => trim(strtolower($m)))
                    ->filter()
                    ->implode(',');

                $this->validate([
                    'uploads.'.$requirement->id => [
                        'file',
                        'mimes:'.$mimes,
                        'max:'.$requirement->max_size_kb,
                    ],
                    'documentNumbers.'.$requirement->id => ['required', 'string', 'max:150'],
                ], [
                    'uploads.'.$requirement->id.'.mimes' => 'Format file "'.$requirement->name.'" tidak sesuai.',
                    'uploads.'.$requirement->id.'.max' => 'Ukuran file "'.$requirement->name.'" melebihi batas '.$requirement->max_size_kb.' KB.',
                    'uploads.'.$requirement->id.'.file' => 'File "'.$requirement->name.'" tidak valid.',
                    'documentNumbers.'.$requirement->id.'.required' => 'Nomor surat/dokumen untuk "'.$requirement->name.'" wajib diisi.',
                ]);
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
