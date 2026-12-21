<?php

namespace Tests\Feature\Presensi;

use App\Livewire\PublicDashboard;
use App\Models\EnrollmentSiswa;
use App\Models\Kelas;
use App\Models\KelasAjaran;
use App\Models\PengaturanSekolah;
use App\Models\PresensiSholatDhuha;
use App\Models\PresensiSholatDhuhur;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

class PublicDashboardSholatTest extends TestCase
{
    use RefreshDatabase;

    private function seedEnvironment(array $settingOverrides = []): array
    {
        $tahun = TahunAjaran::create([
            'name'       => '2026/2027',
            'start_year' => 2026,
            'end_year'   => 2027,
            'status'     => 'aktif',
        ]);

        $settings = PengaturanSekolah::create(array_merge([
            'school_name'             => 'SMP Negeri Uji Publik',
            'checkin_time'            => '07:00:00',
            'batas_scan_datang_time'  => '09:00:00',
            'start_scan_out_time'     => '13:00:00',
            'late_threshold_minutes'  => 15,
            'work_days_type'          => '5_hari',
            'barcode_scan_mode'       => 'nisn',
            'enable_checkout'         => true,
            'enable_sholat_dhuhur'    => true,
            'enable_sholat_jumat'     => false,
            'enable_sholat_dhuha'     => true,
            'sholat_dhuha_days'       => [2], // Selasa saja
            'academic_year_id_active' => $tahun->id,
        ], $settingOverrides));

        $kelas = Kelas::create([
            'name'        => 'VII A',
            'grade_level' => 7,
        ]);

        KelasAjaran::create([
            'academic_year_id' => $tahun->id,
            'class_id'         => $kelas->id,
        ]);

        $students = [];
        foreach (['Ahmad', 'Budi', 'Citra'] as $idx => $name) {
            $s = Siswa::create([
                'nis'      => '3010' . $idx,
                'nisn'     => '888888880' . $idx,
                'name'     => $name,
                'gender'   => $idx === 2 ? 'P' : 'L',
                'religion' => 'Islam',
                'status'   => 'aktif',
            ]);
            $e = EnrollmentSiswa::create([
                'student_id'       => $s->id,
                'class_id'         => $kelas->id,
                'academic_year_id' => $tahun->id,
                'status'           => 'aktif',
            ]);
            $students[] = [$s, $e];
        }

        // 1 siswa non-Muslim -> tidak boleh masuk total_wajib sholat
        $nonMuslim = Siswa::create([
            'nis'      => '30199',
            'nisn'     => '8888888899',
            'name'     => 'Daniel Kristen',
            'gender'   => 'L',
            'religion' => 'Kristen',
            'status'   => 'aktif',
        ]);
        EnrollmentSiswa::create([
            'student_id'       => $nonMuslim->id,
            'class_id'         => $kelas->id,
            'academic_year_id' => $tahun->id,
            'status'           => 'aktif',
        ]);

        Cache::flush();

        return [$tahun, $kelas, $settings, $students];
    }

