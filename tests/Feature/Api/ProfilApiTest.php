<?php

namespace Tests\Feature\Api;

use App\Models\PengaturanSekolah;
use App\Models\WebSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilApiTest extends TestCase
{
    use RefreshDatabase;

    private string $token = 'test-secret-posting-api-token-1234567890abcdef';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.posting_api.token', $this->token);
        Storage::fake('public');
    }

    public function test_profil_endpoints_require_valid_bearer_token(): void
    {
        $this->getJson('/api/profil')
            ->assertStatus(401)
            ->assertJsonPath('status', 'error');

        $this->putJson('/api/profil/visi-misi', [
            'visi' => 'Visi uji',
            'misi' => ['Misi satu'],
        ])->assertStatus(401);

        $this->patchJson('/api/profil/pengaturan', [
            'nama_kepala_sekolah' => 'Anni Sulistyawati, S.Pd., M.Pd.',
        ])->assertStatus(401);

        $this->withToken('invalid-token')
            ->getJson('/api/profil')
            ->assertStatus(401);
    }

    public function test_get_profil_returns_expected_structure_and_parsed_lists(): void
    {
        PengaturanSekolah::create([
            'school_name'    => 'SMP Negeri 3 Kedungreja',
            'principal_name' => 'Anni Sulistyawati, S.Pd.',
        ]);

        WebSetting::instance()->update([
            'sambutan_kepsek' => '<p>Assalamu alaikum warahmatullahi wabarakatuh.</p><p>Selamat datang.</p>',
            'kutipan_kepsek'  => 'Unggul dan berkarakter.',
            'profil_singkat'  => '<p>Sekolah penggerak di Kedungreja.</p>',
            'visi'            => '<p>Terwujudnya lulusan beriman dan unggul.</p>',
            'misi'            => '<ol><li>Melaksanakan pembelajaran aktif.</li><li>Membiasakan budaya bersih.</li></ol>',
            'tujuan'          => "1. Meningkatkan prestasi akademik.\n2. Membentuk akhlak mulia.",
            'running_text'    => 'Info PPDB 2026',
            'link_ig'         => 'https://instagram.com/smpn3kedungreja',
            'stat_tenaga_kependidikan' => 14,
        ]);

        $response = $this->withToken($this->token)->getJson('/api/profil');

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.nama_sekolah', 'SMP Negeri 3 Kedungreja')
            ->assertJsonPath('data.nama_kepala_sekolah', 'Anni Sulistyawati, S.Pd.')
            ->assertJsonPath('data.kutipan_kepsek', 'Unggul dan berkarakter.')
            ->assertJsonPath('data.profil_singkat', 'Sekolah penggerak di Kedungreja.')
            ->assertJsonPath('data.visi', 'Terwujudnya lulusan beriman dan unggul.')
            ->assertJsonPath('data.misi', [
                'Melaksanakan pembelajaran aktif.',
                'Membiasakan budaya bersih.',
            ])
            ->assertJsonPath('data.tujuan', [
                'Meningkatkan prestasi akademik.',
                'Membentuk akhlak mulia.',
            ])
            ->assertJsonPath('data.running_text', 'Info PPDB 2026')
            ->assertJsonPath('data.link_ig', 'https://instagram.com/smpn3kedungreja')
            ->assertJsonPath('data.stat_tenaga_kependidikan', 14);

        $this->assertStringContainsString('Assalamu alaikum', (string) $response->json('data.sambutan'));
    }

    public function test_put_visi_misi_validation_and_persistence_and_homepage_render(): void
    {
        PengaturanSekolah::create([
            'school_name'    => 'SMP Negeri 3 Kedungreja',
            'principal_name' => 'Anni Sulistyawati, S.Pd., M.Pd.',
        ]);

        // Validasi: visi kosong / misi kosong -> 422
        $this->withToken($this->token)
            ->putJson('/api/profil/visi-misi', [
                'visi' => '   ',
                'misi' => [],
            ])
            ->assertStatus(422)
            ->assertJsonPath('status', 'error')
            ->assertJsonStructure(['status', 'message', 'errors' => ['visi', 'misi']]);

        // Update valid
        $payload = [
            'visi' => 'Terwujudnya Lulusan yang Beriman, Unggul, Sehat, Kreatif, dan Berwawasan Lingkungan.',
            'misi' => [
                'Menumbuhkan penghayatan ajaran agama.',
                'Melaksanakan pembelajaran aktif dan inovatif.',
                'Mengembangkan budaya lingkungan bersih dan sehat.',
            ],
            'tujuan' => [
                'Meningkatkan ketaqwaan peserta didik.',
                'Meningkatkan capaian literasi dan numerasi.',
            ],
        ];

        $response = $this->withToken($this->token)
            ->putJson('/api/profil/visi-misi', $payload);

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.visi', $payload['visi'])
            ->assertJsonPath('data.misi', $payload['misi'])
            ->assertJsonPath('data.tujuan', $payload['tujuan']);

        $setting = WebSetting::instance();
        $this->assertSame($payload['visi'], $setting->visi);
        $this->assertStringContainsString('<ol>', (string) $setting->misi);
        $this->assertStringContainsString('<li>Menumbuhkan penghayatan ajaran agama.</li>', (string) $setting->misi);
        $this->assertStringContainsString('<li>Meningkatkan ketaqwaan peserta didik.</li>', (string) $setting->tujuan);

        // Pastikan beranda menampilkan Visi, Misi bernomor, dan Tujuan dengan judul jelas
        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee('Visi');
        $home->assertSee('Misi');
        $home->assertSee('Tujuan');
        $home->assertSee($payload['visi']);
        $home->assertSee('Melaksanakan pembelajaran aktif dan inovatif.');
        $home->assertSee('Meningkatkan capaian literasi dan numerasi.');
    }

    public function test_patch_pengaturan_updates_partial_fields_without_overwriting_others(): void
    {
        PengaturanSekolah::create([
            'school_name'    => 'SMP Negeri 3 Kedungreja',
            'principal_name' => 'Anni Sulistyawati, S.Pd.',
        ]);

        WebSetting::instance()->update([
            'visi'         => 'Visi tetap dipertahankan.',
            'misi'         => '<ol><li>Misi tetap ada.</li></ol>',
            'running_text' => 'Teks lama',
        ]);

        // Kosong -> 422
        $this->withToken($this->token)
            ->patchJson('/api/profil/pengaturan', [])
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');

        // Parsial update nama kepala sekolah + running text + sosmed + sambutan
        $response = $this->withToken($this->token)
            ->patchJson('/api/profil/pengaturan', [
                'nama_kepala_sekolah'      => 'Anni Sulistyawati, S.Pd., M.Pd.',
                'running_text'             => 'PPDB 2026 Dibuka!',
                'sambutan'                 => "Selamat datang di website resmi.\n\nMari berprestasi bersama.",
                'link_youtube'             => 'https://youtube.com/@smpn3kedungreja',
                'stat_tenaga_kependidikan' => 18,
            ]);

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.nama_kepala_sekolah', 'Anni Sulistyawati, S.Pd., M.Pd.')
            ->assertJsonPath('data.running_text', 'PPDB 2026 Dibuka!')
            ->assertJsonPath('data.link_youtube', 'https://youtube.com/@smpn3kedungreja')
            ->assertJsonPath('data.stat_tenaga_kependidikan', 18)
            ->assertJsonPath('data.visi', 'Visi tetap dipertahankan.')
            ->assertJsonPath('data.misi', ['Misi tetap ada.']);

        $this->assertDatabaseHas('school_settings', [
            'principal_name' => 'Anni Sulistyawati, S.Pd., M.Pd.',
        ]);
    }

    public function test_post_pengaturan_uploads_and_compresses_profile_images_under_1mb(): void
    {
        PengaturanSekolah::create([
            'school_name'    => 'SMP Negeri 3 Kedungreja',
            'principal_name' => 'Anni Sulistyawati, S.Pd., M.Pd.',
        ]);

        $heroFile = UploadedFile::fake()->image('hero.png', 2400, 1200);
        $kepsekFile = UploadedFile::fake()->image('kepsek.png', 1200, 1600);

        $response = $this->withToken($this->token)
            ->post('/api/profil/pengaturan', [
                'hero_image'         => $heroFile,
                'foto_kepsek'        => $kepsekFile,
                'posisi_foto_kepsek' => 'top',
            ], ['Accept' => 'application/json']);

        $response->assertOk()
            ->assertJsonPath('status', 'success');

        $setting = WebSetting::instance();
        $this->assertNotNull($setting->hero_image);
        $this->assertNotNull($setting->foto_kepsek);
        $this->assertStringEndsWith('.jpg', $setting->hero_image);
        $this->assertStringEndsWith('.jpg', $setting->foto_kepsek);
        $this->assertTrue(Storage::disk('public')->exists($setting->hero_image));
        $this->assertTrue(Storage::disk('public')->exists($setting->foto_kepsek));
        $this->assertLessThan(1024 * 1024, Storage::disk('public')->size($setting->hero_image));
        $this->assertLessThan(1024 * 1024, Storage::disk('public')->size($setting->foto_kepsek));
    }

    public function test_running_text_speed_desktop_and_mobile_via_api_and_homepage_render(): void
    {
        PengaturanSekolah::create([
            'school_name'    => 'SMP Negeri 3 Kedungreja',
            'principal_name' => 'Anni Sulistyawati, S.Pd., M.Pd.',
        ]);

        // Out of range -> 422
        $this->withToken($this->token)
            ->patchJson('/api/profil/pengaturan', [
                'running_text_speed'        => 2,
                'running_text_speed_mobile' => 999,
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['running_text_speed', 'running_text_speed_mobile']]);

        // Valid update
        $this->withToken($this->token)
            ->patchJson('/api/profil/pengaturan', [
                'running_text'              => 'Informasi penting sekolah.',
                'running_text_speed'        => 28,
                'running_text_speed_mobile' => 45,
            ])
            ->assertOk()
            ->assertJsonPath('data.running_text_speed', 28)
            ->assertJsonPath('data.running_text_speed_mobile', 45);

        // Verify GET /api/profil returns both speeds
        $this->withToken($this->token)
            ->getJson('/api/profil')
            ->assertOk()
            ->assertJsonPath('data.running_text_speed', 28)
            ->assertJsonPath('data.running_text_speed_mobile', 45);

        // Verify beranda renders separate CSS variables for mobile and desktop
        $this->get('/')
            ->assertOk()
            ->assertSee('--marquee-speed-mobile: 45s; --marquee-speed-desktop: 28s;', false);
    }

    public function test_school_npsn_and_complementary_fields_update_while_blocking_school_identity_change(): void
    {
        $sekolah = PengaturanSekolah::create([
            'school_name'    => 'SMP Negeri 3 Kedungreja',
            'school_level'   => 'SMP',
            'school_status'  => 'negeri',
            'principal_name' => 'Anni Sulistyawati, S.Pd.',
        ]);

        // Dilarang mengubah school_name / nama_sekolah / school_level / school_status -> 422
        $this->withToken($this->token)
            ->patchJson('/api/profil/pengaturan', [
                'school_name'   => 'Sekolah Lain',
                'school_level'  => 'SMA',
                'school_status' => 'swasta',
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['school_name', 'school_level', 'school_status']]);

        $this->withToken($this->token)
            ->patchJson('/api/profil/pengaturan', [
                'nama_sekolah' => 'Nama Lain',
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['nama_sekolah']]);

        $this->assertSame('SMP Negeri 3 Kedungreja', $sekolah->fresh()->school_name);
        $this->assertSame('SMP', $sekolah->fresh()->school_level);
        $this->assertSame('negeri', $sekolah->fresh()->school_status);

        // Update NPSN & pelengkap identitas sekolah (sukses)
        $this->withToken($this->token)
            ->patchJson('/api/profil/pengaturan', [
                'school_npsn'    => '20300548',
                'school_address' => 'Jl. Raya Kedungreja No. 1',
                'kota'           => 'Cilacap',
                'school_email'   => 'info@smpn3kedungreja.sch.id',
                'school_phone'   => '(0280) 123456',
                'principal_nip'  => '197001011998022001',
            ])
            ->assertOk()
            ->assertJsonPath('data.school_npsn', '20300548')
            ->assertJsonPath('data.school_address', 'Jl. Raya Kedungreja No. 1')
            ->assertJsonPath('data.kota', 'Cilacap')
            ->assertJsonPath('data.school_email', 'info@smpn3kedungreja.sch.id')
            ->assertJsonPath('data.school_phone', '(0280) 123456')
            ->assertJsonPath('data.principal_nip', '197001011998022001');

        // Upload logo sekolah & logo pemda via POST multipart
        $logoFile = UploadedFile::fake()->image('logo.png', 300, 300);
        $districtFile = UploadedFile::fake()->image('district.png', 300, 300);

        $this->withToken($this->token)
            ->post('/api/profil/pengaturan', [
                'school_logo'   => $logoFile,
                'district_logo' => $districtFile,
            ], ['Accept' => 'application/json'])
            ->assertOk();

        $fresh = $sekolah->fresh();
        $this->assertNotNull($fresh->school_logo_path);
        $this->assertNotNull($fresh->district_logo_path);
        $this->assertTrue(Storage::disk('public')->exists($fresh->school_logo_path));
        $this->assertTrue(Storage::disk('public')->exists($fresh->district_logo_path));

        // GET /api/profil mengembalikan semua field pelengkap + URL logo
        $this->withToken($this->token)
            ->getJson('/api/profil')
            ->assertOk()
            ->assertJsonPath('data.nama_sekolah', 'SMP Negeri 3 Kedungreja')
            ->assertJsonPath('data.school_npsn', '20300548')
            ->assertJsonPath('data.school_level', 'SMP')
            ->assertJsonPath('data.school_status', 'negeri')
            ->assertJsonPath('data.principal_nip', '197001011998022001');
    }

    public function test_web_template_and_theme_colors_via_profil_api(): void
    {
        PengaturanSekolah::create([
            'school_name'  => 'SMP Negeri 3 Kedungreja',
            'web_template' => 'classic',
        ]);

        // Invalid template & invalid hex -> 422
        $this->withToken($this->token)
            ->patchJson('/api/profil/pengaturan', [
                'web_template'  => 'tidak-ada',
                'theme_primary' => 'biru',
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['web_template', 'theme_primary']]);

        // Valid template & hex colors
        $this->withToken($this->token)
            ->patchJson('/api/profil/pengaturan', [
                'web_template'    => 'academy',
                'theme_primary'   => '#059669',
                'theme_secondary' => '#047857',
            ])
            ->assertOk()
            ->assertJsonPath('data.web_template', 'academy')
            ->assertJsonPath('data.theme_primary', '#059669')
            ->assertJsonPath('data.theme_secondary', '#047857');

        $this->withToken($this->token)
            ->getJson('/api/profil')
            ->assertOk()
            ->assertJsonPath('data.web_template', 'academy')
            ->assertJsonCount(6, 'data.available_templates');
    }
}

