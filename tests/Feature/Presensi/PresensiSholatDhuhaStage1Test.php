<?php

namespace Tests\Feature\Presensi;

use App\Filament\Presensi\Pages\PengaturanPresensiPage;
use App\Livewire\PortalPresensi\PengaturanPresensi;
use App\Models\EnrollmentSiswa;
use App\Models\HariLibur;
use App\Models\Kelas;
use App\Models\KelasAjaran;
use App\Models\PengaturanSekolah;
use App\Models\Presensi;
use App\Models\PresensiSholatDhuha;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\PresensiSholatDhuhaService;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PresensiSholatDhuhaStage1Test extends TestCase
{
    use RefreshDatabase;

    private function seedBaseEnvironment(): array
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
            'enable_sholat_dhuha'     => false,
            'sholat_dhuha_days'       => null,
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
            'student_id'       => $nonMuslim->id,
            'academic_year_id' => $tahun->id,
            'class_id'         => $kelas->id,
            'kelas_ajaran_id'  => $kelasAjaran->id,
            'status'           => 'aktif',
        ]);

        return [$user, $settings, $tahun, $kelas, $muslim, $nonMuslim, $enrMuslim];
    }

    public function test_portal_presensi_pengaturan_validates_and_saves_dhuha_day_checklist(): void
    {
        [$user, $settings] = $this->seedBaseEnvironment();
        $this->actingAs($user);

        // Aktifkan tanpa memilih hari -> error validasi
        Livewire::test(PengaturanPresensi::class)
            ->set('enable_sholat_dhuha', true)
            ->set('sholat_dhuha_days', [])
            ->call('savePresensiSettings')
            ->assertHasErrors(['sholat_dhuha_days']);

        // Aktifkan dengan Senin (1) dan Kamis (4) -> berhasil dan tersimpan terurut
        Livewire::test(PengaturanPresensi::class)
            ->set('enable_sholat_dhuha', true)
            ->set('sholat_dhuha_days', ['4', '1'])
            ->call('savePresensiSettings')
            ->assertHasNoErrors();

        $settings->refresh();
        $this->assertTrue($settings->enable_sholat_dhuha);
        $this->assertSame([1, 4], $settings->getSholatDhuhaDaysNormalized());
        $this->assertSame(['Senin', 'Kamis'], $settings->getSholatDhuhaDayLabels());

        // Nonaktifkan dengan array kosong -> berhasil tanpa error
        Livewire::test(PengaturanPresensi::class)
            ->set('enable_sholat_dhuha', false)
            ->set('sholat_dhuha_days', [])
            ->call('savePresensiSettings')
            ->assertHasNoErrors();

        $this->assertFalse($settings->fresh()->enable_sholat_dhuha);
    }

    public function test_filament_pengaturan_presensi_page_saves_dhuha_settings(): void
    {
        [$user, $settings] = $this->seedBaseEnvironment();
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('presensi'));

        Livewire::test(PengaturanPresensiPage::class)
            ->set('data.enable_sholat_dhuha', true)
            ->set('data.sholat_dhuha_days', ['2', '5'])
            ->call('save')
            ->assertHasNoFormErrors();

        $settings->refresh();
        $this->assertTrue($settings->enable_sholat_dhuha);
        $this->assertSame([2, 5], $settings->getSholatDhuhaDaysNormalized());
        $this->assertSame(['Selasa', 'Jumat'], $settings->getSholatDhuhaDayLabels());
    }

    public function test_service_respects_weekly_checklist_workdays_and_holidays(): void
    {
        [, $settings, $tahun, $kelas, $muslim, $nonMuslim, $enrMuslim] = $this->seedBaseEnvironment();
        $service = app(PresensiSholatDhuhaService::class);

        // 1. Saat nonaktif -> selalu false
        $monday = Carbon::parse('2026-12-21', 'Asia/Jakarta'); // Senin
        $this->assertFalse($service->isHariSholatDhuha($monday));
        $this->assertSame('Presensi Sholat Dhuha sedang dinonaktifkan', $service->getHolidayDescription($monday));

        // 2. Aktifkan hanya Senin (1) dan Kamis (4), sistem 5 hari
        $settings->update([
            'enable_sholat_dhuha' => true,
            'sholat_dhuha_days'   => [1, 4],
            'work_days_type'      => '5_hari',
        ]);

        $tuesday = Carbon::parse('2026-12-22', 'Asia/Jakarta');   // Selasa
        $wednesday = Carbon::parse('2026-12-23', 'Asia/Jakarta'); // Rabu
        $thursday = Carbon::parse('2026-12-24', 'Asia/Jakarta');  // Kamis
        $friday = Carbon::parse('2026-12-25', 'Asia/Jakarta');    // Jumat
        $saturday = Carbon::parse('2026-12-26', 'Asia/Jakarta');  // Sabtu
        $sunday = Carbon::parse('2026-12-27', 'Asia/Jakarta');    // Minggu

        $this->assertTrue($service->isHariSholatDhuha($monday));
        $this->assertTrue($service->isHariSholatDhuha($thursday));
        $this->assertFalse($service->isHariSholatDhuha($tuesday));
        $this->assertFalse($service->isHariSholatDhuha($wednesday));
        $this->assertFalse($service->isHariSholatDhuha($friday));
        $this->assertFalse($service->isHariSholatDhuha($saturday));
        $this->assertFalse($service->isHariSholatDhuha($sunday));
        $this->assertStringContainsString('Senin, Kamis', (string) $service->getHolidayDescription($tuesday));

        // 3. Jika Kamis masuk HariLibur -> false
        HariLibur::create([
            'start_date'  => '2026-12-24',
            'end_date'    => '2026-12-24',
            'description' => 'Libur Natal Bersama',
            'type'        => 'nasional',
        ]);

        $this->assertFalse($service->isHariSholatDhuha($thursday));
        $this->assertSame('Libur Natal Bersama', $service->getHolidayDescription($thursday));

        // 4. Sabtu walaupun dicentang tetap libur pada 5_hari, aktif pada 6_hari
        $settings->update([
            'sholat_dhuha_days' => [1, 4, 6],
            'work_days_type'    => '5_hari',
        ]);
        $this->assertFalse($service->isHariSholatDhuha($saturday));

        $settings->update(['work_days_type' => '6_hari']);
        $this->assertTrue($service->isHariSholatDhuha($saturday));

        // 5. Rekap harian pada hari non-jadwal (Selasa) TIDAK menghitung siswa sebagai 'belum'
        $summaryTuesday = $service->getDailySchoolSummaryData($tahun->id, '2026-12-22');
        $this->assertTrue($summaryTuesday['is_holiday']);
        $this->assertSame(0, $summaryTuesday['stats']['belum']);
        $this->assertCount(0, $summaryTuesday['unattendedStudents']);

        // 6. Rekap harian pada hari jadwal (Senin) menghitung siswa Muslim sebagai 'belum' dan mengecualikan Non-Muslim
        $summaryMonday = $service->getDailySchoolSummaryData($tahun->id, '2026-12-21');
        $this->assertFalse($summaryMonday['is_holiday']);
        $this->assertSame(1, $summaryMonday['stats']['muslim_total']);
        $this->assertSame(1, $summaryMonday['stats']['non_muslim_total']);
        $this->assertSame(1, $summaryMonday['stats']['belum']);
        $this->assertCount(1, $summaryMonday['unattendedStudents']);

        // 7. Sinkronisasi presensi pagi: Selasa (non-jadwal) dilewati, Senin (jadwal) menyinkronkan siswa Muslim
        Presensi::create([
            'academic_year_id' => $tahun->id,
            'class_id'         => $kelas->id,
            'student_id'       => $muslim->id,
            'enrollment_id'    => $enrMuslim->id,
            'date'             => '2026-12-21',
            'status'           => 'sakit',
        ]);

        $syncTuesday = $service->syncAllClassesFromMorning('2026-12-22');
        $this->assertSame('holiday', $syncTuesday['status']);
        $this->assertSame(0, $syncTuesday['synced_count']);

        $syncMonday = $service->syncAllClassesFromMorning('2026-12-21');
        $this->assertSame('success', $syncMonday['status']);
        $this->assertSame(1, $syncMonday['synced_count']);
        $this->assertTrue(
            PresensiSholatDhuha::where('student_id', $muslim->id)
                ->whereDate('date', '2026-12-21')
                ->where('status', 'ijin')
                ->exists()
        );

        // 8. Matriks bulanan: tanggal Selasa = 'L', Senin = 'I' (hasil sync), Non-Muslim = 'NM' di hari jadwal
        $matrix = $service->getMonthlyMatrixData($tahun->id, $kelas->id, '12', 2026);
        $this->assertSame('I', $matrix['monthlyStats'][$muslim->id]['daily'][21]);
        $this->assertSame('L', $matrix['monthlyStats'][$muslim->id]['daily'][22]);
        $this->assertSame('L', $matrix['monthlyStats'][$muslim->id]['daily'][24]); // libur nasional
        $this->assertSame('NM', $matrix['monthlyStats'][$nonMuslim->id]['daily'][21]);
        $this->assertSame('L', $matrix['monthlyStats'][$nonMuslim->id]['daily'][22]);
    }
}
