<?php

namespace App\Livewire\MasterData;

use App\Livewire\Concerns\WithPageMeta;
use App\Models\AppSetting;
use App\Models\Master\AssessmentPredicate;
use App\Models\Master\BankAccount;
use App\Models\Master\Campus;
use App\Models\Master\ClinicalInstructor;
use App\Models\Master\EducationLevel;
use App\Models\Master\EmailTemplate;
use App\Models\Master\HospitalUnit;
use App\Models\Master\LetterTemplate;
use App\Models\Master\Major;
use App\Models\Master\MonitoringAspect;
use App\Models\Master\ResearchType;
use App\Models\Master\Service;
use App\Models\Master\ServiceRequirement;
use App\Models\Master\Signatory;
use App\Models\Master\StudyProgram;
use App\Models\Master\Tariff;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Master Data')]
class Index extends Component
{
    use WithPageMeta;

    public string $title = 'Master Data';

    public string $description = 'Kelola referensi utama aplikasi DIKLAT RSUD Daya.';

    /**
     * @return array<int, array{label: string, description: string, route: string, icon: string, count: int}>
     */
    public function modules(): array
    {
        return [
            [
                'label' => 'Layanan',
                'description' => 'Jenis layanan izin penelitian dan pengambilan data.',
                'route' => 'master-data.services',
                'icon' => 'heroicon-o-briefcase',
                'count' => Service::count(),
            ],
            [
                'label' => 'Persyaratan Layanan',
                'description' => 'Dokumen dan berkas wajib per layanan.',
                'route' => 'master-data.requirements',
                'icon' => 'heroicon-o-document-check',
                'count' => ServiceRequirement::count(),
            ],
            [
                'label' => 'Kampus',
                'description' => 'Institusi pendidikan asal pemohon.',
                'route' => 'master-data.campuses',
                'icon' => 'heroicon-o-building-office-2',
                'count' => Campus::count(),
            ],
            [
                'label' => 'Jenjang Pendidikan',
                'description' => 'Referensi jenjang pendidikan pemohon.',
                'route' => 'master-data.education-levels',
                'icon' => 'heroicon-o-academic-cap',
                'count' => EducationLevel::count(),
            ],
            [
                'label' => 'Program Studi',
                'description' => 'Program studi per kampus.',
                'route' => 'master-data.study-programs',
                'icon' => 'heroicon-o-book-open',
                'count' => StudyProgram::count(),
            ],
            [
                'label' => 'Jurusan',
                'description' => 'Jurusan per program studi.',
                'route' => 'master-data.majors',
                'icon' => 'heroicon-o-squares-2x2',
                'count' => Major::count(),
            ],
            [
                'label' => 'Unit Instalasi / Ruangan',
                'description' => 'Unit tujuan penelitian dan ruangan penempatan magang di RSUD Daya.',
                'route' => 'master-data.hospital-units',
                'icon' => 'heroicon-o-building-library',
                'count' => HospitalUnit::count(),
            ],
            [
                'label' => 'Clinical Instructor (CI)',
                'description' => 'Pembimbing klinik peserta magang di ruangan.',
                'route' => 'master-data.clinical-instructors',
                'icon' => 'heroicon-o-user-circle',
                'count' => ClinicalInstructor::count(),
            ],
            [
                'label' => 'Aspek Pemantauan Magang',
                'description' => 'Aspek yang dinilai CI pada Lembar Pemantauan Magang.',
                'route' => 'master-data.monitoring-aspects',
                'icon' => 'heroicon-o-clipboard-document-check',
                'count' => MonitoringAspect::count(),
            ],
            [
                'label' => 'Predikat Penilaian Magang',
                'description' => 'Predikat dan rentang nilai Penilaian Akhir Magang.',
                'route' => 'master-data.predicates',
                'icon' => 'heroicon-o-trophy',
                'count' => AssessmentPredicate::count(),
            ],
            [
                'label' => 'Jenis Penelitian',
                'description' => 'Klasifikasi jenis penelitian.',
                'route' => 'master-data.research-types',
                'icon' => 'heroicon-o-beaker',
                'count' => ResearchType::count(),
            ],
            [
                'label' => 'Tarif',
                'description' => 'Tarif layanan dan riwayat perubahan.',
                'route' => 'master-data.tariffs',
                'icon' => 'heroicon-o-banknotes',
                'count' => Tariff::count(),
            ],
            [
                'label' => 'Rekening Bank',
                'description' => 'Rekening pembayaran DIKLAT.',
                'route' => 'master-data.bank-accounts',
                'icon' => 'heroicon-o-credit-card',
                'count' => BankAccount::count(),
            ],
            [
                'label' => 'Penandatangan',
                'description' => 'Pejabat penandatangan surat izin.',
                'route' => 'master-data.signatories',
                'icon' => 'heroicon-o-pencil-square',
                'count' => Signatory::count(),
            ],
            [
                'label' => 'Template Surat',
                'description' => 'Template dokumen surat izin.',
                'route' => 'master-data.letter-templates',
                'icon' => 'heroicon-o-document-duplicate',
                'count' => LetterTemplate::count(),
            ],
            [
                'label' => 'Kop Surat',
                'description' => 'File kop resmi untuk PDF surat izin.',
                'route' => 'settings.index',
                'icon' => 'heroicon-o-photo',
                'count' => filled(AppSetting::getValue(AppSetting::LETTERHEAD_PATH)) ? 1 : 0,
            ],
            [
                'label' => 'Template Email',
                'description' => 'Template notifikasi email sistem.',
                'route' => 'master-data.email-templates',
                'icon' => 'heroicon-o-envelope',
                'count' => EmailTemplate::count(),
            ],
        ];
    }

    public function render()
    {
        return view('livewire.master-data.index', [
            'modules' => $this->modules(),
        ])->layout('components.layouts.app', [
            'title' => $this->title,
        ]);
    }
}
