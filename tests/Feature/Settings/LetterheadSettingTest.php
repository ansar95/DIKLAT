<?php

namespace Tests\Feature\Settings;

use App\Livewire\Settings\Index as SettingsIndex;
use App\Models\AppSetting;
use App\Services\Settings\LetterheadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class LetterheadSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_page_renders_letterhead_section(): void
    {
        $this->get(route('settings.index'))
            ->assertOk()
            ->assertSeeLivewire(SettingsIndex::class)
            ->assertSee('Kop Surat Izin');
    }

    public function test_admin_can_upload_and_remove_letterhead(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('kop-surat.png', 1200, 280);

        Livewire::test(SettingsIndex::class)
            ->set('letterhead', $file)
            ->call('saveLetterhead')
            ->assertHasNoErrors();

        $path = AppSetting::getValue(AppSetting::LETTERHEAD_PATH);
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
        $this->assertTrue(app(LetterheadService::class)->hasLetterhead());

        Livewire::test(SettingsIndex::class)
            ->call('removeLetterhead')
            ->assertHasNoErrors();

        $this->assertNull(AppSetting::getValue(AppSetting::LETTERHEAD_PATH));
        $this->assertFalse(app(LetterheadService::class)->hasLetterhead());
    }

    public function test_letterhead_absolute_path_is_available_for_pdf(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('kop.jpg', 1000, 220);
        $stored = app(LetterheadService::class)->store($file);

        $absolute = app(LetterheadService::class)->absolutePath();

        $this->assertSame($stored, AppSetting::getValue(AppSetting::LETTERHEAD_PATH));
        $this->assertNotNull($absolute);
        $this->assertFileExists($absolute);
    }
}