    public function test_dhuha_holds_tuesday_summary_through_monday_and_refreshes_next_tuesday(): void
    {
        [$tahun, $kelas, , $students] = $this->seedEnvironment([
            'enable_sholat_dhuhur' => true,
            'enable_sholat_jumat'  => false,
            'enable_sholat_dhuha'  => true,
            'sholat_dhuha_days'    => [2], // Selasa saja
        ]);

        // Rekam Dhuha & Dhuhur pada Selasa, 22 Des 2026 (2 hadir, 1 ijin dari 3 siswa Muslim)
        $tuesday1 = '2026-12-22';
        PresensiSholatDhuha::create([
            'academic_year_id' => $tahun->id,
            'class_id'         => $kelas->id,
            'student_id'       => $students[0][0]->id,
            'enrollment_id'    => $students[0][1]->id,
            'date'             => $tuesday1,
            'status'           => 'hadir',
        ]);
        PresensiSholatDhuha::create([
            'academic_year_id' => $tahun->id,
            'class_id'         => $kelas->id,
            'student_id'       => $students[1][0]->id,
            'enrollment_id'    => $students[1][1]->id,
            'date'             => $tuesday1,
            'status'           => 'hadir',
        ]);
        PresensiSholatDhuha::create([
            'academic_year_id' => $tahun->id,
            'class_id'         => $kelas->id,
            'student_id'       => $students[2][0]->id,
            'enrollment_id'    => $students[2][1]->id,
            'date'             => $tuesday1,
            'status'           => 'ijin',
        ]);

        PresensiSholatDhuhur::create([
            'academic_year_id' => $tahun->id,
            'class_id'         => $kelas->id,
            'student_id'       => $students[0][0]->id,
            'enrollment_id'    => $students[0][1]->id,
            'date'             => $tuesday1,
            'status'           => 'hadir',
        ]);

        // 1. Selasa 22 Des 2026: Dhuhur & Dhuha tampil sebagai Hari Ini
        Carbon::setTestNow(Carbon::parse('2026-12-22 12:30:00', 'Asia/Jakarta'));
        Livewire::test(PublicDashboard::class)
            ->assertViewHas('sholatDhuhurStats', fn ($s) => $s !== null && $s['total_wajib'] === 3 && $s['hadir'] === 1 && $s['belum_absen'] === 2)
            ->assertViewHas('sholatDhuhaStats', fn ($s) => $s !== null && $s['is_today'] === true && $s['total_wajib'] === 3 && $s['hadir'] === 2 && $s['ijin'] === 1 && $s['belum_absen'] === 0)
            ->assertSee('Presensi Dhuhur')
            ->assertSee('Presensi Dhuha');

        // 2. Jumat 25 Des 2026: Dhuhur tersembunyi (Jumat libur dhuhur), Dhuha tetap tampilkan Selasa 22 Des
        Carbon::setTestNow(Carbon::parse('2026-12-25 10:00:00', 'Asia/Jakarta'));
        Livewire::test(PublicDashboard::class)
            ->assertViewHas('sholatDhuhurStats', null)
            ->assertViewHas('sholatDhuhaStats', fn ($s) => $s !== null && $s['is_today'] === false && $s['hadir'] === 2 && str_contains($s['date_label'], '22 Desember 2026'))
            ->assertDontSee('Presensi Dhuhur')
            ->assertSee('Presensi Dhuha')
            ->assertSee('Rekap Terakhir');

        // 3. Senin 28 Des 2026: Dhuhur tampil lagi, Dhuha masih menampilkan Selasa 22 Des
        Carbon::setTestNow(Carbon::parse('2026-12-28 11:00:00', 'Asia/Jakarta'));
        Livewire::test(PublicDashboard::class)
            ->assertViewHas('sholatDhuhurStats', fn ($s) => $s !== null && $s['hadir'] === 0 && $s['total_wajib'] === 3)
            ->assertViewHas('sholatDhuhaStats', fn ($s) => $s !== null && $s['is_today'] === false && $s['hadir'] === 2 && str_contains($s['date_label'], '22 Desember 2026'));

        // 4. Selasa 29 Des 2026: Dhuha otomatis refresh ke Selasa baru (0 hadir)
        Carbon::setTestNow(Carbon::parse('2026-12-29 07:30:00', 'Asia/Jakarta'));
        Livewire::test(PublicDashboard::class)
            ->assertViewHas('sholatDhuhaStats', fn ($s) => $s !== null && $s['is_today'] === true && $s['hadir'] === 0 && $s['belum_absen'] === 3 && str_contains($s['date_label'], '29 Desember 2026'));

        Carbon::setTestNow();
    }

    public function test_prayer_cards_hidden_when_features_disabled(): void
    {
        $this->seedEnvironment([
            'enable_sholat_dhuhur' => false,
            'enable_sholat_dhuha'  => false,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-22 10:00:00', 'Asia/Jakarta'));
        Livewire::test(PublicDashboard::class)
            ->assertViewHas('sholatDhuhurStats', null)
            ->assertViewHas('sholatDhuhaStats', null)
            ->assertDontSee('Presensi Dhuhur')
            ->assertDontSee('Presensi Dhuha');

        Carbon::setTestNow();
    }
}
