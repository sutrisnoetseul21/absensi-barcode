<?php

namespace Tests\Feature\Api;

use App\Models\WebArtikel;
use App\Models\WebGaleri;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PostingApiTest extends TestCase
{
    use RefreshDatabase;

    private string $token = 'test-secret-posting-api-token-1234567890abcdef';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.posting_api.token', $this->token);
        Storage::fake('public');
    }

    public function test_ping_returns_503_when_token_not_configured(): void
    {
        config()->set('services.posting_api.token', '');

        $response = $this->getJson('/api/posts/ping');

        $response->assertStatus(503)
            ->assertJsonPath('status', 'error');
    }

    public function test_ping_returns_401_without_or_with_invalid_token(): void
    {
        $this->getJson('/api/posts/ping')
            ->assertStatus(401)
            ->assertJsonPath('status', 'error');

        $this->withToken('wrong-token')
            ->getJson('/api/posts/ping')
            ->assertStatus(401)
            ->assertJsonPath('status', 'error');
    }

    public function test_ping_succeeds_with_valid_bearer_token(): void
    {
        $response = $this->withToken($this->token)
            ->getJson('/api/posts/ping');

        $response->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonStructure(['status', 'message', 'timestamp']);
    }

    public function test_store_berita_with_image_and_auto_unique_slug(): void
    {
        $file = UploadedFile::fake()->image('kegiatan.png', 1600, 1200);

        $response = $this->withToken($this->token)
            ->post('/api/posts', [
                'type'    => 'berita',
                'title'   => 'Upacara Hari Pendidikan Nasional',
                'content' => "Paragraf pertama upacara.\n\nParagraf kedua penutupan.",
                'image'   => $file,
            ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('type', 'berita')
            ->assertJsonPath('slug', 'upacara-hari-pendidikan-nasional')
            ->assertJsonPath('url', route('beranda.artikel', 'upacara-hari-pendidikan-nasional'));

        $artikel = WebArtikel::find($response->json('id'));
        $this->assertNotNull($artikel);
        $this->assertSame('berita', $artikel->tipe);
        $this->assertTrue($artikel->is_published);
        $this->assertNotNull($artikel->published_at);
        $this->assertStringEndsWith('.jpg', $artikel->thumbnail);
        $this->assertTrue(Storage::disk('public')->exists($artikel->thumbnail));
        $this->assertLessThan(1024 * 1024, Storage::disk('public')->size($artikel->thumbnail));

        // Kirim judul sama lagi -> slug harus otomatis unik (-1)
        $second = $this->withToken($this->token)
            ->post('/api/posts', [
                'type'    => 'berita',
                'title'   => 'Upacara Hari Pendidikan Nasional',
                'content' => 'Isi berita kedua.',
            ], ['Accept' => 'application/json']);

        $second->assertCreated()
            ->assertJsonPath('slug', 'upacara-hari-pendidikan-nasional-1');
    }

    public function test_store_pengumuman_accepts_caption_field(): void
    {
        $response = $this->withToken($this->token)
            ->post('/api/posts', [
                'type'    => 'pengumuman',
                'title'   => 'Jadwal Pengambilan Rapor',
                'caption' => 'Pengambilan rapor dilaksanakan hari Sabtu pukul 08.00 WIB.',
            ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('type', 'pengumuman')
            ->assertJsonPath('url', route('beranda.artikel', 'jadwal-pengambilan-rapor'));

        $this->assertDatabaseHas('web_artikels', [
            'id'           => $response->json('id'),
            'tipe'         => 'pengumuman',
            'is_published' => 1,
        ]);
    }

    public function test_store_galeri_supports_multiple_images(): void
    {
        $files = [
            UploadedFile::fake()->image('galeri1.png', 1800, 1200),
            UploadedFile::fake()->image('galeri2.jpg', 1600, 1000),
        ];

        $response = $this->withToken($this->token)
            ->post('/api/posts', [
                'type'    => 'galeri',
                'title'   => 'Lomba Kebersihan Kelas',
                'caption' => 'Dokumentasi kegiatan lomba antar kelas.',
                'images'  => $files,
            ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('type', 'galeri')
            ->assertJsonPath('url', route('galeri.all'))
            ->assertJsonPath('count', 2)
            ->assertJsonCount(2, 'items');

        $this->assertSame(2, WebGaleri::count());

        foreach (WebGaleri::all() as $galeri) {
            $this->assertStringEndsWith('.jpg', $galeri->foto_path);
            $this->assertTrue(Storage::disk('public')->exists($galeri->foto_path));
            $this->assertLessThan(1024 * 1024, Storage::disk('public')->size($galeri->foto_path));
        }
    }

    public function test_large_high_entropy_image_is_compressed_strictly_under_1mb(): void
    {
        // Buat gambar high-entropy (noise acak) berukuran > 1 MB (1400x1400 PNG ~ 5+ MB)
        $tempPath = tempnam(sys_get_temp_dir(), 'noisy_img_') . '.png';
        $width = 1400;
        $height = 1400;
        $gd = imagecreatetruecolor($width, $height);

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $color = imagecolorallocate($gd, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255));
                imagesetpixel($gd, $x, $y, $color);
            }
        }

        imagepng($gd, $tempPath, 0);
        imagedestroy($gd);

        $originalSize = filesize($tempPath);
        $this->assertGreaterThan(1024 * 1024, $originalSize, 'Gambar uji awal harus > 1 MB.');

        try {
            $uploaded = new UploadedFile($tempPath, 'noisy-large.png', 'image/png', null, true);

            $response = $this->withToken($this->token)
                ->post('/api/posts', [
                    'type'    => 'galeri',
                    'title'   => 'Uji Kompresi Bawah 1MB',
                    'caption' => 'Memastikan file hasil simpan < 1 MB.',
                    'image'   => $uploaded,
                ], ['Accept' => 'application/json']);

            $response->assertCreated();

            $galeri = WebGaleri::find($response->json('id'));
            $this->assertNotNull($galeri);
            $this->assertStringEndsWith('.jpg', $galeri->foto_path);
            $this->assertTrue(Storage::disk('public')->exists($galeri->foto_path));

            $compressedSize = Storage::disk('public')->size($galeri->foto_path);
            $this->assertGreaterThan(0, $compressedSize);
            $this->assertLessThan(1024 * 1024, $compressedSize, 'Gambar hasil kompresi di storage wajib < 1 MB.');
        } finally {
            @unlink($tempPath);
        }
    }

    public function test_validation_errors_return_clear_json_422(): void
    {
        // Tipe tidak valid
        $this->withToken($this->token)
            ->post('/api/posts', [
                'type'    => 'invalid-type',
                'title'   => 'Tes',
                'content' => 'Isi',
            ])
            ->assertStatus(422)
            ->assertJsonPath('status', 'error')
            ->assertJsonStructure(['status', 'message', 'errors' => ['type']]);

        // Berita tanpa content maupun caption
        $this->withToken($this->token)
            ->post('/api/posts', [
                'type'  => 'berita',
                'title' => 'Berita Tanpa Isi',
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['status', 'message', 'errors' => ['content']]);

        // Galeri tanpa gambar
        $this->withToken($this->token)
            ->post('/api/posts', [
                'type'  => 'galeri',
                'title' => 'Galeri Tanpa Foto',
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['status', 'message', 'errors' => ['image']]);
    }

    public function test_store_prestasi_saves_and_publishes_correctly(): void
    {
        $file = UploadedFile::fake()->image('piala.png', 1600, 1200);

        $response = $this->withToken($this->token)
            ->post('/api/posts', [
                'type'    => 'prestasi',
                'title'   => 'Juara 1 OSN IPA Tingkat Kabupaten',
                'content' => 'Prestasi membanggakan diraih siswa kelas VIII.',
                'image'   => $file,
            ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('type', 'prestasi')
            ->assertJsonPath('slug', 'juara-1-osn-ipa-tingkat-kabupaten')
            ->assertJsonPath('url', route('beranda.artikel', 'juara-1-osn-ipa-tingkat-kabupaten'));

        $artikel = WebArtikel::find($response->json('id'));
        $this->assertNotNull($artikel);
        $this->assertSame('prestasi', $artikel->tipe);
        $this->assertTrue($artikel->is_published);
        $this->assertStringEndsWith('.jpg', $artikel->thumbnail);
        $this->assertLessThan(1024 * 1024, Storage::disk('public')->size($artikel->thumbnail));
    }

    public function test_index_posts_supports_filtering_search_and_pagination(): void
    {
        WebArtikel::create([
            'judul'        => 'Berita Lomba Pramuka',
            'tipe'         => 'berita',
            'konten'       => '<p>Isi lomba pramuka.</p>',
            'is_published' => true,
            'published_at' => now()->subMinutes(10),
        ]);
        WebArtikel::create([
            'judul'        => 'Juara Olimpiade Matematika',
            'tipe'         => 'prestasi',
            'konten'       => '<p>Juara 1 kabupaten.</p>',
            'is_published' => true,
            'published_at' => now()->subMinutes(5),
        ]);
        WebGaleri::create([
            'judul'      => 'Foto Upacara',
            'keterangan' => 'Dokumentasi upacara Senin.',
            'foto_path'  => 'web-galeri/upacara.jpg',
            'urutan'     => 0,
        ]);

        // Tanpa filter -> semua (3 item)
        $this->withToken($this->token)
            ->getJson('/api/posts?per_page=2&page=1')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.last_page', 2);

        // Filter type=prestasi
        $this->withToken($this->token)
            ->getJson('/api/posts?type=prestasi')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Juara Olimpiade Matematika');

        // Search
        $this->withToken($this->token)
            ->getJson('/api/posts?search=Pramuka')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.type', 'berita');

        // Filter type invalid -> 422
        $this->withToken($this->token)
            ->getJson('/api/posts?type=salah')
            ->assertStatus(422);
    }

    public function test_show_update_and_delete_artikel_and_galeri(): void
    {
        $artikelRes = $this->withToken($this->token)
            ->post('/api/posts', [
                'type'    => 'berita',
                'title'   => 'Judul Awal Typo',
                'content' => 'Isi awal berita.',
                'image'   => UploadedFile::fake()->image('awal.png', 1200, 900),
            ], ['Accept' => 'application/json'])
            ->assertCreated();

        $artikelId = $artikelRes->json('id');
        $oldThumb = WebArtikel::find($artikelId)->thumbnail;

        // Show detail
        $this->withToken($this->token)
            ->getJson("/api/posts/{$artikelId}")
            ->assertOk()
            ->assertJsonPath('data.id', $artikelId)
            ->assertJsonPath('data.title', 'Judul Awal Typo');

        // Edit via PATCH JSON
        $this->withToken($this->token)
            ->patchJson("/api/posts/{$artikelId}", [
                'title'   => 'Judul Sudah Diperbaiki',
                'content' => 'Konten revisi terbaru.',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('title', 'Judul Sudah Diperbaiki');

        // Ganti gambar via POST multipart -> file lama terhapus, baru < 1 MB
        $this->withToken($this->token)
            ->post("/api/posts/{$artikelId}", [
                'image' => UploadedFile::fake()->image('pengganti.png', 1600, 1200),
            ], ['Accept' => 'application/json'])
            ->assertOk();

        $updatedArtikel = WebArtikel::find($artikelId);
        $this->assertNotSame($oldThumb, $updatedArtikel->thumbnail);
        $this->assertFalse(Storage::disk('public')->exists($oldThumb));
        $this->assertTrue(Storage::disk('public')->exists($updatedArtikel->thumbnail));
        $this->assertLessThan(1024 * 1024, Storage::disk('public')->size($updatedArtikel->thumbnail));

        // Guard lintas tabel (artikel tidak boleh diubah jadi galeri)
        $this->withToken($this->token)
            ->patchJson("/api/posts/{$artikelId}", ['type' => 'galeri'])
            ->assertStatus(422);

        // Delete (soft-delete)
        $this->withToken($this->token)
            ->deleteJson("/api/posts/{$artikelId}")
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('id', $artikelId);

        $this->assertSoftDeleted('web_artikels', ['id' => $artikelId]);

        $this->withToken($this->token)
            ->getJson("/api/posts/{$artikelId}")
            ->assertStatus(404);

        // Galeri edit + delete
        $galeriRes = $this->withToken($this->token)
            ->post('/api/posts', [
                'type'    => 'galeri',
                'title'   => 'Galeri Awal',
                'caption' => 'Caption awal',
                'image'   => UploadedFile::fake()->image('gal1.png', 1600, 1200),
            ], ['Accept' => 'application/json'])
            ->assertCreated();

        $galeriId = $galeriRes->json('id');

        $this->withToken($this->token)
            ->putJson("/api/posts/{$galeriId}", [
                'title'   => 'Galeri Revisi',
                'caption' => 'Caption revisi',
            ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Galeri Revisi')
            ->assertJsonPath('data.caption', 'Caption revisi');

        $this->withToken($this->token)
            ->deleteJson("/api/posts/{$galeriId}")
            ->assertOk()
            ->assertJsonPath('type', 'galeri');

        $this->assertSoftDeleted('web_galeris', ['id' => $galeriId]);
    }
}

