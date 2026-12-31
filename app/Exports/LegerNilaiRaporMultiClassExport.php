<?php

namespace App\Exports;

use App\Models\EraporNilai;
use App\Models\Kelas;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class LegerNilaiRaporMultiClassExport implements WithMultipleSheets
{
    public function __construct(
        public ?string $semesterId = null,
        public ?string $mapelId = null,
        public ?string $statusFilter = null,
        public string $search = '',
    ) {
        $this->semesterId = ($semesterId !== null && trim($semesterId) !== '') ? trim($semesterId) : null;
        $this->mapelId = ($mapelId !== null && trim($mapelId) !== '') ? trim($mapelId) : null;
        $this->statusFilter = ($statusFilter !== null && trim($statusFilter) !== '') ? trim($statusFilter) : null;
    }

    public function sheets(): array
    {
        $classIds = EraporNilai::query()
            ->when($this->semesterId !== null, fn ($q) => $q->where('semester_id', $this->semesterId))
            ->when($this->mapelId !== null, fn ($q) => $q->where('mata_pelajaran_id', $this->mapelId))
            ->whereNotNull('class_id')
            ->distinct()
            ->pluck('class_id');

        $classes = Kelas::whereIn('id', $classIds)
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        if ($classes->isEmpty()) {
            return [
                new LegerNilaiRaporExport('', $this->semesterId, $this->mapelId, $this->statusFilter, $this->search),
            ];
        }

        $sheets = [];
        foreach ($classes as $kelas) {
            $sheets[] = new LegerNilaiRaporExport(
                $kelas->id,
                $this->semesterId,
                $this->mapelId,
                $this->statusFilter,
                $this->search,
            );
        }

        return $sheets;
    }
}
