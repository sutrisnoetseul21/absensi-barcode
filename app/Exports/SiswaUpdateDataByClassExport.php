<?php

namespace App\Exports;

use App\Models\Siswa;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SiswaUpdateDataByClassExport extends DefaultValueBinder implements
    FromQuery,
    WithHeadings,
    WithMapping,
    WithEvents,
    WithStyles,
    WithColumnFormatting,
    WithCustomValueBinder,
    ShouldAutoSize
{
    protected $classId;
    protected $academicYearId;

    public function __construct($classId, $academicYearId)
    {
        $this->classId = $classId;
        $this->academicYearId = $academicYearId;
    }

    public function query()
    {
        return Siswa::query()
            ->with([
                'enrollments' => function ($q) {
                    $q->where('class_id', $this->classId)
                        ->where('academic_year_id', $this->academicYearId)
                        ->where('status', 'aktif')
                        ->with('kelas');
                },
            ])
            ->where('status', 'aktif')
            ->whereHas('enrollments', function ($q) {
                $q->where('class_id', $this->classId)
                    ->where('academic_year_id', $this->academicYearId)
                    ->where('status', 'aktif');
            })
            ->orderBy('name', 'asc');
    }

    public function headings(): array
    {
        return [
            'ID', // Akan disembunyikan (A)
            'NISN', // B (text)
            'NIS', // C (text)
            'Nama Siswa', // D
            'Kelas', // E
            'Tempat Lahir', // F
            'Tanggal Lahir (DD-MM-YYYY)', // G
            'Jenis Kelamin (L/P)', // H
            'Agama', // I
            'Alamat', // J
            'No HP Siswa', // K (text)
            'Asal Sekolah', // L
            'Tanggal Masuk (DD-MM-YYYY)', // M
            'Kelas Masuk', // N
            'Status Keluarga', // O
            'Anak Ke-', // P
            'Nama Ayah', // Q
            'Pekerjaan Ayah', // R
            'Nama Ibu', // S
            'Pekerjaan Ibu', // T
            'Nama Wali', // U
            'Pekerjaan Wali', // V
            'No HP Ortu / Wali', // W (text)
        ];
    }

    public function map($siswa): array
    {
        $kelas = $siswa->enrollments->first()?->kelas?->name ?? '-';

        return [
            $siswa->id,
            $siswa->nisn !== null ? (string) $siswa->nisn : null,
            $siswa->nis !== null ? (string) $siswa->nis : null,
            $siswa->name,
            $kelas,
            $siswa->birth_place,
            $siswa->birth_date ? $siswa->birth_date->format('d-m-Y') : null,
            $siswa->gender,
            $siswa->religion,
            $siswa->address,
            $siswa->no_hp !== null ? (string) $siswa->no_hp : null,
            $siswa->previous_school,
            $siswa->admission_date ? $siswa->admission_date->format('d-m-Y') : null,
            $siswa->admission_class,
            $siswa->family_status,
            $siswa->child_order,
            $siswa->nama_ayah,
            $siswa->pekerjaan_ayah,
            $siswa->nama_ibu,
            $siswa->pekerjaan_ibu,
            $siswa->nama_wali,
            $siswa->pekerjaan_wali,
            $siswa->no_hp_orang_tua !== null ? (string) $siswa->no_hp_orang_tua : null,
        ];
    }

    public function columnFormats(): array
    {
        return [
            'B' => NumberFormat::FORMAT_TEXT,
            'C' => NumberFormat::FORMAT_TEXT,
            'K' => NumberFormat::FORMAT_TEXT,
            'W' => NumberFormat::FORMAT_TEXT,
        ];
    }

    public function bindValue(Cell $cell, $value)
    {
        if (in_array($cell->getColumn(), ['B', 'C', 'K', 'W'], true) && $value !== null && $value !== '') {
            $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);
            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                // Sembunyikan kolom A (ID)
                $event->sheet->getDelegate()->getColumnDimension('A')->setVisible(false);

                // Beri warna latar kuning pada header untuk membedakan
                $event->sheet->getDelegate()->getStyle('A1:W1')->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'color'    => ['argb' => 'FFFFE0'],
                    ],
                ]);
            },
        ];
    }
}
