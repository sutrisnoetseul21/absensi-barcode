<?php

namespace App\Filament\Akademik\Pages;

use App\Filament\Traits\HasSimplePageRoleAccess;
use App\Models\EraporNilai;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use Filament\Pages\Page;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\WithPagination;

class NilaiRaporEraporPage extends Page
{
    use HasSimplePageRoleAccess;
    use WithPagination;

    protected static function getModuleRolePrefix(): string
    {
        return 'akademik';
    }

    protected static function requiresEditorRole(): bool
    {
        return false;
    }

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';

    protected string $view = 'filament.akademik.pages.nilai-rapor-erapor';

    protected static ?string $navigationLabel = 'Nilai Rapor (e-Rapor)';

    protected static ?string $slug = 'nilai-rapor';

    protected static ?string $title = 'Nilai Akhir Rapor (e-Rapor)';

    protected static string|\UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?int $navigationSort = 7;

    public string $search = '';

    public string $semesterFilter = '';

    public string $classFilter = '';

    public string $mapelFilter = '';

    public string $statusFilter = '';

    public function mount(): void
    {
        // Pilih semester terbaru secara default bila ada
        $latestSemester = EraporNilai::query()
            ->select('semester_id')
            ->distinct()
            ->orderByDesc('semester_id')
            ->value('semester_id');

        if ($latestSemester) {
            $this->semesterFilter = (string) $latestSemester;
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingSemesterFilter(): void
    {
        $this->resetPage();
    }

    public function updatingClassFilter(): void
    {
        $this->resetPage();
    }

    public function updatingMapelFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->semesterFilter = '';
        $this->classFilter = '';
        $this->mapelFilter = '';
        $this->statusFilter = '';
        $this->resetPage();
    }

    /**
     * @return array<string, string>
     */
    public function getSemesterOptionsProperty(): array
    {
        $semesters = EraporNilai::query()
            ->select('semester_id')
            ->distinct()
            ->orderByDesc('semester_id')
            ->pluck('semester_id');

        $options = [];
        foreach ($semesters as $sid) {
            $sidStr = (string) $sid;
            if (preg_match('/^(\d{4})(\d)$/', $sidStr, $m)) {
                $start = (int) $m[1];
                $end = $start + 1;
                $smt = $m[2] === '2' ? 'Genap' : 'Ganjil';
                $options[$sidStr] = "{$start}/{$end} {$smt} ({$sidStr})";
            } else {
                $options[$sidStr] = $sidStr;
            }
        }

        return $options;
    }

    public function getClassOptionsProperty(): Collection
    {
        return Kelas::orderBy('grade_level')->orderBy('name')->pluck('name', 'id');
    }

    public function getMapelOptionsProperty(): Collection
    {
        return MataPelajaran::orderBy('nama_mapel')->pluck('nama_mapel', 'id');
    }

    protected function baseQuery()
    {
        return EraporNilai::query()
            ->with(['student:id,name,nisn,nis,status', 'mataPelajaran:id,nama_mapel,kode_mapel', 'kelas:id,name'])
            ->when($this->semesterFilter !== '', fn ($q) => $q->where('erapor_nilais.semester_id', $this->semesterFilter))
            ->when($this->classFilter !== '', fn ($q) => $q->where('erapor_nilais.class_id', $this->classFilter))
            ->when($this->mapelFilter !== '', fn ($q) => $q->where('erapor_nilais.mata_pelajaran_id', $this->mapelFilter))
            ->when($this->statusFilter !== '', function ($q) {
                $q->whereHas('student', fn ($sq) => $sq->where('status', $this->statusFilter));
            })
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%' . trim($this->search) . '%';
                $q->whereHas('student', function ($sq) use ($term) {
                    $sq->where('name', 'like', $term)
                        ->orWhere('nisn', 'like', $term)
                        ->orWhere('nis', 'like', $term);
                });
            });
    }

    /**
     * @return array{total_rows: int, total_students: int, average_score: ?float}
     */
    public function getSummaryStatsProperty(): array
    {
        $query = $this->baseQuery();

        $totalRows = (clone $query)->count();
        $totalStudents = (clone $query)->distinct('erapor_nilais.student_id')->count('erapor_nilais.student_id');
        $avg = (clone $query)->avg('erapor_nilais.nilai_akhir');

        return [
            'total_rows'     => $totalRows,
            'total_students' => $totalStudents,
            'average_score'  => $avg !== null ? round((float) $avg, 2) : null,
        ];
    }

    public function getNilaiRowsProperty(): LengthAwarePaginator
    {
        return $this->baseQuery()
            ->leftJoin('students', 'students.id', '=', 'erapor_nilais.student_id')
            ->leftJoin('mata_pelajarans', 'mata_pelajarans.id', '=', 'erapor_nilais.mata_pelajaran_id')
            ->select('erapor_nilais.*')
            ->orderByDesc('erapor_nilais.semester_id')
            ->orderBy('erapor_nilais.nama_rombel')
            ->orderBy('students.name')
            ->orderBy('mata_pelajarans.nama_mapel')
            ->paginate(25);
    }
}
