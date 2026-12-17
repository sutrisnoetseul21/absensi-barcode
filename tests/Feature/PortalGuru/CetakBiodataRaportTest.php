<?php

namespace Tests\Feature\PortalGuru;

use App\Livewire\PortalGuru\DataSiswaList;
use App\Models\EnrollmentSiswa;
use App\Models\Kelas;
use App\Models\KelasAjaran;
use App\Models\PengaturanSekolah;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CetakBiodataRaportTest extends TestCase
{
    use RefreshDatabase;

    private function seedPortalData(): array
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
            'school_name'             => 'SMP Negeri 3 Kedungreja',
            'principal_name'          => 'Anni Sulistyawati, S.Pd., M.Pd.',
            'principal_nip'           => '197001011998022001',
            'tempat_rapor'            => 'Kedungreja',
            'tanggal_rapor'           => '2026-12-18',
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

        $siswa = Siswa::create([
            'nis'            => '26001',
            'nisn'           => '0123456789',
            'name'           => 'Budi Santoso',
            'gender'         => 'L',
            'status'         => 'aktif',
            'admission_date' => '2024-07-15',
            'admission_class'=> 'VII',
        ]);

        EnrollmentSiswa::create([
            'student_id'       => $siswa->id,
            'academic_year_id' => $tahun->id,
            'class_id'         => $kelas->id,
            'kelas_ajaran_id'  => $kelasAjaran->id,
            'status'           => 'aktif',
        ]);

        return [$user, $settings, $tahun, $kelas, $siswa];
    }

    public function test_popup_prefills_defaults_and_prints_batch_and_single_without_mutating_db(): void
    {
        [$user, $settings, $tahun, $kelas, $siswa] = $this->seedPortalData();

        $this->actingAs($user);

        // 1. Uji mode massal (kelas)
        $component = Livewire::test(DataSiswaList::class)
            ->set('selectedAcademicYearId', $tahun->id)
            ->set('selectedClassId', $kelas->id)
            ->set('hasSubmittedFilter', true)
            ->call('openCetakBiodataModal')
            ->assertSet('showCetakBiodataModal', true)
            ->assertSet('cetakBiodataMode', 'batch')
            ->assertSet('cetakNamaKepsek', 'Anni Sulistyawati, S.Pd., M.Pd.')
            ->assertSet('cetakNipKepsek', '197001011998022001')
            ->assertSet('cetakTempatRapor', 'Kedungreja')
            ->assertSet('cetakTanggalRapor', '2026-12-18')
            ->assertSet('cetakTanggalMasuk', null);

        // Validasi field wajib tidak boleh kosong
        $component
            ->set('cetakNamaKepsek', '')
            ->set('cetakTempatRapor', '')
            ->set('cetakTanggalRapor', '')
            ->call('prosesCetakBiodata')
            ->assertHasErrors(['cetakNamaKepsek', 'cetakTempatRapor', 'cetakTanggalRapor']);

        // Override sementara saat cetak massal
        $component
            ->set('cetakNamaKepsek', 'Drs. Kepala Sekolah Lama, M.Pd.')
            ->set('cetakNipKepsek', '196501011990011001')
            ->set('cetakTempatRapor', 'Cilacap')
            ->set('cetakTanggalRapor', '2024-07-15')
            ->set('cetakTanggalMasuk', '2024-07-10')
            ->call('prosesCetakBiodata')
            ->assertFileDownloaded('Biodata-Raport-Kelas-vii-a.pdf')
            ->assertSet('showCetakBiodataModal', false);

        // 2. Uji mode per siswa (single)
        Livewire::test(DataSiswaList::class)
            ->set('selectedAcademicYearId', $tahun->id)
            ->set('selectedClassId', $kelas->id)
            ->set('hasSubmittedFilter', true)
            ->call('openCetakBiodataModal', $siswa->id)
            ->assertSet('showCetakBiodataModal', true)
            ->assertSet('cetakBiodataMode', 'single')
            ->assertSet('cetakBiodataTargetLabel', 'Budi Santoso')
            ->assertSet('cetakBiodataExistingAdmissionDate', '2024-07-15')
            ->set('cetakNamaKepsek', 'Kepala Sekolah Sementara')
            ->set('cetakTanggalRapor', '2025-07-14')
            ->call('prosesCetakBiodata')
            ->assertFileDownloaded('Biodata-Raport-budi-santoso.pdf')
            ->assertSet('showCetakBiodataModal', false);

        // 3. Pastikan database TIDAK berubah sama sekali!
        $settings->refresh();
        $siswa->refresh();
        $this->assertSame('Anni Sulistyawati, S.Pd., M.Pd.', $settings->principal_name);
        $this->assertSame('197001011998022001', $settings->principal_nip);
        $this->assertSame('Kedungreja', $settings->tempat_rapor);
        $this->assertSame('2026-12-18', $settings->tanggal_rapor->format('Y-m-d'));
        $this->assertSame('2024-07-15', $siswa->admission_date->format('Y-m-d'));
    }

    public function test_pdf_views_render_override_values_and_fallback_admission_date(): void
    {
        [, , , , $siswa] = $this->seedPortalData();

        // Dengan override tanggal masuk
        $htmlOverride = view('pdf.biodata-siswa-batch', [
            'siswas'               => collect([$siswa]),
            'namaKepsek'           => 'Drs. Kepala Sekolah Lama',
            'nipKepsek'            => '196501011990011001',
            'namaKota'             => 'Cilacap',
            'tanggalRapor'         => '2024-07-20',
            'tanggalMasukOverride' => '2024-07-10',
        ])->render();

        $this->assertStringContainsString('Drs. Kepala Sekolah Lama', $htmlOverride);
        $this->assertStringContainsString('196501011990011001', $htmlOverride);
        $this->assertStringContainsString('Cilacap', $htmlOverride);
        $this->assertStringContainsString(tanggal_indonesia('2024-07-20'), $htmlOverride);
        $this->assertStringContainsString(tanggal_indonesia('2024-07-10'), $htmlOverride);

        // Tanpa override tanggal masuk -> fallback ke admission_date siswa
        $htmlFallback = view('pdf.biodata-siswa', [
            'siswa'                => $siswa,
            'namaKepsek'           => 'Anni Sulistyawati, S.Pd., M.Pd.',
            'nipKepsek'            => '197001011998022001',
            'namaKota'             => 'Kedungreja',
            'tanggalRapor'         => '2026-12-18',
            'tanggalMasukOverride' => null,
        ])->render();

        $this->assertStringContainsString(tanggal_indonesia('2024-07-15'), $htmlFallback);
    }

    public function test_portal_akademik_siswa_actions_print_with_override_without_mutating_db(): void
    {
        [$user, $settings, , $kelas, $siswa] = $this->seedPortalData();

        $this->actingAs($user);
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('akademik'));

        // 1. Page header action: Cetak Biodata Raport (per kelas)
        Livewire::test(\App\Filament\Akademik\Resources\Siswa\Pages\ListSiswas::class)
            ->callAction('cetakBiodataPerKelas', data: [
                'class_id'      => $kelas->id,
                'nama_kepsek'   => 'Kepala Sekolah Override Akademik',
                'nip_kepsek'    => '196501011990011001',
                'tempat_rapor'  => 'Cilacap',
                'tanggal_rapor' => '2024-07-20',
                'tanggal_masuk' => '2024-07-10',
            ])
            ->assertHasNoFormErrors()
            ->assertFileDownloaded('Biodata-Raport-Kelas-vii-a.pdf');

        // 2. Row action: Biodata Raport (per siswa)
        Livewire::test(\App\Filament\Akademik\Resources\Siswa\Pages\ListSiswas::class)
            ->callAction(\Filament\Actions\Testing\TestAction::make('cetakBiodata')->table($siswa), data: [
                'nama_kepsek'   => 'Kepala Sekolah Override Single',
                'nip_kepsek'    => '196501011990011001',
                'tempat_rapor'  => 'Cilacap',
                'tanggal_rapor' => '2025-07-14',
                'tanggal_masuk' => null,
            ])
            ->assertHasNoFormErrors()
            ->assertFileDownloaded('Biodata-Raport-budi-santoso.pdf');

        // 3. Pastikan database tidak berubah
        $settings->refresh();
        $siswa->refresh();
        $this->assertSame('Anni Sulistyawati, S.Pd., M.Pd.', $settings->principal_name);
        $this->assertSame('2024-07-15', $siswa->admission_date->format('Y-m-d'));
    }
}
