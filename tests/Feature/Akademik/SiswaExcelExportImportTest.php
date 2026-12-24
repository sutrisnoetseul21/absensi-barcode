<?php

namespace Tests\Feature\Akademik;

use App\Exports\SiswaUpdateDataByClassExport;
use App\Exports\SiswaUpdateDataExport;
use App\Filament\Akademik\Resources\Siswa\Pages\ListSiswas;
use App\Imports\SiswaUpdateDataImport;
use App\Models\EnrollmentSiswa;
use App\Models\Kelas;
use App\Models\PengaturanSekolah;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SiswaExcelExportImportTest extends TestCase
{
    use RefreshDatabase;

    private function seedEnvironment(): array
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

        PengaturanSekolah::create([
            'school_name'             => 'SMP Negeri Uji Excel',
            'academic_year_id_active' => $tahun->id,
        ]);

        $kelasA = Kelas::create(['name' => '7A', 'grade_level' => 7]);
        $kelasB = Kelas::create(['name' => '8B', 'grade_level' => 8]);

        $s1 = Siswa::create([
            'nisn'            => '0012345678',
            'nis'             => '0091',
            'name'            => 'Ahmad Awal',
            'gender'          => 'L',
            'no_hp'           => '081234567890',
            'no_hp_orang_tua' => '085678901234',
            'status'          => 'aktif',
        ]);
        EnrollmentSiswa::create([
            'student_id'       => $s1->id,
            'class_id'         => $kelasA->id,
            'academic_year_id' => $tahun->id,
            'status'           => 'aktif',
        ]);

        $s2 = Siswa::create([
            'nisn'   => '0098765432',
            'nis'    => '0092',
            'name'   => 'Budi Kelas B',
            'gender' => 'L',
            'status' => 'aktif',
        ]);
        EnrollmentSiswa::create([
            'student_id'       => $s2->id,
            'class_id'         => $kelasB->id,
            'academic_year_id' => $tahun->id,
            'status'           => 'aktif',
        ]);

        return [$user, $tahun, $kelasA, $kelasB, $s1, $s2];
    }

    public function test_export_includes_kelas_column_and_preserves_leading_zeros_as_text(): void
    {
        [, $tahun, $kelasA, , $s1, $s2] = $this->seedEnvironment();

        // Export semua kelas ke file sementara untuk membaca tipe sel asli
        $raw = Excel::raw(new SiswaUpdateDataExport, \Maatwebsite\Excel\Excel::XLSX);
        $tmpAll = tempnam(sys_get_temp_dir(), 'siswa_all_') . '.xlsx';
        file_put_contents($tmpAll, $raw);

        $sheet = IOFactory::load($tmpAll)->getActiveSheet();
        @unlink($tmpAll);

        $this->assertSame('Kelas', $sheet->getCell('E1')->getValue());
        $this->assertSame('0012345678', $sheet->getCell('B2')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('B2')->getDataType());
        $this->assertSame('0091', $sheet->getCell('C2')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('C2')->getDataType());
        $this->assertSame('7A', $sheet->getCell('E2')->getValue());
        $this->assertSame('6281234567890', $sheet->getCell('K2')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('K2')->getDataType());
        $this->assertSame('6285678901234', $sheet->getCell('W2')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('W2')->getDataType());
        $this->assertSame('8B', $sheet->getCell('E3')->getValue());

        // Export per kelas
        $rawClass = Excel::raw(new SiswaUpdateDataByClassExport($kelasA->id, $tahun->id), \Maatwebsite\Excel\Excel::XLSX);
        $tmpClass = tempnam(sys_get_temp_dir(), 'siswa_cls_') . '.xlsx';
        file_put_contents($tmpClass, $rawClass);

        $classSheet = IOFactory::load($tmpClass)->getActiveSheet();
        @unlink($tmpClass);

        $this->assertSame('Kelas', $classSheet->getCell('E1')->getValue());
        $this->assertSame($s1->id, $classSheet->getCell('A2')->getValue());
        $this->assertSame('7A', $classSheet->getCell('E2')->getValue());
        $this->assertNull($classSheet->getCell('A3')->getValue());
    }

    public function test_import_supports_identity_update_duplicate_guard_and_legacy_layout(): void
    {
        [, , , , $s1, $s2] = $this->seedEnvironment();

        // Format BARU (23 kolom dengan kolom Kelas di E)
        $newRows = new Collection([
            ['ID', 'NISN', 'NIS', 'Nama Siswa', 'Kelas', 'Tempat Lahir', 'Tanggal Lahir', 'Jenis Kelamin', 'Agama', 'Alamat', 'No HP Siswa', 'Asal Sekolah', 'Tanggal Masuk', 'Kelas Masuk', 'Status Keluarga', 'Anak Ke-', 'Nama Ayah', 'Pekerjaan Ayah', 'Nama Ibu', 'Pekerjaan Ibu', 'Nama Wali', 'Pekerjaan Wali', 'No HP Ortu / Wali'],
            [$s1->id, '0012349999', '0191', 'Ahmad Baru', '7A', 'Cilacap', '10-05-2012', 'L', 'Islam', 'Jl. Merdeka', '081111111111'],
            // Coba pakai NISN milik siswa lain -> harus ditolak tanpa crash
            [$s2->id, '0012349999', '0192', 'Budi Baru', '8B', 'Bandung'],
        ]);

        $importer = new SiswaUpdateDataImport(allowIdentityUpdate: true);
        $importer->collection($newRows);

        $s1->refresh();
        $this->assertSame('0012349999', $s1->nisn);
        $this->assertSame('0191', $s1->nis);
        $this->assertSame('Ahmad Baru', $s1->name);
        $this->assertSame('Cilacap', $s1->birth_place);
        $this->assertSame('6281111111111', $s1->no_hp);

        $s2->refresh();
        $this->assertSame('0098765432', $s2->nisn); // duplikat ditolak
        $this->assertSame('0192', $s2->nis); // field lain tetap tersimpan
        $this->assertSame('Budi Baru', $s2->name);
        $this->assertSame('Bandung', $s2->birth_place);

        // Format LAMA (22 kolom tanpa kolom Kelas) tetap terbaca akurat
        $legacyRows = new Collection([
            ['ID', 'NISN', 'NIS', 'Nama Siswa', 'Tempat Lahir', 'Tanggal Lahir', 'Jenis Kelamin', 'Agama', 'Alamat', 'No HP Siswa'],
            [$s1->id, '0012349999', '0191', 'Ahmad Baru', 'Yogyakarta', '11-05-2012', 'L', 'Islam', 'Jl. Malioboro', '082222222222'],
        ]);

        $legacyImporter = new SiswaUpdateDataImport(allowIdentityUpdate: true);
        $legacyImporter->collection($legacyRows);

        $s1->refresh();
        $this->assertSame('Yogyakarta', $s1->birth_place);
        $this->assertSame('Jl. Malioboro', $s1->address);
        $this->assertSame('6282222222222', $s1->no_hp);
    }

    public function test_akademik_list_page_has_export_excel_action_and_download_route(): void
    {
        [$user, , $kelasA] = $this->seedEnvironment();
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('akademik'));

        Livewire::test(ListSiswas::class)
            ->assertActionExists('export_data_siswa_excel');

        // Download semua kelas via route
        $this->get(route('admin.siswa.download-data'))
            ->assertOk()
            ->assertHeader('content-disposition');

        // Download filter per kelas via route
        $this->get(route('admin.siswa.download-data', ['class_id' => $kelasA->id]))
            ->assertOk()
            ->assertHeader('content-disposition');
    }
}
