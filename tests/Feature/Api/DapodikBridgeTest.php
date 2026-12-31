<?php

namespace Tests\Feature\Api;

use App\Models\DapodikMissingStudent;
use App\Models\DapodikNisnConflict;
use App\Models\DapodikPendingChange;
use App\Models\DapodikSyncLog;
use App\Models\Ekstrakurikuler;
use App\Models\EkstrakurikulerSiswa;
use App\Models\EnrollmentSiswa;
use App\Models\EraporNilai;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\KelasAjaran;
use App\Models\KelompokGuruWali;
use App\Models\KelompokGuruWaliSiswa;
use App\Models\MataPelajaran;
use App\Models\Pengajaran;
use App\Models\PengaturanSekolah;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\DapodikBridge\DapodikBridgeAuthService;
use App\Services\DapodikBridge\DapodikConflictResolverService;
use App\Services\DapodikBridge\DapodikReviewActionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class DapodikBridgeTest extends TestCase
{
    use RefreshDatabase;

    private string $npsn = '20331747';
    private string $bridgeKey = 'PRTL-TEST-2026-ABCD-1234';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'dapodik_bridge.allow_env_fallback'  => false,
            'dapodik_bridge.timestamp_tolerance' => 300,
        ]);
    }

    private function seedSchoolSettings(bool $enabled = true): PengaturanSekolah
    {
        $ta = TahunAjaran::create([
            'start_year' => 2026,
            'end_year'   => 2027,
            'status'     => 'aktif',
        ]);

        return PengaturanSekolah::create([
            'school_name'              => 'SMP NEGERI 3 KEDUNGREJA',
            'school_npsn'              => $this->npsn,
            'school_address'           => 'Jl. Raya Kedungreja',
            'principal_name'           => 'Kepala Sekolah',
            'academic_year_id_active'  => $ta->id,
            'active_semester'          => 'ganjil',
            'dapodik_bridge_enabled'   => $enabled,
            'dapodik_bridge_key'       => $this->bridgeKey,
        ]);
    }

    private function postSigned(
        string $uri,
        array $payload = [],
        ?string $key = null,
        ?string $npsn = null,
        ?int $timestamp = null
    ): TestResponse {
        $rawBody = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $ts = (string) ($timestamp ?? time());
        $usedNpsn = $npsn ?? $this->npsn;
        $usedKey = $key ?? $this->bridgeKey;

        $auth = app(DapodikBridgeAuthService::class);
        $signature = $auth->computeSignature($ts, $usedNpsn, $rawBody, $usedKey);

        return $this->call(
            'POST',
            $uri,
            [],
            [],
            [],
            [
                'CONTENT_TYPE'            => 'application/json',
                'HTTP_ACCEPT'             => 'application/json',
                'HTTP_X_BRIDGE_NPSN'      => $usedNpsn,
                'HTTP_X_BRIDGE_TIMESTAMP' => $ts,
                'HTTP_X_BRIDGE_SIGNATURE' => $signature,
            ],
            $rawBody
        );
    }

    public function test_returns_503_when_bridge_not_configured_or_disabled(): void
    {
        $this->seedSchoolSettings(enabled: false);

        $response = $this->postSigned('/api/v1/dapodik-bridge/ping');

        $response->assertStatus(503)
            ->assertJsonPath('code', 'BRIDGE_NOT_CONFIGURED');
    }

    public function test_returns_400_when_required_headers_missing(): void
    {
        $this->seedSchoolSettings(enabled: true);

        $response = $this->postJson('/api/v1/dapodik-bridge/ping', []);

        $response->assertStatus(400)
            ->assertJsonPath('code', 'MISSING_HEADERS');
    }

    public function test_returns_401_timestamp_expired_with_server_time_for_clock_offset(): void
    {
        $this->seedSchoolSettings(enabled: true);

        $response = $this->postSigned(
            '/api/v1/dapodik-bridge/ping',
            [],
            timestamp: time() - 600
        );

        $response->assertStatus(401)
            ->assertJsonPath('code', 'TIMESTAMP_EXPIRED')
            ->assertJsonStructure(['status', 'code', 'message', 'server_time']);
    }

    public function test_returns_403_when_npsn_mismatches(): void
    {
        $this->seedSchoolSettings(enabled: true);

        $response = $this->postSigned(
            '/api/v1/dapodik-bridge/ping',
            [],
            npsn: '99999999'
        );

        $response->assertStatus(403)
            ->assertJsonPath('code', 'NPSN_MISMATCH');
    }

    public function test_returns_401_when_signature_is_invalid(): void
    {
        $this->seedSchoolSettings(enabled: true);

        $response = $this->postSigned(
            '/api/v1/dapodik-bridge/ping',
            [],
            key: 'PRTL-WRONG-KEY-0000-0000'
        );

        $response->assertStatus(401)
            ->assertJsonPath('code', 'INVALID_SIGNATURE');
    }

    public function test_ping_succeeds_with_valid_hmac_signature_and_records_sync_log(): void
    {
        $this->seedSchoolSettings(enabled: true);

        $response = $this->postSigned('/api/v1/dapodik-bridge/ping', [
            'client_version'  => '1.0.0',
            'dapodik_version' => '2027.b',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('data.school_name', 'SMP NEGERI 3 KEDUNGREJA')
            ->assertJsonPath('data.npsn', $this->npsn)
            ->assertJsonPath('data.auth_source', 'database')
            ->assertJsonPath('data.active_academic_year.name', '2026/2027')
            ->assertJsonStructure([
                'status',
                'message',
                'server_time',
                'data' => [
                    'school_name',
                    'npsn',
                    'active_academic_year',
                    'stats' => [
                        'teachers',
                        'classes',
                        'students_active',
                        'mata_pelajarans',
                        'pending_nisn_conflicts',
                    ],
                ],
            ]);

        $this->assertDatabaseHas('dapodik_sync_logs', [
            'endpoint' => 'ping',
            'status'   => 'success',
        ]);
        $this->assertSame(1, DapodikSyncLog::count());
    }

    public function test_env_fallback_works_when_explicitly_enabled(): void
    {
        config([
            'dapodik_bridge.allow_env_fallback' => true,
            'dapodik_bridge.fallback_npsn'      => $this->npsn,
            'dapodik_bridge.fallback_key'       => $this->bridgeKey,
        ]);

        $response = $this->postSigned('/api/v1/dapodik-bridge/ping');

        $response->assertStatus(200)
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('data.auth_source', 'env')
            ->assertJsonPath('data.npsn', $this->npsn);
    }

    public function test_generate_key_follows_expected_format(): void
    {
        $auth = app(DapodikBridgeAuthService::class);
        $key = $auth->generateKey();

        $this->assertMatchesRegularExpression('/^PRTL-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}$/', $key);
    }

    public function test_sync_sekolah_updates_profile_without_overwriting_assets_or_bridge_key(): void
    {
        $settings = $this->seedSchoolSettings(enabled: true);
        $settings->update([
            'school_logo_path'         => 'settings/logo.png',
            'principal_signature_path' => 'settings/ttd.png',
        ]);

        $response = $this->postSigned('/api/v1/dapodik-bridge/sync-sekolah', [
            'nama'                      => 'SMP NEGERI 3 KEDUNGREJA',
            'npsn'                      => $this->npsn,
            'bentuk_pendidikan_id'      => 6,
            'bentuk_pendidikan_id_str'  => 'SMP',
            'status_sekolah'            => '1',
            'status_sekolah_str'        => 'Negeri',
            'alamat_jalan'              => 'Jl. Raya Bojongsari',
            'rt'                        => '1',
            'rw'                        => '9',
            'desa_kelurahan'            => 'Bojongsari',
            'kecamatan'                 => 'Kec. Kedungreja',
            'kabupaten_kota'            => 'Kab. Cilacap',
            'kode_pos'                  => '53263',
            'nomor_telepon'             => '08112610181',
            'email'                     => 'smpn3kedungreja@gmail.com',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', 'ok');

        $settings->refresh();
        $this->assertSame('SMP NEGERI 3 KEDUNGREJA', $settings->school_name);
        $this->assertSame('Jl. Raya Bojongsari, RT 01/RW 09, Bojongsari, Kec. Kedungreja, Kab. Cilacap, 53263', $settings->school_address);
        $this->assertSame('SMP', $settings->school_level);
        $this->assertSame('negeri', $settings->school_status);
        $this->assertSame('settings/logo.png', $settings->school_logo_path);
        $this->assertSame('settings/ttd.png', $settings->principal_signature_path);
        $this->assertSame($this->bridgeKey, $settings->dapodik_bridge_key);
    }

    public function test_sync_gtk_is_idempotent_handles_honorer_and_protects_non_dapodik_fields(): void
    {
        $this->seedSchoolSettings(enabled: true);

        $ptkPns = (string) Str::uuid();
        $ptkHonorer = (string) Str::uuid();

        $payload = [
            'batch_id'     => (string) Str::uuid(),
            'chunk_index'  => 1,
            'total_chunks' => 1,
            'items'        => [
                [
                    'ptk_id'        => $ptkPns,
                    'nama'          => 'Budi Santoso, S.Pd.',
                    'nip'           => '198001012005011001',
                    'jenis_kelamin' => 'L',
                    'email'         => 'budi@sekolah.sch.id',
                    'no_hp'         => '82112345678', // format riil tanpa 0/62
                    'password'      => 'should_be_ignored_hash',
                ],
                [
                    'ptk_id'        => $ptkHonorer,
                    'nama'          => 'Siti Honorer, S.Pd.',
                    'nip'           => null,
                    'jenis_kelamin' => 'P',
                    'email'         => 'siti@sekolah.sch.id',
                    'no_hp'         => '081234567890',
                ],
            ],
        ];

        $res1 = $this->postSigned('/api/v1/dapodik-bridge/sync-gtk', $payload);
        $res1->assertStatus(200)
            ->assertJsonPath('data.created', 2)
            ->assertJsonPath('data.errors', 0);

        $budi = Guru::where('dapodik_id', $ptkPns)->firstOrFail();
        $siti = Guru::where('dapodik_id', $ptkHonorer)->firstOrFail();

        $this->assertSame('6282112345678', $budi->no_hp);
        $this->assertSame('6281234567890', $siti->no_hp);
        $this->assertTrue($budi->user->hasRole('wali_kelas'));
        $this->assertNotNull($budi->presensiProfile?->barcode_code);
        $this->assertNotNull($siti->presensiProfile?->barcode_code);

        // Set data non-Dapodik & ubah password user
        $budi->update([
            'microsite_url' => 'https://budi.sekolah.sch.id',
            'photo_path'    => 'guru/budi.jpg',
        ]);
        $budi->user->update(['password' => Hash::make('rahasia_user_baru')]);
        $savedPasswordHash = $budi->user->fresh()->password;

        // Sync ulang ke-2 -> harus 0 duplikat & tidak menimpa data non-Dapodik
        $res2 = $this->postSigned('/api/v1/dapodik-bridge/sync-gtk', $payload);
        $res2->assertStatus(200)
            ->assertJsonPath('data.created', 0);

        $this->assertSame(2, Guru::count());
        $this->assertSame('https://budi.sekolah.sch.id', $budi->fresh()->microsite_url);
        $this->assertSame('guru/budi.jpg', $budi->fresh()->photo_path);
        $this->assertSame($savedPasswordHash, $budi->user->fresh()->password);
    }

    public function test_sync_rombel_filters_regular_only_matches_existing_class_and_creates_pengajaran(): void
    {
        $this->seedSchoolSettings(enabled: true);

        // Buat kelas eksisting "7A" tanpa dapodik_id (harus cocok dengan "Kelas 7A" dari Dapodik)
        $existing7A = Kelas::create(['name' => '7A', 'grade_level' => 7]);

        $ptkWali = (string) Str::uuid();
        $ptkMapel = (string) Str::uuid();
        $this->postSigned('/api/v1/dapodik-bridge/sync-gtk', [
            'items' => [
                ['ptk_id' => $ptkWali, 'nama' => 'Wali 7A', 'nip' => '198101012005011001', 'jenis_kelamin' => 'L'],
                ['ptk_id' => $ptkMapel, 'nama' => 'Guru PJOK', 'nip' => '198201012005011002', 'jenis_kelamin' => 'P'],
            ],
        ])->assertStatus(200);

        $rombel7AId = (string) Str::uuid();
        $rombel8AId = (string) Str::uuid();
        $rombelEkskulId = (string) Str::uuid();
        $pbId = (string) Str::uuid();

        $payload = [
            'semester_id' => '20261',
            'items'       => [
                [
                    'rombongan_belajar_id'  => $rombel7AId,
                    'nama'                  => 'Kelas 7A',
                    'tingkat_pendidikan_id' => '7',
                    'jenis_rombel'          => '1',
                    'semester_id'           => '20261',
                    'ptk_id'                => $ptkWali,
                    'pembelajaran'          => [
                        [
                            'pembelajaran_id'       => $pbId,
                            'mata_pelajaran_id'     => 500010000,
                            'mata_pelajaran_id_str' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan',
                            'nama_mata_pelajaran'   => 'Pendidikan Jasmani, Olahraga, dan Kesehatan',
                            'ptk_id'                => $ptkMapel,
                            'jam_mengajar_per_minggu' => '3',
                        ],
                    ],
                ],
                [
                    'rombongan_belajar_id'  => $rombel8AId,
                    'nama'                  => 'Kelas 8A',
                    'tingkat_pendidikan_id' => '8',
                    'jenis_rombel'          => '1',
                    'semester_id'           => '20261',
                    'ptk_id'                => $ptkMapel,
                    'pembelajaran'          => [],
                ],
                [
                    'rombongan_belajar_id'  => $rombelEkskulId,
                    'nama'                  => 'Pramuka',
                    'tingkat_pendidikan_id' => '0',
                    'jenis_rombel'          => '51', // Ekstrakurikuler -> wajib skip
                    'semester_id'           => '20261',
                    'ptk_id'                => $ptkWali,
                ],
            ],
        ];

        $res = $this->postSigned('/api/v1/dapodik-bridge/sync-rombel', $payload);
        $res->assertStatus(200)
            ->assertJsonPath('data.created', 1)
            ->assertJsonPath('data.updated', 1)
            ->assertJsonPath('data.skipped', 1)
            ->assertJsonPath('data.mapel_created', 1)
            ->assertJsonPath('data.pengajaran_synced', 1);

        // Hanya 2 kelas (7A eksisting terikat dapodik_id + 8A baru), Pramuka tidak masuk
        $this->assertSame(2, Kelas::count());
        $this->assertSame($rombel7AId, $existing7A->fresh()->dapodik_id);
        $this->assertDatabaseHas('classes', ['dapodik_id' => $rombel8AId, 'name' => '8A', 'grade_level' => 8]);
        $this->assertDatabaseHas('mata_pelajarans', ['dapodik_id' => '500010000']);
        $this->assertSame(1, Pengajaran::where('dapodik_pembelajaran_id', $pbId)->count());
        $this->assertSame(2, KelasAjaran::count());
    }

    public function test_sync_siswa_vervalpd_protection_conflict_resolution_and_missing_students(): void
    {
        $this->seedSchoolSettings(enabled: true);

        $rombelId = (string) Str::uuid();
        $kelas = Kelas::create(['dapodik_id' => $rombelId, 'name' => '7A', 'grade_level' => 7]);

        // 1. Siswa baru + idempotensi + normalisasi field kotor Dapodik
        $pd1 = (string) Str::uuid();
        $payload1 = [
            'semester_id' => '20261',
            'items'       => [
                [
                    'peserta_didik_id'      => $pd1,
                    'nisn'                  => '0123456789',
                    'nipd'                  => '', // 33% kosong di Dapodik
                    'nama'                  => 'Ahmad Fauzi',
                    'jenis_kelamin'         => 'L',
                    'tempat_lahir'          => 'Cilacap',
                    'tanggal_lahir'         => '2012-05-14',
                    'agama_id_str'          => 'lainnya', // lowercase di Dapodik
                    'alamat_jalan'          => 'Jl. Raya Kedungreja',
                    'nomor_telepon_seluler' => '0', // placeholder kotor
                    'anak_keberapa'         => '0', // harus jadi null
                    'rombongan_belajar_id'  => $rombelId,
                    'nama_rombel'           => 'Kelas 7A',
                ],
            ],
        ];

        $this->postSigned('/api/v1/dapodik-bridge/sync-siswa', $payload1)
            ->assertStatus(200)
            ->assertJsonPath('data.created', 1);

        $ahmad = Siswa::where('dapodik_id', $pd1)->firstOrFail();
        $this->assertNull($ahmad->nis);
        $this->assertNull($ahmad->no_hp);
        $this->assertNull($ahmad->child_order);
        $this->assertSame('Lainnya', $ahmad->religion);
        $this->assertSame('0123456789', $ahmad->presensiProfile->barcode_code);
        $this->assertSame(1, EnrollmentSiswa::where('student_id', $ahmad->id)->where('class_id', $kelas->id)->count());

        // Set data non-Dapodik pada Ahmad
        $ahmad->update([
            'address'         => 'Jl. Mawar No. 10, RT 02/RW 05, Desa Bojongsari, Kec. Kedungreja',
            'no_hp_orang_tua' => '6281111222233',
            'photo_path'      => 'siswa/ahmad.jpg',
        ]);
        $ahmad->user->update(['password' => Hash::make('pass_kustom_siswa')]);
        $customPassHash = $ahmad->user->fresh()->password;

        // 2. VervalPD Case A: Ahmad sudah punya dapodik_id, NISN berubah -> auto-update tanpa duplikat
        $payloadVervalA = $payload1;
        $payloadVervalA['items'][0]['nisn'] = '0999888777';
        $payloadVervalA['items'][0]['alamat_jalan'] = 'Jl. Pendek'; // tidak boleh menimpa alamat rinci

        $resVervalA = $this->postSigned('/api/v1/dapodik-bridge/sync-siswa', $payloadVervalA);
        $resVervalA->assertStatus(200)
            ->assertJsonPath('data.updated', 1)
            ->assertJsonPath('data.created', 0)
            ->assertJsonPath('data.nisn_updated.0.old_nisn', '0123456789')
            ->assertJsonPath('data.nisn_updated.0.new_nisn', '0999888777');

        $ahmad->refresh();
        $this->assertSame(1, Siswa::count());
        $this->assertSame('0999888777', $ahmad->nisn);
        $this->assertSame('0999888777', $ahmad->presensiProfile->fresh()->barcode_code);
        $this->assertSame('0999888777@siswa.sekolah.local', $ahmad->user->fresh()->email);
        // Pastikan kolom non-Dapodik tidak tertimpa
        $this->assertStringContainsString('RT 02/RW 05', $ahmad->address);
        $this->assertSame('6281111222233', $ahmad->no_hp_orang_tua);
        $this->assertSame('siswa/ahmad.jpg', $ahmad->photo_path);
        $this->assertSame($customPassHash, $ahmad->user->fresh()->password);

        // 3. VervalPD Case B: Siswa lama TANPA dapodik_id, NISN berubah (NIS sama) -> masuk dapodik_nisn_conflicts
        $legacyUser = User::create([
            'name'     => 'Siti Legacy',
            'email'    => '0111222333@siswa.sekolah.local',
            'password' => Hash::make('0111222333'),
        ]);
        $legacySiswa = Siswa::create([
            'user_id'    => $legacyUser->id,
            'nisn'       => '0111222333',
            'nis'        => '24099',
            'name'       => 'Siti Legacy',
            'birth_date' => '2012-01-01',
            'status'     => 'aktif',
        ]);

        $pdLegacy = (string) Str::uuid();
        $resConflict = $this->postSigned('/api/v1/dapodik-bridge/sync-siswa', [
            'semester_id'            => '20261',
            'all_active_dapodik_ids' => [$pd1], // legacySiswa tidak ada -> muncul di missing_students
            'items'                  => [
                [
                    'peserta_didik_id'     => $pdLegacy,
                    'nisn'                 => '0444555666', // NISN baru hasil VervalPD
                    'nipd'                 => '24099',      // NIS sama!
                    'nama'                 => 'Siti Legacy',
                    'tanggal_lahir'        => '2012-01-01',
                    'rombongan_belajar_id' => $rombelId,
                ],
            ],
        ]);

        $resConflict->assertStatus(200)
            ->assertJsonPath('data.created', 0)
            ->assertJsonPath('data.conflicts', 1)
            ->assertJsonPath('data.nisn_conflicts.0.match_reason', 'nis_match')
            ->assertJsonPath('data.missing_students.0.student_id', $legacySiswa->id);

        // Tidak ada siswa baru dibuat & legacySiswa tidak dihapus
        $this->assertSame(2, Siswa::count());

        // Uji aksi resolusi Gabung & Update NISN
        $conflict = DapodikNisnConflict::pending()->firstOrFail();
        $resolved = app(DapodikConflictResolverService::class)->merge($conflict);

        $this->assertSame('0444555666', $resolved->nisn);
        $this->assertSame($pdLegacy, $resolved->dapodik_id);
        $this->assertSame('0444555666', $resolved->presensiProfile->barcode_code);
        $this->assertSame('0444555666@siswa.sekolah.local', $resolved->user->email);
        $this->assertSame(DapodikNisnConflict::STATUS_MERGED, $conflict->fresh()->status);
    }

    public function test_update_alamat_enriches_student_address_without_double_prefix(): void
    {
        $this->seedSchoolSettings(enabled: true);

        $user = User::create([
            'name'     => 'Siswa Alamat',
            'email'    => '0555666777@siswa.sekolah.local',
            'password' => Hash::make('0555666777'),
        ]);
        $siswa = Siswa::create([
            'user_id' => $user->id,
            'nisn'    => '0555666777',
            'name'    => 'Siswa Alamat',
            'address' => 'Jl. Mawar',
            'status'  => 'aktif',
        ]);

        $res = $this->postSigned('/api/v1/dapodik-bridge/update-alamat', [
            'items' => [
                [
                    'nisn'           => '0555666777',
                    'alamat'         => 'Jl. Mawar No. 26A',
                    'rt'             => '2',
                    'rw'             => '5',
                    'dusun'          => 'Ciklapa',
                    'desa_kelurahan' => 'Bojongsari',
                    'kecamatan'      => 'Kec. Kedungreja',
                    'kode_pos'       => '53263',
                ],
            ],
        ]);

        $res->assertStatus(200)
            ->assertJsonPath('data.updated', 1);

        $this->assertSame(
            'Jl. Mawar No. 26A, RT 02/RW 05, Dusun Ciklapa, Bojongsari, Kec. Kedungreja, 53263',
            $siswa->fresh()->address
        );
    }

    public function test_filament_dapodik_bridge_page_is_accessible_only_by_super_admin(): void
    {
        $this->seedSchoolSettings(enabled: true);

        $superAdmin = User::create([
            'name'           => 'Super Admin',
            'email'          => 'superadmin@sekolah.sch.id',
            'password'       => Hash::make('password'),
            'is_super_admin' => true,
        ]);

        $regularUser = User::create([
            'name'           => 'Admin Biasa',
            'email'          => 'adminbiasa@sekolah.sch.id',
            'password'       => Hash::make('password'),
            'is_super_admin' => false,
        ]);

        $this->actingAs($superAdmin)
            ->get('/admin/dapodik-bridge')
            ->assertStatus(200)
            ->assertSee('Integrasi Dapodik Bridge');

        $this->actingAs($superAdmin)
            ->get('/portal-sistem/dapodik-bridge')
            ->assertStatus(200)
            ->assertSee('Integrasi Dapodik Bridge');

        $this->actingAs($regularUser)
            ->get('/admin/dapodik-bridge')
            ->assertStatus(403);

        $this->actingAs($regularUser)
            ->get('/portal-sistem/dapodik-bridge')
            ->assertStatus(403);
    }

    public function test_phase5_gtk_jenis_ptk_kepala_sekolah_and_tendik_separation(): void
    {
        $settings = $this->seedSchoolSettings(enabled: true);

        $ptkKs = (string) Str::uuid();
        $ptkGuru = (string) Str::uuid();
        $ptkTendik = (string) Str::uuid();

        $res = $this->postSigned('/api/v1/dapodik-bridge/sync-gtk', [
            'chunk_index'  => 1,
            'total_chunks' => 1,
            'items'        => [
                [
                    'ptk_id'                   => $ptkKs,
                    'nama'                     => 'Drs. Kepala Sekolah Resmi',
                    'nip'                      => '197001011995011001',
                    'jenis_kelamin'            => 'L',
                    'jenis_ptk_id'             => '91',
                    'jenis_ptk_id_str'         => 'Kepala Sekolah',
                    'jabatan_ptk_id_str'       => 'Kepala Sekolah',
                    'status_kepegawaian_id_str'=> 'PNS',
                ],
                [
                    'ptk_id'                   => $ptkGuru,
                    'nama'                     => 'Guru Mapel',
                    'nip'                      => '198501012010012002',
                    'jenis_kelamin'            => 'P',
                    'jenis_ptk_id'             => '92',
                    'jenis_ptk_id_str'         => 'Guru',
                ],
                [
                    'ptk_id'                   => $ptkTendik,
                    'nama'                     => 'Staf TU Sekolah',
                    'nip'                      => null,
                    'jenis_kelamin'            => 'L',
                    'jenis_ptk_id'             => '93',
                    'jenis_ptk_id_str'         => 'Tenaga Kependidikan',
                    'jabatan_ptk_id_str'       => 'Tenaga Administrasi Sekolah',
                ],
            ],
        ]);

        $res->assertStatus(200)->assertJsonPath('data.created', 3);

        // Tidak ada duplikat KS -> tetap 3 guru
        $this->assertSame(3, Guru::count());

        $ks = Guru::where('dapodik_id', $ptkKs)->firstOrFail();
        $tendik = Guru::where('dapodik_id', $ptkTendik)->firstOrFail();

        $this->assertSame('kepala_sekolah', $ks->jenis_ptk);
        $this->assertTrue($ks->hasJabatan('Kepala Sekolah'));
        $this->assertSame('Drs. Kepala Sekolah Resmi', $settings->fresh()->principal_name);
        $this->assertSame('197001011995011001', $settings->fresh()->principal_nip);

        $this->assertSame('tenaga_kependidikan', $tendik->jenis_ptk);
        $this->assertTrue($tendik->isTendik());

        // KelompokGuruWali hanya dibuat untuk Guru & KS (bukan Tendik)
        $this->assertDatabaseHas('kelompok_guru_wali', ['teacher_id' => $ks->id]);
        $this->assertDatabaseMissing('kelompok_guru_wali', ['teacher_id' => $tendik->id]);
    }

    public function test_phase5_dry_run_review_mode_reactivation_and_missing_students_lifecycle(): void
    {
        $settings = $this->seedSchoolSettings(enabled: true);
        $settings->update(['school_level' => 'SMP']);
        $ta = TahunAjaran::where('status', 'aktif')->firstOrFail();

        $kelas9 = Kelas::create(['name' => '9A', 'grade_level' => 9]);
        $kelas7 = Kelas::create(['name' => '7A', 'grade_level' => 7]);

        $pdActive = (string) Str::uuid();
        $pdGrad = (string) Str::uuid();
        $pdMutate = (string) Str::uuid();
        $pdReturned = (string) Str::uuid();

        // Seed 3 siswa aktif + 1 siswa mutasi
        $makeSiswa = function (string $pdId, string $nisn, string $name, string $status, ?Kelas $kelas) use ($ta): Siswa {
            $u = User::create(['name' => $name, 'email' => "{$nisn}@siswa.sekolah.local", 'password' => Hash::make($nisn)]);
            $s = Siswa::create(['dapodik_id' => $pdId, 'user_id' => $u->id, 'nisn' => $nisn, 'name' => $name, 'status' => $status]);
            if ($kelas) {
                EnrollmentSiswa::create(['student_id' => $s->id, 'class_id' => $kelas->id, 'academic_year_id' => $ta->id, 'status' => 'aktif']);
            }
            return $s;
        };

        $sActive = $makeSiswa($pdActive, '0100000001', 'Siswa Aktif Lama', 'aktif', $kelas7);
        $sGrad = $makeSiswa($pdGrad, '0100000002', 'Siswa Kelas 9', 'aktif', $kelas9);
        $sMutate = $makeSiswa($pdMutate, '0100000003', 'Siswa Kelas 7 Hilang', 'aktif', $kelas7);
        $sReturned = $makeSiswa($pdReturned, '0100000004', 'Siswa Mutasi Kembali', 'mutasi', null);

        // 1. Dry-run tidak mengubah database
        $dryRes = $this->postSigned('/api/v1/dapodik-bridge/sync-siswa', [
            'dry_run'                => true,
            'semester_id'            => '20261',
            'all_active_dapodik_ids' => [$pdActive, $pdReturned],
            'items'                  => [
                ['peserta_didik_id' => $pdActive, 'nisn' => '0100000001', 'nama' => 'Siswa Aktif Baru'],
                ['peserta_didik_id' => $pdReturned, 'nisn' => '0100000004', 'nama' => 'Siswa Mutasi Kembali'],
            ],
        ]);
        $dryRes->assertStatus(200)
            ->assertJsonPath('data.dry_run', true)
            ->assertJsonPath('data.updated', 1)
            ->assertJsonPath('data.queued_for_review', 1);
        $this->assertSame('Siswa Aktif Lama', $sActive->fresh()->name);
        $this->assertSame(0, DapodikPendingChange::count());
        $this->assertSame(0, DapodikMissingStudent::count());

        // 2. Review mode: perubahan biodata + reaktivasi masuk dapodik_pending_changes, missing masuk dapodik_missing_students
        $revRes = $this->postSigned('/api/v1/dapodik-bridge/sync-siswa', [
            'review_mode'            => true,
            'semester_id'            => '20261',
            'all_active_dapodik_ids' => [$pdActive, $pdReturned],
            'items'                  => [
                ['peserta_didik_id' => $pdActive, 'nisn' => '0100000001', 'nama' => 'Siswa Aktif Baru'],
                ['peserta_didik_id' => $pdReturned, 'nisn' => '0100000004', 'nama' => 'Siswa Mutasi Kembali'],
            ],
        ]);
        $revRes->assertStatus(200)->assertJsonPath('data.queued_for_review', 2);

        $this->assertSame('Siswa Aktif Lama', $sActive->fresh()->name);
        $this->assertSame('mutasi', $sReturned->fresh()->status);

        // Approve perubahan biodata & reaktivasi
        $reviewService = app(DapodikReviewActionService::class);
        $fieldChange = DapodikPendingChange::where('entity_id', $sActive->id)->firstOrFail();
        $reactivateChange = DapodikPendingChange::where('entity_id', $sReturned->id)->firstOrFail();
        $reviewService->approvePendingChange($fieldChange);
        $reviewService->approvePendingChange($reactivateChange);

        $this->assertSame('Siswa Aktif Baru', $sActive->fresh()->name);
        $this->assertSame('aktif', $sReturned->fresh()->status);

        // Cek saran cerdas missing_students: kelas 9 -> graduate, kelas 7 -> mutate
        $missing9 = DapodikMissingStudent::where('student_id', $sGrad->id)->firstOrFail();
        $missing7 = DapodikMissingStudent::where('student_id', $sMutate->id)->firstOrFail();
        $this->assertSame(DapodikMissingStudent::SUGGEST_GRADUATE, $missing9->suggested_action);
        $this->assertSame(DapodikMissingStudent::SUGGEST_MUTATE, $missing7->suggested_action);

        $this->assertSame(1, $reviewService->graduateAllFinalGradeMissing());
        $reviewService->mutateMissingStudent($missing7);

        $this->assertSame('lulus', $sGrad->fresh()->status);
        $this->assertSame('mutasi', $sMutate->fresh()->status);
    }

    public function test_phase5_forward_only_academic_year_auto_activation(): void
    {
        $settings = $this->seedSchoolSettings(enabled: true); // aktif 2026/2027

        // Sync semester lebih baru (20271 -> 2027/2028 ganjil) -> auto-create & auto-activate
        $this->postSigned('/api/v1/dapodik-bridge/sync-rombel', [
            'semester_id' => '20271',
            'items'       => [
                [
                    'rombongan_belajar_id'  => (string) Str::uuid(),
                    'nama'                  => 'Kelas 7A',
                    'tingkat_pendidikan_id' => '7',
                    'jenis_rombel'          => '1',
                    'semester_id'           => '20271',
                ],
            ],
        ])->assertStatus(200);

        $active = TahunAjaran::where('status', 'aktif')->firstOrFail();
        $this->assertSame(2027, $active->start_year);
        $this->assertSame('ganjil', $settings->fresh()->active_semester);

        // Sync semester lebih lama (20251) -> TIDAK boleh mundurkan TA aktif!
        $this->postSigned('/api/v1/dapodik-bridge/sync-rombel', [
            'semester_id' => '20251',
            'items'       => [
                [
                    'rombongan_belajar_id'  => (string) Str::uuid(),
                    'nama'                  => 'Kelas 7B',
                    'tingkat_pendidikan_id' => '7',
                    'jenis_rombel'          => '1',
                    'semester_id'           => '20251',
                ],
            ],
        ])->assertStatus(200);

        $this->assertSame(2027, TahunAjaran::where('status', 'aktif')->value('start_year'));
    }

    public function test_phase5_sync_ekskul_and_sync_guru_wali(): void
    {
        $this->seedSchoolSettings(enabled: true);

        $ptk1 = (string) Str::uuid();
        $ptk2 = (string) Str::uuid();
        $pd1 = (string) Str::uuid();

        $this->postSigned('/api/v1/dapodik-bridge/sync-gtk', [
            'items' => [
                ['ptk_id' => $ptk1, 'nama' => 'Pembina Pramuka', 'jenis_ptk_id' => '92'],
                ['ptk_id' => $ptk2, 'nama' => 'Guru Wali Baru', 'jenis_ptk_id' => '92'],
            ],
        ])->assertStatus(200);

        $this->postSigned('/api/v1/dapodik-bridge/sync-siswa', [
            'semester_id' => '20261',
            'items'       => [
                ['peserta_didik_id' => $pd1, 'nisn' => '0888777666', 'nama' => 'Siswa Aktif Ekskul'],
            ],
        ])->assertStatus(200);

        // 1. Sync Ekstrakurikuler (jenis_rombel == 51)
        $ekskulRombelId = (string) Str::uuid();
        $resEkskul = $this->postSigned('/api/v1/dapodik-bridge/sync-ekskul', [
            'semester_id' => '20261',
            'items'       => [
                [
                    'rombongan_belajar_id' => $ekskulRombelId,
                    'jenis_rombel'         => '51',
                    'nm_ekskul'            => 'Pramuka',
                    'ptk_id'               => $ptk1,
                    'anggota_rombel'       => [
                        ['peserta_didik_id' => $pd1],
                    ],
                ],
            ],
        ]);
        $resEkskul->assertStatus(200)
            ->assertJsonPath('data.created', 1)
            ->assertJsonPath('data.pembina_synced', 1)
            ->assertJsonPath('data.anggota_synced', 1);

        $ekskul = Ekstrakurikuler::where('dapodik_id', $ekskulRombelId)->firstOrFail();
        $this->assertSame('Pramuka', $ekskul->nama_ekskul);
        $this->assertSame(1, EkstrakurikulerSiswa::where('ekstrakurikuler_id', $ekskul->id)->count());

        // 2. Sync Guru Wali (jenis_rombel == 18) + pindah kelompok -> soft-archive kelompok lama
        $waliRombel1 = (string) Str::uuid();
        $waliRombel2 = (string) Str::uuid();

        $this->postSigned('/api/v1/dapodik-bridge/sync-guru-wali', [
            'semester_id' => '20261',
            'items'       => [
                [
                    'rombongan_belajar_id' => $waliRombel1,
                    'jenis_rombel'         => '18',
                    'nama'                 => 'Rombel Wali 1',
                    'ptk_id'               => $ptk1,
                    'anggota_rombel'       => [['peserta_didik_id' => $pd1]],
                ],
            ],
        ])->assertStatus(200)->assertJsonPath('data.anggota_synced', 1);

        $this->postSigned('/api/v1/dapodik-bridge/sync-guru-wali', [
            'semester_id' => '20261',
            'items'       => [
                [
                    'rombongan_belajar_id' => $waliRombel2,
                    'jenis_rombel'         => '18',
                    'nama'                 => 'Rombel Wali 2',
                    'ptk_id'               => $ptk2,
                    'anggota_rombel'       => [['peserta_didik_id' => $pd1]],
                ],
            ],
        ])->assertStatus(200)->assertJsonPath('data.anggota_synced', 1);

        $siswa = Siswa::where('dapodik_id', $pd1)->firstOrFail();
        // Baris lama di-archive (status_aktif = false), baris baru aktif (status_aktif = true) -> total 2 baris riwayat, 1 aktif
        $this->assertSame(2, KelompokGuruWaliSiswa::where('student_id', $siswa->id)->count());
        $this->assertSame(1, KelompokGuruWaliSiswa::where('student_id', $siswa->id)->where('status_aktif', true)->count());
    }

    public function test_phase5_partial_category_approve_and_reject_preserves_other_fields(): void
    {
        $this->seedSchoolSettings(enabled: true);

        $u = User::create([
            'name'     => 'Siswa Multi Field',
            'email'    => '0777888999@siswa.sekolah.local',
            'password' => Hash::make('0777888999'),
        ]);
        $siswa = Siswa::create([
            'dapodik_id'     => (string) Str::uuid(),
            'user_id'        => $u->id,
            'nisn'           => '0777888999',
            'nis'            => null,
            'name'           => 'Siswa Multi Field',
            'no_hp'          => '6281111111111',
            'pekerjaan_ayah' => 'Wiraswasta',
            'status'         => 'aktif',
        ]);

        $pending = DapodikPendingChange::create([
            'entity_type'  => 'student',
            'entity_id'    => $siswa->id,
            'entity_label' => 'Siswa Multi Field (0777888999)',
            'change_type'  => DapodikPendingChange::TYPE_FIELD_UPDATE,
            'dapodik_id'   => $siswa->dapodik_id,
            'changes'      => [
                'nis'            => ['old' => null, 'new' => '4501'],
                'no_hp'          => ['old' => '6281111111111', 'new' => '6289999999999'],
                'pekerjaan_ayah' => ['old' => 'Wiraswasta', 'new' => 'Petani'],
            ],
            'status'       => DapodikPendingChange::STATUS_PENDING,
        ]);

        $svc = app(DapodikReviewActionService::class);
        $counts = $svc->getCategoryCounts();
        $this->assertSame(1, $counts['nis']);
        $this->assertSame(1, $counts['no_hp']);
        $this->assertSame(1, $counts['orang_tua']);

        // 1. Setujui HANYA kategori 'nis' -> hanya nis berubah, no_hp & pekerjaan_ayah tetap di antrean
        $this->assertSame(1, $svc->approveCategory('nis'));
        $siswa->refresh();
        $pending->refresh();
        $this->assertSame('4501', $siswa->nis);
        $this->assertSame('6281111111111', $siswa->no_hp);
        $this->assertSame('Wiraswasta', $siswa->pekerjaan_ayah);
        $this->assertSame(DapodikPendingChange::STATUS_PENDING, $pending->status);
        $this->assertArrayNotHasKey('nis', $pending->changes);
        $this->assertArrayHasKey('no_hp', $pending->changes);
        $this->assertArrayHasKey('pekerjaan_ayah', $pending->changes);

        // 2. Tolak HANYA kategori 'no_hp' -> no_hp dibuang dari antrean tanpa mengubah siswa, pekerjaan_ayah tetap pending
        $this->assertSame(1, $svc->rejectCategory('no_hp'));
        $siswa->refresh();
        $pending->refresh();
        $this->assertSame('6281111111111', $siswa->no_hp);
        $this->assertSame(DapodikPendingChange::STATUS_PENDING, $pending->status);
        $this->assertArrayNotHasKey('no_hp', $pending->changes);
        $this->assertArrayHasKey('pekerjaan_ayah', $pending->changes);

        // 3. Setujui kategori 'orang_tua' -> kolom terakhir selesai, baris otomatis jadi approved
        $this->assertSame(1, $svc->approveCategory('orang_tua'));
        $this->assertSame('Petani', $siswa->fresh()->pekerjaan_ayah);
        $this->assertSame(DapodikPendingChange::STATUS_APPROVED, $pending->fresh()->status);
    }

    public function test_erapor_sync_nilai_rapor_and_portal_views_access_control(): void
    {
        $this->seedSchoolSettings(enabled: true);
        $ta = TahunAjaran::where('status', 'aktif')->firstOrFail();

        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'siswa', 'guard_name' => 'web']);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'wali_kelas', 'guard_name' => 'web']);

        $rombelId = (string) Str::uuid();
        $kelas = Kelas::create(['dapodik_id' => $rombelId, 'name' => '7A', 'grade_level' => 7]);

        // Wali Kelas 7A & Guru biasa non-wali
        $waliUser = User::create(['name' => 'Wali 7A', 'email' => 'wali7a@sekolah.sch.id', 'password' => Hash::make('password')]);
        $waliUser->assignRole('wali_kelas');
        $waliGuru = Guru::create(['user_id' => $waliUser->id, 'name' => 'Wali 7A']);
        $waliUser->update(['teacher_id' => $waliGuru->id]);
        KelasAjaran::create(['class_id' => $kelas->id, 'academic_year_id' => $ta->id, 'teacher_id' => $waliGuru->id]);

        $nonWaliUser = User::create(['name' => 'Guru Biasa', 'email' => 'gurubiasa@sekolah.sch.id', 'password' => Hash::make('password')]);
        $nonWaliUser->assignRole('wali_kelas');
        $nonWaliGuru = Guru::create(['user_id' => $nonWaliUser->id, 'name' => 'Guru Biasa']);
        $nonWaliUser->update(['teacher_id' => $nonWaliGuru->id]);

        // Siswa
        $pdId = (string) Str::uuid();
        $siswaUser = User::create(['name' => 'Budi Rapor', 'email' => '0911223344@siswa.sekolah.local', 'password' => Hash::make('0911223344')]);
        $siswaUser->assignRole('siswa');
        $siswa = Siswa::create([
            'dapodik_id' => $pdId,
            'user_id'    => $siswaUser->id,
            'nisn'       => '0911223344',
            'name'       => 'Budi Rapor',
            'status'     => 'aktif',
        ]);

        // 1. Dry-run tidak menulis DB
        $payload = [
            'semester_id' => '20261',
            'dry_run'     => true,
            'mapels'      => [
                ['mata_pelajaran_id' => 100012050, 'nama_mata_pelajaran' => 'Pendidikan Agama Kristen dan Budi Pekerti'],
            ],
            'items'       => [
                [
                    'peserta_didik_id'     => $pdId,
                    'nisn'                 => '0911223344',
                    'rombongan_belajar_id' => $rombelId,
                    'nama_rombel'          => 'Kelas 7A',
                    'mata_pelajaran_id'    => 100012050,
                    'nama_mata_pelajaran'  => 'Pendidikan Agama Kristen dan Budi Pekerti',
                    'nilai_akhir'          => 89,
                    'predikat'             => null,
                    'deskripsi_tertinggi'  => 'Sangat baik dalam memahami nilai kasih.',
                    'deskripsi_bimbingan'  => 'Perlu peningkatan dalam refleksi harian.',
                ],
            ],
        ];

        $this->postSigned('/api/v1/dapodik-bridge/sync-nilai-rapor', $payload)
            ->assertStatus(200)
            ->assertJsonPath('data.dry_run', true)
            ->assertJsonPath('data.created', 1)
            ->assertJsonPath('data.mapel_created', 1);
        $this->assertSame(0, EraporNilai::count());

        // 2. Sync riil -> auto-create mapel minoritas & simpan nilai
        $payload['dry_run'] = false;
        $this->postSigned('/api/v1/dapodik-bridge/sync-nilai-rapor', $payload)
            ->assertStatus(200)
            ->assertJsonPath('data.created', 1)
            ->assertJsonPath('data.mapel_created', 1);

        $this->assertDatabaseHas('mata_pelajarans', ['dapodik_id' => '100012050']);
        $this->assertSame(1, EraporNilai::count());

        // 3. Sync ulang ke-2 idempoten (0 created, 1 skipped)
        $this->postSigned('/api/v1/dapodik-bridge/sync-nilai-rapor', $payload)
            ->assertStatus(200)
            ->assertJsonPath('data.created', 0)
            ->assertJsonPath('data.skipped', 1);

        // 4. Sync semester lama (20251) -> tidak memundurkan TA aktif (tetap 2026)
        $payloadOld = $payload;
        $payloadOld['semester_id'] = '20251';
        $this->postSigned('/api/v1/dapodik-bridge/sync-nilai-rapor', $payloadOld)
            ->assertStatus(200)
            ->assertJsonPath('data.created', 1);
        $this->assertSame(2026, TahunAjaran::where('status', 'aktif')->value('start_year'));
        $this->assertSame(2, EraporNilai::count());

        // 5. Uji akses UI: Portal Siswa, Portal Guru (Wali Kelas vs non-Wali), & Admin/Akademik
        $this->actingAs($siswaUser)
            ->get('/portal-siswa/nilai-rapor')
            ->assertStatus(200)
            ->assertSee('Riwayat Nilai Rapor')
            ->assertSee('Pendidikan Agama Kristen dan Budi Pekerti');

        $this->actingAs($waliUser)
            ->get('/portal-guru/nilai-rapor')
            ->assertStatus(200)
            ->assertSee('Nilai Rapor Kelas')
            ->assertSee('Budi Rapor')
            ->assertSee('TA 2026/2027')
            ->assertDontSee('2025/2026 Ganjil')
            ->assertDontSee('Sangat baik dalam memahami nilai kasih.');

        // Lazy-load detail modal hanya memuat 1 baris & terkunci ke kelas/TA aktif
        $currentNilai = EraporNilai::where('semester_id', '20261')->firstOrFail();
        $pastNilai = EraporNilai::where('semester_id', '20251')->firstOrFail();
        $lw = \Livewire\Livewire::actingAs($waliUser)
            ->test(\App\Livewire\PortalGuru\WaliKelasNilaiRapor::class);

        $detail = $lw->instance()->loadNilaiDetail($currentNilai->id);
        $this->assertNotNull($detail);
        $this->assertSame('Budi Rapor', $detail['student']);
        $this->assertSame('89', $detail['score']);
        $this->assertSame('Baik', $detail['label']);
        $this->assertSame('Sangat baik dalam memahami nilai kasih.', $detail['tinggi']);
        $this->assertNull($lw->instance()->loadNilaiDetail($pastNilai->id));

        // Mantan wali kelas tahun ajaran lalu (bukan wali kelas di TA aktif) harus ditolak 403
        $pastYear = TahunAjaran::where('start_year', 2025)->firstOrFail();
        $oldWaliUser = User::create(['name' => 'Mantan Wali', 'email' => 'mantanwali@sekolah.sch.id', 'password' => Hash::make('password')]);
        $oldWaliUser->assignRole('wali_kelas');
        $oldWaliGuru = Guru::create(['user_id' => $oldWaliUser->id, 'name' => 'Mantan Wali']);
        $oldWaliUser->update(['teacher_id' => $oldWaliGuru->id]);
        $otherKelas = Kelas::create(['name' => '8B', 'grade_level' => 8]);
        KelasAjaran::create(['class_id' => $otherKelas->id, 'academic_year_id' => $pastYear->id, 'teacher_id' => $oldWaliGuru->id]);

        $this->actingAs($oldWaliUser)
            ->get('/portal-guru/nilai-rapor')
            ->assertStatus(403);

        $this->actingAs($nonWaliUser)
            ->get('/portal-guru/nilai-rapor')
            ->assertStatus(403);

        $superAdmin = User::create([
            'name'           => 'Super Admin Rapor',
            'email'          => 'superrapor@sekolah.sch.id',
            'password'       => Hash::make('password'),
            'is_super_admin' => true,
        ]);

        $this->actingAs($superAdmin)
            ->get('/admin/nilai-rapor')
            ->assertStatus(200)
            ->assertSee('Nilai Akhir Rapor (e-Rapor)')
            ->assertDontSee('Sangat baik dalam memahami nilai kasih.');

        $this->actingAs($superAdmin)
            ->get('/portal-akademik/nilai-rapor')
            ->assertStatus(200)
            ->assertSee('Nilai Akhir Rapor (e-Rapor)')
            ->assertDontSee('Sangat baik dalam memahami nilai kasih.');

        $adminLw = \Livewire\Livewire::actingAs($superAdmin)
            ->test(\App\Filament\Akademik\Pages\NilaiRaporEraporPage::class);
        $adminDetail = $adminLw->instance()->loadNilaiDetail($currentNilai->id);
        $this->assertNotNull($adminDetail);
        $this->assertSame('Budi Rapor', $adminDetail['student']);
        $this->assertSame('7A', $adminDetail['kelas']);
        $this->assertSame('Sangat baik dalam memahami nilai kasih.', $adminDetail['tinggi']);
    }

    public function test_sync_gtk_supports_custom_default_teacher_password_for_new_accounts_only(): void
    {
        $this->seedSchoolSettings(enabled: true);

        $ptkNew = (string) Str::uuid();

        // 1. Password < 6 karakter wajib ditolak 422
        $this->postSigned('/api/v1/dapodik-bridge/sync-gtk', [
            'default_teacher_password' => '12345',
            'items'                    => [
                ['ptk_id' => $ptkNew, 'nama' => 'Guru Pendek'],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_ERROR');

        // 2. Password kustom valid dipakai untuk akun guru baru
        $this->postSigned('/api/v1/dapodik-bridge/sync-gtk', [
            'default_teacher_password' => 'spensaka2026',
            'items'                    => [
                ['ptk_id' => $ptkNew, 'nama' => 'Guru Kustom Pass', 'email' => 'kustom@sekolah.sch.id'],
            ],
        ])->assertStatus(200)
            ->assertJsonPath('data.created', 1);

        $guru = Guru::where('dapodik_id', $ptkNew)->firstOrFail();
        $this->assertTrue(Hash::check('spensaka2026', $guru->user->password));

        // 3. Pastikan password tidak bocor ke dapodik_sync_logs
        $logJson = json_encode(DapodikSyncLog::latest()->first()?->toArray());
        $this->assertStringNotContainsString('spensaka2026', (string) $logJson);

        // 4. Sync ulang dengan default_teacher_password berbeda -> password guru lama TIDAK tertimpa
        $this->postSigned('/api/v1/dapodik-bridge/sync-gtk', [
            'default_teacher_password' => 'berbeda9999',
            'items'                    => [
                ['ptk_id' => $ptkNew, 'nama' => 'Guru Kustom Pass', 'email' => 'kustom@sekolah.sch.id'],
            ],
        ])->assertStatus(200);

        $this->assertTrue(Hash::check('spensaka2026', $guru->user->fresh()->password));
        $this->assertFalse(Hash::check('berbeda9999', $guru->user->fresh()->password));
    }

    public function test_pengaturan_rapor_singkatan_mapel_defaults_and_custom_override(): void
    {
        $this->seedSchoolSettings(enabled: true);

        // 1. Pastikan seluruh mapping default sesuai kesepakatan
        $expected = [
            ['300110000', 'Bahasa Indonesia', 'INDO'],
            ['300210000', 'Bahasa Inggris', 'INGG'],
            ['401100000', 'Ilmu Pengetahuan Alam (IPA)', 'IPA'],
            ['401200000', 'Ilmu Pengetahuan Sosial (IPS)', 'IPS'],
            ['700106100', 'Informatika', 'TIK'],
            ['401000000', 'Matematika (Umum)', 'MTK'],
            ['300311900', 'Muatan Lokal Bahasa Daerah', 'MULOK'],
            ['100011070', 'Pendidikan Agama Islam dan Budi Pekerti', 'PAI'],
            ['100012050', 'Pendidikan Agama Kristen dan Budi Pekerti', 'PAK'],
            ['500010000', 'Pendidikan Jasmani, Olahraga, dan Kesehatan', 'PJOK'],
            ['109011010', 'Pendidikan Kepercayaan terhadap Tuhan YME dan Budi', 'PKY'],
            ['200010300', 'Pendidikan Pancasila', 'PKN'],
            ['600012000', 'Seni, Budaya dan Prakarya', 'SENBUD'],
        ];

        foreach ($expected as [$dapodikId, $nama, $code]) {
            $this->assertSame($code, MataPelajaran::defaultSingkatanRapor($nama, $dapodikId), "Default salah untuk {$nama}");
        }

        $mapel = MataPelajaran::create([
            'dapodik_id'      => '100011070',
            'nama_mapel'      => 'Pendidikan Agama Islam dan Budi Pekerti',
            'kode_mapel'      => 'PAIBP',
            'singkatan_rapor' => 'PAI',
            'kategori'        => 'Umum',
        ]);

        $superAdmin = User::create([
            'name'           => 'Super Admin Setting Rapor',
            'email'          => 'supersettingrapor@sekolah.sch.id',
            'password'       => Hash::make('password'),
            'is_super_admin' => true,
        ]);

        $guruUser = User::create([
            'name'     => 'Guru Biasa Setting',
            'email'    => 'gurusetting@sekolah.sch.id',
            'password' => Hash::make('password'),
        ]);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'wali_kelas', 'guard_name' => 'web']);
        $guruUser->assignRole('wali_kelas');

        // 2. Akses halaman hanya untuk admin/editor akademik (bukan guru biasa)
        $this->actingAs($superAdmin)->get('/admin/pengaturan-rapor')->assertStatus(200)->assertSee('Pengaturan Rapor');
        $this->actingAs($superAdmin)->get('/portal-akademik/pengaturan-rapor')->assertStatus(200)->assertSee('Pengaturan Rapor');
        $this->actingAs($guruUser)->get('/portal-akademik/pengaturan-rapor')->assertStatus(403);

        // 3. Simpan custom singkatan -> tidak mengubah kode_mapel (PAIBP tetap aman untuk Sholat/CBT)
        \Livewire\Livewire::actingAs($superAdmin)
            ->test(\App\Filament\Akademik\Pages\PengaturanRaporPage::class)
            ->set("labels.{$mapel->id}", 'pAi-x')
            ->call('save')
            ->assertHasNoErrors();

        $mapel->refresh();
        $this->assertSame('PAI-X', $mapel->singkatan_rapor);
        $this->assertSame('PAIBP', $mapel->kode_mapel);
        $this->assertSame('PAI-X', $mapel->getLabelSingkatRapor());

        // 4. Kosongkan -> fallback kembali ke default (PAI)
        \Livewire\Livewire::actingAs($superAdmin)
            ->test(\App\Filament\Akademik\Pages\PengaturanRaporPage::class)
            ->set("labels.{$mapel->id}", '')
            ->call('save')
            ->assertHasNoErrors();

        $mapel->refresh();
        $this->assertNull($mapel->singkatan_rapor);
        $this->assertSame('PAI', $mapel->getLabelSingkatRapor());

        // 5. Urutan mapel rapor (PAI dulu baru PKN, serta tombol moveUp/moveDown)
        $pkn = MataPelajaran::create([
            'dapodik_id'      => '200010300',
            'nama_mapel'      => 'Pendidikan Pancasila',
            'kode_mapel'      => 'PP',
            'singkatan_rapor' => 'PKN',
            'urutan_rapor'    => 4,
            'kategori'        => 'Umum',
        ]);
        $mapel->update(['urutan_rapor' => 1]);

        $this->assertSame(1, MataPelajaran::defaultUrutanRapor('Pendidikan Agama Islam dan Budi Pekerti', '100011070'));
        $this->assertSame(4, MataPelajaran::defaultUrutanRapor('Pendidikan Pancasila', '200010300'));
        $this->assertSame([$mapel->id, $pkn->id], MataPelajaran::orderedForRapor()->pluck('id')->all());

        \Livewire\Livewire::actingAs($superAdmin)
            ->test(\App\Filament\Akademik\Pages\PengaturanRaporPage::class)
            ->call('moveUp', $pkn->id)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame([$pkn->id, $mapel->id], MataPelajaran::orderedForRapor()->pluck('id')->all());
    }

    public function test_leger_nilai_rapor_excel_export_single_and_all_semesters(): void
    {
        $this->seedSchoolSettings(enabled: true);

        $ta2025 = TahunAjaran::firstOrCreate(['start_year' => 2025], ['name' => '2025/2026', 'end_year' => 2026, 'status' => 'arsip']);
        $ta2026 = TahunAjaran::firstOrCreate(['start_year' => 2026], ['name' => '2026/2027', 'end_year' => 2027, 'status' => 'aktif']);
        PengaturanSekolah::current()->update([
            'school_name'             => 'SMP NEGERI 3 KEDUNGREJA',
            'academic_year_id_active' => $ta2026->id,
        ]);

        $kelas7D = Kelas::create(['name' => '7D', 'grade_level' => 7]);
        $kelas8A = Kelas::create(['name' => '8A', 'grade_level' => 8]);

        $pai = MataPelajaran::create(['dapodik_id' => '100011070', 'nama_mapel' => 'Pendidikan Agama Islam dan Budi Pekerti', 'kode_mapel' => 'PAIBP', 'singkatan_rapor' => 'PAI', 'urutan_rapor' => 1]);
        $pkn = MataPelajaran::create(['dapodik_id' => '200010300', 'nama_mapel' => 'Pendidikan Pancasila', 'kode_mapel' => 'PP', 'singkatan_rapor' => 'PKN', 'urutan_rapor' => 4]);

        $siswa = Siswa::create(['nisn' => '0012345678', 'nis' => '4128', 'name' => 'Adi Test Leger', 'status' => 'aktif']);
        EnrollmentSiswa::create(['student_id' => $siswa->id, 'class_id' => $kelas8A->id, 'academic_year_id' => $ta2026->id, 'status' => 'aktif']);

        EraporNilai::create(['student_id' => $siswa->id, 'mata_pelajaran_id' => $pai->id, 'academic_year_id' => $ta2025->id, 'class_id' => $kelas7D->id, 'semester_id' => '20251', 'semester' => 'ganjil', 'nama_rombel' => '7D', 'nilai_akhir' => 85]);
        EraporNilai::create(['student_id' => $siswa->id, 'mata_pelajaran_id' => $pai->id, 'academic_year_id' => $ta2026->id, 'class_id' => $kelas8A->id, 'semester_id' => '20261', 'semester' => 'ganjil', 'nama_rombel' => '8A', 'nilai_akhir' => 92]);
        EraporNilai::create(['student_id' => $siswa->id, 'mata_pelajaran_id' => $pkn->id, 'academic_year_id' => $ta2026->id, 'class_id' => $kelas8A->id, 'semester_id' => '20261', 'semester' => 'ganjil', 'nama_rombel' => '8A', 'nilai_akhir' => 88]);

        // 1. Uji Mode 1 Semester (20261)
        $singleRaw = \Maatwebsite\Excel\Facades\Excel::raw(
            new \App\Exports\LegerNilaiRaporExport($kelas8A->id, '20261'),
            \Maatwebsite\Excel\Excel::XLSX
        );
        $singlePath = tempnam(sys_get_temp_dir(), 'leger_single_') . '.xlsx';
        file_put_contents($singlePath, $singleRaw);
        $singleSheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($singlePath)->getActiveSheet();
        @unlink($singlePath);

        $this->assertSame('LEGER NILAI RAPOR SISWA TAHUN PELAJARAN 2026/2027 GANJIL', $singleSheet->getCell('A1')->getValue());
        $this->assertSame('SEKOLAH', $singleSheet->getCell('A2')->getValue());
        $this->assertSame(':  SMP NEGERI 3 KEDUNGREJA', $singleSheet->getCell('C2')->getValue());
        $this->assertSame(':  Kelas 8A', $singleSheet->getCell('C3')->getValue());
        $this->assertSame('NO', $singleSheet->getCell('A5')->getValue());
        $this->assertSame('MATA PELAJARAN', $singleSheet->getCell('E5')->getValue());
        $this->assertSame('PAI', $singleSheet->getCell('E6')->getValue());
        $this->assertSame('PKN', $singleSheet->getCell('F6')->getValue());
        $this->assertSame('', (string) $singleSheet->getCell('G5')->getValue()); // Tidak ada kolom RATA-RATA
        $this->assertSame('0012345678', $singleSheet->getCell('C7')->getValue());
        $this->assertSame(\PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING, $singleSheet->getCell('C7')->getDataType());
        $this->assertSame(92, $singleSheet->getCell('E7')->getValue());
        $this->assertSame(88, $singleSheet->getCell('F7')->getValue());

        // 2. Uji Mode Semua Semester (riwayat lintas kelas 7D -> 8A)
        $allRaw = \Maatwebsite\Excel\Facades\Excel::raw(
            new \App\Exports\LegerNilaiRaporExport($kelas8A->id, null),
            \Maatwebsite\Excel\Excel::XLSX
        );
        $allPath = tempnam(sys_get_temp_dir(), 'leger_all_') . '.xlsx';
        file_put_contents($allPath, $allRaw);
        $allSheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($allPath)->getActiveSheet();
        @unlink($allPath);

        $this->assertSame('LEGER NILAI RAPOR SISWA', $allSheet->getCell('A1')->getValue());
        $this->assertSame('PAI', $allSheet->getCell('E6')->getValue());
        $this->assertSame('25/26 Gjl', $allSheet->getCell('E7')->getValue());
        $this->assertSame('26/27 Gjl', $allSheet->getCell('F7')->getValue());
        $this->assertSame('PKN', $allSheet->getCell('G6')->getValue());
        $this->assertSame(85, $allSheet->getCell('E8')->getValue());
        $this->assertSame(92, $allSheet->getCell('F8')->getValue());
        $this->assertSame(88, $allSheet->getCell('H8')->getValue());

        // 3. Uji tombol export di Portal Akademik & Portal Guru Wali Kelas
        $superAdmin = User::create(['name' => 'Admin Export', 'email' => 'adminexport@sekolah.sch.id', 'password' => Hash::make('password'), 'is_super_admin' => true]);
        \Livewire\Livewire::actingAs($superAdmin)
            ->test(\App\Filament\Akademik\Pages\NilaiRaporEraporPage::class)
            ->set('classFilter', $kelas8A->id)
            ->set('semesterFilter', '20261')
            ->call('exportExcel', 'filtered')
            ->assertFileDownloaded('Leger-Nilai-Rapor_8a_2026-2027-ganjil.xlsx');

        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'wali_kelas', 'guard_name' => 'web']);
        $waliUser = User::create(['name' => 'Wali Export', 'email' => 'waliexport@sekolah.sch.id', 'password' => Hash::make('password')]);
        $waliUser->assignRole('wali_kelas');
        $waliGuru = Guru::create(['user_id' => $waliUser->id, 'name' => 'Wali Export']);
        $waliUser->update(['teacher_id' => $waliGuru->id]);
        KelasAjaran::create(['class_id' => $kelas8A->id, 'academic_year_id' => $ta2026->id, 'teacher_id' => $waliGuru->id]);

        \Livewire\Livewire::actingAs($waliUser)
            ->test(\App\Livewire\PortalGuru\WaliKelasNilaiRapor::class)
            ->call('exportExcel', null)
            ->assertFileDownloaded('Leger-Nilai-Rapor_8a_semua-semester.xlsx');
    }
}
