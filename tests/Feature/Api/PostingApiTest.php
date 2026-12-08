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
}

