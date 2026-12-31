<?php

namespace App\Livewire\PortalGuru;

use App\Models\EraporNilai;
use App\Models\Kelas;
use App\Models\KelasAjaran;
use App\Models\MataPelajaran;
use App\Models\PengaturanSekolah;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.portal')]
class WaliKelasNilaiRapor extends Component
{
    use WithPagination;

    public string $selectedClassId = '';

    public string $selectedSemester = '';

    public string $selectedMapelId = '';

    public string $search = '';

    public ?string $activeYearId = null;

    public ?string $activeYearName = null;

    /** @var array<int, string> */
    public array $allowedClassIds = [];

    public bool $isSuperAdmin = false;

    public function mount(): void
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        $activeYearId = PengaturanSekolah::current()?->academic_year_id_active
            ?? TahunAjaran::where('status', 'aktif')->value('id');

        $activeYear = $activeYearId ? TahunAjaran::find($activeYearId) : null;
        $this->activeYearId = $activeYear?->id;
        $this->activeYearName = $activeYear?->name;

        $this->isSuperAdmin = $user->isSuperAdmin() || $user->hasRole('super_admin');

        if ($this->isSuperAdmin) {
            $this->allowedClassIds = Kelas::orderBy('grade_level')->orderBy('name')->pluck('id')->all();
        } else {
            $guru = $user->teacher;
            if (! $guru) {
                abort(403, 'Akses khusus Wali Kelas.');
            }

            if (! $this->activeYearId) {
                abort(403, 'Tahun Ajaran aktif belum dikonfigurasi.');
            }

            $classIds = KelasAjaran::where('teacher_id', $guru->id)
                ->where('academic_year_id', $this->activeYearId)
                ->pluck('class_id')
                ->unique()
                ->values()
                ->all();

            if (empty($classIds)) {
                abort(403, 'Halaman Nilai Rapor hanya dapat diakses oleh Wali Kelas pada Tahun Ajaran aktif.');
            }

            $this->allowedClassIds = $classIds;
        }

        if (! empty($this->allowedClassIds)) {
            $this->selectedClassId = $this->allowedClassIds[0];
        }

        $latestSemester = $this->activeYearSemesterQuery()
            ->select('semester_id')
            ->distinct()
            ->orderByDesc('semester_id')
            ->value('semester_id');

        if ($latestSemester) {
            $this->selectedSemester = (string) $latestSemester;
        }
    }

    protected function activeYearSemesterQuery()
    {
        return EraporNilai::query()
            ->whereIn('erapor_nilais.class_id', $this->allowedClassIds)
            ->when($this->activeYearId !== null, fn ($q) => $q->where('erapor_nilais.academic_year_id', $this->activeYearId));
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingSelectedClassId(): void
    {
        $this->resetPage();
    }

    public function updatingSelectedSemester(): void
    {
        $this->resetPage();
    }

    public function updatingSelectedMapelId(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->selectedMapelId = '';

        $latestSemester = $this->activeYearSemesterQuery()
            ->select('semester_id')
            ->distinct()
            ->orderByDesc('semester_id')
            ->value('semester_id');
        $this->selectedSemester = $latestSemester ? (string) $latestSemester : '';

        if (! empty($this->allowedClassIds) && ! in_array($this->selectedClassId, $this->allowedClassIds, true)) {
            $this->selectedClassId = $this->allowedClassIds[0];
        }

        $this->resetPage();
    }

    public function render()
    {
        $classes = Kelas::whereIn('id', $this->allowedClassIds)
            ->orderBy('grade_level')
            ->orderBy('name')
            ->pluck('name', 'id');

        $semesters = $this->activeYearSemesterQuery()
            ->select('semester_id')
            ->distinct()
            ->orderByDesc('semester_id')
            ->pluck('semester_id')
            ->mapWithKeys(function ($sid): array {
                $sidStr = (string) $sid;
                if (preg_match('/^(\d{4})(\d)$/', $sidStr, $m)) {
                    $start = (int) $m[1];
                    $end = $start + 1;
                    $smt = $m[2] === '2' ? 'Genap' : 'Ganjil';

                    return [$sidStr => "{$start}/{$end} {$smt}"];
                }

                return [$sidStr => $sidStr];
            })
            ->all();

        $mapels = MataPelajaran::orderBy('nama_mapel')->pluck('nama_mapel', 'id');

        $baseQuery = $this->activeYearSemesterQuery()
            ->with(['student:id,name,nisn,nis,status', 'mataPelajaran:id,nama_mapel', 'kelas:id,name'])
            ->when($this->selectedClassId !== '' && in_array($this->selectedClassId, $this->allowedClassIds, true), fn ($q) => $q->where('erapor_nilais.class_id', $this->selectedClassId))
            ->when($this->selectedSemester !== '', fn ($q) => $q->where('erapor_nilais.semester_id', $this->selectedSemester))
            ->when($this->selectedMapelId !== '', fn ($q) => $q->where('erapor_nilais.mata_pelajaran_id', $this->selectedMapelId))
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%' . trim($this->search) . '%';
                $q->whereHas('student', function ($sq) use ($term) {
                    $sq->where('name', 'like', $term)
                        ->orWhere('nisn', 'like', $term)
                        ->orWhere('nis', 'like', $term);
                });
            });

        $avgScore = (clone $baseQuery)->avg('erapor_nilais.nilai_akhir');

        $rows = (clone $baseQuery)
            ->leftJoin('students', 'students.id', '=', 'erapor_nilais.student_id')
            ->leftJoin('mata_pelajarans', 'mata_pelajarans.id', '=', 'erapor_nilais.mata_pelajaran_id')
            ->select('erapor_nilais.*')
            ->orderByDesc('erapor_nilais.semester_id')
            ->orderBy('students.name')
            ->orderBy('mata_pelajarans.nama_mapel')
            ->paginate(25);

        return view('livewire.portal-guru.wali-kelas-nilai-rapor', [
            'classes'        => $classes,
            'semesters'      => $semesters,
            'mapels'         => $mapels,
            'rows'           => $rows,
            'avgScore'       => $avgScore !== null ? round((float) $avgScore, 2) : null,
            'activeYearName' => $this->activeYearName,
        ])->title('Nilai Rapor Kelas — Wali Kelas');
    }
}
