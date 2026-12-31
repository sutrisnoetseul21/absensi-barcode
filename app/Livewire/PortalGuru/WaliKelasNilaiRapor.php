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

    /** @var array<int, string> */
    public array $allowedClassIds = [];

    public bool $isSuperAdmin = false;

    public function mount(): void
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        $this->isSuperAdmin = $user->isSuperAdmin() || $user->hasRole('super_admin');

        if ($this->isSuperAdmin) {
            $this->allowedClassIds = Kelas::orderBy('grade_level')->orderBy('name')->pluck('id')->all();
        } else {
            $guru = $user->teacher;
            if (! $guru) {
                abort(403, 'Akses khusus Wali Kelas.');
            }

            $activeYearId = PengaturanSekolah::current()?->academic_year_id_active
                ?? TahunAjaran::where('status', 'aktif')->value('id');

            $classIds = KelasAjaran::where('teacher_id', $guru->id)
                ->when($activeYearId, fn ($q) => $q->where('academic_year_id', $activeYearId))
                ->pluck('class_id')
                ->unique()
                ->values()
                ->all();

            // Fallback: cek semua tahun ajaran jika belum ada di TA aktif
            if (empty($classIds)) {
                $classIds = KelasAjaran::where('teacher_id', $guru->id)
                    ->pluck('class_id')
                    ->unique()
                    ->values()
                    ->all();
            }

            if (empty($classIds)) {
                abort(403, 'Halaman Nilai Rapor hanya dapat diakses oleh Wali Kelas.');
            }

            $this->allowedClassIds = $classIds;
        }

        if (! empty($this->allowedClassIds)) {
            $this->selectedClassId = $this->allowedClassIds[0];
        }

        $latestSemester = EraporNilai::query()
            ->whereIn('class_id', $this->allowedClassIds)
            ->select('semester_id')
            ->distinct()
            ->orderByDesc('semester_id')
            ->value('semester_id');

        if ($latestSemester) {
            $this->selectedSemester = (string) $latestSemester;
        }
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

    public function render()
    {
        $classes = Kelas::whereIn('id', $this->allowedClassIds)
            ->orderBy('grade_level')
            ->orderBy('name')
            ->pluck('name', 'id');

        $semesters = EraporNilai::query()
            ->whereIn('class_id', $this->allowedClassIds)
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

        $query = EraporNilai::query()
            ->with(['student:id,name,nisn,nis', 'mataPelajaran:id,nama_mapel', 'kelas:id,name'])
            ->whereIn('class_id', $this->allowedClassIds)
            ->when($this->selectedClassId !== '' && in_array($this->selectedClassId, $this->allowedClassIds, true), fn ($q) => $q->where('class_id', $this->selectedClassId))
            ->when($this->selectedSemester !== '', fn ($q) => $q->where('semester_id', $this->selectedSemester))
            ->when($this->selectedMapelId !== '', fn ($q) => $q->where('mata_pelajaran_id', $this->selectedMapelId))
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%' . trim($this->search) . '%';
                $q->whereHas('student', function ($sq) use ($term) {
                    $sq->where('name', 'like', $term)
                        ->orWhere('nisn', 'like', $term)
                        ->orWhere('nis', 'like', $term);
                });
            });

        $avgScore = (clone $query)->avg('nilai_akhir');
        $rows = $query
            ->orderByDesc('semester_id')
            ->orderBy('student_id')
            ->orderBy('mata_pelajaran_id')
            ->paginate(25);

        return view('livewire.portal-guru.wali-kelas-nilai-rapor', [
            'classes'   => $classes,
            'semesters' => $semesters,
            'mapels'    => $mapels,
            'rows'      => $rows,
            'avgScore'  => $avgScore !== null ? round((float) $avgScore, 2) : null,
        ])->title('Nilai Rapor Kelas — Wali Kelas');
    }
}
