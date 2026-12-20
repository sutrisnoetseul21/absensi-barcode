<?php

namespace Tests\Feature\Presensi;

use App\Actions\ProcessScanSholatDhuhaAction;
use App\Livewire\PortalPresensi\SholatDhuha\DashboardSholatDhuha;
use App\Livewire\PortalPresensi\SholatDhuha\InputManualSholatDhuha;
use App\Livewire\PortalPresensi\SholatDhuha\LaporanSholatDhuha;
use App\Models\EnrollmentSiswa;
use App\Models\Kelas;
use App\Models\KelasAjaran;
use App\Models\LogScan;
use App\Models\PengaturanSekolah;
use App\Models\Presensi;
use App\Models\PresensiSholatDhuha;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PresensiSholatDhuhaStage2Test extends TestCase
{
    use RefreshDatabase;

    private function seedEnvironment(bool $enabled = true, array $days = [1, 4]): array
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
            'academic_year_id_active' => $tahun->id,
        ]);

        $kelas = Kelas::create([
            'name'        => 'VII A',
            'grade_level' => 7,
        ]);

        $kelasAjaran = KelasAjaran::create([
            'academic_year_id' => $tahun->id,
            'class_id'         => $kelas->id,
        ]);

        $muslim = Siswa::create([
            'nis'      => '26101',
            'nisn'     => '1111111111',
            'name'     => 'Ahmad Muslim',
            'gender'   => 'L',
            'religion' => 'Islam',
            'status'   => 'aktif',
        ]);

        $muslimP = Siswa::create([
            'nis'      => '26103',
            'nisn'     => '3333333333',
            'name'     => 'Siti Muslimah',
            'gender'   => 'P',
            'religion' => 'Islam',
            'status'   => 'aktif',
        ]);

        $nonMuslim = Siswa::create([
            'nis'      => '26102',
            'nisn'     => '2222222222',
            'name'     => 'Budi Kristen',
            'gender'   => 'L',
            'religion' => 'Kristen',
            'status'   => 'aktif',
        ]);

        $enrMuslim = EnrollmentSiswa::create([
            'student_id'       => $muslim->id,
            'academic_year_id' => $tahun->id,
            'class_id'         => $kelas->id,
            'kelas_ajaran_id'  => $kelasAjaran->id,
            'status'           => 'aktif',
        ]);

        EnrollmentSiswa::create([
            'student_id'       => $muslimP->id,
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

        return [$user, $settings, $tahun, $kelas, $muslim, $muslimP, $nonMuslim, $enrMuslim];
    }

    public function test_routes_return_403_and_sidebar_hides_menu_when_disabled(): void
    {
        [$user] = $this->seedEnvironment(enabled: false, days: [1, 4]);
        $this->actingAs($user);

        $this->get(route('portal-presensi.sholat-dhuha.dashboard'))->assertStatus(403);
        $this->get(route('portal-presensi.sholat-dhuha.input-manual'))->assertStatus(403);
        $this->get(route('portal-presensi.sholat-dhuha.laporan'))->assertStatus(403);
        $this->get(route('kiosk.scan-sholat-dhuha'))->assertStatus(403);

        $this->get(route('portal-presensi.dashboard'))
            ->assertOk()
            ->assertDontSee('Presensi Sholat Dhuha')
            ->assertDontSee('Kiosk Sholat Dhuha');
    }

    public function test_routes_render_and_sidebar_shows_menu_when_enabled(): void
    {
        [$user] = $this->seedEnvironment(enabled: true, days: [1, 4]);
        $this->actingAs($user);

        $this->get(route('portal-presensi.dashboard'))
            ->assertOk()
            ->assertSee('Presensi Sholat Dhuha')
            ->assertSee('Kiosk Sholat Dhuha')
            ->assertSee('Senin, Kamis');

        $this->get(route('portal-presensi.sholat-dhuha.dashboard'))->assertOk()->assertSee('Dashboard Presensi Sholat Dhuha');
        $this->get(route('portal-presensi.sholat-dhuha.input-manual'))->assertOk()->assertSee('Input Manual Sholat Dhuha');
        $this->get(route('portal-presensi.sholat-dhuha.laporan'))->assertOk()->assertSee('Rekap dan Cetak Laporan Sholat Dhuha');
        $this->get(route('kiosk.scan-sholat-dhuha'))->assertOk()->assertSee('Presensi Sholat Dhuha');
    }

    public function test_kiosk_scan_action_handles_scheduled_duplicate_non_muslim_and_non_scheduled_days(): void
    {
        [$user, , , , $muslim, , $nonMuslim] = $this->seedEnvironment(enabled: true, days: [1, 4]);
        $this->actingAs($user);
        $action = app(ProcessScanSholatDhuhaAction::class);

        // Senin 2026-12-21 (jadwal aktif)
        Carbon::setTestNow(Carbon::parse('2026-12-21 07:15:00', 'Asia/Jakarta'));
        Cache::flush();

        // 1. Scan pertama berhasil
        $resSuccess = $action->execute($muslim->nisn, '127.0.0.1');
        $this->assertSame('success', $resSuccess['status']);
        $this->assertTrue(
            PresensiSholatDhuha::where('student_id', $muslim->id)
                ->whereDate('date', '2026-12-21')
                ->where('status', 'hadir')
                ->where('keterangan', 'Scan Kiosk')
                ->exists()
        );
        $this->assertTrue(LogScan::where('status', 'dhuha_success')->exists());

        // 2. Scan kedua di hari sama (setelah lock lepas) -> already_scanned
        Cache::flush();
        $resDuplicate = $action->execute($muslim->nisn, '127.0.0.1');
        $this->assertSame('already_scanned', $resDuplicate['status']);

        // 3. Siswa Non-Muslim ditolak tanpa insert
        Cache::flush();
        $resNm = $action->execute($nonMuslim->nisn, '127.0.0.1');
        $this->assertSame('non_muslim', $resNm['status']);
        $this->assertFalse(
            PresensiSholatDhuha::where('student_id', $nonMuslim->id)->exists()
        );

        // 4. Selasa 2026-12-22 (bukan jadwal rutin) -> ditolak dengan status holiday
        Carbon::setTestNow(Carbon::parse('2026-12-22 07:15:00', 'Asia/Jakarta'));
        Cache::flush();
        $resHoliday = $this->postJson(route('kiosk.process-sholat-dhuha'), [
            'barcode' => $muslim->nisn,
        ]);
        $resHoliday->assertOk()->assertJsonPath('status', 'holiday');
        $this->assertFalse(
            PresensiSholatDhuha::where('student_id', $muslim->id)
                ->whereDate('date', '2026-12-22')
                ->exists()
        );

        Carbon::setTestNow();
    }

    public function test_dashboard_tabs_sync_and_exports_work(): void
    {
        [$user, , $tahun, $kelas, $muslim, , , $enrMuslim] = $this->seedEnvironment(enabled: true, days: [1, 4]);
        $this->actingAs($user);

        Carbon::setTestNow(Carbon::parse('2026-12-21 08:00:00', 'Asia/Jakarta'));

        Presensi::create([
            'academic_year_id' => $tahun->id,
            'class_id'         => $kelas->id,
            'student_id'       => $muslim->id,
            'enrollment_id'    => $enrMuslim->id,
            'date'             => '2026-12-21',
            'status'           => 'sakit',
        ]);

        Livewire::test(DashboardSholatDhuha::class)
            ->assertSee('Senin, Kamis')
            ->call('sinkronPresensiPagiSemuaKelas')
            ->assertSee('Berhasil menyinkronkan 1 siswa')
            ->call('setTab', 'belum_sholat')
            ->assertSee('Siti Muslimah')
            ->call('setTab', 'semua_siswa')
            ->assertSee('Budi Kristen')
            ->call('downloadRekapKelasPdf')
            ->assertFileDownloaded('Rekap_Sholat_Dhuha_Per_Kelas_2026_12_21.pdf')
            ->call('downloadRekapHarianPdf')
            ->assertFileDownloaded('Rekap_Presensi_Sholat_Dhuha_Harian_2026_12_21.pdf')
            ->call('exportExcel')
            ->assertFileDownloaded('Rekap_Sholat_Dhuha_Harian_2026_12_21.xlsx');

        $this->assertTrue(
            PresensiSholatDhuha::where('student_id', $muslim->id)
                ->whereDate('date', '2026-12-21')
                ->where('status', 'ijin')
                ->exists()
        );

        Carbon::setTestNow();
    }

    public function test_input_manual_saves_on_scheduled_and_allows_non_scheduled_days_with_warning(): void
    {
        [$user, , $tahun, $kelas, $muslim, $muslimP] = $this->seedEnvironment(enabled: true, days: [1, 4]);
        $this->actingAs($user);

        // 1. Hari jadwal (Senin 2026-12-21)
        Livewire::test(InputManualSholatDhuha::class)
            ->set('selectedAcademicYearId', $tahun->id)
            ->set('selectedClassId', $kelas->id)
            ->set('inputDate', '2026-12-21')
            ->call('filterData')
            ->assertSet('isInputDateNonScheduled', false)
            ->call('applyBulkStatus', 'hadir')
            ->call('save')
            ->assertSee('2 data presensi Sholat Dhuha berhasil disimpan');

        $this->assertTrue(
            PresensiSholatDhuha::where('student_id', $muslim->id)
                ->whereDate('date', '2026-12-21')
                ->where('status', 'hadir')
                ->exists()
        );

        // 2. Hari non-jadwal (Selasa 2026-12-22) -> tetap bisa disimpan dengan peringatan kuning
        Livewire::test(InputManualSholatDhuha::class)
            ->set('selectedAcademicYearId', $tahun->id)
            ->set('selectedClassId', $kelas->id)
            ->set('inputDate', '2026-12-22')
            ->call('filterData')
            ->assertSet('isInputDateNonScheduled', true)
            ->assertSee('Peringatan: Tanggal di Luar Jadwal Rutin Sholat Dhuha')
            ->call('applyBulkStatus', 'haid')
            ->call('save')
            ->assertSee('di luar jadwal rutin');

        $this->assertTrue(
            PresensiSholatDhuha::where('student_id', $muslimP->id)
                ->whereDate('date', '2026-12-22')
                ->where('status', 'ijin')
                ->where('keterangan', 'Halangan / Haid')
                ->exists()
        );
    }

    public function test_laporan_supports_all_modes_and_exports_pdf_and_excel(): void
    {
        [$user, , $tahun, $kelas, $muslim, , , $enrMuslim] = $this->seedEnvironment(enabled: true, days: [1, 4]);
        $this->actingAs($user);

        PresensiSholatDhuha::create([
            'academic_year_id' => $tahun->id,
            'class_id'         => $kelas->id,
            'student_id'       => $muslim->id,
            'enrollment_id'    => $enrMuslim->id,
            'date'             => '2026-12-21',
            'status'           => 'hadir',
            'keterangan'       => 'Scan Kiosk',
        ]);

        Livewire::test(LaporanSholatDhuha::class)
            ->set('selectedAcademicYearId', $tahun->id)
            ->set('selectedClassId', $kelas->id)
            ->set('bulan', '12')
            ->set('tahunBulanan', '2026')
            ->set('jenisLaporan', 'bulanan')
            ->assertSee('Ahmad Muslim')
            ->call('downloadPdf')
            ->assertFileDownloaded('laporan-sholat-dhuha-vii-a-12-2026.pdf')
            ->call('downloadExcel')
            ->set('jenisLaporan', 'semester')
            ->call('downloadPdf')
            ->assertFileDownloaded('rekap-sholat-dhuha-vii-a-semester.pdf')
            ->set('jenisLaporan', 'tahunan')
            ->call('downloadPdf')
            ->assertFileDownloaded('rekap-sholat-dhuha-vii-a-tahunan.pdf')
            ->set('jenisLaporan', 'sekolah')
            ->set('tanggalSekolah', '2026-12-21')
            ->assertSee('Kelas VII A')
            ->call('downloadPdf')
            ->assertFileDownloaded('Rekap_Sholat_Dhuha_Sekolah_2026_12_21.pdf')
            ->call('downloadExcel')
            ->assertFileDownloaded('Rekap_Sholat_Dhuha_Sekolah_2026_12_21.xlsx');
    }
}
