<?php

namespace Database\Seeders;

use App\Models\Master\EmailTemplate;
use Illuminate\Database\Seeder;

class UserEmailTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            'USER_CREATED' => [
                'name' => 'Akun Pengguna Baru',
                'subject' => 'Akun DIKLAT RSUD Daya Anda Telah Dibuat',
                'body' => <<<'HTML'
<p>Yth. {{nama}},</p>
<p>Akun Anda telah dibuat di sistem DIKLAT RSUD Daya Kota Makassar.</p>
<ul>
<li>Username: <strong>{{username}}</strong></li>
<li>Email: <strong>{{email}}</strong></li>
<li>Password: <strong>{{password}}</strong></li>
<li>Peran: <strong>{{role}}</strong></li>
</ul>
<p>Silakan login dan segera ubah password Anda.</p>
<p>Terima kasih.</p>
HTML,
            ],
            'USER_PASSWORD_RESET' => [
                'name' => 'Reset Password Pengguna',
                'subject' => 'Password Akun DIKLAT RSUD Daya Direset',
                'body' => <<<'HTML'
<p>Yth. {{nama}},</p>
<p>Password akun Anda ({{username}}) telah direset oleh administrator.</p>
<p>Password baru: <strong>{{password}}</strong></p>
<p>Silakan login dan segera ubah password Anda.</p>
<p>Terima kasih.</p>
HTML,
            ],
            'USER_ROLE_CHANGED' => [
                'name' => 'Perubahan Peran Pengguna',
                'subject' => 'Peran Akun DIKLAT RSUD Daya Diperbarui',
                'body' => <<<'HTML'
<p>Yth. {{nama}},</p>
<p>Peran akun Anda ({{username}}) telah diperbarui.</p>
<p>Peran saat ini: <strong>{{role}}</strong></p>
<p>{{catatan}}</p>
<p>Terima kasih.</p>
HTML,
            ],
            'USER_DEACTIVATED' => [
                'name' => 'Akun Pengguna Dinonaktifkan',
                'subject' => 'Akun DIKLAT RSUD Daya Dinonaktifkan',
                'body' => <<<'HTML'
<p>Yth. {{nama}},</p>
<p>Akun Anda ({{username}}) telah dinonaktifkan.</p>
<p>{{catatan}}</p>
<p>Hubungi administrator jika Anda memerlukan bantuan.</p>
HTML,
            ],
            'USER_ACTIVATED' => [
                'name' => 'Akun Pengguna Diaktifkan',
                'subject' => 'Akun DIKLAT RSUD Daya Diaktifkan Kembali',
                'body' => <<<'HTML'
<p>Yth. {{nama}},</p>
<p>Akun Anda ({{username}}) telah diaktifkan kembali.</p>
<p>{{catatan}}</p>
<p>Silakan login ke sistem DIKLAT RSUD Daya.</p>
HTML,
            ],
        ];

        foreach ($templates as $code => $data) {
            EmailTemplate::query()->updateOrCreate(
                ['code' => $code],
                [
                    'name' => $data['name'],
                    'subject' => $data['subject'],
                    'body' => $data['body'],
                    'is_active' => true,
                ],
            );
        }
    }
}
