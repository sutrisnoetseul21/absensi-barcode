<?php

namespace App\Exports\Sheets;

use App\Models\Kelas;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DaftarKelasReferensiSheet implements FromArray, WithHeadings, WithTitle, WithStyles, ShouldAutoSize
{
    /** @var list<array{name: string, grade_level: int|string|null}> */
    protected array $classes;

    /**
     * @param  list<array{name: string, grade_level: int|string|null}>|null  $classes
     */
    public function __construct(?array $classes = null)
    {
        if ($classes !== null) {
            $this->classes = $classes;
        } else {
            $this->classes = Kelas::query()
                ->orderBy('grade_level')
                ->orderBy('name')
                ->get(['name', 'grade_level'])
                ->map(fn (Kelas $k): array => [
                    'name'        => (string) $k->name,
                    'grade_level' => $k->grade_level,
                ])
                ->all();
        }
    }

    public function headings(): array
    {
        return ['Nama Kelas (Ejaan Resmi)', 'Tingkat'];
    }

    public function array(): array
    {
        if (empty($this->classes)) {
            return [['(Belum ada data kelas)', '-']];
        }

        return array_map(
            static fn (array $c): array => [$c['name'], $c['grade_level'] ?? '-'],
            $this->classes
        );
    }

    public function title(): string
    {
        return 'Daftar Kelas';
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                'fill' => [
                    'fillType'   => Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FF1E3A5F'],
                ],
            ],
        ];
    }
}
