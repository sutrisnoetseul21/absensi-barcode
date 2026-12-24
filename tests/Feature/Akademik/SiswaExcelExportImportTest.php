<?php

namespace Tests\Feature\Akademik;

use App\Exports\SiswaBaruTemplateExport;
use App\Exports\SiswaUpdateDataByClassExport;
use App\Exports\SiswaUpdateDataExport;
use App\Exports\SiswaUpdateNoHpByClassExport;
use App\Exports\SiswaUpdateNoHpExport;
use App\Filament\Akademik\Resources\Siswa\Pages\ListSiswas;
use App\Imports\SiswaDapodikImport;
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
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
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

    public function test_excel_serial_date_preview_diff_and_report_export(): void
    {
        [$user, , , , $s1, $s2] = $this->seedEnvironment();

        // 1. Parser tanggal serial Excel (41039 -> 2012-05-10)
        $this->assertSame('2012-05-10', SiswaUpdateDataImport::parseDateValue(41039));
        $this->assertSame('2012-05-10', SiswaUpdateDataImport::parseDateValue('10-05-2012'));
        $this->assertSame('2012-05-10', SiswaUpdateDataImport::parseDateValue('10/05/2012'));
        $this->assertSame('2012-05-10', SiswaUpdateDataImport::parseDateValue('2012-05-10'));
        $this->assertNull(SiswaUpdateDataImport::parseDateValue(''));

        // 2. computeRowDiff: no-change, changed, duplicate NISN, not found
        $nisnOwnerMap = Siswa::withTrashed()->pluck('id', 'nisn')->all();

        $sameDiff = SiswaUpdateDataImport::computeRowDiff(
            [$s1->id, '0012345678', '0091', 'Ahmad Awal', '7A'],
            true,
            $s1,
            $nisnOwnerMap
        );
        $this->assertSame([], $sameDiff['changes']);
        $this->assertSame([], $sameDiff['warnings']);

        $dupDiff = SiswaUpdateDataImport::computeRowDiff(
            [$s2->id, '0012345678', '0092', 'Budi Kelas B', '8B', 'Surabaya', 41039],
            true,
            $s2,
            $nisnOwnerMap
        );
        $this->assertContains('Tempat Lahir', $dupDiff['changes']);
        $this->assertContains('Tanggal Lahir', $dupDiff['changes']);
        $this->assertSame('2012-05-10', $dupDiff['parsed']['birth_date']);
        $this->assertNotEmpty($dupDiff['warnings']);

        // 3. Laporan hasil update dapat diunduh lewat admin.import.download-laporan
        $importer = new SiswaUpdateDataImport(allowIdentityUpdate: true);
        $importer->collection(new Collection([
            ['ID', 'NISN', 'NIS', 'Nama Siswa', 'Kelas', 'Tempat Lahir', 'Tanggal Lahir'],
            [$s1->id, '0012345678', '0091', 'Ahmad Awal', '7A', '', 41039],
            [$s2->id, '0012345678', '0092', 'Budi Kelas B', '8B'],
            ['id-tidak-ada', '9999999999', '9999', 'Hantu', '7A'],
        ]));

        $s1->refresh();
        $this->assertSame('2012-05-10', $s1->birth_date?->format('Y-m-d'));

        $results = $importer->getResults();
        $this->assertCount(3, $results);
        $this->assertSame('berhasil', $results[0]['status']);
        $this->assertSame('warning', $results[1]['status']);
        $this->assertSame('skip', $results[2]['status']);

        $this->actingAs($user);
        cache()->put('import_laporan_' . $user->id, $results, now()->addMinutes(10));
        $this->get(route('admin.import.download-laporan'))
            ->assertOk()
            ->assertHeader('content-disposition');
    }

    public function test_template_siswa_baru_has_visible_daftar_kelas_dropdowns_and_text_formats(): void
    {
        $this->seedEnvironment();

        $raw = Excel::raw(new SiswaBaruTemplateExport, \Maatwebsite\Excel\Excel::XLSX);
        $tmp = tempnam(sys_get_temp_dir(), 'tpl_siswa_') . '.xlsx';
        file_put_contents($tmp, $raw);

        $spreadsheet = IOFactory::load($tmp);
        @unlink($tmp);

        $this->assertSame(2, $spreadsheet->getSheetCount());

        $tplSheet = $spreadsheet->getSheet(0);
        $kelasSheet = $spreadsheet->getSheet(1);

        $this->assertSame('Template Siswa Baru', $tplSheet->getTitle());
        $this->assertSame('Daftar Kelas', $kelasSheet->getTitle());
        $this->assertSame(Worksheet::SHEETSTATE_VISIBLE, $kelasSheet->getSheetState());
        $this->assertSame('7A', $kelasSheet->getCell('A2')->getValue());
        $this->assertSame('8B', $kelasSheet->getCell('A3')->getValue());

        // Format teks aman & leading zero di baris contoh
        foreach (['A', 'B', 'H', 'W'] as $col) {
            $this->assertSame(NumberFormat::FORMAT_TEXT, $tplSheet->getStyle("{$col}2")->getNumberFormat()->getFormatCode());
            $this->assertSame(DataType::TYPE_STRING, $tplSheet->getCell("{$col}2")->getDataType());
        }
        $this->assertSame('0012345678', $tplSheet->getCell('A2')->getValue());
        $this->assertSame('081234567890', $tplSheet->getCell('H2')->getValue());

        // Dropdown validasi Kelas (D2), Jenis Kelamin (J2), Agama (K2)
        $dvKelas = $tplSheet->getCell('D2')->getDataValidation();
        $this->assertSame(DataValidation::TYPE_LIST, $dvKelas->getType());
        $this->assertSame("'Daftar Kelas'!\$A\$2:\$A\$3", $dvKelas->getFormula1());

        $dvGender = $tplSheet->getCell('J2')->getDataValidation();
        $this->assertSame(DataValidation::TYPE_LIST, $dvGender->getType());
        $this->assertSame('"L,P"', $dvGender->getFormula1());

        $dvAgama = $tplSheet->getCell('K2')->getDataValidation();
        $this->assertSame(DataValidation::TYPE_LIST, $dvAgama->getType());
        $this->assertSame('"Islam,Kristen,Katolik,Hindu,Buddha,Konghucu"', $dvAgama->getFormula1());
    }

    public function test_nohp_exports_use_text_format_and_route_supports_class_filter(): void
    {
        [$user, $tahun, $kelasA] = $this->seedEnvironment();

        // Semua kelas
        $rawAll = Excel::raw(new SiswaUpdateNoHpExport, \Maatwebsite\Excel\Excel::XLSX);
        $tmpAll = tempnam(sys_get_temp_dir(), 'nohp_all_') . '.xlsx';
        file_put_contents($tmpAll, $rawAll);
        $sheetAll = IOFactory::load($tmpAll)->getActiveSheet();
        @unlink($tmpAll);

        $this->assertSame('0012345678', $sheetAll->getCell('B2')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheetAll->getCell('B2')->getDataType());
        $this->assertSame('0091', $sheetAll->getCell('C2')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheetAll->getCell('C2')->getDataType());
        $this->assertSame('6281234567890', $sheetAll->getCell('F2')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheetAll->getCell('F2')->getDataType());
        $this->assertSame('6285678901234', $sheetAll->getCell('G2')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheetAll->getCell('G2')->getDataType());

        // Per kelas
        $rawCls = Excel::raw(new SiswaUpdateNoHpByClassExport($kelasA->id, $tahun->id), \Maatwebsite\Excel\Excel::XLSX);
        $tmpCls = tempnam(sys_get_temp_dir(), 'nohp_cls_') . '.xlsx';
        file_put_contents($tmpCls, $rawCls);
        $sheetCls = IOFactory::load($tmpCls)->getActiveSheet();
        @unlink($tmpCls);

        $this->assertSame('7A', $sheetCls->getCell('E2')->getValue());
        $this->assertNull($sheetCls->getCell('A3')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheetCls->getCell('B2')->getDataType());

        // Route download-nohp (semua kelas & filter kelas)
        $this->actingAs($user);
        $this->get(route('admin.siswa.download-nohp'))
            ->assertOk()
            ->assertHeader('content-disposition');
        $this->get(route('admin.siswa.download-nohp', ['class_id' => $kelasA->id]))
            ->assertOk()
            ->assertHeader('content-disposition');
    }

    public function test_nisn_update_optionally_syncs_matching_barcode_only(): void
    {
        [, , , , $s1, $s2] = $this->seedEnvironment();

        // s1 punya barcode default = NISN lama ('0012345678')
        // s2 punya barcode kustom yang berbeda dari NISN lama
        $s2->presensiProfile()->update(['barcode_code' => 'KARTU-KHUSUS-02']);

        $rows = new Collection([
            ['ID', 'NISN', 'NIS', 'Nama Siswa', 'Kelas'],
            [$s1->id, '0012340001', '0091', 'Ahmad Awal', '7A'],
            [$s2->id, '0098760002', '0092', 'Budi Kelas B', '8B'],
        ]);

        // Mode syncBarcodeWithNisn = true
        $importer = new SiswaUpdateDataImport(allowIdentityUpdate: true, syncBarcodeWithNisn: true);
        $importer->collection($rows);

        $s1->refresh();
        $s2->refresh();

        $this->assertSame('0012340001', $s1->nisn);
        $this->assertSame('0012340001', $s1->presensiProfile->barcode_code); // ikut tersinkron!

        $this->assertSame('0098760002', $s2->nisn);
        $this->assertSame('KARTU-KHUSUS-02', $s2->presensiProfile->barcode_code); // barcode kustom tidak disentuh!

        // Mode syncBarcodeWithNisn = false -> barcode tidak berubah
        $importerNoSync = new SiswaUpdateDataImport(allowIdentityUpdate: true, syncBarcodeWithNisn: false);
        $importerNoSync->collection(new Collection([
            ['ID', 'NISN', 'NIS', 'Nama Siswa', 'Kelas'],
            [$s1->id, '0012340099', '0091', 'Ahmad Awal', '7A'],
        ]));

        $s1->refresh();
        $this->assertSame('0012340099', $s1->nisn);
        $this->assertSame('0012340001', $s1->presensiProfile->barcode_code);
    }

    public function test_dapodik_grouped_header_import_creates_and_updates_students(): void
    {
        [$user, $tahun] = $this->seedEnvironment();

        // Simulasi format asli daftar_pd Dapodik (judul di baris 1-3, grup header di baris 4, sub-header di baris 5)
        $rows = new Collection([
            ['Daftar Peserta Didik'],
            ['SMP Negeri Uji Excel'],
            [''],
            // Row 4: group header
            ['', '', '', '', '', '', '', '', '', '', '', '', '', 'Data Ayah', '', 'Data Ibu', '', 'Data Wali', ''],
            // Row 5: column headers
            ['No', 'Nama', 'NIPD', 'JK', 'NISN', 'Tempat Lahir', 'Tanggal Lahir', 'Agama', 'Alamat', 'RT', 'RW', 'Dusun', 'Kelurahan', 'Nama', 'Pekerjaan', 'Nama', 'Pekerjaan', 'Nama', 'Pekerjaan', 'HP', 'Rombel Saat Ini', 'Sekolah Asal', 'Anak ke-berapa'],
            // Row 6: siswa baru dengan rombel valid "7A"
            [1, 'Dewi Lestari', '26099', 'P', '0055566677', 'Cilacap', 41039, 'Islam', 'Jl. Nusantara', '02', '05', 'Kalisabuk', 'Kesugihan', 'Surya', 'Petani', 'Rina', 'Guru', '', '', '081299998888', '7A', 'SDN 1 Cilacap', 2],
            // Row 7: siswa baru dengan rombel belum terdaftar
            [2, 'Eko Saputra', '26100', 'L', '0055566688', 'Banyumas', '2012-08-17', 'Kristen', 'Jl. Pemuda', '', '', '', '', 'Hendra', 'Swasta', 'Maya', 'Wiraswasta', '', '', '', '9Z', 'SDN 2 Banyumas', 1],
        ]);

        $importer = new SiswaDapodikImport(updateExisting: false);
        $importer->collection($rows);

        $dewi = Siswa::where('nisn', '0055566677')->first();
        $this->assertNotNull($dewi);
        $this->assertSame('Dewi Lestari', $dewi->name);
        $this->assertSame('26099', $dewi->nis);
        $this->assertSame('P', $dewi->gender);
        $this->assertSame('2012-05-10', $dewi->birth_date?->format('Y-m-d'));
        $this->assertSame('Jl. Nusantara, RT 02/RW 05, Kalisabuk, Kesugihan', $dewi->address);
        $this->assertSame('Surya', $dewi->nama_ayah);
        $this->assertSame('Petani', $dewi->pekerjaan_ayah);
        $this->assertSame('Rina', $dewi->nama_ibu);
        $this->assertSame('Guru', $dewi->pekerjaan_ibu);
        $this->assertSame('6281299998888', $dewi->no_hp);
        $this->assertSame('SDN 1 Cilacap', $dewi->previous_school);
        $this->assertSame(2, $dewi->child_order);
        $this->assertNotNull($dewi->user_id);

        $dewiEnrollment = EnrollmentSiswa::where('student_id', $dewi->id)
            ->where('academic_year_id', $tahun->id)
            ->first();
        $this->assertNotNull($dewiEnrollment);
        $this->assertSame('7A', $dewiEnrollment->kelas->name);

        // Eko tersimpan tanpa enrollment karena rombel 9Z tidak ada
        $eko = Siswa::where('nisn', '0055566688')->first();
        $this->assertNotNull($eko);
        $this->assertSame('warning', $importer->getResults()[1]['status']);

        // Mode updateExisting = true -> perbarui data Dewi tanpa menggandakan baris
        $rowsUpdate = new Collection([
            $rows[0], $rows[1], $rows[2], $rows[3], $rows[4],
            [1, 'Dewi Lestari', '26099', 'P', '0055566677', 'Purwokerto', 41039, 'Islam', 'Jl. Baru', '01', '02', '', '', 'Surya', 'PNS', 'Rina', 'Guru', '', '', '081299998888', '7A', 'SDN 1 Cilacap', 2],
        ]);
        $updater = new SiswaDapodikImport(updateExisting: true);
        $updater->collection($rowsUpdate);

        $dewi->refresh();
        $this->assertSame('Purwokerto', $dewi->birth_place);
        $this->assertSame('PNS', $dewi->pekerjaan_ayah);
        $this->assertSame(1, Siswa::where('nisn', '0055566677')->count());

        // Pastikan action Import Format Dapodik terdaftar di halaman ListSiswas
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('akademik'));
        Livewire::test(ListSiswas::class)
            ->assertSee('Import Format Dapodik', false);
    }
}
