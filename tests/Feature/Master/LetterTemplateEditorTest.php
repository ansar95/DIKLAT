<?php

namespace Tests\Feature\Master;

use App\Livewire\MasterData\LetterTemplates\Create;
use App\Livewire\MasterData\LetterTemplates\Edit;
use App\Models\Master\LetterTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LetterTemplateEditorTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_page_is_accessible_and_saves_template(): void
    {
        $this->get(route('master-data.letter-templates.create'))
            ->assertOk()
            ->assertSeeLivewire(Create::class)
            ->assertSee('Jenis izin + nomor');

        Livewire::test(Create::class)
            ->set('name', 'Template Uji Word')
            ->set('body', '<p>Izin kepada {{nama_pemohon}}</p>')
            ->set('version', '1.0')
            ->set('is_active', true)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect();

        $this->assertDatabaseHas('letter_templates', [
            'name' => 'Template Uji Word',
        ]);
    }

    public function test_edit_page_updates_template_body(): void
    {
        $template = LetterTemplate::factory()->create([
            'name' => 'Template Lama',
            'body' => '<p>Lama</p>',
            'is_active' => true,
        ]);

        $this->get(route('master-data.letter-templates.edit', $template))
            ->assertOk()
            ->assertSeeLivewire(Edit::class);

        Livewire::test(Edit::class, ['template' => $template->id])
            ->set('name', 'Template Baru')
            ->set('body', '<p><strong>Baru</strong> {{nama_pemohon}}</p>')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('letter_templates', [
            'id' => $template->id,
            'name' => 'Template Baru',
            'body' => '<p><strong>Baru</strong> {{nama_pemohon}}</p>',
        ]);
    }
}
