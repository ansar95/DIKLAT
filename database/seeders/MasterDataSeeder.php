<?php

namespace Database\Seeders;

use App\Models\Master\BankAccount;
use App\Models\Master\Campus;
use App\Models\Master\EducationLevel;
use App\Models\Master\EmailTemplate;
use App\Models\Master\HospitalUnit;
use App\Models\Master\LetterTemplate;
use App\Models\Master\Major;
use App\Models\Master\ResearchType;
use App\Models\Master\Service;
use App\Models\Master\ServiceRequirement;
use App\Models\Master\Signatory;
use App\Models\Master\StudyProgram;
use App\Models\Master\Tariff;
use App\Models\Master\TariffHistory;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    /**
     * Seed master data for DIKLAT RSUD Daya Kota Makassar.
     */
    public function run(): void
    {
        $penelitian = $this->seedServices();
        $this->seedServiceRequirements($penelitian);
        $this->seedEducationLevels();
        $this->seedHospitalUnits();
        $this->seedResearchTypes();
        $this->seedCampusesWithPrograms();
        $this->seedTariffs($penelitian);
        $this->seedBankAccounts();
        $this->seedSignatories();
        $this->seedLetterTemplates($penelitian);
        $this->seedEmailTemplates();
    }

    /**
     * @return array<string, Service>
     */
    private function seedServices(): array
    {
        $penelitian = Service::query()->updateOrCreate(
            ['code' => 'PEN'],
            [
                'name' => 'Penelitian',
                'description' => 'Layanan pengajuan izin penelitian di RSUD Daya Kota Makassar.',
                'sla_days' => 7,
                'is_active' => true,
                'icon' => 'heroicon-o-beaker',
                'badge_color' => '#6E0323',
                'sort_order' => 1,
            ],
        );

        $pengambilanData = Service::query()->updateOrCreate(
            ['code' => 'DATA'],
            [
                'name' => 'Pengambilan Data',
                'description' => 'Layanan pengajuan izin pengambilan data di RSUD Daya Kota Makassar.',
                'sla_days' => 5,
                'is_active' => true,
                'icon' => 'heroicon-o-circle-stack',
                'badge_color' => '#14B8B1',
                'sort_order' => 2,
            ],
        );

        return [
            'penelitian' => $penelitian,
            'pengambilan_data' => $pengambilanData,
        ];
    }

    /**
     * @param  array<string, Service>  $services
     */
    private function seedServiceRequirements(array $services): void
    {
        $requirements = [
            [
                'code' => 'PROPOSAL',
                'name' => 'Proposal',
                'is_required' => true,
                'allowed_mimes' => 'pdf,doc,docx',
                'notes' => 'Proposal penelitian atau permohonan pengambilan data yang telah disetujui kampus.',
                'sort_order' => 1,
            ],
            [
                'code' => 'SURAT_KAMPUS',
                'name' => 'Surat Kampus',
                'is_required' => true,
                'allowed_mimes' => 'pdf,jpg,jpeg,png',
                'notes' => 'Surat pengantar/rekomendasi dari kampus atau institusi asal.',
                'sort_order' => 2,
            ],
            [
                'code' => 'KODE_ETIK',
                'name' => 'Kode Etik',
                'is_required' => true,
                'allowed_mimes' => 'pdf',
                'notes' => 'Surat persetujuan etik penelitian dari komite etik terkait.',
                'sort_order' => 3,
            ],
            [
                'code' => 'SURAT_DPMPTSP',
                'name' => 'Surat DPMPTSP',
                'is_required' => false,
                'allowed_mimes' => 'pdf,jpg,jpeg,png',
                'notes' => 'Surat keterangan atau izin dari DPMPTSP jika diperlukan.',
                'sort_order' => 4,
            ],
            [
                'code' => 'BUKTI_SETOR',
                'name' => 'Bukti Setor',
                'is_required' => true,
                'allowed_mimes' => 'pdf,jpg,jpeg,png',
                'notes' => 'Bukti pembayaran biaya administrasi layanan.',
                'sort_order' => 5,
            ],
            [
                'code' => 'DOKUMEN_TAMBAHAN',
                'name' => 'Dokumen Tambahan',
                'is_required' => false,
                'allowed_mimes' => 'pdf,jpg,jpeg,png,doc,docx',
                'notes' => 'Dokumen pendukung lainnya sesuai kebutuhan.',
                'sort_order' => 6,
            ],
        ];

        foreach ($services as $service) {
            foreach ($requirements as $requirement) {
                $isRequired = $requirement['is_required'];

                if ($service->code === 'DATA' && $requirement['code'] === 'KODE_ETIK') {
                    $isRequired = false;
                }

                if ($service->code === 'DATA' && $requirement['code'] === 'PROPOSAL') {
                    $isRequired = false;
                }

                ServiceRequirement::query()->updateOrCreate(
                    [
                        'service_id' => $service->id,
                        'code' => $requirement['code'],
                    ],
                    [
                        'name' => $requirement['name'],
                        'is_required' => $isRequired,
                        'allowed_mimes' => $requirement['allowed_mimes'],
                        'max_size_kb' => 5120,
                        'notes' => $requirement['notes'],
                        'is_active' => true,
                        'sort_order' => $requirement['sort_order'],
                    ],
                );
            }
        }
    }

    private function seedEducationLevels(): void
    {
        $levels = [
            ['name' => 'D3', 'code' => 'D3', 'sort_order' => 1],
            ['name' => 'D4', 'code' => 'D4', 'sort_order' => 2],
            ['name' => 'S1', 'code' => 'S1', 'sort_order' => 3],
            ['name' => 'Profesi', 'code' => 'PROF', 'sort_order' => 4],
            ['name' => 'S2', 'code' => 'S2', 'sort_order' => 5],
            ['name' => 'S3', 'code' => 'S3', 'sort_order' => 6],
        ];

        foreach ($levels as $level) {
            EducationLevel::query()->updateOrCreate(
                ['code' => $level['code']],
                [
                    'name' => $level['name'],
                    'sort_order' => $level['sort_order'],
                    'is_active' => true,
                ],
            );
        }
    }

    private function seedHospitalUnits(): void
    {
        $units = [
            ['code' => 'IGD', 'name' => 'IGD', 'description' => 'Instalasi Gawat Darurat', 'sort_order' => 1],
            ['code' => 'IGD_BERSALIN', 'name' => 'IGD Bersalin', 'description' => 'Instalasi Gawat Darurat Bersalin', 'sort_order' => 2],
            ['code' => 'NIFAS', 'name' => 'NIFAS', 'description' => 'Ruang perawatan nifas', 'sort_order' => 3],
            ['code' => 'INTERNA', 'name' => 'INTERNA', 'description' => 'Ruang perawatan interna', 'sort_order' => 4],
            ['code' => 'MAWAR', 'name' => 'MAWAR', 'description' => 'Ruang Mawar', 'sort_order' => 5],
            ['code' => 'CASEMIX', 'name' => 'CASEMIX', 'description' => 'Unit casemix', 'sort_order' => 6],
            ['code' => 'APOTIK', 'name' => 'APOTIK', 'description' => 'Apotik rumah sakit', 'sort_order' => 7],
            ['code' => 'GUDANG', 'name' => 'GUDANG', 'description' => 'Gudang logistik', 'sort_order' => 8],
            ['code' => 'RAJAL', 'name' => 'Rawat Jalan', 'description' => 'Pelayanan rawat jalan poliklinik', 'sort_order' => 9],
            ['code' => 'RANAP', 'name' => 'Rawat Inap', 'description' => 'Pelayanan rawat inap pasien', 'sort_order' => 10],
            ['code' => 'LAB', 'name' => 'Laboratorium', 'description' => 'Instalasi laboratorium klinik', 'sort_order' => 11],
            ['code' => 'FARMASI', 'name' => 'Farmasi', 'description' => 'Instalasi farmasi dan obat', 'sort_order' => 12],
            ['code' => 'RADIOLOGI', 'name' => 'Radiologi', 'description' => 'Instalasi radiologi dan imaging', 'sort_order' => 13],
            ['code' => 'REKAM_MEDIS', 'name' => 'Rekam Medis', 'description' => 'Unit rekam medis dan dokumentasi', 'sort_order' => 14],
            ['code' => 'ICU', 'name' => 'ICU', 'description' => 'Intensive Care Unit', 'sort_order' => 15],
            ['code' => 'NICU', 'name' => 'NICU', 'description' => 'Neonatal Intensive Care Unit', 'sort_order' => 16],
            ['code' => 'OK', 'name' => 'OK', 'description' => 'Kamar Operasi', 'sort_order' => 17],
            ['code' => 'GIZI', 'name' => 'Gizi', 'description' => 'Instalasi gizi dan diet', 'sort_order' => 18],
        ];

        foreach ($units as $unit) {
            HospitalUnit::query()->updateOrCreate(
                ['code' => $unit['code']],
                [
                    'name' => $unit['name'],
                    'description' => $unit['description'],
                    'is_active' => true,
                    'sort_order' => $unit['sort_order'],
                ],
            );
        }
    }

    private function seedResearchTypes(): void
    {
        $types = [
            ['code' => 'KUANT', 'name' => 'Kuantitatif', 'description' => 'Penelitian berbasis pengukuran numerik dan analisis statistik.', 'sort_order' => 1],
            ['code' => 'KUAL', 'name' => 'Kualitatif', 'description' => 'Penelitian berbasis pemahaman mendalam fenomena sosial.', 'sort_order' => 2],
            ['code' => 'MIXED', 'name' => 'Mixed Method', 'description' => 'Penelitian kombinasi metode kuantitatif dan kualitatif.', 'sort_order' => 3],
            ['code' => 'EKSP', 'name' => 'Eksperimental', 'description' => 'Penelitian dengan manipulasi variabel dan kelompok kontrol.', 'sort_order' => 4],
            ['code' => 'OBS', 'name' => 'Observasional', 'description' => 'Penelitian tanpa intervensi terhadap subjek penelitian.', 'sort_order' => 5],
            ['code' => 'DESK', 'name' => 'Deskriptif', 'description' => 'Penelitian untuk menggambarkan karakteristik suatu fenomena.', 'sort_order' => 6],
            ['code' => 'KASUS', 'name' => 'Studi Kasus', 'description' => 'Penelitian mendalam pada satu atau beberapa kasus spesifik.', 'sort_order' => 7],
        ];

        foreach ($types as $type) {
            ResearchType::query()->updateOrCreate(
                ['code' => $type['code']],
                [
                    'name' => $type['name'],
                    'description' => $type['description'],
                    'is_active' => true,
                    'sort_order' => $type['sort_order'],
                ],
            );
        }
    }

    private function seedCampusesWithPrograms(): void
    {
        $campuses = [
            [
                'name' => 'Universitas Hasanuddin',
                'abbreviation' => 'UNHAS',
                'programs' => [
                    [
                        'name' => 'Kedokteran',
                        'code' => 'KEDOKTERAN',
                        'majors' => ['Pendidikan Dokter', 'Pendidikan Dokter Gigi'],
                    ],
                    [
                        'name' => 'Keperawatan',
                        'code' => 'KEPERAWATAN',
                        'majors' => ['Keperawatan Dasar', 'Keperawatan Medikal Bedah'],
                    ],
                    [
                        'name' => 'Kesehatan Masyarakat',
                        'code' => 'KM',
                        'majors' => ['Epidemiologi', 'Promosi Kesehatan'],
                    ],
                ],
            ],
            [
                'name' => 'Universitas Negeri Makassar',
                'abbreviation' => 'UNM',
                'programs' => [
                    [
                        'name' => 'Keperawatan',
                        'code' => 'KEPERAWATAN',
                        'majors' => ['Keperawatan Anak', 'Keperawatan Maternitas'],
                    ],
                    [
                        'name' => 'Kesehatan Masyarakat',
                        'code' => 'KM',
                        'majors' => ['Kesehatan Lingkungan', 'Administrasi Kesehatan'],
                    ],
                ],
            ],
            [
                'name' => 'Universitas Muslim Indonesia',
                'abbreviation' => 'UMI',
                'programs' => [
                    [
                        'name' => 'Keperawatan',
                        'code' => 'KEPERAWATAN',
                        'majors' => ['Keperawatan Jiwa', 'Keperawatan Komunitas'],
                    ],
                    [
                        'name' => 'Farmasi',
                        'code' => 'FARMASI',
                        'majors' => ['Farmasi Klinik', 'Farmasi Industri'],
                    ],
                ],
            ],
            [
                'name' => 'Politeknik Negeri Ujung Pandang',
                'abbreviation' => 'PNUP',
                'programs' => [
                    [
                        'name' => 'Keperawatan',
                        'code' => 'KEPERAWATAN',
                        'majors' => ['Keperawatan Gawat Darurat', 'Keperawatan Gerontik'],
                    ],
                ],
            ],
            [
                'name' => 'Universitas Atma Jaya Makassar',
                'abbreviation' => 'UAJM',
                'programs' => [
                    [
                        'name' => 'Kedokteran',
                        'code' => 'KEDOKTERAN',
                        'majors' => ['Pendidikan Dokter'],
                    ],
                    [
                        'name' => 'Farmasi',
                        'code' => 'FARMASI',
                        'majors' => ['Farmasi Masyarakat'],
                    ],
                ],
            ],
        ];

        foreach ($campuses as $campusData) {
            $campus = Campus::query()->updateOrCreate(
                ['abbreviation' => $campusData['abbreviation']],
                [
                    'name' => $campusData['name'],
                    'city' => 'Makassar',
                    'is_active' => true,
                ],
            );

            foreach ($campusData['programs'] as $programData) {
                $program = StudyProgram::query()->updateOrCreate(
                    [
                        'campus_id' => $campus->id,
                        'name' => $programData['name'],
                    ],
                    [
                        'code' => $programData['code'],
                        'is_active' => true,
                    ],
                );

                foreach ($programData['majors'] as $index => $majorName) {
                    Major::query()->updateOrCreate(
                        [
                            'study_program_id' => $program->id,
                            'name' => $majorName,
                        ],
                        [
                            'code' => strtoupper(str_replace(' ', '_', $majorName)),
                            'is_active' => true,
                        ],
                    );
                }
            }
        }
    }

    /**
     * @param  array<string, Service>  $services
     */
    private function seedTariffs(array $services): void
    {
        $tariffData = [
            'penelitian' => [
                'amount' => 750000.00,
                'notes' => 'Tarif izin penelitian di RSUD Daya Kota Makassar.',
            ],
            'pengambilan_data' => [
                'amount' => 500000.00,
                'notes' => 'Tarif izin pengambilan data di RSUD Daya Kota Makassar.',
            ],
        ];

        foreach ($tariffData as $key => $data) {
            $service = $services[$key];

            $tariff = Tariff::query()->updateOrCreate(
                [
                    'service_id' => $service->id,
                    'effective_date' => '2026-01-01',
                ],
                [
                    'amount' => $data['amount'],
                    'is_active' => true,
                    'notes' => $data['notes'],
                ],
            );

            TariffHistory::query()->updateOrCreate(
                [
                    'tariff_id' => $tariff->id,
                    'changed_at' => $tariff->created_at ?? now(),
                ],
                [
                    'service_id' => $service->id,
                    'previous_amount' => null,
                    'new_amount' => $data['amount'],
                    'previous_effective_date' => null,
                    'new_effective_date' => '2026-01-01',
                    'notes' => 'Penetapan tarif awal.',
                ],
            );
        }
    }

    private function seedBankAccounts(): void
    {
        BankAccount::query()->updateOrCreate(
            ['account_number' => '0045678901'],
            [
                'bank_name' => 'Bank BPD Sulawesi Selatan dan Sulawesi Barat',
                'account_holder' => 'RSUD Daya Kota Makassar',
                'branch' => 'Cabang Makassar',
                'is_default' => true,
                'is_active' => true,
            ],
        );
    }

    private function seedSignatories(): void
    {
        Signatory::query()->updateOrCreate(
            ['nip' => '197003151990031001'],
            [
                'name' => 'dr. Andi Muhammad Rifai, M.Kes',
                'position' => 'Direktur RSUD Daya Kota Makassar',
                'signature_path' => null,
                'is_active' => true,
                'valid_from' => '2026-01-01',
                'valid_until' => '2026-12-31',
            ],
        );

        Signatory::query()->updateOrCreate(
            ['nip' => '198205204201012002'],
            [
                'name' => 'Ns. Sitti Rahmawati, S.Kep., M.Kep',
                'position' => 'Kepala Bidang Pendidikan dan Pelatihan',
                'signature_path' => null,
                'is_active' => true,
                'valid_from' => '2026-01-01',
                'valid_until' => '2026-12-31',
            ],
        );
    }

    /**
     * @param  array<string, Service>  $services
     */
    private function seedLetterTemplates(array $services): void
    {
        LetterTemplate::query()->updateOrCreate(
            [
                'service_id' => $services['penelitian']->id,
                'name' => 'Surat Izin Penelitian',
            ],
            [
                'body' => <<<'HTML'
<p>Yang bertanda tangan di bawah ini, Direktur RSUD Daya Kota Makassar, dengan ini memberikan izin penelitian kepada:</p>
<p><strong>Nama:</strong> {{nama_pemohon}}<br>
<strong>Institusi:</strong> {{nama_kampus}}<br>
<strong>Judul Penelitian:</strong> {{judul_penelitian}}<br>
<strong>Periode:</strong> {{tanggal_mulai}} s.d. {{tanggal_selesai}}</p>
<p>Demikian surat izin ini diberikan untuk dipergunakan sebagaimana mestinya.</p>
HTML,
                'version' => '1.0',
                'is_active' => true,
            ],
        );

        LetterTemplate::query()->updateOrCreate(
            [
                'service_id' => $services['pengambilan_data']->id,
                'name' => 'Surat Izin Pengambilan Data',
            ],
            [
                'body' => <<<'HTML'
<p>Yang bertanda tangan di bawah ini, Direktur RSUD Daya Kota Makassar, dengan ini memberikan izin pengambilan data kepada:</p>
<p><strong>Nama:</strong> {{nama_pemohon}}<br>
<strong>Institusi:</strong> {{nama_kampus}}<br>
<strong>Judul Kegiatan:</strong> {{judul_kegiatan}}<br>
<strong>Jenis Pengambilan Data:</strong> {{jenis_pengambilan_data}}<br>
<strong>Unit / Instalasi Tujuan:</strong> {{unit_tujuan}}<br>
<strong>Periode:</strong> {{tanggal_mulai}} s.d. {{tanggal_selesai}}</p>
<p>Demikian surat izin ini diberikan untuk dipergunakan sebagaimana mestinya.</p>
HTML,
                'version' => '1.1',
                'is_active' => true,
            ],
        );
    }

    private function seedEmailTemplates(): void
    {
        EmailTemplate::query()->updateOrCreate(
            ['code' => 'PEN_SUBMITTED'],
            [
                'name' => 'Konfirmasi Pengajuan Izin Penelitian',
                'subject' => 'Pengajuan Izin Penelitian Anda Telah Diterima — RSUD Daya',
                'body' => <<<'HTML'
<p>Yth. {{nama_pemohon}},</p>
<p>Pengajuan izin penelitian dengan nomor <strong>{{nomor_pengajuan}}</strong> telah kami terima dan sedang dalam proses verifikasi.</p>
<p>Silakan pantau status pengajuan melalui portal DIKLAT RSUD Daya.</p>
<p>Terima kasih.</p>
HTML,
                'is_active' => true,
            ],
        );

        EmailTemplate::query()->updateOrCreate(
            ['code' => 'DATA_SUBMITTED'],
            [
                'name' => 'Konfirmasi Pengajuan Izin Pengambilan Data',
                'subject' => 'Pengajuan Izin Pengambilan Data Anda Telah Diterima — RSUD Daya',
                'body' => <<<'HTML'
<p>Yth. {{nama_pemohon}},</p>
<p>Pengajuan izin pengambilan data dengan nomor <strong>{{nomor_pengajuan}}</strong> telah kami terima dan sedang dalam proses verifikasi.</p>
<p>Silakan pantau status pengajuan melalui portal DIKLAT RSUD Daya.</p>
<p>Terima kasih.</p>
HTML,
                'is_active' => true,
            ],
        );

        EmailTemplate::query()->updateOrCreate(
            ['code' => 'APP_VERIFICATION_RECEIVED'],
            [
                'name' => 'Permohonan Diterima untuk Verifikasi',
                'subject' => 'Permohonan {{nomor_pengajuan}} Sedang Diverifikasi — RSUD Daya',
                'body' => <<<'HTML'
<p>Yth. {{nama_pemohon}},</p>
<p>Permohonan Anda dengan nomor <strong>{{nomor_pengajuan}}</strong> ({{judul}}) telah diterima dan sedang dalam proses verifikasi berkas.</p>
<p>Jenis layanan: {{jenis_layanan}}</p>
<p>Terima kasih.</p>
HTML,
                'is_active' => true,
            ],
        );

        EmailTemplate::query()->updateOrCreate(
            ['code' => 'APP_REVISION_REQUIRED'],
            [
                'name' => 'Permohonan Perlu Revisi Dokumen',
                'subject' => 'Revisi Dokumen Diperlukan — {{nomor_pengajuan}}',
                'body' => <<<'HTML'
<p>Yth. {{nama_pemohon}},</p>
<p>Permohonan <strong>{{nomor_pengajuan}}</strong> memerlukan revisi dokumen.</p>
<p>{{catatan_revisi}}</p>
<p>Silakan unggah ulang dokumen yang diminta melalui portal DIKLAT RSUD Daya.</p>
<p>Terima kasih.</p>
HTML,
                'is_active' => true,
            ],
        );

        EmailTemplate::query()->updateOrCreate(
            ['code' => 'APP_REJECTED'],
            [
                'name' => 'Permohonan Ditolak pada Verifikasi',
                'subject' => 'Permohonan {{nomor_pengajuan}} Ditolak — RSUD Daya',
                'body' => <<<'HTML'
<p>Yth. {{nama_pemohon}},</p>
<p>Dengan hormat, permohonan <strong>{{nomor_pengajuan}}</strong> ditolak pada tahap verifikasi berkas.</p>
<p>{{catatan_penolakan}}</p>
<p>Terima kasih.</p>
HTML,
                'is_active' => true,
            ],
        );

        EmailTemplate::query()->updateOrCreate(
            ['code' => 'APP_VERIFICATION_APPROVED'],
            [
                'name' => 'Verifikasi Berkas Disetujui',
                'subject' => 'Berkas {{nomor_pengajuan}} Telah Disetujui — RSUD Daya',
                'body' => <<<'HTML'
<p>Yth. {{nama_pemohon}},</p>
<p>Seluruh dokumen pada permohonan <strong>{{nomor_pengajuan}}</strong> telah dinyatakan sesuai.</p>
<p>Permohonan Anda diteruskan ke tahap penetapan tarif.</p>
<p>Terima kasih.</p>
HTML,
                'is_active' => true,
            ],
        );

        EmailTemplate::query()->updateOrCreate(
            ['code' => 'APP_INVOICE_ISSUED'],
            [
                'name' => 'Invoice Penetapan Tarif',
                'subject' => 'Invoice {{nomor_invoice}} — Pembayaran {{nomor_pengajuan}}',
                'body' => <<<'HTML'
<p>Yth. {{nama_pemohon}},</p>
<p>Berkas permohonan <strong>{{nomor_pengajuan}}</strong> telah lolos verifikasi dan tarif telah ditetapkan.</p>
<p><strong>Nomor Invoice:</strong> {{nomor_invoice}}<br>
<strong>Total Pembayaran:</strong> {{total_pembayaran}}</p>
<p><strong>Rincian Biaya:</strong></p>
{{rincian_biaya}}
<p><strong>Rekening Tujuan:</strong><br>
{{nama_bank}}<br>
{{nomor_rekening}} a.n. {{atas_nama}}</p>
<p><strong>Batas waktu pembayaran:</strong> {{batas_pembayaran}}</p>
<p>Catatan: {{catatan_pembayaran}}</p>
<p>{{tautan_pembayaran}}</p>
<p>Terima kasih.</p>
HTML,
                'is_active' => true,
            ],
        );

        EmailTemplate::query()->updateOrCreate(
            ['code' => 'APP_PAYMENT_SUBMITTED'],
            [
                'name' => 'Bukti Pembayaran Diterima',
                'subject' => 'Bukti Pembayaran {{nomor_invoice}} Diterima — Menunggu Verifikasi',
                'body' => <<<'HTML'
<p>Yth. {{nama_pemohon}},</p>
<p>Bukti pembayaran untuk permohonan <strong>{{nomor_pengajuan}}</strong> telah diterima oleh sistem.</p>
<p><strong>Nomor Invoice:</strong> {{nomor_invoice}}<br>
<strong>Nominal Transfer:</strong> {{nominal_transfer}}<br>
<strong>Tanggal Transfer:</strong> {{tanggal_transfer}}<br>
<strong>Bank Pengirim:</strong> {{bank_pengirim}}<br>
<strong>Nama Pengirim:</strong> {{nama_pengirim}}</p>
<p>Status saat ini: <strong>{{status}}</strong>.</p>
<p>Tim DIKLAT akan memverifikasi pembayaran Anda. {{tautan_pembayaran}}</p>
<p>Terima kasih.</p>
HTML,
                'is_active' => true,
            ],
        );

        EmailTemplate::query()->updateOrCreate(
            ['code' => 'APP_PAYMENT_APPROVED'],
            [
                'name' => 'Pembayaran Disetujui',
                'subject' => 'Pembayaran {{nomor_invoice}} Disetujui — {{nomor_pengajuan}}',
                'body' => <<<'HTML'
<p>Yth. {{nama_pemohon}},</p>
<p>Pembayaran untuk permohonan <strong>{{nomor_pengajuan}}</strong> (Invoice {{nomor_invoice}}) telah <strong>disetujui</strong>.</p>
<p><strong>Nominal:</strong> {{nominal_transfer}}<br>
<strong>Status:</strong> {{status}}</p>
<p>Catatan: {{catatan_verifikasi}}</p>
<p>Permohonan Anda diteruskan ke tahap persetujuan.</p>
<p>Terima kasih.</p>
HTML,
                'is_active' => true,
            ],
        );

        EmailTemplate::query()->updateOrCreate(
            ['code' => 'APP_PAYMENT_REUPLOAD'],
            [
                'name' => 'Upload Ulang Bukti Pembayaran',
                'subject' => 'Upload Ulang Bukti Pembayaran — {{nomor_invoice}}',
                'body' => <<<'HTML'
<p>Yth. {{nama_pemohon}},</p>
<p>Bukti pembayaran untuk Invoice <strong>{{nomor_invoice}}</strong> perlu diunggah ulang.</p>
<p><strong>Catatan petugas:</strong><br>{{catatan_verifikasi}}</p>
<p>Status: {{status}}</p>
<p>{{tautan_pembayaran}}</p>
<p>Terima kasih.</p>
HTML,
                'is_active' => true,
            ],
        );

        EmailTemplate::query()->updateOrCreate(
            ['code' => 'APP_PAYMENT_REJECTED'],
            [
                'name' => 'Pembayaran Ditolak',
                'subject' => 'Pembayaran {{nomor_invoice}} Ditolak — {{nomor_pengajuan}}',
                'body' => <<<'HTML'
<p>Yth. {{nama_pemohon}},</p>
<p>Dengan hormat, pembayaran untuk permohonan <strong>{{nomor_pengajuan}}</strong> (Invoice {{nomor_invoice}}) <strong>ditolak</strong>.</p>
<p><strong>Catatan:</strong><br>{{catatan_verifikasi}}</p>
<p>Status: {{status}}</p>
<p>Terima kasih.</p>
HTML,
                'is_active' => true,
            ],
        );

        EmailTemplate::query()->updateOrCreate(
            ['code' => 'APP_LETTER_ISSUED'],
            [
                'name' => 'Surat Izin Diterbitkan',
                'subject' => 'Surat Izin {{nomor_surat}} — {{nomor_pengajuan}}',
                'body' => <<<'HTML'
<p>Yth. {{nama_pemohon}},</p>
<p>Permohonan <strong>{{nomor_pengajuan}}</strong> telah disetujui dan surat izin telah diterbitkan.</p>
<p><strong>Nomor Surat:</strong> {{nomor_surat}}<br>
<strong>Tanggal Terbit:</strong> {{tanggal_terbit}}<br>
<strong>Jenis Layanan:</strong> {{jenis_layanan}}</p>
<p>Surat PDF terlampir pada email ini. {{tautan_verifikasi}}</p>
<p>Terima kasih.</p>
HTML,
                'is_active' => true,
            ],
        );

        EmailTemplate::query()->updateOrCreate(
            ['code' => 'APP_APPROVAL_REJECTED'],
            [
                'name' => 'Permohonan Ditolak pada Persetujuan',
                'subject' => 'Permohonan {{nomor_pengajuan}} Ditolak — RSUD Daya',
                'body' => <<<'HTML'
<p>Yth. {{nama_pemohon}},</p>
<p>Dengan hormat, permohonan <strong>{{nomor_pengajuan}}</strong> ditolak pada tahap persetujuan akhir.</p>
<p>{{catatan_penolakan}}</p>
<p>Status: {{status}}</p>
<p>Terima kasih.</p>
HTML,
                'is_active' => true,
            ],
        );

        EmailTemplate::query()->updateOrCreate(
            ['code' => 'APP_APPROVAL_RETURNED'],
            [
                'name' => 'Permohonan Dikembalikan',
                'subject' => 'Permohonan {{nomor_pengajuan}} Dikembalikan — {{tahap_tujuan}}',
                'body' => <<<'HTML'
<p>Yth. {{nama_pemohon}},</p>
<p>Permohonan <strong>{{nomor_pengajuan}}</strong> dikembalikan ke tahap: <strong>{{tahap_tujuan}}</strong>.</p>
<p>{{catatan_pengembalian}}</p>
<p>Status saat ini: {{status}}</p>
<p>Terima kasih.</p>
HTML,
                'is_active' => true,
            ],
        );
    }
}
