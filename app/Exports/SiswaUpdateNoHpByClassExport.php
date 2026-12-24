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

class SiswaUpdateNoHpByClassExport extends DefaultValueBinder implements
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
            ->with(['enrollmentAktif.kelas'])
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
            'No HP Siswa', // F (text)
            'No HP Orang Tua / Wali', // G (text)
        ];
    }

    public function map($siswa): array
    {
        $kelas = $siswa->enrollmentAktif?->kelas?->name ?? '-';

        return [
            $siswa->id,
            $siswa->nisn !== null ? (string) $siswa->nisn : null,
            $siswa->nis !== null ? (string) $siswa->nis : null,
            $siswa->name,
            $kelas,
            $siswa->no_hp !== null ? (string) $siswa->no_hp : null,
            $siswa->no_hp_orang_tua !== null ? (string) $siswa->no_hp_orang_tua : null,
        ];
    }

    public function columnFormats(): array
    {
        return [
            'B' => NumberFormat::FORMAT_TEXT,
            'C' => NumberFormat::FORMAT_TEXT,
            'F' => NumberFormat::FORMAT_TEXT,
            'G' => NumberFormat::FORMAT_TEXT,
        ];
    }

    public function bindValue(Cell $cell, $value)
    {
        if (in_array($cell->getColumn(), ['B', 'C', 'F', 'G'], true) && $value !== null && $value !== '') {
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

                // Beri warna latar kuning pada header (A1:E1)
                $event->sheet->getDelegate()->getStyle('A1:E1')->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'color'    => ['argb' => 'FFFFE0'],
                    ],
                ]);

                // Beri warna latar hijau muda pada kolom yang diedit (F1:G1)
                $event->sheet->getDelegate()->getStyle('F1:G1')->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'color'    => ['argb' => 'D1FAE5'],
                    ],
                ]);
            },
        ];
    }
}
