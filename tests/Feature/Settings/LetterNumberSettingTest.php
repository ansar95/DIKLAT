<?php

namespace Tests\Feature\Settings;

use App\Livewire\Settings\Index as SettingsIndex;
use App\Models\AppSetting;
use App\Models\Master\Service;
use App\Services\Approval\LetterNumberGenerator;
use App\Services\Settings\LetterNumberSettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LetterNumberSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_page_shows_letter_number_format_section(): void
    {
        $this->get(route('settings.index'))
            ->assertOk()
            ->assertSee('Format Nomor Surat Izin')
            ->assertSee('Contoh hasil');
    }

    public function test_admin_can_save_letter_number_format(): void
    {
        Livewire::test(SettingsIndex::class)
            ->set('letter_number_format', '{PREFIX}/{SERVICE}/{YEAR}/{SEQ}')
            ->set('letter_number_prefix', 'RSUD')
            ->set('letter_number_seq_padding', 3)
            ->call('saveLetterNumberFormat')
            ->assertHasNoErrors();

        $this->assertSame('{PREFIX}/{SERVICE}/{YEAR}/{SEQ}', AppSetting::getValue(AppSetting::LETTER_NUMBER_FORMAT));
        $this->assertSame('RSUD', AppSetting::getValue(AppSetting::LETTER_NUMBER_PREFIX));
        $this->assertSame('3', AppSetting::getValue(AppSetting::LETTER_NUMBER_SEQ_PADDING));

        $service = Service::factory()->create(['code' => 'PEN']);
        $number = app(LetterNumberGenerator::class)->generate($service);

        $this->assertSame('RSUD/PEN/'.now()->year.'/001', $number);
    }

    public function test_format_requires_seq_placeholder(): void
    {
        Livewire::test(SettingsIndex::class)
            ->set('letter_number_format', '{PREFIX}/{YEAR}')
            ->set('letter_number_prefix', 'DIKLAT')
            ->set('letter_number_seq_padding', 4)
            ->call('saveLetterNumberFormat')
            ->assertHasErrors(['letter_number_format']);
    }

    public function test_preview_uses_current_form_values(): void
    {
        $preview = app(LetterNumberSettingService::class)->preview(
            '800/{SEQ}/{YEAR}',
            'X',
            4,
        );

        $this->assertSame('800/0001/'.now()->year, $preview);
    }

    public function test_preview_supports_roman_month_placeholder(): void
    {
        $preview = app(LetterNumberSettingService::class)->preview(
            '{PREFIX}/{MONTH_ROMAN}/{SEQ}',
            'DIKLAT',
            4,
        );

        $roman = \App\Support\RomanNumeral::fromMonth((int) now()->month);
        $this->assertSame('DIKLAT/'.$roman.'/0001', $preview);
    }

    public function test_application_timezone_is_makassar(): void
    {
        $this->assertSame('Asia/Makassar', config('app.timezone'));
    }
}
