<?php

namespace Tests\Feature\Presensi;

use App\Jobs\SendWhatsAppNotificationJob;
use App\Livewire\PortalPresensi\PengaturanPresensi;
use App\Livewire\PortalPresensi\SettingNotifikasi;
use App\Models\EnrollmentSiswa;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\KelasAjaran;
use App\Models\PengaturanSekolah;
use App\Models\Presensi;
use App\Models\PresensiNotificationSetting;
use App\Models\PresensiSholatDhuha;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\UnattendedSholatDhuhaNotificationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PresensiSholatDhuhaStage4Test extends TestCase
{
    use RefreshDatabase;

    private function seedEnvironment(bool $enabled = true, array $days = [1, 4], string $syncTime = '08:30:00'): array
    {
        $roleAdmin = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $roleWali = Role::firstOrCreate(['name' => 'wali_kelas', 'guard_name' => 'web']);
        $roleSiswa = Role::firstOrCreate(['name' => 'siswa', 'guard_name' => 'web']);

        $tahun = TahunAjaran::create([
            'name'       => '2026/2027',
            'start_year' => 2026,
            'end_year'   => 2027,
            'status'     => 'aktif',
        ]);

        $settings = PengaturanSekolah::create([
            'school_name'             => 'SMP Negeri Uji Dhuha',
            'checkin_time'            => '07:00:00',
            'batas_scan_datang_time'  => '09:00:00',
            'start_scan_out_time'     => '13:00:00',
            'late_threshold_minutes'  => 15,
            'work_days_type'          => '5_hari',
            'barcode_scan_mode'       => 'nisn',
            'enable_checkout'         => true,
            'enable_sholat_dhuhur'    => true,
            'enable_sholat_jumat'     => false,
            'enable_sholat_dhuha'     => $enabled,
            'sholat_dhuha_days'       => $days,
            'sholat_dhuha_sync_time'  => $syncTime,
            'academic_year_id_active' => $tahun->id,
        ]);

        $adminUser = User::factory()->create(['must_change_password' => false]);
        $adminUser->assignRole($roleAdmin);

        $waliUser = User::factory()->create(['must_change_password' => false]);
        $waliUser->assignRole($roleWali);
        $guru = Guru::create([
            'user_id' => $waliUser->id,
            'name'    => 'Ustadz Ahmad',
            'nip'     => '198001012005011001',
            'gender'  => 'L',
            'status'  => 'aktif',
        ]);

        $kelas = Kelas::create([
            'name'        => 'VII A',
            'grade_level' => 7,
        ]);

        $kelasAjaran = KelasAjaran::create([
            'academic_year_id' => $tahun->id,
            'class_id'         => $kelas->id,
            'teacher_id'       => $guru->id,
        ]);

        $siswaUser = User::factory()->create(['must_change_password' => false]);
        $siswaUser->assignRole($roleSiswa);
        $muslim = Siswa::create([
            'user_id'         => $siswaUser->id,
            'nis'             => '26101',
            'nisn'            => '1111111111',
            'name'            => 'Ahmad Muslim',
            'gender'          => 'L',
            'religion'        => 'Islam',
            'no_hp_orang_tua' => '081234567890',
            'status'          => 'aktif',
        ]);

        $nmUser = User::factory()->create(['must_change_password' => false]);
        $nmUser->assignRole($roleSiswa);
        $nonMuslim = Siswa::create([
            'user_id'         => $nmUser->id,
            'nis'             => '26102',
            'nisn'            => '2222222222',
            'name'            => 'Budi Kristen',
            'gender'          => 'L',
            'religion'        => 'Kristen',
            'no_hp_orang_tua' => '081298765432',
            'status'          => 'aktif',
        ]);

        $enrMuslim = EnrollmentSiswa::create([
            'student_id'       => $muslim->id,
            'academic_year_id' => $tahun->id,
            'class_id'         => $kelas->id,
            'kelas_ajaran_id'  => $kelasAjaran->id,
            'status'           => 'aktif',
        ]);

        EnrollmentSiswa::create([
            'student_id'       => $nonMuslim->id,
            'academic_year_id' => $tahun->id,
            'class_id'         => $kelas->id,
            'kelas_ajaran_id'  => $kelasAjaran->id,
            'status'           => 'aktif',
        ]);

        return [$adminUser, $waliUser, $siswaUser, $settings, $tahun, $kelas, $muslim, $nonMuslim, $enrMuslim];
    }

    public function test_pengaturan_presensi_saves_custom_dhuha_sync_time(): void
    {
        [$adminUser, , , $settings] = $this->seedEnvironment(enabled: true, days: [1, 4], syncTime: '09:00:00');
        $this->actingAs($adminUser);

        Livewire::test(PengaturanPresensi::class)
            ->set('enable_sholat_dhuha', true)
            ->set('sholat_dhuha_days', ['1', '3', '5'])
            ->set('sholat_dhuha_sync_time', '08:15')
            ->call('savePresensiSettings')
            ->assertHasNoErrors();

        $settings->refresh();
        $this->assertSame('08:15:00', $settings->sholat_dhuha_sync_time);
    }

    public function test_setting_notifikasi_saves_dhuha_notification_config(): void
    {
        [$adminUser] = $this->seedEnvironment(enabled: true, days: [1, 4]);
        $this->actingAs($adminUser);

        Livewire::test(SettingNotifikasi::class)
            ->set('sholat_dhuha_notif_is_active', true)
            ->set('sholat_dhuha_notif_is_auto_send', true)
            ->set('sholat_dhuha_notif_auto_send_time', '09:45')
            ->set('sholat_dhuha_notif_template_pesan', 'Halo {nama_siswa}, belum Dhuha.')
            ->call('save')
            ->assertHasNoErrors();

        $setting = PresensiNotificationSetting::where('status_presensi', 'sholat_dhuha')->first();
        $this->assertNotNull($setting);
        $this->assertTrue($setting->is_active);
        $this->assertTrue($setting->is_auto_send);
        $this->assertSame('09:45:00', $setting->auto_send_time);
    }

    public function test_sync_command_respects_configured_time_and_weekly_schedule(): void
    {
        [, , , , $tahun, $kelas, $muslim, , $enrMuslim] = $this->seedEnvironment(enabled: true, days: [1, 4], syncTime: '08:30:00');

        Presensi::create([
            'academic_year_id' => $tahun->id,
            'class_id'         => $kelas->id,
            'student_id'       => $muslim->id,
            'enrollment_id'    => $enrMuslim->id,
            'date'             => '2026-12-21',
            'status'           => 'sakit',
        ]);

        // 1. Sebelum jam 08:30 pada Senin (hari jadwal) -> tidak sync
        Cache::flush();
        Carbon::setTestNow(Carbon::parse('2026-12-21 08:10:00', 'Asia/Jakarta'));
        Artisan::call('presensi:sync-sholat-dhuha');
        $this->assertFalse(PresensiSholatDhuha::where('student_id', $muslim->id)->exists());

        // 2. Selasa (bukan hari jadwal) walau sudah lewat jam -> tidak sync
        Cache::flush();
        Carbon::setTestNow(Carbon::parse('2026-12-22 09:00:00', 'Asia/Jakarta'));
        Artisan::call('presensi:sync-sholat-dhuha');
        $this->assertFalse(PresensiSholatDhuha::where('student_id', $muslim->id)->exists());

        // 3. Senin jam 08:35 (sudah masuk jam setting) -> berhasil sync
        Cache::flush();
        Carbon::setTestNow(Carbon::parse('2026-12-21 08:35:00', 'Asia/Jakarta'));
        Artisan::call('presensi:sync-sholat-dhuha');
        $this->assertTrue(
            PresensiSholatDhuha::where('student_id', $muslim->id)
                ->whereDate('date', '2026-12-21')
                ->where('status', 'ijin')
                ->exists()
        );
        $this->assertTrue(Cache::has('sholat_dhuha_auto_sync_2026-12-21'));

        Carbon::setTestNow();
    }

    public function test_unattended_wa_service_and_command_dispatch_only_for_muslim_on_scheduled_day(): void
    {
        Queue::fake();

        [, , , , , , $muslim, $nonMuslim] = $this->seedEnvironment(enabled: true, days: [1, 4]);

        PresensiNotificationSetting::updateOrCreate(
            ['status_presensi' => 'sholat_dhuha'],
            [
                'is_active'      => true,
                'is_auto_send'   => true,
                'auto_send_time' => '09:30:00',
                'recipients'     => ['ortu'],
                'template_pesan' => 'Belum Dhuha: {nama_siswa}',
            ]
        );

        // Hari non-jadwal (Selasa) -> dibatalkan
        Carbon::setTestNow(Carbon::parse('2026-12-22 09:35:00', 'Asia/Jakarta'));
        $resOff = app(UnattendedSholatDhuhaNotificationService::class)->dispatch('cron');
        $this->assertFalse($resOff['success']);
        Queue::assertNothingPushed();

        // Hari jadwal (Senin) di window cutoff -> kirim hanya 1 (Muslim), Non-Muslim dilewati
        Carbon::setTestNow(Carbon::parse('2026-12-21 09:35:00', 'Asia/Jakarta'));
        Artisan::call('presensi:send-sholat-dhuha-notification');
        Queue::assertPushed(SendWhatsAppNotificationJob::class, 1);

        // Panggil ulang di hari yang sama -> dedup / sudah dijalankan
        $resDup = app(UnattendedSholatDhuhaNotificationService::class)->dispatch('manual');
        $this->assertSame(0, $resDup['dispatched']);
        $this->assertFalse(
            \App\Models\WhatsAppNotificationLog::where('related_id', $nonMuslim->id)->exists()
        );
        $this->assertTrue(
            \App\Models\WhatsAppNotificationLog::where('related_id', $muslim->id)
                ->where('related_type', 'presensi_sholat_dhuha')
                ->exists()
        );

        Carbon::setTestNow();
    }

    public function test_mobile_api_endpoints_for_school_info_guru_and_siswa(): void
    {
        [, $waliUser, $siswaUser, , , $kelas, $muslim] = $this->seedEnvironment(enabled: true, days: [1, 4], syncTime: '08:45:00');

        // 1. Public school-info
        $this->getJson('/api/v1/school-info')
            ->assertOk()
            ->assertJsonPath('data.fitur_aktif.sholat_dhuha', true)
            ->assertJsonPath('data.fitur_aktif.sholat_dhuha_days', [1, 4])
            ->assertJsonPath('data.fitur_aktif.sholat_dhuha_sync_time', '08:45');

        $waliToken = base64_encode($waliUser->id . '|test');

        // 2. Guru dashboard
        $this->withHeaders(['Authorization' => 'Bearer ' . $waliToken])
            ->getJson('/api/v1/guru/sholat-dhuha/dashboard?month_year=12-2026')
            ->assertOk()
            ->assertJsonPath('data.enable_sholat_dhuha', true)
            ->assertJsonPath('data.sholat_dhuha_days', [1, 4]);

        // 3. Guru manual-input save di hari non-jadwal (Selasa) -> tetap berhasil dengan is_non_scheduled: true
        $this->withHeaders(['Authorization' => 'Bearer ' . $waliToken])
            ->postJson('/api/v1/guru/sholat-dhuha/manual-input', [
                'class_id' => $kelas->id,
                'date'     => '2026-12-22',
                'students' => [
                    ['id' => $muslim->id, 'status' => 'hadir', 'keterangan' => 'Pengganti'],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.saved_count', 1)
            ->assertJsonPath('data.is_non_scheduled', true);

        // 4. Siswa dashboard
        $siswaToken = base64_encode($siswaUser->id . '|test');
        $this->withHeaders(['Authorization' => 'Bearer ' . $siswaToken])
            ->getJson('/api/v1/siswa/sholat-dhuha/dashboard?month_year=12-2026')
            ->assertOk()
            ->assertJsonPath('data.enable_sholat_dhuha', true)
            ->assertJsonPath('data.attendance_matrix.22.status', 'hadir')
            ->assertJsonPath('data.attendance_matrix.23.status', 'libur');
    }
}
