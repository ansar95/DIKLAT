<?php

namespace App\Livewire\Ui;

use App\Livewire\Concerns\InteractsWithToast;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

class FormFieldDemo extends Component
{
    use InteractsWithToast;
    use WithFileUploads;

    #[Validate('required|string|min:3|max:120')]
    public string $fullName = '';

    #[Validate('required|email')]
    public string $email = '';

    #[Validate('required|in:research_permit,data_collection_permit')]
    public string $applicationType = '';

    #[Validate('nullable|string|max:500')]
    public string $notes = '';

    #[Validate('boolean')]
    public bool $agree = false;

    #[Validate('nullable|file|max:5120|mimes:pdf,jpg,jpeg,png,doc,docx')]
    public $document = null;

    public function updated(string $property): void
    {
        $this->validateOnly($property);
    }

    public function save(): void
    {
        $this->validate([
            'fullName' => 'required|string|min:3|max:120',
            'email' => 'required|email',
            'applicationType' => 'required|in:research_permit,data_collection_permit',
            'notes' => 'nullable|string|max:500',
            'agree' => 'accepted',
            'document' => 'nullable|file|max:5120|mimes:pdf,jpg,jpeg,png,doc,docx',
        ]);

        $this->toastSuccess('Validasi berhasil', 'Semua field form design system terisi dengan benar.');
    }

    public function render()
    {
        return view('livewire.ui.form-field-demo');
    }
}
