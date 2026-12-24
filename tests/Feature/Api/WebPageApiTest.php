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
        $this->getJson('/api/web/direktori-siswa')->assertStatus(401);
        $this->patchJson('/api/web/direktori-siswa/fake-id', [])->assertStatus(401);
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

    public function test_direktori_guru_foto_upload_compression_and_public_render(): void
    {
        $guru = Guru::create([
            'name'          => 'Siti Aminah, S.Pd.',
            'nip'           => '198503032012012003',
            'jenis_kelamin' => 'P',
            'microsite_url' => 'https://sites.google.com/view/siti-aminah',
            'photo_path'    => null,
        ]);

        // Awal: foto_url harus null
        $this->withToken($this->token)
            ->getJson('/api/web/direktori-guru')
            ->assertOk()
            ->assertJsonPath('data.0.foto_url', null);

        // Upload foto non-gambar -> 422
        $badFile = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');
        $this->withToken($this->token)
            ->post("/api/web/direktori-guru/{$guru->id}", ['_method' => 'PATCH', 'foto' => $badFile])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['foto']]);

        // Buat gambar noise besar (> 1 MB) untuk menguji kompresi
        $img = imagecreatetruecolor(1600, 1600);
        for ($y = 0; $y < 1600; $y += 2) {
            for ($x = 0; $x < 1600; $x += 2) {
                $color = imagecolorallocate($img, random_int(0, 255), random_int(0, 255), random_int(0, 255));
                imagesetpixel($img, $x, $y, $color);
                imagesetpixel($img, $x + 1, $y, $color);
                imagesetpixel($img, $x, $y + 1, $color);
                imagesetpixel($img, $x + 1, $y + 1, $color);
            }
        }
        $tmpPath = tempnam(sys_get_temp_dir(), 'guru_test_') . '.png';
        imagepng($img, $tmpPath, 0);
        imagedestroy($img);
        $uploaded = new UploadedFile($tmpPath, 'siti.png', 'image/png', null, true);

        // Upload foto saja tanpa microsite_url
        $response = $this->withToken($this->token)
            ->post("/api/web/direktori-guru/{$guru->id}", [
                '_method' => 'PATCH',
                'foto'    => $uploaded,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.microsite_url', 'https://sites.google.com/view/siti-aminah');

        @unlink($tmpPath);

        $guru->refresh();
        $firstPhoto = $guru->photo_path;
        $this->assertNotNull($firstPhoto);
        $this->assertStringStartsWith('guru-photos/', $firstPhoto);
        $this->assertStringEndsWith('.jpg', $firstPhoto);
        $this->assertTrue(Storage::disk('public')->exists($firstPhoto));
        $this->assertLessThan(1024 * 1024, Storage::disk('public')->size($firstPhoto));
        $this->assertSame(asset('storage/' . $firstPhoto), $response->json('data.foto_url'));

        // GET harus mengembalikan foto_url
        $this->withToken($this->token)
            ->getJson('/api/web/direktori-guru')
            ->assertOk()
            ->assertJsonPath('data.0.foto_url', asset('storage/' . $firstPhoto));

        // Ubah microsite_url saja -> foto lama tidak berubah
        $this->withToken($this->token)
            ->patchJson("/api/web/direktori-guru/{$guru->id}", [
                'microsite_url' => 'https://sites.google.com/view/siti-baru',
            ])
            ->assertOk()
            ->assertJsonPath('data.foto_url', asset('storage/' . $firstPhoto))
            ->assertJsonPath('data.microsite_url', 'https://sites.google.com/view/siti-baru');

        // Upload foto baru -> foto lama terhapus
        $secondFile = UploadedFile::fake()->image('siti-baru.jpg', 900, 1100);
        $this->withToken($this->token)
            ->post("/api/web/direktori-guru/{$guru->id}", ['foto' => $secondFile])
            ->assertOk();

        $guru->refresh();
        $this->assertNotSame($firstPhoto, $guru->photo_path);
        $this->assertFalse(Storage::disk('public')->exists($firstPhoto));
        $this->assertTrue(Storage::disk('public')->exists($guru->photo_path));

        // Tampil di beranda (/) dan halaman /guru
        $this->get('/')->assertOk()->assertSee('storage/' . $guru->photo_path, false);
        $this->get('/guru')->assertOk()->assertSee('storage/' . $guru->photo_path, false);
    }

    public function test_direktori_siswa_index_and_foto_upload_without_sensitive_data(): void
    {
        $tahun = \App\Models\TahunAjaran::create([
            'name'       => '2026/2027',
            'start_year' => 2026,
            'end_year'   => 2027,
            'status'     => 'aktif',
        ]);

        \App\Models\PengaturanSekolah::create([
            'school_name'             => 'SMP Uji Direktori Siswa',
            'academic_year_id_active' => $tahun->id,
        ]);

        $kelas = \App\Models\Kelas::create([
            'name'        => 'VII A',
            'grade_level' => 7,
        ]);

        $siswaAktif = \App\Models\Siswa::create([
            'name'            => 'Budi Santoso',
            'nisn'            => '0011223344',
            'nis'             => '26001',
            'gender'          => 'L',
            'address'         => 'Jl. Rahasia No. 99',
            'no_hp'           => '081234567890',
            'nama_ayah'       => 'Ayah Rahasia',
            'nama_ibu'        => 'Ibu Rahasia',
            'no_hp_orang_tua' => '081298765432',
            'status'          => 'aktif',
        ]);
        \App\Models\EnrollmentSiswa::create([
            'student_id'       => $siswaAktif->id,
            'class_id'         => $kelas->id,
            'academic_year_id' => $tahun->id,
            'status'           => 'aktif',
        ]);

        $siswaLain = \App\Models\Siswa::create([
            'name'   => 'Citra Lestari',
            'nisn'   => '0011223355',
            'nis'    => '26002',
            'gender' => 'P',
            'status' => 'aktif',
        ]);
        \App\Models\EnrollmentSiswa::create([
            'student_id'       => $siswaLain->id,
            'class_id'         => $kelas->id,
            'academic_year_id' => $tahun->id,
            'status'           => 'aktif',
        ]);

        // Siswa tidak aktif -> tidak boleh muncul
        \App\Models\Siswa::create([
            'name'   => 'Alumni Lama',
            'nisn'   => '0011223366',
            'nis'    => '23001',
            'status' => 'lulus',
        ]);

        // GET semua siswa aktif + pastikan tidak ada data sensitif
        $listResp = $this->withToken($this->token)
            ->getJson('/api/web/direktori-siswa')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.id', $siswaAktif->id)
            ->assertJsonPath('data.0.nama', 'Budi Santoso')
            ->assertJsonPath('data.0.kelas', 'VII A')
            ->assertJsonPath('data.0.foto_url', null);

        $firstKeys = array_keys($listResp->json('data.0'));
        sort($firstKeys);
        $this->assertSame(['foto_url', 'id', 'kelas', 'nama'], $firstKeys);

        // Filter ?search=
        $this->withToken($this->token)
            ->getJson('/api/web/direktori-siswa?search=Citra')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.nama', 'Citra Lestari');

        // Upload tanpa foto -> 422
        $this->withToken($this->token)
            ->patchJson("/api/web/direktori-siswa/{$siswaAktif->id}", [])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['foto']]);

        // Upload file non-gambar -> 422
        $badFile = UploadedFile::fake()->create('file.pdf', 50, 'application/pdf');
        $this->withToken($this->token)
            ->post("/api/web/direktori-siswa/{$siswaAktif->id}", ['_method' => 'PATCH', 'foto' => $badFile])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['foto']]);

        // Upload PNG noise besar (> 1 MB) -> terkompres < 1 MB ke siswa-photos/
        $img = imagecreatetruecolor(1600, 1600);
        for ($y = 0; $y < 1600; $y += 2) {
            for ($x = 0; $x < 1600; $x += 2) {
                $color = imagecolorallocate($img, random_int(0, 255), random_int(0, 255), random_int(0, 255));
                imagesetpixel($img, $x, $y, $color);
                imagesetpixel($img, $x + 1, $y, $color);
                imagesetpixel($img, $x, $y + 1, $color);
                imagesetpixel($img, $x + 1, $y + 1, $color);
            }
        }
        $tmpPath = tempnam(sys_get_temp_dir(), 'siswa_test_') . '.png';
        imagepng($img, $tmpPath, 0);
        imagedestroy($img);
        $uploaded = new UploadedFile($tmpPath, 'budi.png', 'image/png', null, true);

        $uploadResp = $this->withToken($this->token)
            ->post("/api/web/direktori-siswa/{$siswaAktif->id}", [
                '_method' => 'PATCH',
                'foto'    => $uploaded,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.kelas', 'VII A');

        @unlink($tmpPath);

        $siswaAktif->refresh();
        $firstPhoto = $siswaAktif->photo_path;
        $this->assertNotNull($firstPhoto);
        $this->assertStringStartsWith('siswa-photos/', $firstPhoto);
        $this->assertStringEndsWith('.jpg', $firstPhoto);
        $this->assertTrue(Storage::disk('public')->exists($firstPhoto));
        $this->assertLessThan(1024 * 1024, Storage::disk('public')->size($firstPhoto));
        $this->assertSame(asset('storage/' . $firstPhoto), $uploadResp->json('data.foto_url'));

        // Pastikan respons upload juga tidak mengandung data sensitif
        $uploadKeys = array_keys($uploadResp->json('data'));
        sort($uploadKeys);
        $this->assertSame(['foto_url', 'id', 'kelas', 'nama'], $uploadKeys);

        // Ganti foto -> foto lama terhapus
        $secondFile = UploadedFile::fake()->image('budi-baru.jpg', 900, 1100);
        $this->withToken($this->token)
            ->post("/api/web/direktori-siswa/{$siswaAktif->id}", ['foto' => $secondFile])
            ->assertOk();

        $siswaAktif->refresh();
        $this->assertNotSame($firstPhoto, $siswaAktif->photo_path);
        $this->assertFalse(Storage::disk('public')->exists($firstPhoto));
        $this->assertTrue(Storage::disk('public')->exists($siswaAktif->photo_path));

        // Tampil di halaman /siswa menggantikan placeholder
        $this->get('/siswa')->assertOk()->assertSee('storage/' . $siswaAktif->photo_path, false);

        // 404 saat siswa tidak ditemukan
        $this->withToken($this->token)
            ->post('/api/web/direktori-siswa/tidak-ada', ['_method' => 'PATCH', 'foto' => UploadedFile::fake()->image('x.jpg')])
            ->assertStatus(404);
    }
}

