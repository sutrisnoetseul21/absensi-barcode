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

class WebTemplateStage2Test extends TestCase
{
    use RefreshDatabase;

    private function seedBase(string $template, bool $withContent = true): array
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
            'school_name'             => 'SMP Negeri Uji Tahap Dua',
            'school_address'          => 'Jl. Pendidikan No. 2',
            'principal_name'          => 'Drs. Kepala Uji, M.Pd.',
            'web_template'            => $template,
            'academic_year_id_active' => $tahun->id,
        ]);

        WebSetting::create([
            'id'                        => 1,
            'running_text'              => $withContent ? 'Info Running Text Tahap 2' : null,
            'running_text_speed'        => 25,
            'running_text_speed_mobile' => 35,
            'sambutan_kepsek'           => $withContent ? '<p>Assalamu alaikum warahmatullahi wabarakatuh.</p>' : null,
            'kutipan_kepsek'            => $withContent ? 'Belajar sepanjang hayat untuk masa depan gemilang.' : null,
            'profil_singkat'            => $withContent ? 'Sekolah unggul berbasis teknologi.' : null,
            'visi'                      => $withContent ? 'Terwujudnya lulusan berkarakter dan berprestasi.' : null,
            'misi'                      => $withContent ? "1. Meningkatkan mutu pembelajaran.\n2. Menumbuhkan budaya literasi." : null,
            'link_youtube'              => $withContent ? 'https://www.youtube.com/watch?v=dQw4w9WgXcQ' : null,
        ]);

        if ($withContent) {
            WebArtikel::create([
                'judul'        => 'Berita Utama Uji Editorial',
                'slug'         => 'berita-utama-uji-editorial',
                'konten'       => '<p>Isi berita utama untuk verifikasi tampilan template.</p>',
                'tipe'         => 'berita',
                'is_published' => true,
                'published_at' => now(),
            ]);

            WebArtikel::create([
                'judul'        => 'Berita Kedua Uji Grid',
                'slug'         => 'berita-kedua-uji-grid',
                'konten'       => '<p>Isi berita kedua.</p>',
                'tipe'         => 'berita',
                'is_published' => true,
                'published_at' => now()->subDay(),
            ]);

            WebArtikel::create([
                'judul'        => 'Pengumuman Libur Semester',
                'slug'         => 'pengumuman-libur-semester',
                'konten'       => '<p>Libur semester dimulai pekan depan.</p>',
                'tipe'         => 'pengumuman',
                'is_published' => true,
                'published_at' => now(),
            ]);

            WebArtikel::create([
                'judul'        => 'Juara 1 Olimpiade Matematika',
                'slug'         => 'juara-1-olimpiade-matematika',
                'konten'       => '<p>Prestasi membanggakan tingkat kabupaten.</p>',
                'tipe'         => 'prestasi',
                'is_published' => true,
                'published_at' => now(),
            ]);

            WebStatistic::create([
                'label' => 'Siswa Aktif',
                'value' => '720',
                'icon'  => 'fas fa-user-graduate',
                'order' => 1,
            ]);

            WebQuickLink::create([
                'title'       => 'PPDB Online',
                'url'         => 'https://example.com/ppdb',
                'icon'        => 'fas fa-globe',
                'color_class' => 'bg-blue-600',
                'order'       => 1,
                'is_active'   => true,
            ]);

            WebSarpra::create([
                'nama_fasilitas' => 'Laboratorium Komputer',
                'deskripsi'      => 'Fasilitas praktik TIK modern.',
                'icon'           => 'fas fa-desktop',
                'urutan'         => 1,
            ]);

            WebGaleri::create([
                'judul'     => 'Upacara Bendera Senin',
                'foto_path' => 'galeri/upacara.jpg',
                'urutan'    => 1,
            ]);

            Guru::create([
                'name'   => 'Guru Pengajar Uji',
                'nip'    => '198501012010011001',
                'gender' => 'L',
                'status' => 'aktif',
            ]);
        }

        Cache::forget('public_pengaturan_sekolah');

        return [$admin, $settings];
    }

    public function test_registry_reports_editorial_and_corporate_views_ready(): void
    {
        $this->assertTrue(WebTemplateRegistry::isViewReady('classic'));
        $this->assertTrue(WebTemplateRegistry::isViewReady('editorial'));
        $this->assertTrue(WebTemplateRegistry::isViewReady('corporate'));
        $this->assertTrue(WebTemplateRegistry::isViewReady('showcase'));
        $this->assertSame('beranda.templates.editorial.index', WebTemplateRegistry::viewFor('editorial'));
        $this->assertSame('beranda.templates.corporate.index', WebTemplateRegistry::viewFor('corporate'));
    }

    public function test_editorial_template_renders_with_full_and_empty_data(): void
    {
        $this->seedBase('editorial', withContent: true);

        $this->get('/')
            ->assertOk()
            ->assertViewIs('beranda.templates.editorial.index')
            ->assertSee('SMP Negeri Uji Tahap Dua')
            ->assertSee('Berita Utama Uji Editorial')
            ->assertSee('Pengumuman Libur Semester')
            ->assertSee('Info Running Text Tahap 2')
            ->assertSee('Juara 1 Olimpiade Matematika')
            ->assertSee('PPDB Online')
            ->assertSee('Terwujudnya lulusan berkarakter');

        // Kosongkan konten untuk uji empty state
        WebArtikel::query()->delete();
        WebGaleri::query()->delete();
        WebQuickLink::query()->delete();
        WebStatistic::query()->delete();
        WebSarpra::query()->delete();
        Guru::query()->delete();
        WebSetting::first()->update(['running_text' => null, 'link_youtube' => null]);

        $this->get('/')
            ->assertOk()
            ->assertViewIs('beranda.templates.editorial.index')
            ->assertSee('SMP Negeri Uji Tahap Dua')
            ->assertSee('Belum ada berita dipublikasikan');
    }

    public function test_corporate_template_renders_with_full_and_empty_data(): void
    {
        $this->seedBase('corporate', withContent: true);

        $this->get('/')
            ->assertOk()
            ->assertViewIs('beranda.templates.corporate.index')
            ->assertSee('SMP Negeri Uji Tahap Dua')
            ->assertSee('Website Resmi Instansi Pendidikan')
            ->assertSee('Terwujudnya lulusan berkarakter')
            ->assertSee('Meningkatkan mutu pembelajaran')
            ->assertSee('720')
            ->assertSee('PPDB Online')
            ->assertSee('Laboratorium Komputer')
            ->assertSee('Info Running Text Tahap 2');

        WebArtikel::query()->delete();
        WebGaleri::query()->delete();
        WebQuickLink::query()->delete();
        WebStatistic::query()->delete();
        WebSarpra::query()->delete();
        Guru::query()->delete();
        WebSetting::first()->update(['running_text' => null, 'visi' => null, 'misi' => null, 'sambutan_kepsek' => null]);

        $this->get('/')
            ->assertOk()
            ->assertViewIs('beranda.templates.corporate.index')
            ->assertSee('SMP Negeri Uji Tahap Dua')
            ->assertSee('Layanan Publik');
    }

    public function test_admin_preview_renders_editorial_and_corporate_without_fallback_notice(): void
    {
        [$admin] = $this->seedBase('classic', withContent: true);

        $this->actingAs($admin)
            ->get('/?preview_template=editorial')
            ->assertOk()
            ->assertViewIs('beranda.templates.editorial.index')
            ->assertSee('Mode Pratinjau Admin')
            ->assertDontSee('menampilkan fallback');

        $this->actingAs($admin)
            ->get('/?preview_template=corporate')
            ->assertOk()
            ->assertViewIs('beranda.templates.corporate.index')
            ->assertSee('Mode Pratinjau Admin')
            ->assertDontSee('menampilkan fallback');
    }
}
