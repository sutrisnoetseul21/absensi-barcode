<?php

namespace Tests\Feature\Web;

use App\Models\Guru;
use App\Models\PengaturanSekolah;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\WebArtikel;
use App\Models\WebGaleri;
use App\Models\WebQuickLink;
use App\Models\WebSarpra;
use App\Models\WebStatistic;
use App\Models\WebSetting;
use App\Support\WebTemplateRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WebTemplateStage3Test extends TestCase
{
    use RefreshDatabase;

    private function seedBase(string $template = 'showcase', bool $withContent = true): array
    {
        $roleSuper = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->assignRole($roleSuper);

        $tahun = TahunAjaran::create([
            'name'       => '2026/2027',
            'start_year' => 2026,
            'end_year'   => 2027,
            'status'     => 'aktif',
        ]);

        $settings = PengaturanSekolah::create([
            'school_name'             => 'SMP Negeri Uji Showcase',
            'school_address'          => 'Jl. Merdeka No. 3',
            'principal_name'          => 'Dr. Kepala Showcase, M.Pd.',
            'web_template'            => $template,
            'academic_year_id_active' => $tahun->id,
        ]);

        WebSetting::create([
            'id'                        => 1,
            'running_text'              => $withContent ? 'Info Running Text Showcase' : null,
            'running_text_speed'        => 22,
            'running_text_speed_mobile' => 32,
            'sambutan_kepsek'           => $withContent ? '<p>Selamat datang di sekolah kreatif kami.</p>' : null,
            'kutipan_kepsek'            => $withContent ? 'Kreativitas dan integritas menuju masa depan.' : null,
            'profil_singkat'            => $withContent ? 'Sekolah digital berbasis proyek.' : null,
            'visi'                      => $withContent ? 'Unggul dalam prestasi dan inovasi.' : null,
            'misi'                      => $withContent ? "1. Mengembangkan bakat siswa.\n2. Memperkuat karakter." : null,
            'link_youtube'              => $withContent ? 'https://youtu.be/dQw4w9WgXcQ' : null,
        ]);

        if ($withContent) {
            WebArtikel::create([
                'judul'        => 'Berita Inovasi Showcase',
                'slug'         => 'berita-inovasi-showcase',
                'konten'       => '<p>Liputan pameran karya siswa.</p>',
                'tipe'         => 'berita',
                'is_published' => true,
                'published_at' => now(),
            ]);

            WebArtikel::create([
                'judul'        => 'Pengumuman PPDB Showcase',
                'slug'         => 'pengumuman-ppdb-showcase',
                'konten'       => '<p>Pendaftaran peserta didik baru segera dibuka.</p>',
                'tipe'         => 'pengumuman',
                'is_published' => true,
                'published_at' => now(),
            ]);

            WebArtikel::create([
                'judul'        => 'Juara 1 Robotika Nasional',
                'slug'         => 'juara-1-robotika-nasional',
                'konten'       => '<p>Tim robotika meraih emas.</p>',
                'tipe'         => 'prestasi',
                'is_published' => true,
                'published_at' => now(),
            ]);

            WebStatistic::create([
                'label' => 'Ekstrakurikuler',
                'value' => '18',
                'icon'  => 'fas fa-star',
                'order' => 1,
            ]);

            WebQuickLink::create([
                'title'       => 'Portal E-Learning',
                'url'         => 'https://example.com/lms',
                'icon'        => 'fas fa-laptop',
                'color_class' => 'bg-indigo-600',
                'order'       => 1,
                'is_active'   => true,
            ]);

            WebSarpra::create([
                'nama_fasilitas' => 'Studio Multimedia',
                'deskripsi'      => 'Ruang produksi kreatif siswa.',
                'icon'           => 'fas fa-video',
                'urutan'         => 1,
            ]);

            WebGaleri::create([
                'judul'     => 'Pameran Karya Siswa',
                'foto_path' => 'galeri/pameran.jpg',
                'urutan'    => 1,
            ]);

            Guru::create([
                'name'   => 'Guru Kreatif Uji',
                'nip'    => '199001012015012001',
                'gender' => 'P',
                'status' => 'aktif',
            ]);
        }

        Cache::forget('public_pengaturan_sekolah');

        return [$admin, $settings];
    }

    public function test_all_four_templates_report_ready_in_registry(): void
    {
        foreach (['classic', 'editorial', 'corporate', 'showcase'] as $key) {
            $this->assertTrue(WebTemplateRegistry::isViewReady($key), "View untuk template {$key} harus tersedia.");
        }
    }

    public function test_showcase_template_renders_with_full_and_empty_data(): void
    {
        $this->seedBase('showcase', withContent: true);

        $this->get('/')
            ->assertOk()
            ->assertViewIs('beranda.templates.showcase.index')
            ->assertSee('SMP Negeri Uji Showcase')
            ->assertSee('overflow-x-hidden')
            ->assertSee('Info Running Text Showcase')
            ->assertSee('Unggul dalam prestasi dan inovasi')
            ->assertSee('Pameran Karya Siswa')
            ->assertSee('Juara 1 Robotika Nasional')
            ->assertSee('Berita Inovasi Showcase')
            ->assertSee('Pengumuman PPDB Showcase')
            ->assertSee('Portal E-Learning')
            ->assertSee('Studio Multimedia');

        WebArtikel::query()->delete();
        WebGaleri::query()->delete();
        WebQuickLink::query()->delete();
        WebStatistic::query()->delete();
        WebSarpra::query()->delete();
        Guru::query()->delete();
        WebSetting::first()->update(['running_text' => null, 'link_youtube' => null, 'visi' => null, 'misi' => null]);

        $this->get('/')
            ->assertOk()
            ->assertViewIs('beranda.templates.showcase.index')
            ->assertSee('SMP Negeri Uji Showcase')
            ->assertSee('Belum ada berita dipublikasikan');
    }

    public function test_switching_sequentially_across_all_four_templates_works(): void
    {
        [$admin, $settings] = $this->seedBase('classic', withContent: true);

        foreach (WebTemplateRegistry::keys() as $key) {
            $settings->update(['web_template' => $key]);
            Cache::forget('public_pengaturan_sekolah');

            $this->get('/')
                ->assertOk()
                ->assertViewIs("beranda.templates.{$key}.index")
                ->assertSee('SMP Negeri Uji Showcase');

            $this->actingAs($admin)
                ->get("/?preview_template={$key}")
                ->assertOk()
                ->assertViewIs("beranda.templates.{$key}.index")
                ->assertSee('Mode Pratinjau Admin')
                ->assertDontSee('menampilkan fallback');

            auth()->logout();
        }
    }
}
