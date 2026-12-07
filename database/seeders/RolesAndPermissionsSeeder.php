<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = $this->seedPermissions();
        $this->seedRoles($permissions);
        $this->seedSuperAdminUser();
    }

    /**
     * @return array<string, Permission>
     */
    protected function seedPermissions(): array
    {
        $permissions = [];
        $definitions = config('permissions.definitions', []);
        $sortOrder = 0;

        foreach ($definitions as $module => $items) {
            foreach ($items as $item) {
                $sortOrder++;

                $permission = Permission::query()->updateOrCreate(
                    ['name' => $item['name']],
                    [
                        'guard_name' => 'web',
                        'module' => $module,
                        'label' => $item['label'] ?? $item['name'],
                        'description' => $item['description'] ?? null,
                        'sort_order' => $item['sort_order'] ?? $sortOrder,
                    ],
                );

                $permissions[$item['name']] = $permission;
            }
        }

        return $permissions;
    }

    /**
     * @param  array<string, Permission>  $permissions
     */
    protected function seedRoles(array $permissions): void
    {
        $allPermissionIds = collect($permissions)->pluck('id')->all();

        $roleDefinitions = [
            'Super Admin' => [
                'label' => 'Super Admin',
                'description' => 'Akses penuh ke seluruh modul sistem.',
                'color' => '#6E0323',
                'permissions' => $allPermissionIds,
            ],
            'Admin Diklat' => [
                'label' => 'Admin Diklat',
                'description' => 'Administrator operasional DIKLAT.',
                'color' => '#14B8B1',
                'permissions' => $this->permissionIds($permissions, [
                    'dashboard.view',
                    'applicants.view', 'applicants.create', 'applicants.update', 'applicants.delete', 'applicants.export',
                    'applications.view', 'applications.create', 'applications.update', 'applications.delete', 'applications.submit',
                    'verification.view', 'verification.verify', 'verification.approve', 'verification.reject', 'verification.request_revision',
                    'tariff.view', 'tariff.set', 'tariff.edit', 'tariff.generate_invoice',
                    'payments.view',
                    'payment_verification.view', 'payment_verification.approve', 'payment_verification.reject', 'payment_verification.request_reupload',
                    'approvals.view', 'approvals.approve', 'approvals.reject', 'approvals.return',
                    'letters.generate', 'letters.download', 'letters.send_email', 'letters.verify',
                    'completion.view', 'completion.verify', 'completion.approve', 'completion.reject',
                    'magang.view', 'magang.create', 'magang.update', 'magang.delete',
                    'magang_verification.view', 'magang_verification.verify', 'magang_verification.approve',
                    'magang_verification.request_revision', 'magang_verification.reject',
                    'magang_tariff.view', 'magang_tariff.create', 'magang_tariff.edit', 'magang_tariff.override',
                    'magang_payment.view', 'magang_payment.verify',
                    'magang_orientation.view', 'magang_orientation.create', 'magang_orientation.edit', 'magang_orientation.schedule',
                    'magang_orientation.attendance', 'magang_orientation.complete', 'magang_orientation.cancel',
                    'magang_placement.view', 'magang_placement.create', 'magang_placement.edit',
                    'magang_placement.cancel', 'magang_placement.bulk_assign',
                    'magang_monitoring.view', 'magang_monitoring.view_all', 'magang_monitoring.create',
                    'magang_monitoring.edit', 'magang_monitoring.complete',
                    'magang_assessment.view', 'magang_assessment.create', 'magang_assessment.edit', 'magang_assessment.finalize',
                    'magang_seminar.view', 'magang_seminar.create', 'magang_seminar.verify', 'magang_seminar.schedule',
                    'magang_seminar.attendance', 'magang_seminar.complete', 'magang_seminar.cancel',
                    'magang_surat_selesai.view', 'magang_surat_selesai.create', 'magang_surat_selesai.issue', 'magang_surat_selesai.download',
                    'magang_surat_selesai.reissue', 'magang_surat_selesai.cancel', 'magang_surat_selesai.verify',
                    'reports.view', 'reports.export', 'reports.print',
                    'settings.view', 'settings.update',
                    'profile.view', 'profile.update',
                    'master_data.view', 'master_data.manage',
                    'login_logs.view', 'login_logs.export',
                ]),
            ],
            'Verifikator Berkas' => [
                'label' => 'Verifikator Berkas',
                'description' => 'Verifikasi kelengkapan berkas pengajuan.',
                'color' => '#2563EB',
                'permissions' => $this->permissionIds($permissions, [
                    'dashboard.view',
                    'applicants.view',
                    'applications.view',
                    'verification.view', 'verification.verify', 'verification.approve', 'verification.reject', 'verification.request_revision',
                    'completion.view', 'completion.verify',
                    'magang.view',
                    'magang_verification.view', 'magang_verification.verify', 'magang_verification.approve',
                    'magang_verification.request_revision', 'magang_verification.reject',
                    'profile.view', 'profile.update',
                ]),
            ],
            'Petugas Keuangan' => [
                'label' => 'Petugas Keuangan',
                'description' => 'Penetapan tarif dan penerbitan invoice.',
                'color' => '#CA8A04',
                'permissions' => $this->permissionIds($permissions, [
                    'dashboard.view',
                    'applications.view',
                    'tariff.view', 'tariff.set', 'tariff.edit', 'tariff.generate_invoice',
                    'payments.view',
                    'magang.view',
                    'magang_tariff.view', 'magang_tariff.create', 'magang_tariff.edit',
                    'magang_payment.view',
                    'reports.view',
                    'profile.view', 'profile.update',
                ]),
            ],
            'Verifikator Pembayaran' => [
                'label' => 'Verifikator Pembayaran',
                'description' => 'Verifikasi bukti pembayaran pemohon.',
                'color' => '#9333EA',
                'permissions' => $this->permissionIds($permissions, [
                    'dashboard.view',
                    'applications.view',
                    'payments.view',
                    'payment_verification.view', 'payment_verification.approve', 'payment_verification.reject', 'payment_verification.request_reupload',
                    'magang.view',
                    'magang_tariff.view',
                    'magang_payment.view', 'magang_payment.verify',
                    'profile.view', 'profile.update',
                ]),
            ],
            'Pejabat Penandatangan' => [
                'label' => 'Pejabat Penandatangan',
                'description' => 'Penerbitan dan pengiriman surat izin.',
                'color' => '#DC2626',
                'permissions' => $this->permissionIds($permissions, [
                    'dashboard.view',
                    'applications.view',
                    'approvals.view', 'approvals.approve', 'approvals.reject', 'approvals.return',
                    'letters.generate', 'letters.download', 'letters.send_email', 'letters.verify',
                    'completion.view', 'completion.approve', 'completion.reject',
                    'profile.view', 'profile.update',
                ]),
            ],
            'Direktur' => [
                'label' => 'Direktur',
                'description' => 'Persetujuan akhir dan monitoring laporan.',
                'color' => '#0F766E',
                'permissions' => $this->permissionIds($permissions, [
                    'dashboard.view',
                    'applications.view',
                    'approvals.view', 'approvals.approve', 'approvals.reject', 'approvals.return',
                    'reports.view', 'reports.export', 'reports.print',
                    'letters.download', 'letters.verify',
                    'completion.view',
                    'magang.view',
                    'magang_verification.view',
                    'magang_tariff.view',
                    'magang_payment.view',
                    'magang_orientation.view',
                    'magang_placement.view',
                    'magang_monitoring.view', 'magang_monitoring.view_all',
                    'magang_assessment.view',
                    'magang_seminar.view',
                    'magang_surat_selesai.view', 'magang_surat_selesai.download', 'magang_surat_selesai.verify',
                    'profile.view', 'profile.update',
                ]),
            ],
            'Pemohon Magang' => [
                'label' => 'Pemohon Magang',
                'description' => 'Akun portal per permohonan magang: memantau peserta dan membayar tagihan.',
                'color' => '#0EA5E9',
                'permissions' => $this->permissionIds($permissions, [
                    'magang_portal.view',
                    'magang_portal.pay',
                    'magang_portal.seminar',
                    'profile.view',
                    'profile.update',
                ]),
            ],
            'Pemohon' => [
                'label' => 'Pemohon',
                'description' => 'Akses portal pemohon: pengajuan, pembayaran, dan profil.',
                'color' => '#64748B',
                'permissions' => $this->permissionIds($permissions, [
                    'dashboard.view',
                    'applications.view',
                    'applications.create',
                    'applications.update',
                    'applications.submit',
                    'payments.view',
                    'letters.download',
                    'completion.submit',
                    'profile.view',
                    'profile.update',
                ]),
            ],
        ];

        foreach ($roleDefinitions as $name => $definition) {
            $role = Role::query()->updateOrCreate(
                ['name' => $name],
                [
                    'guard_name' => 'web',
                    'label' => $definition['label'],
                    'description' => $definition['description'],
                    'color' => $definition['color'],
                    'is_active' => true,
                ],
            );

            $role->syncPermissions($definition['permissions']);
        }
    }

    protected function seedSuperAdminUser(): void
    {
        $user = User::query()->updateOrCreate(
            ['username' => 'superadmin'],
            [
                'name' => 'Super Admin',
                'email' => 'superadmin@rsuddaya.go.id',
                'password' => Hash::make('Password123!'),
                'is_active' => true,
                'email_notifications' => true,
                'activated_at' => now(),
                'email_verified_at' => now(),
            ],
        );

        $user->syncRoles(['Super Admin']);
    }

    /**
     * @param  array<string, Permission>  $permissions
     * @param  list<string>  $names
     * @return list<int>
     */
    protected function permissionIds(array $permissions, array $names): array
    {
        return collect($names)
            ->filter(fn (string $name) => isset($permissions[$name]))
            ->map(fn (string $name) => $permissions[$name]->id)
            ->values()
            ->all();
    }
}
