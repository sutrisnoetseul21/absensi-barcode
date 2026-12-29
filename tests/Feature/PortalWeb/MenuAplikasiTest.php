<?php

namespace Tests\Feature\PortalWeb;

use App\Livewire\PortalWeb\MenuAplikasi;
use App\Models\PengaturanSekolah;
use App\Models\WebAplikasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MenuAplikasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_school_npsn_persists_and_renders_in_public_footer(): void
    {
        $settings = PengaturanSekolah::create([
            'school_name'    => 'SMP Negeri Uji NPSN',
            'school_npsn'    => '20300548',
            'school_address' => 'Jl. Pendidikan No. 1',
        ]);

        $this->assertSame('20300548', $settings->fresh()->school_npsn);
        $this->assertSame('20300548', $settings->fresh()->npsn);

        $this->get('/')
            ->assertOk()
            ->assertSee('NPSN:')
            ->assertSee('20300548');
    }

    public function test_can_create_edit_toggle_and_delete_menu_aplikasi(): void
    {
        Livewire::test(MenuAplikasi::class)
            ->call('openCreate')
            ->set('name', 'E-Learning Sekolah')
            ->set('url', 'https://elearning.sekolah.sch.id')
            ->set('icon', 'fas fa-graduation-cap')
            ->set('icon_color', 'text-blue-500')
            ->set('is_active', true)
            ->set('order', 1)
            ->call('save')
            ->assertHasNoErrors();

        $item = WebAplikasi::where('name', 'E-Learning Sekolah')->first();
        $this->assertNotNull($item);
        $this->assertSame('https://elearning.sekolah.sch.id', $item->url);
        $this->assertTrue($item->is_active);

        Livewire::test(MenuAplikasi::class)
            ->call('toggleActive', $item->id)
            ->assertHasNoErrors();

        $this->assertFalse($item->fresh()->is_active);

        Livewire::test(MenuAplikasi::class)
            ->call('openEdit', $item->id)
            ->set('name', 'E-Learning Updated')
            ->set('icon_color', 'text-green-500')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('E-Learning Updated', $item->fresh()->name);
        $this->assertSame('text-green-500', $item->fresh()->icon_color);

        Livewire::test(MenuAplikasi::class)
            ->call('confirmDelete', $item->id)
            ->call('delete')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('web_aplikasis', ['id' => $item->id]);
    }
}
