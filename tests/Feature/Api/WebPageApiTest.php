<?php

namespace Tests\Feature\Api;

use App\Models\Guru;
use App\Models\WebFaq;
use App\Models\WebHalamanAkademik;
use App\Models\WebHalamanLayanan;
use App\Models\WebMicrosite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebPageApiTest extends TestCase
{
    use RefreshDatabase;

    private string $token = 'test-secret-posting-api-token-1234567890abcdef';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.posting_api.token', $this->token);
        Storage::fake('public');
    }

    public function test_stage4_endpoints_require_valid_bearer_token(): void
    {
        $this->getJson('/api/web/halaman-akademik')->assertStatus(401);
        $this->getJson('/api/web/halaman-layanan')->assertStatus(401);
        $this->getJson('/api/web/faq')->assertStatus(401);
        $this->getJson('/api/web/microsite')->assertStatus(401);
        $this->getJson('/api/web/direktori-guru')->assertStatus(401);
        $this->patchJson('/api/web/direktori-guru/fake-id', ['microsite_url' => 'https://example.com'])->assertStatus(401);
    }

    public function test_halaman_akademik_crud_with_auto_slug_and_pdf_upload(): void
    {
        // Invalid file type -> 422
        $this->withToken($this->token)
            ->post('/api/web/halaman-akademik', [
                'judul'    => 'Kalender Pendidikan',
                'file_pdf' => UploadedFile::fake()->create('bukan-pdf.txt', 10, 'text/plain'),
            ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['file_pdf']]);

        // Create with auto-slug and PDF
        $pdf1 = UploadedFile::fake()->create('kalender-2026.pdf', 200, 'application/pdf');
        $res = $this->withToken($this->token)
            ->post('/api/web/halaman-akademik', [
                'judul'             => 'Kalender Pendidikan 2026',
                'kategori'          => 'Kurikulum',
                'deskripsi_singkat' => 'Jadwal efektif sekolah tahun ajaran 2026/2027.',
                'konten'            => "Semester Ganjil dimulai Juli.\n\nSemester Genap dimulai Januari.",
                'file_pdf'          => $pdf1,
            ], ['Accept' => 'application/json']);

        $res->assertCreated()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.slug', 'kalender-pendidikan-2026')
            ->assertJsonPath('data.url', route('beranda.akademik', 'kalender-pendidikan-2026'));

        $id = $res->json('id');
        $akademik = WebHalamanAkademik::find($id);
        $this->assertNotNull($akademik);
        $this->assertTrue(Storage::disk('public')->exists($akademik->file_pdf));

        // Duplicate judul generates unique slug (-1)
        $dup = $this->withToken($this->token)
            ->postJson('/api/web/halaman-akademik', [
                'judul' => 'Kalender Pendidikan 2026',
            ])
            ->assertCreated();
        $this->assertSame('kalender-pendidikan-2026-1', $dup->json('data.slug'));

        // Update + replace PDF removes old file
        $oldPdf = $akademik->file_pdf;
        $pdf2 = UploadedFile::fake()->create('kalender-revisi.pdf', 220, 'application/pdf');

        $this->withToken($this->token)
            ->post("/api/web/halaman-akademik/{$id}", [
                'judul'    => 'Kalender Pendidikan Revisi',
                'file_pdf' => $pdf2,
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.judul', 'Kalender Pendidikan Revisi');

        $akademik->refresh();
        $this->assertFalse(Storage::disk('public')->exists($oldPdf));
        $this->assertTrue(Storage::disk('public')->exists($akademik->file_pdf));

        // Delete removes file too
        $currentPdf = $akademik->file_pdf;
        $this->withToken($this->token)
            ->deleteJson("/api/web/halaman-akademik/{$id}")
            ->assertOk();

        $this->assertNull(WebHalamanAkademik::find($id));
        $this->assertFalse(Storage::disk('public')->exists($currentPdf));
    }

    public function test_halaman_layanan_crud_with_defaults_and_pdf(): void
    {
        $pdf = UploadedFile::fake()->create('form-mutasi.pdf', 150, 'application/pdf');

        $res = $this->withToken($this->token)
            ->post('/api/web/halaman-layanan', [
                'judul'             => 'Mutasi Siswa Masuk',
                'kategori'          => 'Kesiswaan',
                'deskripsi_singkat' => 'Panduan perpindahan peserta didik.',
                'konten'            => 'Silakan melengkapi surat rekomendasi sekolah asal.',
                'file_pdf'          => $pdf,
            ], ['Accept' => 'application/json']);

        $res->assertCreated()
            ->assertJsonPath('data.slug', 'mutasi-siswa-masuk')
            ->assertJsonPath('data.biaya', 'Gratis (Rp 0)')
            ->assertJsonPath('data.waktu_layanan', '15 - 30 Menit')
            ->assertJsonPath('data.url', route('beranda.layanan', 'mutasi-siswa-masuk'));

        $id = $res->json('id');

        $this->withToken($this->token)
            ->patchJson("/api/web/halaman-layanan/{$id}", [
                'waktu_layanan' => '1 Hari Kerja',
                'is_active'     => false,
            ])
            ->assertOk()
            ->assertJsonPath('data.waktu_layanan', '1 Hari Kerja')
            ->assertJsonPath('data.is_active', false);

        $this->withToken($this->token)
            ->getJson('/api/web/halaman-layanan?active_only=1')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->withToken($this->token)
            ->deleteJson("/api/web/halaman-layanan/{$id}")
            ->assertOk();

        $this->assertNull(WebHalamanLayanan::find($id));
    }

    public function test_faq_crud_and_filtering(): void
    {
        $this->withToken($this->token)
            ->postJson('/api/web/faq', ['pertanyaan' => 'Tanpa jawaban'])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['jawaban']]);

        $res = $this->withToken($this->token)
            ->postJson('/api/web/faq', [
                'kategori'   => 'SPMB',
                'pertanyaan' => 'Kapan pendaftaran siswa baru dibuka?',
                'jawaban'    => 'Pendaftaran dibuka setiap bulan Juni.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.kategori', 'SPMB');

        $id = $res->json('id');

        $this->withToken($this->token)
            ->getJson('/api/web/faq?kategori=SPMB&search=Juni')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->withToken($this->token)
            ->putJson("/api/web/faq/{$id}", [
                'jawaban' => 'Pendaftaran dibuka mulai 15 Juni 2026.',
            ])
            ->assertOk()
            ->assertJsonPath('data.jawaban', 'Pendaftaran dibuka mulai 15 Juni 2026.');

        $this->withToken($this->token)
            ->deleteJson("/api/web/faq/{$id}")
            ->assertOk();

        $this->assertNull(WebFaq::find($id));
    }

    public function test_microsite_crud_and_filtering(): void
    {
        $this->withToken($this->token)
            ->postJson('/api/web/microsite', [
                'judul' => 'Link Salah',
                'url'   => 'not-a-url',
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['url']]);

        $res = $this->withToken($this->token)
            ->postJson('/api/web/microsite', [
                'judul'       => 'Perpustakaan Digital',
                'url'         => 'https://perpus.smpn3kedungreja.sch.id',
                'deskripsi'   => 'Katalog buku dan peminjaman digital.',
                'kategori'    => 'Akademik',
                'button_text' => 'Buka Perpustakaan',
            ])
            ->assertCreated()
            ->assertJsonPath('data.button_text', 'Buka Perpustakaan');

        $id = $res->json('id');

        $this->withToken($this->token)
            ->getJson('/api/web/microsite?kategori=Akademik')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->withToken($this->token)
            ->patchJson("/api/web/microsite/{$id}", [
                'is_active' => false,
            ])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->withToken($this->token)
            ->deleteJson("/api/web/microsite/{$id}")
            ->assertOk();

        $this->assertNull(WebMicrosite::find($id));
    }

    public function test_direktori_guru_index_and_patch_microsite_url_only(): void
    {
        $guru1 = Guru::create([
            'name'          => 'Ahmad Fauzi, S.Pd.',
            'nip'           => '198001012010011001',
            'no_hp'         => '081234567890',
            'microsite_url' => null,
        ]);

        $guru2 = Guru::create([
            'name'          => 'Budi Hartono, S.Pd.',
            'nip'           => '198102022011011002',
            'microsite_url' => 'https://sites.google.com/view/budi-lama',
        ]);

        // List all teachers
        $this->withToken($this->token)
            ->getJson('/api/web/direktori-guru')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.id', $guru1->id)
            ->assertJsonPath('data.0.nama', 'Ahmad Fauzi, S.Pd.')
            ->assertJsonPath('data.0.microsite_url', null)
            ->assertJsonPath('data.1.id', $guru2->id)
            ->assertJsonPath('data.1.microsite_url', 'https://sites.google.com/view/budi-lama');

        // Validation: missing key or invalid URL -> 422
        $this->withToken($this->token)
            ->patchJson("/api/web/direktori-guru/{$guru1->id}", [])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['microsite_url']]);

        $this->withToken($this->token)
            ->patchJson("/api/web/direktori-guru/{$guru1->id}", ['microsite_url' => 'bukan-url'])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['microsite_url']]);

        // Set link
        $this->withToken($this->token)
            ->patchJson("/api/web/direktori-guru/{$guru1->id}", [
                'microsite_url' => 'https://sites.google.com/view/ahmad-fauzi',
                'name'          => 'Percobaan Ubah Nama',
                'nip'           => '0000000',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.id', $guru1->id)
            ->assertJsonPath('data.nama', 'Ahmad Fauzi, S.Pd.')
            ->assertJsonPath('data.microsite_url', 'https://sites.google.com/view/ahmad-fauzi');

        // Pastikan data guru lain tidak berubah
        $guru1->refresh();
        $this->assertSame('Ahmad Fauzi, S.Pd.', $guru1->name);
        $this->assertSame('198001012010011001', $guru1->nip);
        $this->assertSame('6281234567890', $guru1->no_hp);
        $this->assertSame('https://sites.google.com/view/ahmad-fauzi', $guru1->microsite_url);

        // Clear link with null
        $this->withToken($this->token)
            ->patchJson("/api/web/direktori-guru/{$guru2->id}", [
                'microsite_url' => null,
            ])
            ->assertOk()
            ->assertJsonPath('data.microsite_url', null);

        $this->assertNull($guru2->fresh()->microsite_url);

        // 404 when teacher not found
        $this->withToken($this->token)
            ->patchJson('/api/web/direktori-guru/tidak-ada', ['microsite_url' => null])
            ->assertStatus(404);
    }
}

