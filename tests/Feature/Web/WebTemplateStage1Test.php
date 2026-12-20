<?php

namespace Tests\Feature\Web;

use App\Filament\Sistem\Pages\SistemThemeSettingsPage;
use App\Models\PengaturanSekolah;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\WebSetting;
use App\Support\WebTemplateRegistry;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WebTemplateStage1Test extends TestCase
{
    use RefreshDatabase;

    private function seedBase(string $webTemplate = 'classic'): array
    {
        $roleSuper = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $rolePortalSistem = Role::firstOrCreate(['name' => 'admin_portal_sistem', 'guard_name' => 'web']);
        $roleSiswa = Role::firstOrCreate(['name' => 'siswa', 'guard_name' => 'web']);

        $superAdmin = User::factory()->create();
        $superAdmin->assignRole($roleSuper);

        $portalSistemAdmin = User::factory()->create();
        $portalSistemAdmin->assignRole($rolePortalSistem);

        $siswaUser = User::factory()->create();
        $siswaUser->assignRole($roleSiswa);

        $tahun = TahunAjaran::create([
            'name'       => '2026/2027',
            'start_year' => 2026,
            'end_year'   => 2027,
            'status'     => 'aktif',
        ]);

        $settings = PengaturanSekolah::create([
            'school_name'             => 'SMP Negeri Uji Template',
            'school_address'          => 'Jl. Pendidikan No. 1',
            'principal_name'          => 'Kepala Sekolah Uji',
            'web_template'            => $webTemplate,
            'academic_year_id_active' => $tahun->id,
        ]);

        WebSetting::create([
            'id'           => 1,
            'running_text' => 'Pengumuman Running Text Uji Template',
        ]);

        return [$superAdmin, $portalSistemAdmin, $siswaUser, $settings];
    }

    public function test_registry_resolves_valid_keys_and_falls_back_safely(): void
    {
        $this->assertSame(['classic', 'editorial', 'corporate', 'showcase', 'academy', 'teladan'], WebTemplateRegistry::keys());
        $this->assertTrue(WebTemplateRegistry::exists('editorial'));
        $this->assertFalse(WebTemplateRegistry::exists('tidak_ada'));
        $this->assertSame('classic', WebTemplateRegistry::resolve(null));
        $this->assertSame('classic', WebTemplateRegistry::resolve('tidak_ada'));
        $this->assertSame('corporate', WebTemplateRegistry::resolve('corporate'));
        $this->assertSame('beranda.templates.classic.index', WebTemplateRegistry::viewFor('classic'));
        $this->assertSame('beranda.templates.classic.index', WebTemplateRegistry::viewFor('tidak_ada'));
    }

    public function test_beranda_renders_classic_by_default_and_falls_back_on_invalid_template(): void
    {
        [, , , $settings] = $this->seedBase('classic');

        $this->get('/')
            ->assertOk()
            ->assertViewIs('beranda.templates.classic.index')
            ->assertSee('SMP Negeri Uji Template')
            ->assertSee('Pengumuman Running Text Uji Template')
            ->assertDontSee('Mode Pratinjau Admin');

        $settings->update(['web_template' => 'template_ngawur']);
        Cache::forget('public_pengaturan_sekolah');

        $this->get('/')
            ->assertOk()
            ->assertViewIs('beranda.templates.classic.index')
            ->assertSee('SMP Negeri Uji Template');
    }

    public function test_sistem_theme_settings_page_renders_all_templates_saves_and_clears_cache(): void
    {
        [$superAdmin, , , $settings] = $this->seedBase('classic');
        $this->actingAs($superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('sistem'));

        Cache::put('public_pengaturan_sekolah', ['stale' => true], 300);

        Livewire::test(SistemThemeSettingsPage::class)
            ->assertSee('Klasik Modern (Default)')
            ->assertSee('Portal Berita / Editorial')
            ->assertSee('Instansi Resmi')
            ->assertSee('Visual Modern / Bento')
            ->assertSee('Akademi Elegan')
            ->assertSee('Portal Teladan')
            ->set('data.web_template', 'editorial')
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('editorial', $settings->fresh()->web_template);
        $this->assertFalse(Cache::has('public_pengaturan_sekolah'));

        // Simpan nilai invalid -> otomatis dinormalisasi ke 'classic'
        Livewire::test(SistemThemeSettingsPage::class)
            ->set('data.web_template', 'invalid_key')
            ->call('save');

        $this->assertSame('classic', $settings->fresh()->web_template);
    }

    public function test_preview_template_query_only_works_for_authorized_admins(): void
    {
        [$superAdmin, $portalSistemAdmin, $siswaUser] = $this->seedBase('classic');

        // 1. Tamu -> diabaikan
        $this->get('/?preview_template=editorial')
            ->assertOk()
            ->assertViewHas('isPreviewTemplate', false)
            ->assertViewHas('activeTemplate', 'classic')
            ->assertDontSee('Mode Pratinjau Admin');

        // 2. Siswa -> diabaikan
        $this->actingAs($siswaUser)
            ->get('/?preview_template=editorial')
            ->assertOk()
            ->assertViewHas('isPreviewTemplate', false)
            ->assertViewHas('activeTemplate', 'classic')
            ->assertDontSee('Mode Pratinjau Admin');

        // 3. Super Admin -> preview aktif
        $this->actingAs($superAdmin)
            ->get('/?preview_template=editorial')
            ->assertOk()
            ->assertViewHas('isPreviewTemplate', true)
            ->assertViewHas('activeTemplate', 'editorial')
            ->assertSee('Mode Pratinjau Admin')
            ->assertSee('Portal Berita / Editorial');

        // 4. Admin Portal Sistem -> preview aktif
        $this->actingAs($portalSistemAdmin)
            ->get('/?preview_template=corporate')
            ->assertOk()
            ->assertViewHas('isPreviewTemplate', true)
            ->assertViewHas('activeTemplate', 'corporate')
            ->assertSee('Mode Pratinjau Admin')
            ->assertSee('Instansi Resmi');

        // 5. Key tidak valid oleh admin -> diabaikan
        $this->actingAs($superAdmin)
            ->get('/?preview_template=tidak_ada')
            ->assertOk()
            ->assertViewHas('isPreviewTemplate', false)
            ->assertViewHas('activeTemplate', 'classic')
            ->assertDontSee('Mode Pratinjau Admin');
    }
}
