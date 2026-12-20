<?php

namespace Tests\Feature\Presensi;

use App\Livewire\PortalGuru\SholatDhuha\WaliKelasSholatDhuha;
use App\Livewire\PortalSiswa\SiswaSholatDhuha;
use App\Models\EnrollmentSiswa;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\KelasAjaran;
use App\Models\PengaturanSekolah;
use App\Models\PresensiSholatDhuha;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PresensiSholatDhuhaStage3Test extends TestCase
{
    use RefreshDatabase;

    private function seedEnvironment(bool $enabled = true, array $days = [1, 4]): array
    {
        $roleWali = Role::firstOrCreate(['name' => 'wali_kelas', 'guard_name' => 'web']);
        $roleSiswa = Role::firstOrCreate(['name' => 'siswa', 'guard_name' => 'web']);

        $tahun = TahunAjaran::create([
            'name'       => '2026/2027',
            'start_year' => 2026,
            'end_year'   => 2027,
            'status'     => 'aktif',
        ]);

        PengaturanSekolah::create([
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
            'user_id'  => $siswaUser->id,
            'nis'      => '26101',
            'nisn'     => '1111111111',
            'name'     => 'Ahmad Muslim',
            'gender'   => 'L',
            'religion' => 'Islam',
            'status'   => 'aktif',
        ]);

        $nmUser = User::factory()->create(['must_change_password' => false]);
        $nmUser->assignRole($roleSiswa);
        $nonMuslim = Siswa::create([
            'user_id'  => $nmUser->id,
            'nis'      => '26102',
            'nisn'     => '2222222222',
            'name'     => 'Budi Kristen',
            'gender'   => 'L',
            'religion' => 'Kristen',
            'status'   => 'aktif',
        ]);

        EnrollmentSiswa::create([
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

        return [$waliUser, $siswaUser, $nmUser, $tahun, $kelas, $muslim, $nonMuslim];
    }

    public function test_routes_return_403_and_sidebars_hide_menu_when_disabled(): void
    {
        [$waliUser, $siswaUser] = $this->seedEnvironment(enabled: false, days: [1, 4]);

        $this->actingAs($waliUser)
            ->get(route('portal-guru.sholat-dhuha'))
            ->assertStatus(403);

        $this->actingAs($waliUser)
            ->get(route('portal-guru.dashboard'))
            ->assertOk()
            ->assertDontSee('Presensi Sholat Dhuha');

        $this->actingAs($siswaUser)
            ->get(route('portal-siswa.sholat-dhuha'))
            ->assertStatus(403);

        $this->actingAs($siswaUser)
            ->get(route('portal-siswa.dashboard'))
            ->assertOk()
            ->assertDontSee('Presensi Sholat Dhuha');
    }

    public function test_portal_guru_sholat_dhuha_renders_saves_and_exports_pdf(): void
    {
        [$waliUser, , , $tahun, $kelas, $muslim] = $this->seedEnvironment(enabled: true, days: [1, 4]);
        $this->actingAs($waliUser);

        $this->get(route('portal-guru.sholat-dhuha'))
            ->assertOk()
            ->assertSee('Presensi Sholat Dhuha Kelas')
            ->assertSee('Senin, Kamis');

        Livewire::test(WaliKelasSholatDhuha::class)
            ->assertSet('selectedClassId', $kelas->id)
            ->call('openInputModal')
            ->set('inputDate', '2026-12-21') // Senin (jadwal aktif)
            ->assertSet('isInputDateNonScheduled', false)
            ->call('applyBulkStatus', 'hadir')
            ->call('saveInput')
            ->assertSee('berhasil disimpan');

        $this->assertTrue(
            PresensiSholatDhuha::where('student_id', $muslim->id)
                ->whereDate('date', '2026-12-21')
                ->where('status', 'hadir')
                ->exists()
        );

        // Input di luar jadwal (Selasa 2026-12-22) tetap diperbolehkan dengan peringatan kuning
        Livewire::test(WaliKelasSholatDhuha::class)
            ->call('openInputModal')
            ->set('inputDate', '2026-12-22')
            ->assertSet('isInputDateNonScheduled', true)
            ->assertSee('Peringatan: Di Luar Jadwal Rutin Sholat Dhuha')
            ->call('applyBulkStatus', 'ijin')
            ->call('saveInput')
            ->assertSee('di luar jadwal rutin');

        $this->assertTrue(
            PresensiSholatDhuha::where('student_id', $muslim->id)
                ->whereDate('date', '2026-12-22')
                ->where('status', 'ijin')
                ->exists()
        );

        // Cetak PDF Bulanan & Semester
        Livewire::test(WaliKelasSholatDhuha::class)
            ->call('openCetakModal')
            ->set('cetakJenis', 'bulanan')
            ->set('cetakBulanYear', '12-2026')
            ->call('downloadCetakPdf')
            ->assertFileDownloaded('laporan-sholat-dhuha-vii-a-desember_2026.pdf')
            ->set('cetakJenis', 'semester')
            ->set('cetakSemester', 'ganjil')
            ->call('downloadCetakPdf')
            ->assertFileDownloaded('laporan-sholat-dhuha-vii-a-semester_ganjil_2026-2027.pdf');
    }

    public function test_portal_siswa_sholat_dhuha_respects_schedule_and_non_muslim_notice(): void
    {
        [, $siswaUser, $nmUser, $tahun, $kelas, $muslim] = $this->seedEnvironment(enabled: true, days: [1, 4]);

        Carbon::setTestNow(Carbon::parse('2026-12-24 08:00:00', 'Asia/Jakarta'));

        PresensiSholatDhuha::create([
            'academic_year_id' => $tahun->id,
            'class_id'         => $kelas->id,
            'student_id'       => $muslim->id,
            'date'             => '2026-12-21',
            'status'           => 'hadir',
            'keterangan'       => 'Scan Kiosk',
        ]);

        // Siswa Muslim melihat badge jadwal dan hari non-jadwal (Selasa 22 Des) berstatus 'libur'
        $this->actingAs($siswaUser)
            ->get(route('portal-siswa.sholat-dhuha'))
            ->assertOk()
            ->assertSee('Presensi Sholat Dhuha')
            ->assertSee('Senin, Kamis')
            ->assertSee('Hadir Sholat Dhuha');

        $comp = Livewire::actingAs($siswaUser)
            ->test(SiswaSholatDhuha::class)
            ->set('selectedMonthYear', '12-2026');

        $data = $comp->get('attendanceData');
        $this->assertSame('hadir', $data[21]['status']);
        $this->assertSame('libur', $data[22]['status']);
        $this->assertSame('libur', $data[23]['status']);

        // Siswa Non-Muslim melihat info khusus (tanpa kewajiban sholat)
        $this->actingAs($nmUser)
            ->get(route('portal-siswa.sholat-dhuha'))
            ->assertOk()
            ->assertSee('hanya diperuntukkan bagi siswa Muslim');

        Carbon::setTestNow();
    }
}
