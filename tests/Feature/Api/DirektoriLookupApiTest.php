<?php

namespace Tests\Feature\Api;

use App\Models\EnrollmentSiswa;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\PengaturanSekolah;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DirektoriLookupApiTest extends TestCase
{
    use RefreshDatabase;

    private string $token = 'lookup-secret-token-for-testing-12345';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.posting_api.token' => $this->token]);
    }

    private function seedData(): array
    {
        $tahun = TahunAjaran::create([
            'name'       => '2026/2027',
            'start_year' => 2026,
            'end_year'   => 2027,
            'status'     => 'aktif',
        ]);

        PengaturanSekolah::create([
            'school_name'             => 'SMP Uji Lookup API',
            'academic_year_id_active' => $tahun->id,
        ]);

        $kelas = Kelas::create(['name' => '7A', 'grade_level' => 7]);

        $siswaUser = User::factory()->create([
            'name'     => 'Ahmad Fauzi',
            'email'    => '0012345678@siswa.sekolah.local',
            'password' => Hash::make('PasswordLama1'),
        ]);

        $siswa = Siswa::create([
            'user_id'         => $siswaUser->id,
            'name'            => 'Ahmad Fauzi',
            'nisn'            => '0012345678',
            'nis'             => '26001',
            'gender'          => 'L',
            'address'         => 'Jl. Rahasia 1',
            'no_hp'           => '081234567890',
            'nama_ayah'       => 'Ayah Rahasia',
            'no_hp_orang_tua' => '081298765432',
            'status'          => 'aktif',
        ]);
        EnrollmentSiswa::create([
            'student_id'       => $siswa->id,
            'class_id'         => $kelas->id,
            'academic_year_id' => $tahun->id,
            'status'           => 'aktif',
        ]);

        $guruUser = User::factory()->create([
            'name'     => 'Siti Rahma, S.Pd.',
            'email'    => 'siti.rahma@sekolah.test',
            'password' => Hash::make('GuruLama123'),
        ]);

        $guru = Guru::create([
            'user_id' => $guruUser->id,
            'name'    => 'Siti Rahma, S.Pd.',
            'nip'     => '198501012010012001',
            'no_hp'   => '085611112222',
        ]);

        return [$siswa, $siswaUser, $guru, $guruUser];
    }

    public function test_endpoints_require_valid_bearer_token(): void
    {
        $this->getJson('/api/web/cari-siswa?nisn=0012345678')->assertStatus(401);
        $this->getJson('/api/web/cari-guru?nip=198501012010012001')->assertStatus(401);
        $this->postJson('/api/web/ganti-password-siswa', ['nisn' => '0012345678', 'password_baru' => 'PasswordBaru123'])->assertStatus(401);
        $this->postJson('/api/web/ganti-password-guru', ['nip' => '198501012010012001', 'password_baru' => 'PasswordBaru123'])->assertStatus(401);
    }

    public function test_cari_siswa_by_nisn_nis_nama_returns_only_allowed_fields(): void
    {
        $this->seedData();

        // Missing query params -> 422
        $this->withToken($this->token)->getJson('/api/web/cari-siswa')->assertStatus(422);

        // By NISN
        $byNisn = $this->withToken($this->token)
            ->getJson('/api/web/cari-siswa?nisn=0012345678')
            ->assertOk()
            ->assertJsonPath('data.nama', 'Ahmad Fauzi')
            ->assertJsonPath('data.kelas', '7A')
            ->assertJsonPath('data.nis', '26001')
            ->assertJsonPath('data.nisn', '0012345678');

        $keys = array_keys($byNisn->json('data'));
        sort($keys);
        $this->assertSame(['kelas', 'nama', 'nis', 'nisn'], $keys);

        // By NIS
        $this->withToken($this->token)
            ->getJson('/api/web/cari-siswa?nis=26001')
            ->assertOk()
            ->assertJsonPath('data.nisn', '0012345678')
            ->assertJsonPath('data.nama', 'Ahmad Fauzi');

        // By Nama (list)
        $byNama = $this->withToken($this->token)
            ->getJson('/api/web/cari-siswa?nama=Ahmad')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.nisn', '0012345678');

        $itemKeys = array_keys($byNama->json('data.0'));
        sort($itemKeys);
        $this->assertSame(['kelas', 'nama', 'nis', 'nisn'], $itemKeys);

        // Not found -> 404
        $this->withToken($this->token)->getJson('/api/web/cari-siswa?nisn=9999999999')->assertStatus(404);
    }

    public function test_cari_guru_by_nip_email_nama_returns_only_allowed_fields(): void
    {
        $this->seedData();

        // Missing query params -> 422
        $this->withToken($this->token)->getJson('/api/web/cari-guru')->assertStatus(422);

        // By NIP
        $byNip = $this->withToken($this->token)
            ->getJson('/api/web/cari-guru?nip=198501012010012001')
            ->assertOk()
            ->assertJsonPath('data.nama', 'Siti Rahma, S.Pd.')
            ->assertJsonPath('data.nip', '198501012010012001')
            ->assertJsonPath('data.email', 'siti.rahma@sekolah.test');

        $keys = array_keys($byNip->json('data'));
        sort($keys);
        $this->assertSame(['email', 'nama', 'nip'], $keys);

        // By Email (case-insensitive)
        $this->withToken($this->token)
            ->getJson('/api/web/cari-guru?email=SITI.RAHMA@sekolah.test')
            ->assertOk()
            ->assertJsonPath('data.nip', '198501012010012001');

        // By Nama (list)
        $this->withToken($this->token)
            ->getJson('/api/web/cari-guru?nama=Rahma')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.email', 'siti.rahma@sekolah.test');

        // Not found -> 404
        $this->withToken($this->token)->getJson('/api/web/cari-guru?nip=0000000000')->assertStatus(404);
    }

    public function test_ganti_password_siswa_and_guru_hashes_password_and_hides_it_in_response(): void
    {
        [, $siswaUser, , $guruUser] = $this->seedData();

        // Short password -> 422
        $this->withToken($this->token)
            ->postJson('/api/web/ganti-password-siswa', ['nisn' => '0012345678', 'password_baru' => 'pendek'])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['password_baru']]);

        // Valid siswa password change
        $siswaResp = $this->withToken($this->token)
            ->postJson('/api/web/ganti-password-siswa', [
                'nisn'          => '0012345678',
                'password_baru' => 'SiswaBaru2026!',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.nisn', '0012345678');

        $this->assertStringNotContainsString('SiswaBaru2026!', $siswaResp->getContent());
        $this->assertTrue(Hash::check('SiswaBaru2026!', $siswaUser->fresh()->password));
        $this->assertFalse(Hash::check('PasswordLama1', $siswaUser->fresh()->password));

        // Valid guru password change
        $guruResp = $this->withToken($this->token)
            ->postJson('/api/web/ganti-password-guru', [
                'nip'           => '198501012010012001',
                'password_baru' => 'GuruBaru2026!',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.nip', '198501012010012001');

        $this->assertStringNotContainsString('GuruBaru2026!', $guruResp->getContent());
        $this->assertTrue(Hash::check('GuruBaru2026!', $guruUser->fresh()->password));
        $this->assertFalse(Hash::check('GuruLama123', $guruUser->fresh()->password));

        // Not found -> 404
        $this->withToken($this->token)
            ->postJson('/api/web/ganti-password-siswa', ['nisn' => '9999999999', 'password_baru' => 'ValidPass123'])
            ->assertStatus(404);
        $this->withToken($this->token)
            ->postJson('/api/web/ganti-password-guru', ['nip' => '9999999999', 'password_baru' => 'ValidPass123'])
            ->assertStatus(404);
    }
}
