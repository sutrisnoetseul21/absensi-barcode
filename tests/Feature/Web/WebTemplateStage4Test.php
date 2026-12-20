<?php

namespace Tests\Feature\Web;

use App\Models\Guru;
use App\Models\PengaturanSekolah;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\WebArtikel;
use App\Models\WebGaleri;
use App\Models\WebPillar;
use App\Models\WebQuickLink;
use App\Models\WebSarpra;
use App\Models\WebSetting;
use App\Models\WebStatistic;
use App\Support\WebTemplateRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WebTemplateStage4Test extends TestCase
{
    use RefreshDatabase;

    private function seedBase(string $template = 'academy', bool $withContent = true): array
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
            'school_name'             => 'SMA Negeri Uji Nusantara',
            'school_address'          => 'Jl. Pendidikan No. 5',
            'principal_name'          => 'Drs. Kepala Nusantara, M.Pd.',
            'web_template'            => $template,
            'academic_year_id_active' => $tahun->id,
        ]);

        WebSetting::create([
            'id'                        => 1,
            'running_text'              => $withContent ? 'Info Running Text Akademi Teladan' : null,
            'running_text_speed'        => 24,
            'running_text_speed_mobile' => 34,
            'sambutan_kepsek'           => $withContent ? '<p>Selamat datang di portal pendidikan unggulan.</p>' : null,
            'kutipan_kepsek'            => $withContent ? 'Berakhlak mulia, berprestasi, dan berwawasan global.' : null,
            'profil_singkat'            => $withContent ? 'Sekolah modern berbasis karakter dan sains.' : null,
            'visi'                      => $withContent ? 'Terwujudnya lulusan berkarakter dan unggul.' : null,
            'misi'                      => $withContent ? "1. Membina karakter unggul.\n2. Mendorong prestasi akademik." : null,
        ]);

        if ($withContent) {
            WebPillar::create([
                'title'     => 'Program Tahfidz',
                'tag'       => 'Unggulan',
                'desc'      => 'Pembinaan karakter dan hafalan Al-Quran.',
                'icon'      => 'fas fa-book-open',
                'link'      => '/profil',
                'is_active' => true,
                'urutan'    => 1,
            ]);

            WebArtikel::create([
                'judul'        => 'Berita Unggulan Akademi',
                'slug'         => 'berita-unggulan-akademi',
                'konten'       => '<p>Liputan kegiatan riset siswa tingkat nasional.</p>',
                'tipe'         => 'berita',
                'is_published' => true,
                'published_at' => now(),
            ]);

            WebArtikel::create([
                'judul'        => 'Pengumuman Jadwal Ujian Sekolah',
                'slug'         => 'pengumuman-jadwal-ujian-sekolah',
                'konten'       => '<p>Jadwal resmi ujian semester genap.</p>',
                'tipe'         => 'pengumuman',
                'is_published' => true,
                'published_at' => now(),
            ]);

            WebArtikel::create([
                'judul'        => 'Medali Emas OSN Fisika',
                'slug'         => 'medali-emas-osn-fisika',
                'konten'       => '<p>Siswa meraih medali emas tingkat nasional.</p>',
                'tipe'         => 'prestasi',
                'is_published' => true,
                'published_at' => now(),
            ]);

            WebStatistic::create([
                'label' => 'Alumni PTN',
                'value' => '95%',
                'icon'  => 'fas fa-user-graduate',
                'order' => 1,
            ]);

            WebQuickLink::create([
                'title'       => 'PPDB Online',
                'url'         => 'https://example.com/ppdb',
                'icon'        => 'fas fa-user-plus',
                'color_class' => 'bg-emerald-600',
                'order'       => 1,
                'is_active'   => true,
            ]);

            WebSarpra::create([
                'nama_fasilitas' => 'Laboratorium Sains',
                'deskripsi'      => 'Fasilitas praktikum modern.',
                'icon'           => 'fas fa-flask',
                'urutan'         => 1,
            ]);

            WebGaleri::create([
                'judul'     => 'Upacara Hari Pendidikan',
                'foto_path' => 'galeri/upacara.jpg',
                'urutan'    => 1,
            ]);

            Guru::create([
                'name'   => 'Guru Teladan Uji',
                'nip'    => '198801012014011001',
                'gender' => 'L',
                'status' => 'aktif',
            ]);
        }

        Cache::forget('public_pengaturan_sekolah');

        return [$admin, $settings];
    }

    public function test_academy_and_teladan_are_registered_and_ready(): void
    {
        foreach (['academy', 'teladan'] as $key) {
            $this->assertTrue(WebTemplateRegistry::exists($key));
            $this->assertTrue(WebTemplateRegistry::isViewReady($key), "View untuk template {$key} harus tersedia.");
        }
    }

    public function test_academy_template_renders_with_full_and_empty_data(): void
    {
        [$admin] = $this->seedBase('academy', withContent: true);

        $this->get('/')
            ->assertOk()
            ->assertViewIs('beranda.templates.academy.index')
            ->assertSee('SMA Negeri Uji Nusantara')
            ->assertSee('Program Tahfidz')
            ->assertSee('PPDB Online')
            ->assertSee('Info Running Text Akademi Teladan')
            ->assertSee('Berita Unggulan Akademi')
            ->assertSee('Medali Emas OSN Fisika')
            ->assertSee('Pengumuman Jadwal Ujian Sekolah')
            ->assertSee('Terwujudnya lulusan berkarakter dan unggul');

        $this->actingAs($admin)
            ->get('/?preview_template=academy')
            ->assertOk()
            ->assertViewIs('beranda.templates.academy.index')
            ->assertSee('Mode Pratinjau Admin')
            ->assertSee('Akademi Elegan')
            ->assertDontSee('menampilkan fallback');

        auth()->logout();

        WebPillar::query()->delete();
        WebArtikel::query()->delete();
        WebGaleri::query()->delete();
        WebQuickLink::query()->delete();
        WebStatistic::query()->delete();
        WebSarpra::query()->delete();
        Guru::query()->delete();
        WebSetting::first()->update(['running_text' => null, 'visi' => null, 'misi' => null, 'sambutan_kepsek' => null]);

        $this->get('/')
            ->assertOk()
            ->assertViewIs('beranda.templates.academy.index')
            ->assertSee('SMA Negeri Uji Nusantara')
            ->assertSee('Belum ada berita terbaru yang dipublikasikan');
    }

    public function test_teladan_template_renders_with_full_and_empty_data(): void
    {
        [$admin] = $this->seedBase('teladan', withContent: true);

        $this->get('/')
            ->assertOk()
            ->assertViewIs('beranda.templates.teladan.index')
            ->assertSee('SMA Negeri Uji Nusantara')
            ->assertSee('name="search"', false)
            ->assertSee('Info Running Text Akademi Teladan')
            ->assertSee('Pengumuman Jadwal Ujian Sekolah')
            ->assertSee('Berita Unggulan Akademi')
            ->assertSee('Medali Emas OSN Fisika')
            ->assertSee('Drs. Kepala Nusantara, M.Pd.');

        $this->actingAs($admin)
            ->get('/?preview_template=teladan')
            ->assertOk()
            ->assertViewIs('beranda.templates.teladan.index')
            ->assertSee('Mode Pratinjau Admin')
            ->assertSee('Portal Teladan')
            ->assertDontSee('menampilkan fallback');

        auth()->logout();

        WebPillar::query()->delete();
        WebArtikel::query()->delete();
        WebGaleri::query()->delete();
        WebQuickLink::query()->delete();
        WebStatistic::query()->delete();
        WebSarpra::query()->delete();
        Guru::query()->delete();
        WebSetting::first()->update(['running_text' => null, 'visi' => null, 'misi' => null, 'sambutan_kepsek' => null]);

        $this->get('/')
            ->assertOk()
            ->assertViewIs('beranda.templates.teladan.index')
            ->assertSee('SMA Negeri Uji Nusantara')
            ->assertSee('Belum ada pengumuman terbaru saat ini');
    }

    public function test_gallery_pagination_controls_render_in_beranda_safely(): void
    {
        $this->seedBase('classic', withContent: true);

        // Tambah 9 foto lagi (total 10 foto) termasuk judul bertanda kutip
        for ($i = 1; $i <= 9; $i++) {
            WebGaleri::create([
                'judul'     => $i === 1 ? "Kegiatan Jum'at Berkah" : "Dokumentasi Kegiatan {$i}",
                'foto_path' => "galeri/foto-{$i}.jpg",
                'urutan'    => $i,
            ]);
        }

        $this->get('/')
            ->assertOk()
            ->assertSee('perPage: 8', false)
            ->assertSee('Sebelumnya')
            ->assertSee('Berikutnya')
            ->assertSee('Lihat Semua Galeri Foto')
            ->assertSee('Berka');

        $this->get('/')
            ->assertOk()
            ->assertSee('Navigasi galeri kegiatan', false);

        // Showcase juga memiliki pagination inline (6 foto per halaman)
        PengaturanSekolah::first()->update(['web_template' => 'showcase']);
        Cache::forget('public_pengaturan_sekolah');

        $this->get('/')
            ->assertOk()
            ->assertViewIs('beranda.templates.showcase.index')
            ->assertSee('perPage: 6', false)
            ->assertSee('Navigasi galeri kegiatan', false);
    }
}
