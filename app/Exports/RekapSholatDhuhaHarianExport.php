<?php

namespace App\Exports;

use App\Exports\Sheets\RekapSholatDhuhaBelumSheet;
use App\Exports\Sheets\RekapSholatDhuhaDetailSheet;
use App\Exports\Sheets\RekapSholatDhuhaKelasSheet;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class RekapSholatDhuhaHarianExport implements WithMultipleSheets
{
    public function __construct(
        protected string $selectedDate,
        protected ?string $academicYearId,
        protected array $stats,
        protected array $classesSummary,
        protected array $unattendedStudents,
        protected array $allStudents,
        protected mixed $koordinator = null
    ) {}

    public function sheets(): array
    {
        return [
            new RekapSholatDhuhaKelasSheet(
                $this->selectedDate,
                $this->academicYearId,
                $this->stats,
                $this->classesSummary,
                $this->koordinator
            ),
            new RekapSholatDhuhaBelumSheet(
                $this->selectedDate,
                $this->academicYearId,
                $this->unattendedStudents,
                $this->koordinator
            ),
            new RekapSholatDhuhaDetailSheet(
                $this->selectedDate,
                $this->academicYearId,
                $this->allStudents,
                $this->koordinator
            ),
        ];
    }
}
