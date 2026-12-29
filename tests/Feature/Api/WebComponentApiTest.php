<?php

namespace Tests\Feature\Api;

use App\Models\WebAplikasi;
use App\Models\WebPillar;
use App\Models\WebQuickLink;
use App\Models\WebSarpra;
use App\Models\WebStatistic;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebComponentApiTest extends TestCase
{
    use RefreshDatabase;

    private string $token = 'test-secret-posting-api-token-1234567890abcdef';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.posting_api.token', $this->token);
        Storage::fake('public');
    }

    public function test_web_component_endpoints_require_valid_bearer_token(): void
    {
        $this->getJson('/api/web/sarpras')->assertStatus(401);
        $this->getJson('/api/web/pilar-keunggulan')->assertStatus(401);
        $this->getJson('/api/web/statistik')->assertStatus(401);
        $this->getJson('/api/web/akses-cepat')->assertStatus(401);
    }

    public function test_sarpras_crud_with_image_compression_under_1mb(): void
    {
        // Validation error
        $this->withToken($this->token)
            ->postJson('/api/web/sarpras', [])
            ->assertStatus(422)
            ->assertJsonStructure(['status', 'message', 'errors' => ['nama_fasilitas']]);

        // Create with image
        $create = $this->withToken($this->token)
            ->post('/api/web/sarpras', [
                'nama_fasilitas' => 'Lab Komputer Terpadu',
                'deskripsi'      => '32 unit komputer siap pakai.',
                'icon'           => 'fas fa-desktop',
                'color'          => 'text-blue-600',
                'foto'           => UploadedFile::fake()->image('lab.png', 1600, 1000),
            ], ['Accept' => 'application/json']);

        $create->assertCreated()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.nama_fasilitas', 'Lab Komputer Terpadu');

        $id = $create->json('id');
        $sarpra = WebSarpra::find($id);
        $this->assertNotNull($sarpra);
        $this->assertStringEndsWith('.jpg', $sarpra->foto);
        $this->assertTrue(Storage::disk('public')->exists($sarpra->foto));
        $this->assertLessThan(1024 * 1024, Storage::disk('public')->size($sarpra->foto));

        // Index + Search
        $this->withToken($this->token)
            ->getJson('/api/web/sarpras?search=Komputer')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 1);

        // Update + replace foto
        $oldFoto = $sarpra->foto;
        $this->withToken($this->token)
            ->post("/api/web/sarpras/{$id}", [
                'nama_fasilitas' => 'Lab Komputer & Multimedia',
                'foto'           => UploadedFile::fake()->image('lab2.png', 1600, 1200),
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.nama_fasilitas', 'Lab Komputer & Multimedia');

        $sarpra->refresh();
        $this->assertFalse(Storage::disk('public')->exists($oldFoto));
        $this->assertTrue(Storage::disk('public')->exists($sarpra->foto));
        $this->assertLessThan(1024 * 1024, Storage::disk('public')->size($sarpra->foto));

        // Delete (soft-delete)
        $this->withToken($this->token)
            ->deleteJson("/api/web/sarpras/{$id}")
            ->assertOk()
            ->assertJsonPath('status', 'success');

        $this->assertSoftDeleted('web_sarpras', ['id' => $id]);
        $this->withToken($this->token)->getJson("/api/web/sarpras/{$id}")->assertStatus(404);
    }

    public function test_pilar_keunggulan_crud_and_filtering(): void
    {
        // Invalid theme -> 422
        $this->withToken($this->token)
            ->postJson('/api/web/pilar-keunggulan', [
                'title'       => 'Pilar Uji',
                'color_theme' => 'neon-pink',
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['color_theme']]);

        $res1 = $this->withToken($this->token)
            ->postJson('/api/web/pilar-keunggulan', [
                'title'       => 'Sekolah Adiwiyata',
                'tag'         => 'Lingkungan',
                'desc'        => 'Sekolah hijau dan asri.',
                'icon'        => 'fas fa-leaf',
                'color_theme' => 'emerald',
                'is_active'   => true,
            ])
            ->assertCreated();

        $this->withToken($this->token)
            ->postJson('/api/web/pilar-keunggulan', [
                'title'     => 'Pilar Nonaktif',
                'is_active' => false,
            ])
            ->assertCreated();

        // Filter active_only=1
        $this->withToken($this->token)
            ->getJson('/api/web/pilar-keunggulan?active_only=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Sekolah Adiwiyata');

        $id = $res1->json('id');

        $this->withToken($this->token)
            ->patchJson("/api/web/pilar-keunggulan/{$id}", [
                'title'       => 'Adiwiyata Mandiri',
                'color_theme' => 'teal',
            ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Adiwiyata Mandiri')
            ->assertJsonPath('data.color_theme', 'teal');

        $this->withToken($this->token)
            ->deleteJson("/api/web/pilar-keunggulan/{$id}")
            ->assertOk();

        $this->assertDatabaseMissing('web_pillars', ['id' => $id]);
    }

    public function test_statistik_crud(): void
    {
        $this->withToken($this->token)
            ->postJson('/api/web/statistik', ['label' => 'Tanpa Value'])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['value']]);

        $create = $this->withToken($this->token)
            ->postJson('/api/web/statistik', [
                'icon'  => 'fas fa-trophy',
                'value' => '45+',
                'label' => 'Prestasi Tahun Ini',
                'order' => 1,
            ])
            ->assertCreated()
            ->assertJsonPath('data.value', '45+');

        $id = $create->json('id');

        $this->withToken($this->token)
            ->getJson('/api/web/statistik')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->withToken($this->token)
            ->putJson("/api/web/statistik/{$id}", [
                'value' => '52+',
                'label' => 'Total Prestasi 2026',
            ])
            ->assertOk()
            ->assertJsonPath('data.value', '52+');

        $this->withToken($this->token)
            ->deleteJson("/api/web/statistik/{$id}")
            ->assertOk();

        $this->assertNull(WebStatistic::find($id));
    }

    public function test_akses_cepat_crud_and_filtering(): void
    {
        $this->withToken($this->token)
            ->postJson('/api/web/akses-cepat', [
                'title' => 'Link Tidak Valid',
                'url'   => 'bukan-url',
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['url']]);

        $create = $this->withToken($this->token)
            ->postJson('/api/web/akses-cepat', [
                'title'       => 'SPMB Online',
                'description' => 'Pendaftaran murid baru secara daring.',
                'url'         => 'https://smpn3kedungreja.sch.id/ppdb',
                'icon'        => 'fas fa-user-plus',
                'color_class' => 'bg-emerald-500',
                'is_active'   => true,
            ])
            ->assertCreated();

        $id = $create->json('id');

        $this->withToken($this->token)
            ->getJson('/api/web/akses-cepat?active_only=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'SPMB Online');

        $this->withToken($this->token)
            ->patchJson("/api/web/akses-cepat/{$id}", [
                'is_active' => false,
                'title'     => 'SPMB Ditutup',
            ])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->withToken($this->token)
            ->getJson('/api/web/akses-cepat?active_only=1')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->withToken($this->token)
            ->deleteJson("/api/web/akses-cepat/{$id}")
            ->assertOk();

        $this->assertNull(WebQuickLink::find($id));
    }

    public function test_menu_aplikasi_crud_and_filtering(): void
    {
        $this->getJson('/api/web/menu-aplikasi')->assertStatus(401);

        $this->withToken($this->token)
            ->postJson('/api/web/menu-aplikasi', [
                'name' => 'Link Tidak Valid',
                'url'  => 'bukan-url',
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['url']]);

        $create = $this->withToken($this->token)
            ->postJson('/api/web/menu-aplikasi', [
                'name'       => 'E-Learning Sekolah',
                'url'        => 'https://elearning.sekolah.sch.id',
                'icon'       => 'fas fa-graduation-cap',
                'icon_color' => 'text-blue-500',
                'is_active'  => true,
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'E-Learning Sekolah');

        $id = $create->json('id');

        $this->withToken($this->token)
            ->getJson('/api/web/menu-aplikasi?is_active=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'E-Learning Sekolah');

        $this->withToken($this->token)
            ->patchJson("/api/web/menu-aplikasi/{$id}", [
                'is_active'  => false,
                'name'       => 'E-Learning Arsip',
                'icon_color' => 'text-slate-600',
            ])
            ->assertOk()
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('data.name', 'E-Learning Arsip');

        $this->withToken($this->token)
            ->getJson('/api/web/menu-aplikasi?active_only=1')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->withToken($this->token)
            ->deleteJson("/api/web/menu-aplikasi/{$id}")
            ->assertOk();

        $this->assertNull(WebAplikasi::find($id));
    }
}

