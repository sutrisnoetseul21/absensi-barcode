<?php

namespace Tests\Feature\Presensi;

use App\Actions\ProcessScanSholatDhuhaAction;
use App\Actions\ProcessScanSholatDhuhurAction;
use App\Filament\Presensi\Pages\PengaturanPresensiPage;
use App\Livewire\AttendanceKioskSholatDhuha;
use App\Livewire\AttendanceKioskSholatDhuhur;
use App\Livewire\PortalPresensi\PengaturanPresensi;
use App\Models\EnrollmentSiswa;
use App\Models\Kelas;
use App\Models\KelasAjaran;
use App\Models\LogScan;
use App\Models\PengaturanSekolah;
use App\Models\Presensi;
use App\Models\PresensiSholatDhuha;
use App\Models\PresensiSholatDhuhur;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SholatScanWindowTest extends TestCase
{
    use RefreshDatabase;

    private function seedEnvironment(array $overrides = []): array
    {
        $role = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $tahun = TahunAjaran::create([
            'name'       => '2026/2027',
            'start_year' => 2026,
            'end_year'   => 2027,
            'status'     => 'aktif',
        ]);

        $settings = PengaturanSekolah::create(array_merge([
            'school_name'              => 'SMP Negeri Uji Jam Sholat',
            'checkin_time'             => '07:00:00',
            'batas_scan_datang_time'   => '09:00:00',
            'start_scan_out_time'      => '13:00:00',
            'late_threshold_minutes'   => 15,
            'work_days_type'           => '5_hari',
            'barcode_scan_mode'        => 'nisn',
            'enable_checkout'          => true,
            'enable_sholat_dhuhur'     => true,
            'enable_sholat_jumat'      => false,
            'sholat_dhuhur_start_time' => null,
            'sholat_dhuhur_end_time'   => null,
            'enable_sholat_dhuha'      => true,
            'sholat_dhuha_days'        => [1, 4],
            'sholat_dhuha_sync_time'   => '09:00:00',
            'sholat_dhuha_start_time'  => null,
            'sholat_dhuha_end_time'    => null,
            'academic_year_id_active'  => $tahun->id,
        ], $overrides));

        $kelas = Kelas::create([
            'name'        => 'VIII A',
            'grade_level' => 8,
        ]);

        KelasAjaran::create([
            'academic_year_id' => $tahun->id,
            'class_id'         => $kelas->id,
        ]);

        $siswa = Siswa::create([
            'nis'      => '26901',
            'nisn'     => '9999999901',
            'name'     => 'Farhan Muslim',
            'gender'   => 'L',
            'religion' => 'Islam',
            'status'   => 'aktif',
        ]);

        EnrollmentSiswa::create([
            'student_id'       => $siswa->id,
            'class_id'         => $kelas->id,
            'academic_year_id' => $tahun->id,
            'status'           => 'aktif',
        ]);

        Cache::flush();

        return [$user, $settings, $siswa];
    }

    public function test_portal_pengaturan_presensi_saves_nullable_windows_and_validates_range(): void
    {
        [$user, $settings] = $this->seedEnvironment();
        $this->actingAs($user);

        // Simpan valid dengan rentang jam
        Livewire::test(PengaturanPresensi::class)
            ->set('sholat_dhuhur_start_time', '11:30')
            ->set('sholat_dhuhur_end_time', '13:30')
            ->set('sholat_dhuhur_sync_time', '10:45')
            ->set('sholat_dhuha_start_time', '07:00')
            ->set('sholat_dhuha_end_time', '10:00')
            ->call('savePresensiSettings')
            ->assertHasNoErrors();

        $settings->refresh();
        $this->assertSame('11:30:00', $settings->sholat_dhuhur_start_time);
        $this->assertSame('13:30:00', $settings->sholat_dhuhur_end_time);
        $this->assertSame('10:45:00', $settings->sholat_dhuhur_sync_time);
        $this->assertSame('07:00:00', $settings->sholat_dhuha_start_time);
        $this->assertSame('10:00:00', $settings->sholat_dhuha_end_time);

        // End <= Start ditolak
        Livewire::test(PengaturanPresensi::class)
            ->set('sholat_dhuhur_start_time', '13:00')
            ->set('sholat_dhuhur_end_time', '12:00')
            ->call('savePresensiSettings')
            ->assertHasErrors(['sholat_dhuhur_end_time']);

        Livewire::test(PengaturanPresensi::class)
            ->set('sholat_dhuha_start_time', '09:00')
            ->set('sholat_dhuha_end_time', '09:00')
            ->call('savePresensiSettings')
            ->assertHasErrors(['sholat_dhuha_end_time']);

        // Kosong / nullable diperbolehkan
        Livewire::test(PengaturanPresensi::class)
            ->set('sholat_dhuhur_start_time', null)
            ->set('sholat_dhuhur_end_time', null)
            ->set('sholat_dhuha_start_time', null)
            ->set('sholat_dhuha_end_time', null)
            ->call('savePresensiSettings')
            ->assertHasNoErrors();

        $settings->refresh();
        $this->assertNull($settings->sholat_dhuhur_start_time);
        $this->assertNull($settings->sholat_dhuhur_end_time);
        $this->assertNull($settings->sholat_dhuha_start_time);
        $this->assertNull($settings->sholat_dhuha_end_time);
    }

    public function test_filament_pengaturan_presensi_saves_scan_windows(): void
    {
        [$user, $settings] = $this->seedEnvironment();
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('presensi'));

        Livewire::test(PengaturanPresensiPage::class)
            ->set('data.sholat_dhuhur_start_time', '11:45')
            ->set('data.sholat_dhuhur_end_time', '13:15')
            ->set('data.sholat_dhuhur_sync_time', '11:15')
            ->set('data.sholat_dhuha_start_time', '07:15')
            ->set('data.sholat_dhuha_end_time', '09:45')
            ->call('save')
            ->assertHasNoFormErrors();

        $settings->refresh();
        $this->assertSame('11:45:00', $settings->sholat_dhuhur_start_time);
        $this->assertSame('13:15:00', $settings->sholat_dhuhur_end_time);
        $this->assertSame('11:15:00', $settings->sholat_dhuhur_sync_time);
        $this->assertSame('07:15:00', $settings->sholat_dhuha_start_time);
        $this->assertSame('09:45:00', $settings->sholat_dhuha_end_time);
    }

    public function test_dhuhur_scan_respects_window_and_writes_scan_logs_correctly(): void
    {
        [, $settings, $siswa] = $this->seedEnvironment([
            'sholat_dhuhur_start_time' => '11:30:00',
            'sholat_dhuhur_end_time'   => '13:30:00',
        ]);
        $action = app(ProcessScanSholatDhuhurAction::class);

        // Senin 11:00 -> sebelum jam mulai
        Carbon::setTestNow(Carbon::parse('2026-12-21 11:00:00', 'Asia/Jakarta'));
        $resBefore = $action->execute($siswa->nisn, '127.0.0.1');
        $this->assertSame('outside_window', $resBefore['status']);
        $this->assertStringContainsString('11:30 – 13:30 WIB', $resBefore['message']);
        $this->assertDatabaseHas('scan_logs', [
            'barcode_code' => $siswa->nisn,
            'student_id'   => $siswa->id,
            'status'       => 'sholat_outside_window',
        ]);
        $this->assertSame(0, PresensiSholatDhuhur::count());

        // Reset lock debounce untuk simulasi scan berikutnya
        Cache::forget('scan_lock_sholat:' . $siswa->nisn);

        // Senin 13:31 -> lewat batas akhir
        Carbon::setTestNow(Carbon::parse('2026-12-21 13:31:00', 'Asia/Jakarta'));
        $resAfter = $action->execute($siswa->nisn, '127.0.0.1');
        $this->assertSame('outside_window', $resAfter['status']);
        $this->assertSame(0, PresensiSholatDhuhur::count());

        Cache::forget('scan_lock_sholat:' . $siswa->nisn);

        // Senin 13:30:45 -> masih di dalam batas akhir (inklusif detik ke-59)
        Carbon::setTestNow(Carbon::parse('2026-12-21 13:30:45', 'Asia/Jakarta'));
        $resInside = $action->execute($siswa->nisn, '127.0.0.1');
        $this->assertSame('success', $resInside['status']);
        $this->assertDatabaseHas('scan_logs', [
            'barcode_code' => $siswa->nisn,
            'student_id'   => $siswa->id,
            'status'       => 'sholat_success',
        ]);
        $this->assertNotNull(LogScan::where('status', 'sholat_success')->first()?->scan_time);
        $this->assertSame(1, PresensiSholatDhuhur::count());

        // Jika dikosongkan (null) -> bebas jam
        $settings->update(['sholat_dhuhur_start_time' => null, 'sholat_dhuhur_end_time' => null]);
        PresensiSholatDhuhur::query()->delete();
        Cache::forget('scan_lock_sholat:' . $siswa->nisn);

        Carbon::setTestNow(Carbon::parse('2026-12-21 15:00:00', 'Asia/Jakarta'));
        $resFree = $action->execute($siswa->nisn, '127.0.0.1');
        $this->assertSame('success', $resFree['status']);

        Carbon::setTestNow();
    }

    public function test_dhuha_scan_respects_window_and_kiosk_displays_schedule_label(): void
    {
        [$user, $settings, $siswa] = $this->seedEnvironment([
            'sholat_dhuhur_start_time' => '11:30:00',
            'sholat_dhuhur_end_time'   => '13:30:00',
            'sholat_dhuha_start_time'  => '07:00:00',
            'sholat_dhuha_end_time'    => '10:00:00',
        ]);
        $action = app(ProcessScanSholatDhuhaAction::class);

        // Senin 06:45 -> belum dibuka
        Carbon::setTestNow(Carbon::parse('2026-12-21 06:45:00', 'Asia/Jakarta'));
        $resBefore = $action->execute($siswa->nisn, '127.0.0.1');
        $this->assertSame('outside_window', $resBefore['status']);
        $this->assertStringContainsString('07:00 – 10:00 WIB', $resBefore['message']);
        $this->assertSame(0, PresensiSholatDhuha::count());

        Cache::forget('scan_lock_dhuha:' . $siswa->nisn);

        // Senin 10:05 -> sudah berakhir
        Carbon::setTestNow(Carbon::parse('2026-12-21 10:05:00', 'Asia/Jakarta'));
        $resAfter = $action->execute($siswa->nisn, '127.0.0.1');
        $this->assertSame('outside_window', $resAfter['status']);
        $this->assertSame(0, PresensiSholatDhuha::count());

        Cache::forget('scan_lock_dhuha:' . $siswa->nisn);

        // Senin 08:30 -> berhasil
        Carbon::setTestNow(Carbon::parse('2026-12-21 08:30:00', 'Asia/Jakarta'));
        $resInside = $action->execute($siswa->nisn, '127.0.0.1');
        $this->assertSame('success', $resInside['status']);
        $this->assertSame(1, PresensiSholatDhuha::count());

        // Header Kiosk menampilkan jadwal jam scan
        $this->actingAs($user);
        Livewire::test(AttendanceKioskSholatDhuhur::class)
            ->assertSee('Jadwal Scan: 11:30 – 13:30 WIB');
        Livewire::test(AttendanceKioskSholatDhuha::class)
            ->assertSee('Jadwal Scan: 07:00 – 10:00 WIB');

        // Jika hanya salah satu diisi (misal end_time saja)
        $settings->update(['sholat_dhuha_start_time' => null, 'sholat_dhuha_end_time' => '09:30:00']);
        PresensiSholatDhuha::query()->delete();
        Cache::forget('scan_lock_dhuha:' . $siswa->nisn);

        Carbon::setTestNow(Carbon::parse('2026-12-21 09:40:00', 'Asia/Jakarta'));
        $resOnlyEnd = $action->execute($siswa->nisn, '127.0.0.1');
        $this->assertSame('outside_window', $resOnlyEnd['status']);
        $this->assertStringContainsString('09:30 WIB', $resOnlyEnd['message']);

        Carbon::setTestNow();
    }

    public function test_dhuhur_sync_command_uses_configured_time_and_copies_alpa_izin_sakit(): void
    {
        [, $settings, $siswa] = $this->seedEnvironment([
            'sholat_dhuhur_sync_time' => '09:30:00',
        ]);

        $enrollment = EnrollmentSiswa::where('student_id', $siswa->id)->firstOrFail();

        $siswaIzin = Siswa::create([
            'nis'      => '26902',
            'nisn'     => '9999999902',
            'name'     => 'Izin Muslim',
            'gender'   => 'P',
            'religion' => 'Islam',
            'status'   => 'aktif',
        ]);
        $enrollmentIzin = EnrollmentSiswa::create([
            'student_id'       => $siswaIzin->id,
            'class_id'         => $enrollment->class_id,
            'academic_year_id' => $enrollment->academic_year_id,
            'status'           => 'aktif',
        ]);

        $siswaSakit = Siswa::create([
            'nis'      => '26903',
            'nisn'     => '9999999903',
            'name'     => 'Sakit Muslim',
            'gender'   => 'L',
            'religion' => 'Islam',
            'status'   => 'aktif',
        ]);
        $enrollmentSakit = EnrollmentSiswa::create([
            'student_id'       => $siswaSakit->id,
            'class_id'         => $enrollment->class_id,
            'academic_year_id' => $enrollment->academic_year_id,
            'status'           => 'aktif',
        ]);

        $date = '2026-12-21'; // Senin
        Presensi::create([
            'student_id'       => $siswa->id,
            'class_id'         => $enrollment->class_id,
            'academic_year_id' => $enrollment->academic_year_id,
            'enrollment_id'    => $enrollment->id,
            'date'             => $date,
            'status'           => 'alpa',
        ]);
        Presensi::create([
            'student_id'       => $siswaIzin->id,
            'class_id'         => $enrollmentIzin->class_id,
            'academic_year_id' => $enrollmentIzin->academic_year_id,
            'enrollment_id'    => $enrollmentIzin->id,
            'date'             => $date,
            'status'           => 'izin',
        ]);
        Presensi::create([
            'student_id'       => $siswaSakit->id,
            'class_id'         => $enrollmentSakit->class_id,
            'academic_year_id' => $enrollmentSakit->academic_year_id,
            'enrollment_id'    => $enrollmentSakit->id,
            'date'             => $date,
            'status'           => 'sakit',
        ]);

        // 09:20 -> belum waktunya (setting 09:30)
        Carbon::setTestNow(Carbon::parse("{$date} 09:20:00", 'Asia/Jakarta'));
        $this->artisan('presensi:sync-sholat-dhuhur')->assertSuccessful();
        $this->assertSame(0, PresensiSholatDhuhur::count());

        // 09:35 -> berjalan fleksibel sebelum jam 11:00 dan menyalin alpa, izin, sakit
        Carbon::setTestNow(Carbon::parse("{$date} 09:35:00", 'Asia/Jakarta'));
        $this->artisan('presensi:sync-sholat-dhuhur')->assertSuccessful();
        $this->assertSame('tidak_hadir', PresensiSholatDhuhur::whereDate('date', $date)->where('student_id', $siswa->id)->value('status'));
        $this->assertSame('ijin', PresensiSholatDhuhur::whereDate('date', $date)->where('student_id', $siswaIzin->id)->value('status'));
        $this->assertSame('ijin', PresensiSholatDhuhur::whereDate('date', $date)->where('student_id', $siswaSakit->id)->value('status'));

        // Ubah ke 12:15 -> di jam 11:30 tidak boleh berjalan
        PresensiSholatDhuhur::query()->delete();
        Cache::forget("sholat_dhuhur_auto_sync_{$date}");
        $settings->update(['sholat_dhuhur_sync_time' => '12:15:00']);

        Carbon::setTestNow(Carbon::parse("{$date} 11:30:00", 'Asia/Jakarta'));
        $this->artisan('presensi:sync-sholat-dhuhur')->assertSuccessful();
        $this->assertSame(0, PresensiSholatDhuhur::count());

        Carbon::setTestNow();
    }
}
