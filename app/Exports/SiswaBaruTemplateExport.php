<?php

namespace App\Exports;

use App\Exports\Sheets\DaftarKelasReferensiSheet;
use App\Exports\Sheets\SiswaBaruTemplateSheet;
use App\Models\Kelas;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Export template Excel untuk Import Siswa Baru.
 *
 * Sheet 1: Template Siswa Baru (dengan format teks aman & dropdown validasi).
 * Sheet 2: Daftar Kelas (terlihat agar operator dapat mengecek ejaan nama kelas resmi).
 */
class SiswaBaruTemplateExport implements WithMultipleSheets
{
    use Exportable;

    public function sheets(): array
    {
        $classes = Kelas::query()
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get(['name', 'grade_level'])
            ->map(fn (Kelas $k): array => [
                'name'        => (string) $k->name,
                'grade_level' => $k->grade_level,
            ])
            ->all();

        $classNamesCount = count($classes);

        return [
            new SiswaBaruTemplateSheet($classNamesCount),
            new DaftarKelasReferensiSheet($classes),
        ];
    }
}
