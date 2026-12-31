<?php

namespace App\Exports;

use App\Models\EnrollmentSiswa;
use App\Models\EraporNilai;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\PengaturanSekolah;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class LegerNilaiRaporExport implements WithEvents, WithTitle
{
    private ?Kelas $kelas;

    private string $schoolName;

    /** @var array<int, string> */
    private array $semesterIds = [];

    /** @var array<string, array{short: string, full: string, year_term_upper: string}> */
    private array $semesterMeta = [];

    /** @var array<int, array{id: int, name: string, short: string}> */
    private array $mapelColumns = [];

    /** @var array<int, array{name: string, nisn: string, nis: string, cells: array<string, int|float|null>}> */
    private array $studentRows = [];

    private bool $isSingleSemester;

    public function __construct(
        public string $classId,
        public ?string $semesterId = null,
        public ?string $mapelId = null,
        public ?string $statusFilter = null,
        public string $search = '',
    ) {
        $this->semesterId = ($semesterId !== null && trim($semesterId) !== '') ? trim($semesterId) : null;
        $this->mapelId = ($mapelId !== null && trim($mapelId) !== '') ? trim($mapelId) : null;
        $this->statusFilter = ($statusFilter !== null && trim($statusFilter) !== '') ? trim($statusFilter) : null;
        $this->isSingleSemester = $this->semesterId !== null;

        $this->kelas = Kelas::find($this->classId);
        $this->schoolName = trim((string) (PengaturanSekolah::current()?->school_name ?? 'SEKOLAH'));

        $this->buildData();
    }

    public static function formatSemesterMeta(string $sidStr): array
    {
        if (preg_match('/^(\d{4})(\d)$/', $sidStr, $m)) {
            $start = (int) $m[1];
            $end = $start + 1;
            $term = $m[2] === '2' ? 'Genap' : 'Ganjil';
            $shortYear = substr((string) $start, -2) . '/' . substr((string) $end, -2);

            return [
                'short'           => "{$shortYear} " . ($m[2] === '2' ? 'Gnp' : 'Gjl'),
                'full'            => "{$start}/{$end} {$term}",
                'year_term_upper' => mb_strtoupper("{$start}/{$end} {$term}"),
            ];
        }

        return [
            'short'           => $sidStr,
            'full'            => $sidStr,
            'year_term_upper' => mb_strtoupper($sidStr),
        ];
    }

    public static function makeFilename(?string $classLabel, ?string $semesterId): string
    {
        $cleanClass = Str::slug(str_replace('/', '-', $classLabel ?: 'Semua-Kelas'), '-');
        if ($cleanClass === '') {
            $cleanClass = 'Kelas';
        }

        $cleanSmt = ($semesterId !== null && trim($semesterId) !== '')
            ? Str::slug(str_replace('/', '-', self::formatSemesterMeta(trim($semesterId))['full']), '-')
            : 'semua-semester';

        return "Leger-Nilai-Rapor_{$cleanClass}_{$cleanSmt}.xlsx";
    }

    public function title(): string
    {
        $raw = trim((string) ($this->kelas?->name ?? 'Leger'));
        $sanitized = preg_replace('/[\\\\\/\?\*\[\]\:]/', '-', $raw) ?: 'Leger';

        return mb_substr($sanitized, 0, 31);
    }

    private function buildData(): void
    {
        $query = EraporNilai::query()
            ->when($this->semesterId !== null, fn ($q) => $q->where('erapor_nilais.semester_id', $this->semesterId))
            ->when($this->mapelId !== null, fn ($q) => $q->where('erapor_nilais.mata_pelajaran_id', $this->mapelId))
            ->when($this->statusFilter !== null, function ($q) {
                if ($this->statusFilter === 'mutasi') {
                    $q->whereHas('student', fn ($sq) => $sq->whereIn('status', ['mutasi', 'mutasi_keluar']));
                } else {
                    $q->whereHas('student', fn ($sq) => $sq->where('status', $this->statusFilter));
                }
            })
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%' . trim($this->search) . '%';
                $q->whereHas('student', function ($sq) use ($term) {
                    $sq->where('name', 'like', $term)
                        ->orWhere('nisn', 'like', $term)
                        ->orWhere('nis', 'like', $term);
                });
            });

        // Scope siswa per kelas:
        // - 1 semester spesifik (atau filter lulus): langsung cocokkan class_id di baris nilai tsb
        // - Semua semester: ambil siswa yang duduk di kelas tsb pada TA aktif lalu tarik seluruh riwayat nilainya
        if ($this->isSingleSemester || $this->statusFilter === 'lulus') {
            $query->where('erapor_nilais.class_id', $this->classId);
        } else {
            $activeYearId = PengaturanSekolah::current()?->academic_year_id_active
                ?? TahunAjaran::where('status', 'aktif')->value('id');

            $enrolledIds = $activeYearId
                ? EnrollmentSiswa::where('class_id', $this->classId)
                    ->where('academic_year_id', $activeYearId)
                    ->pluck('student_id')
                : collect();

            if ($enrolledIds->isNotEmpty()) {
                $query->whereIn('erapor_nilais.student_id', $enrolledIds);
            } else {
                $latestSmt = EraporNilai::max('semester_id');
                $latestIds = $latestSmt
                    ? EraporNilai::where('semester_id', $latestSmt)
                        ->where('class_id', $this->classId)
                        ->distinct()
                        ->pluck('student_id')
                    : collect();

                if ($latestIds->isNotEmpty()) {
                    $query->whereIn('erapor_nilais.student_id', $latestIds);
                } else {
                    $query->where('erapor_nilais.class_id', $this->classId);
                }
            }
        }

        $items = $query
            ->select([
                'erapor_nilais.student_id',
                'erapor_nilais.mata_pelajaran_id',
                'erapor_nilais.semester_id',
                'erapor_nilais.nilai_akhir',
            ])
            ->get();

        if ($items->isEmpty()) {
            if ($this->semesterId !== null) {
                $this->semesterIds = [$this->semesterId];
                $this->semesterMeta[$this->semesterId] = self::formatSemesterMeta($this->semesterId);
            }

            return;
        }

        $this->semesterIds = $this->isSingleSemester
            ? [$this->semesterId]
            : $items->pluck('semester_id')->map(fn ($s) => (string) $s)->unique()->sort()->values()->all();

        foreach ($this->semesterIds as $sid) {
            $this->semesterMeta[$sid] = self::formatSemesterMeta($sid);
        }

        $mapelIds = $items->pluck('mata_pelajaran_id')->unique()->values();
        $mapels = MataPelajaran::query()
            ->select(['id', 'dapodik_id', 'nama_mapel', 'kode_mapel', 'singkatan_rapor', 'urutan_rapor'])
            ->whereIn('id', $mapelIds)
            ->orderedForRapor()
            ->get();

        $seenShorts = [];
        foreach ($mapels as $m) {
            $base = $m->getLabelSingkatRapor();
            if (isset($seenShorts[$base])) {
                $seenShorts[$base]++;
                $short = $base . $seenShorts[$base];
            } else {
                $seenShorts[$base] = 1;
                $short = $base;
            }

            $this->mapelColumns[] = [
                'id'    => (int) $m->id,
                'name'  => $m->nama_mapel,
                'short' => $short,
            ];
        }

        $studentIds = $items->pluck('student_id')->unique()->values();
        /** @var Collection<int, Siswa> $students */
        $students = Siswa::query()
            ->select(['id', 'name', 'nisn', 'nis'])
            ->whereIn('id', $studentIds)
            ->orderBy('name')
            ->get();

        $grouped = $items->groupBy('student_id');

        foreach ($students as $student) {
            $sItems = $grouped->get($student->id, collect());
            $cells = [];
            foreach ($sItems as $row) {
                $val = $row->nilai_akhir;
                if ($val === null) {
                    continue;
                }
                $num = (float) $val;
                $cells["{$row->mata_pelajaran_id}|{$row->semester_id}"] = (fmod($num, 1.0) === 0.0) ? (int) $num : round($num, 2);
            }

            $this->studentRows[] = [
                'name'  => $student->name ?? '-',
                'nisn'  => (string) ($student->nisn ?? ''),
                'nis'   => (string) ($student->nis ?? ''),
                'cells' => $cells,
            ];
        }
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();

                $smtCount = max(count($this->semesterIds), 1);
                $mapelCount = count($this->mapelColumns);
                $dataColCount = $mapelCount * $smtCount;
                $lastColIndex = max(4 + $dataColCount, 5);
                $lastCol = Coordinate::stringFromColumnIndex($lastColIndex);

                $classNameRaw = trim((string) ($this->kelas?->name ?? '-'));
                $classDisplay = Str::startsWith(mb_strtolower($classNameRaw), 'kelas ')
                    ? $classNameRaw
                    : "Kelas {$classNameRaw}";

                // ── Header Dokumen ────────────────────────────────────────────────
                $titleText = $this->isSingleSemester
                    ? 'LEGER NILAI RAPOR SISWA TAHUN PELAJARAN ' . ($this->semesterMeta[$this->semesterId]['year_term_upper'] ?? $this->semesterId)
                    : 'LEGER NILAI RAPOR SISWA';

                $sheet->setCellValue('A1', $titleText);
                $sheet->mergeCells("A1:{$lastCol}1");
                $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 13, 'name' => 'Arial'],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getRowDimension(1)->setRowHeight(24);

                $sheet->setCellValue('A2', 'SEKOLAH');
                $sheet->mergeCells('A2:B2');
                $sheet->setCellValue('C2', ':  ' . mb_strtoupper($this->schoolName));
                $sheet->mergeCells("C2:{$lastCol}2");

                $sheet->setCellValue('A3', 'Kelas');
                $sheet->mergeCells('A3:B3');
                $sheet->setCellValue('C3', ':  ' . $classDisplay);
                $sheet->mergeCells("C3:{$lastCol}3");

                $sheet->getStyle("A2:{$lastCol}3")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10, 'name' => 'Arial'],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getRowDimension(2)->setRowHeight(18);
                $sheet->getRowDimension(3)->setRowHeight(18);
                $sheet->getRowDimension(4)->setRowHeight(10);

                // ── Header Tabel ──────────────────────────────────────────────────
                $headerStartRow = 5;
                $headerEndRow = $this->isSingleSemester ? 6 : 7;

                $sheet->setCellValue("A{$headerStartRow}", 'NO');
                $sheet->setCellValue("B{$headerStartRow}", 'NAMA SISWA');
                $sheet->setCellValue("C{$headerStartRow}", 'NISN');
                $sheet->setCellValue("D{$headerStartRow}", 'NIS');

                $sheet->mergeCells("A{$headerStartRow}:A{$headerEndRow}");
                $sheet->mergeCells("B{$headerStartRow}:B{$headerEndRow}");
                $sheet->mergeCells("C{$headerStartRow}:C{$headerEndRow}");
                $sheet->mergeCells("D{$headerStartRow}:D{$headerEndRow}");

                if ($dataColCount > 0) {
                    $mapelEndCol = Coordinate::stringFromColumnIndex(4 + $dataColCount);
                    $sheet->setCellValue("E{$headerStartRow}", 'MATA PELAJARAN');
                    $sheet->mergeCells("E{$headerStartRow}:{$mapelEndCol}{$headerStartRow}");

                    $colIdx = 5;
                    foreach ($this->mapelColumns as $col) {
                        $startColLetter = Coordinate::stringFromColumnIndex($colIdx);
                        if ($this->isSingleSemester) {
                            $sheet->setCellValue("{$startColLetter}6", $col['short']);
                            $colIdx++;
                        } else {
                            $endColLetter = Coordinate::stringFromColumnIndex($colIdx + $smtCount - 1);
                            $sheet->setCellValue("{$startColLetter}6", $col['short']);
                            if ($smtCount > 1) {
                                $sheet->mergeCells("{$startColLetter}6:{$endColLetter}6");
                            }

                            foreach ($this->semesterIds as $offset => $sid) {
                                $smtColLetter = Coordinate::stringFromColumnIndex($colIdx + $offset);
                                $sheet->setCellValue("{$smtColLetter}7", $this->semesterMeta[$sid]['short']);
                            }
                            $colIdx += $smtCount;
                        }
                    }
                } else {
                    $sheet->setCellValue("E{$headerStartRow}", 'MATA PELAJARAN');
                    $sheet->mergeCells("E{$headerStartRow}:E{$headerEndRow}");
                }

                $tableLastCol = $dataColCount > 0 ? Coordinate::stringFromColumnIndex(4 + $dataColCount) : 'E';

                $sheet->getStyle("A{$headerStartRow}:{$tableLastCol}{$headerEndRow}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10, 'name' => 'Arial'],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical'   => Alignment::VERTICAL_CENTER,
                        'wrapText'   => true,
                    ],
                ]);
                $sheet->getRowDimension($headerStartRow)->setRowHeight(20);
                $sheet->getRowDimension(6)->setRowHeight(22);
                if (! $this->isSingleSemester) {
                    $sheet->getRowDimension(7)->setRowHeight(20);
                }

                // ── Baris Data Siswa ──────────────────────────────────────────────
                $dataStartRow = $headerEndRow + 1;
                $currentRow = $dataStartRow;

                if (empty($this->studentRows)) {
                    $sheet->setCellValue("A{$currentRow}", 'Tidak ada data nilai rapor untuk filter ini.');
                    $sheet->mergeCells("A{$currentRow}:{$tableLastCol}{$currentRow}");
                    $sheet->getStyle("A{$currentRow}")->applyFromArray([
                        'font'      => ['italic' => true, 'size' => 10, 'name' => 'Arial'],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    ]);
                    $sheet->getRowDimension($currentRow)->setRowHeight(24);
                    $dataEndRow = $currentRow;
                } else {
                    foreach ($this->studentRows as $idx => $sRow) {
                        $sheet->setCellValueExplicit("A{$currentRow}", $idx + 1, DataType::TYPE_NUMERIC);
                        $sheet->setCellValueExplicit("B{$currentRow}", $sRow['name'], DataType::TYPE_STRING);
                        $sheet->setCellValueExplicit("C{$currentRow}", $sRow['nisn'] !== '' ? $sRow['nisn'] : '-', DataType::TYPE_STRING);
                        $sheet->setCellValueExplicit("D{$currentRow}", $sRow['nis'] !== '' ? $sRow['nis'] : '-', DataType::TYPE_STRING);

                        $colIdx = 5;
                        foreach ($this->mapelColumns as $col) {
                            foreach ($this->semesterIds as $sid) {
                                $cellKey = "{$col['id']}|{$sid}";
                                $val = $sRow['cells'][$cellKey] ?? null;
                                $colLetter = Coordinate::stringFromColumnIndex($colIdx);
                                if ($val !== null) {
                                    $sheet->setCellValueExplicit("{$colLetter}{$currentRow}", $val, DataType::TYPE_NUMERIC);
                                }
                                $colIdx++;
                            }
                        }

                        $sheet->getRowDimension($currentRow)->setRowHeight(19);
                        $currentRow++;
                    }
                    $dataEndRow = $currentRow - 1;
                }

                // ── Format Teks & Border (Putih Polos + Border Tipis) ─────────────
                $sheet->getStyle("A{$headerStartRow}:{$tableLastCol}{$dataEndRow}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color'       => ['rgb' => '000000'],
                        ],
                    ],
                ]);

                if (! empty($this->studentRows)) {
                    $sheet->getStyle("A{$dataStartRow}:{$tableLastCol}{$dataEndRow}")->applyFromArray([
                        'font'      => ['size' => 10, 'name' => 'Arial'],
                        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    ]);
                    $sheet->getStyle("A{$dataStartRow}:A{$dataEndRow}")
                        ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("B{$dataStartRow}:B{$dataEndRow}")
                        ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                    $sheet->getStyle("C{$dataStartRow}:D{$dataEndRow}")
                        ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("C{$dataStartRow}:D{$dataEndRow}")
                        ->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);

                    if ($dataColCount > 0) {
                        $sheet->getStyle("E{$dataStartRow}:{$tableLastCol}{$dataEndRow}")
                            ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    }
                }

                // ── Keterangan Kode Mapel di Bawah Tabel ──────────────────────────
                if (! empty($this->mapelColumns)) {
                    $legendRow = $dataEndRow + 2;
                    $sheet->setCellValue("A{$legendRow}", 'Keterangan Kode Mata Pelajaran:');
                    $sheet->getStyle("A{$legendRow}")->applyFromArray([
                        'font' => ['bold' => true, 'size' => 9, 'name' => 'Arial'],
                    ]);
                    $legendRow++;

                    foreach ($this->mapelColumns as $col) {
                        $sheet->setCellValue("A{$legendRow}", "{$col['short']} = {$col['name']}");
                        $sheet->mergeCells("A{$legendRow}:{$tableLastCol}{$legendRow}");
                        $sheet->getStyle("A{$legendRow}")->applyFromArray([
                            'font' => ['size' => 9, 'name' => 'Arial'],
                        ]);
                        $legendRow++;
                    }
                }

                // ── Lebar Kolom Proporsional ──────────────────────────────────────
                $sheet->getColumnDimension('A')->setWidth(5.5);
                $sheet->getColumnDimension('B')->setWidth(32);
                $sheet->getColumnDimension('C')->setWidth(14);
                $sheet->getColumnDimension('D')->setWidth(9);

                $mapelWidth = $this->isSingleSemester ? 8.5 : 10.5;
                for ($c = 5; $c <= 4 + max($dataColCount, 1); $c++) {
                    $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setWidth($mapelWidth);
                }

                // ── Freeze Pane & Pengaturan Cetak (A4 Landscape Fit 1 Halaman Lebar) ─
                $sheet->freezePane('E' . $dataStartRow);

                $pageSetup = $sheet->getPageSetup();
                $pageSetup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
                $pageSetup->setPaperSize(PageSetup::PAPERSIZE_A4);
                $pageSetup->setFitToWidth(1);
                $pageSetup->setFitToHeight(0);
                $pageSetup->setRowsToRepeatAtTopByStartAndEnd($headerStartRow, $headerEndRow);

                $margins = $sheet->getPageMargins();
                $margins->setTop(0.4);
                $margins->setBottom(0.4);
                $margins->setLeft(0.35);
                $margins->setRight(0.35);
            },
        ];
    }
}
