<?php

namespace App\Livewire\Magang\Portal;

use App\Livewire\Concerns\WithPageMeta;
use App\Models\Magang\MagangSuratMasuk;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Portal permohonan: seluruh peserta dalam satu permohonan beserta posisinya saat ini.
 */
#[Layout('components.layouts.app')]
#[Title('Permohonan Magang')]
class Show extends Component
{
    use WithPageMeta;

    public string $title = 'Permohonan Magang';

    public string $suratId;

    public function mount(string $suratMasuk): void
    {
        $record = MagangSuratMasuk::query()->findOrFail($suratMasuk);
        Gate::authorize('viewPortal', $record);

        $this->suratId = $record->id;
    }

    public function render()
    {
        $record = MagangSuratMasuk::query()
            ->with([
                'campus',
                'peserta' => fn ($query) => $query->orderBy('full_name'),
                'peserta.studyProgram',
                'peserta.educationLevel',
                'peserta.tagihanAktif',
                'peserta.penilaianAkhir',
                'peserta.seminarAktif',
            ])
            ->findOrFail($this->suratId);

        return view('livewire.magang.portal.show', [
            'record' => $record,
            'canSeminar' => auth()->user()->hasEffectivePermission('magang_portal.seminar'),
            'multiple' => MagangSuratMasuk::query()->where('portal_user_id', auth()->id())->count() > 1,
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }
}
