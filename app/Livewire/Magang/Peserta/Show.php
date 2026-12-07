<?php

namespace App\Livewire\Magang\Peserta;

use App\Livewire\Concerns\WithPageMeta;
use App\Services\Magang\MagangPenilaianAkhirService;
use App\Services\Magang\MagangPesertaService;
use App\Services\Magang\MagangSeminarService;
use App\Services\Magang\MagangSuratMasukService;
use App\Services\Magang\MagangVerificationService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Detail Peserta Magang')]
class Show extends Component
{
    use WithPageMeta;

    public string $title = 'Detail Peserta Magang';

    public string $pesertaId;

    public function mount(string $peserta, MagangPesertaService $service): void
    {
        $record = $service->find($peserta);
        Gate::authorize('view', $record);

        $this->pesertaId = $record->id;
    }

    public function render(
        MagangPesertaService $service,
        MagangSuratMasukService $suratService,
        MagangVerificationService $verificationService,
        MagangPenilaianAkhirService $penilaianService,
        MagangSeminarService $seminarService,
    ) {
        $record = $service->find($this->pesertaId);
        $requirements = $suratService->requirements();

        return view('livewire.magang.peserta.show', [
            'record' => $record,
            'requirements' => $requirements,
            'stages' => $penilaianService->stageProgress($record),
            'seminar' => $seminarService->card($record),
            'seminarTimeline' => $seminarService->timeline($record),
            'seminarReadiness' => $seminarService->completionReadiness($record),
            'revisionItems' => $verificationService->revisionItems($record, $verificationService->checklist($record, $requirements)),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }
}
