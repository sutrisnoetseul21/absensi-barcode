<?php

namespace Tests\Feature\Api;

use App\Models\DetailLogKenaikan;
use App\Models\EnrollmentSiswa;
use App\Models\Jabatan;
use App\Models\Kelas;
use App\Models\LogKenaikan;
use App\Models\MataPelajaran;
use App\Models\PengaturanSekolah;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class SetupApiTest extends TestCase
{
    use RefreshDatabase;

    private string $token = 'setup-secret-api-token-1234567890';

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('services.posting_api.token', $this->token);
    }

    private function seedBase(bool $enablePromotion = false): array
    {
        $admin = User::factory()->create(['email' => 'admin@sekolah.test']);

        $taAktif = TahunAjaran::create([
            'name'       => '2026/2027',
            'start_year' => 2026,
            'end_year'   => 2027,
            'status'     => 'aktif',
        ]);

        $settings = PengaturanSekolah::create([
            'school_name'               => 'SMP Negeri Uji Setup',
            'school_level'              => 'SMP',
            'school_status'             => 'negeri',
            'academic_year_id_active'   => $taAktif->id,
            'enable_promotion_features' => $enablePromotion,
        ]);

        return [$settings, $taAktif, $admin];
    }

    public function test_setup_endpoints_require_bearer_token(): void
    {
        $this->getJson('/api/setup/tahun-ajaran')->assertStatus(401);
        $this->postJson('/api/setup/tahun-ajaran', ['start_year' => 2027])->assertStatus(401);
        $this->postJson('/api/setup/naik-kelas', [])->assertStatus(401);
        $this->getJson('/api/setup/kelas')->assertStatus(401);
        $this->getJson('/api/setup/jabatan')->assertStatus(401);
        $this->getJson('/api/setup/mapel')->assertStatus(401);
    }

    public function test_tahun_ajaran_strict_rules_and_admin_switch_gate(): void
    {
        [$settings] = $this->seedBase(enablePromotion: false);

        // Read selalu boleh
        $this->withToken($this->token)
            ->getJson('/api/setup/tahun-ajaran')
            ->assertOk()
            ->assertJsonPath('meta.enable_promotion_features', false)
            ->assertJsonPath('meta.next_allowed_start_year', 2027)
            ->assertJsonPath('meta.can_create_next_year', false);

        // Sakelar OFF -> 403 Forbidden
        $this->withToken($this->token)
            ->postJson('/api/setup/tahun-ajaran', ['start_year' => 2027])
            ->assertStatus(403);

        // Aktifkan sakelar
        $settings->update(['enable_promotion_features' => true]);

        // Dilarang langsung status aktif -> 422
        $this->withToken($this->token)
            ->postJson('/api/setup/tahun-ajaran', ['start_year' => 2027, 'status' => 'aktif'])
            ->assertStatus(422);

        // Dilarang melompat tahun -> 422
        $this->withToken($this->token)
            ->postJson('/api/setup/tahun-ajaran', ['start_year' => 2028])
            ->assertStatus(422);

        // Berurutan langsung -> 201 (status dipaksa arsip)
        $this->withToken($this->token)
            ->postJson('/api/setup/tahun-ajaran', ['start_year' => 2027])
            ->assertCreated()
            ->assertJsonPath('data.name', '2027/2028')
            ->assertJsonPath('data.status', 'arsip');

        // Dilarang menambah TA kedua di depan TA aktif -> 422
        $this->withToken($this->token)
            ->postJson('/api/setup/tahun-ajaran', ['start_year' => 2028])
            ->assertStatus(422);
    }

    public function test_naik_kelas_strict_guardrails_dry_run_confirm_and_excel_upload(): void
    {
        [$settings, $taAktif] = $this->seedBase(enablePromotion: false);

        $taNext = TahunAjaran::create([
            'name'       => '2027/2028',
            'start_year' => 2027,
            'end_year'   => 2028,
            'status'     => 'arsip',
        ]);

        $k7A = Kelas::create(['name' => '7A', 'grade_level' => 7]);
        $k8A = Kelas::create(['name' => '8A', 'grade_level' => 8]);
        $k9A = Kelas::create(['name' => '9A', 'grade_level' => 9]);

        $s7 = Siswa::create(['name' => 'Budi Kelas 7', 'nisn' => '0011111111', 'nis' => '101', 'gender' => 'L', 'status' => 'aktif']);
        $s7Stay = Siswa::create(['name' => 'Cici Tinggal', 'nisn' => '0022222222', 'nis' => '102', 'gender' => 'P', 'status' => 'aktif']);
        $s9 = Siswa::create(['name' => 'Dedi Kelas 9', 'nisn' => '0033333333', 'nis' => '103', 'gender' => 'L', 'status' => 'aktif']);

        $e7 = EnrollmentSiswa::create(['student_id' => $s7->id, 'class_id' => $k7A->id, 'academic_year_id' => $taAktif->id, 'status' => 'aktif']);
        EnrollmentSiswa::create(['student_id' => $s7Stay->id, 'class_id' => $k7A->id, 'academic_year_id' => $taAktif->id, 'status' => 'aktif']);
        $e9 = EnrollmentSiswa::create(['student_id' => $s9->id, 'class_id' => $k9A->id, 'academic_year_id' => $taAktif->id, 'status' => 'aktif']);

        // Sakelar OFF -> 403
        $this->withToken($this->token)
            ->postJson('/api/setup/naik-kelas', [
                'source_academic_year_id' => $taAktif->id,
                'target_academic_year_id' => $taNext->id,
                'items'                   => [['nisn' => '0011111111', 'kelas_baru' => '8A']],
            ])
            ->assertStatus(403);

        // Kandidat & template download bisa diakses
        $this->withToken($this->token)
            ->getJson("/api/setup/naik-kelas/kandidat?source_academic_year_id={$taAktif->id}&target_academic_year_id={$taNext->id}")
            ->assertOk()
            ->assertJsonPath('meta.kelas_akhir_belum_lulus', 1)
            ->assertJsonPath('meta.total_kandidat_belum_naik', 2);

        $this->withToken($this->token)
            ->get("/api/setup/naik-kelas/template?source_academic_year_id={$taAktif->id}&target_academic_year_id={$taNext->id}")
            ->assertOk();

        // Hidupkan sakelar
        $settings->update(['enable_promotion_features' => true]);

        // Diblokir karena kelas 9 masih aktif belum lulus -> 422
        $this->withToken($this->token)
            ->postJson('/api/setup/naik-kelas', [
                'source_academic_year_id' => $taAktif->id,
                'target_academic_year_id' => $taNext->id,
                'dry_run'                 => true,
                'items'                   => [['nisn' => '0011111111', 'kelas_baru' => '8A']],
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['kelas_akhir']]);

        // Luluskan siswa kelas 9
        $e9->update(['status' => 'lulus']);

        // Tolak lompat kelas (7 -> 9) -> 422
        $this->withToken($this->token)
            ->postJson('/api/setup/naik-kelas', [
                'source_academic_year_id' => $taAktif->id,
                'target_academic_year_id' => $taNext->id,
                'dry_run'                 => true,
                'items'                   => [['nisn' => '0011111111', 'kelas_baru' => '9A']],
            ])
            ->assertStatus(422);

        // Tolak eksekusi nyata tanpa confirm=true -> 422
        $this->withToken($this->token)
            ->postJson('/api/setup/naik-kelas', [
                'source_academic_year_id' => $taAktif->id,
                'target_academic_year_id' => $taNext->id,
                'dry_run'                 => false,
                'items'                   => [['nisn' => '0011111111', 'kelas_baru' => '8A']],
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['confirm']]);

        // Simulasi dry_run=true -> 200 tapi DB tidak berubah
        $this->withToken($this->token)
            ->postJson('/api/setup/naik-kelas', [
                'source_academic_year_id' => $taAktif->id,
                'target_academic_year_id' => $taNext->id,
                'dry_run'                 => true,
                'items'                   => [['nisn' => '0011111111', 'kelas_baru' => '8A']],
            ])
            ->assertOk()
            ->assertJsonPath('meta.dry_run', true)
            ->assertJsonPath('meta.ringkasan.naik', 1);

        $this->assertDatabaseMissing('student_enrollments', [
            'student_id'       => $s7->id,
            'academic_year_id' => $taNext->id,
        ]);

        // Eksekusi nyata JSON (dry_run=false, confirm=true)
        $this->withToken($this->token)
            ->postJson('/api/setup/naik-kelas', [
                'source_academic_year_id' => $taAktif->id,
                'target_academic_year_id' => $taNext->id,
                'dry_run'                 => false,
                'confirm'                 => true,
                'notes'                   => 'Kenaikan kelas 7A',
                'items'                   => [['nisn' => '0011111111', 'kelas_baru' => '8A']],
            ])
            ->assertOk()
            ->assertJsonPath('meta.dry_run', false)
            ->assertJsonPath('meta.ringkasan.naik', 1);

        $this->assertSame('naik', $e7->fresh()->status);
        $this->assertDatabaseHas('student_enrollments', [
            'student_id'       => $s7->id,
            'class_id'         => $k8A->id,
            'academic_year_id' => $taNext->id,
            'status'           => 'aktif',
        ]);
        $this->assertSame(1, LogKenaikan::count());
        $this->assertSame(1, DetailLogKenaikan::count());

        // Eksekusi via upload Excel (.xlsx) untuk siswa kedua (tinggal kelas 7A)
        $tmpPath = sys_get_temp_dir() . '/test_naik_kelas_' . uniqid() . '.xlsx';
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['NISN', 'Nama Siswa', 'Kelas Tingkat 7', 'Kelas Tingkat 8', 'Kelas Tingkat 9', 'Kelas Baru (2027/2028)'],
            ['0022222222', 'Cici Tinggal', '7A (2026/2027)', '—', '—', '7A'],
        ]);
        (new Xlsx($spreadsheet))->save($tmpPath);

        try {
            $upload = new UploadedFile($tmpPath, 'naik_kelas.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

            $this->withToken($this->token)
                ->post('/api/setup/naik-kelas', [
                    'source_academic_year_id' => $taAktif->id,
                    'target_academic_year_id' => $taNext->id,
                    'dry_run'                 => 0,
                    'confirm'                 => 1,
                    'file'                    => $upload,
                ], ['Accept' => 'application/json'])
                ->assertOk()
                ->assertJsonPath('meta.ringkasan.tinggal', 1);

            $this->assertDatabaseHas('student_enrollments', [
                'student_id'       => $s7Stay->id,
                'class_id'         => $k7A->id,
                'academic_year_id' => $taNext->id,
                'status'           => 'aktif',
            ]);
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_master_kelas_jabatan_and_mapel_crud_and_guards(): void
    {
        $this->seedBase();

        // Kelas: grade_level 10 ditolak untuk SMP -> 422
        $this->withToken($this->token)
            ->postJson('/api/setup/kelas', ['name' => '10A', 'grade_level' => 10])
            ->assertStatus(422);

        $kelas = $this->withToken($this->token)
            ->postJson('/api/setup/kelas', ['name' => '7D', 'grade_level' => 7])
            ->assertCreated()
            ->assertJsonPath('data.name', '7D');

        $this->withToken($this->token)
            ->patchJson('/api/setup/kelas/' . $kelas->json('id'), ['name' => '7E'])
            ->assertOk()
            ->assertJsonPath('data.name', '7E');

        // Jabatan: inti sistem tidak boleh dihapus
        $core = Jabatan::create(['nama_jabatan' => 'Kepala Sekolah']);
        $this->withToken($this->token)
            ->deleteJson('/api/setup/jabatan/' . $core->id)
            ->assertStatus(422);

        $jab = $this->withToken($this->token)
            ->postJson('/api/setup/jabatan', ['nama_jabatan' => 'Pembina OSIS'])
            ->assertCreated();

        $this->withToken($this->token)
            ->patchJson('/api/setup/jabatan/' . $jab->json('id'), ['nama_jabatan' => 'Koordinator OSIS'])
            ->assertOk();

        $this->withToken($this->token)
            ->deleteJson('/api/setup/jabatan/' . $jab->json('id'))
            ->assertOk();

        // Mapel CRUD
        $mapel = $this->withToken($this->token)
            ->postJson('/api/setup/mapel', [
                'nama_mapel'  => 'Bahasa Jawa',
                'kode_mapel'  => 'bjw',
                'kategori'    => 'Muatan Lokal',
                'kkm_default' => 75,
            ])
            ->assertCreated()
            ->assertJsonPath('data.kode_mapel', 'BJW');

        $this->withToken($this->token)
            ->patchJson('/api/setup/mapel/' . $mapel->json('id'), ['kkm_default' => 78])
            ->assertOk()
            ->assertJsonPath('data.kkm_default', 78);

        $this->withToken($this->token)
            ->deleteJson('/api/setup/mapel/' . $mapel->json('id'))
            ->assertOk();

        $this->assertNull(MataPelajaran::find($mapel->json('id')));
    }
}
