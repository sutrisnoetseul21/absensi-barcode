<?php

namespace App\Filament\Akademik\Pages;

use App\Exports\LegerNilaiRaporExport;
use App\Exports\LegerNilaiRaporMultiClassExport;
use App\Filament\Traits\HasSimplePageRoleAccess;
use App\Models\EnrollmentSiswa;
use App\Models\EraporNilai;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\PengaturanSekolah;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Renderless;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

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

    public function exportExcel(string $mode = 'filtered')
    {
        if (! Auth::check() || ! static::canAccess()) {
            abort(403);
        }

        if ($this->classFilter === '') {
            Notification::make()
                ->title('Pilih kelas terlebih dahulu')
                ->body('Silakan pilih satu kelas (atau Semua Kelas) sebelum mencetak leger Excel.')
                ->warning()
                ->send();

            return null;
        }

        $targetSemester = $mode === 'all'
            ? null
            : ($this->semesterFilter !== '' ? $this->semesterFilter : null);
        $mapelFilter = $this->mapelFilter !== '' ? $this->mapelFilter : null;
        $statusFilter = $this->statusFilter !== '' ? $this->statusFilter : null;

        if ($this->classFilter === '__all__') {
            $filename = LegerNilaiRaporExport::makeFilename('Semua-Kelas', $targetSemester);

            return Excel::download(
                new LegerNilaiRaporMultiClassExport($targetSemester, $mapelFilter, $statusFilter, $this->search),
                $filename,
            );
        }

        $className = Kelas::where('id', $this->classFilter)->value('name') ?? 'Kelas';
        $filename = LegerNilaiRaporExport::makeFilename($className, $targetSemester);

        return Excel::download(
            new LegerNilaiRaporExport($this->classFilter, $targetSemester, $mapelFilter, $statusFilter, $this->search),
            $filename,
        );
    }

    public function getHasQueryTriggerProperty(): bool
    {
        return $this->classFilter !== ''
            || trim($this->search) !== ''
            || $this->mapelFilter !== ''
            || $this->statusFilter !== '';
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
            $options[$sidStr] = $this->formatSemesterMeta($sidStr)['full'] . " ({$sidStr})";
        }

        return $options;
    }

    public function getClassOptionsProperty(): Collection
    {
        return Kelas::orderBy('grade_level')->orderBy('name')->pluck('name', 'id');
    }

    public function getMapelOptionsProperty(): Collection
    {
        return MataPelajaran::orderedForRapor()->pluck('nama_mapel', 'id');
    }

    /**
     * @return array{year: string, term: string, short: string, full: string}
     */
    private function formatSemesterMeta(string $sidStr): array
    {
        if (preg_match('/^(\d{4})(\d)$/', $sidStr, $m)) {
            $start = (int) $m[1];
            $end = $start + 1;
            $term = $m[2] === '2' ? 'Genap' : 'Ganjil';
            $shortYear = substr((string) $start, -2) . '/' . substr((string) $end, -2);

            return [
                'year'  => "{$start}/{$end}",
                'term'  => $term,
                'short' => "{$shortYear} " . ($m[2] === '2' ? 'Gnp' : 'Gjl'),
                'full'  => "{$start}/{$end} {$term}",
            ];
        }

        return [
            'year'  => $sidStr,
            'term'  => '',
            'short' => $sidStr,
            'full'  => $sidStr,
        ];
    }

    /**
     * @return array{label: string, badge: string}
     */
    private function classifyScoreMeta(?float $score): array
    {
        if ($score === null) {
            return [
                'label' => '-',
                'badge' => 'bg-gray-100 text-gray-600 ring-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:ring-gray-700',
            ];
        }

        if ($score >= 90) {
            return [
                'label' => 'Sangat Baik',
                'badge' => 'bg-emerald-50 text-emerald-700 ring-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-300 dark:ring-emerald-800',
            ];
        }

        if ($score >= 85) {
            return [
                'label' => 'Baik',
                'badge' => 'bg-blue-50 text-blue-700 ring-blue-200 dark:bg-blue-900/30 dark:text-blue-300 dark:ring-blue-800',
            ];
        }

        return [
            'label' => 'Cukup',
            'badge' => 'bg-amber-50 text-amber-700 ring-amber-200 dark:bg-amber-900/30 dark:text-amber-300 dark:ring-amber-800',
        ];
    }

    /**
     * Query scope ringan (tanpa eager load) untuk statistik, kolom, paginasi siswa, dan rata-rata kolom.
     */
    protected function scopeQuery()
    {
        $query = EraporNilai::query()
            ->when($this->semesterFilter !== '', fn ($q) => $q->where('erapor_nilais.semester_id', $this->semesterFilter))
            ->when($this->mapelFilter !== '', fn ($q) => $q->where('erapor_nilais.mata_pelajaran_id', $this->mapelFilter))
            ->when($this->statusFilter !== '', function ($q) {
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

        if ($this->classFilter !== '' && $this->classFilter !== '__all__') {
            if ($this->semesterFilter !== '' || $this->statusFilter === 'lulus') {
                // 1 semester spesifik (atau filter lulus) -> cocokkan kelas langsung pada baris nilai tsb
                $query->where('erapor_nilais.class_id', $this->classFilter);
            } else {
                // Semua Semester + Kelas -> ambil siswa yang duduk di kelas tsb pada TA aktif,
                // lalu tarik SELURUH riwayat nilainya lintas semester (termasuk kelas tahun lalu).
                $activeYearId = PengaturanSekolah::current()?->academic_year_id_active
                    ?? TahunAjaran::where('status', 'aktif')->value('id');

                $enrolledIds = $activeYearId
                    ? EnrollmentSiswa::where('class_id', $this->classFilter)
                        ->where('academic_year_id', $activeYearId)
                        ->pluck('student_id')
                    : collect();

                if ($enrolledIds->isNotEmpty()) {
                    $query->whereIn('erapor_nilais.student_id', $enrolledIds);
                } else {
                    $latestSmt = EraporNilai::max('semester_id');
                    $latestIds = $latestSmt
                        ? EraporNilai::where('semester_id', $latestSmt)
                            ->where('class_id', $this->classFilter)
                            ->distinct()
                            ->pluck('student_id')
                        : collect();

                    if ($latestIds->isNotEmpty()) {
                        $query->whereIn('erapor_nilais.student_id', $latestIds);
                    } else {
                        $query->where('erapor_nilais.class_id', $this->classFilter);
                    }
                }
            }
        }

        return $query;
    }

    /**
     * Muat detail capaian kompetensi 1 sel saja tanpa me-render ulang tabel leger.
     *
     * @return array<string, string|null>|null
     */
    #[Renderless]
    public function loadNilaiDetail(string $nilaiId): ?array
    {
        if (! Auth::check() || ! static::canAccess()) {
            return null;
        }

        $row = EraporNilai::query()
            ->select([
                'id',
                'student_id',
                'mata_pelajaran_id',
                'class_id',
                'semester_id',
                'nama_rombel',
                'nilai_akhir',
                'deskripsi_tertinggi',
                'deskripsi_bimbingan',
            ])
            ->with(['student:id,name,nisn', 'mataPelajaran:id,nama_mapel', 'kelas:id,name'])
            ->find($nilaiId);

        if (! $row) {
            return null;
        }

        $meta = $this->formatSemesterMeta((string) $row->semester_id);
        $scoreMeta = $this->classifyScoreMeta($row->nilai_akhir !== null ? (float) $row->nilai_akhir : null);
        $scoreFormatted = $row->nilai_akhir !== null
            ? rtrim(rtrim(number_format((float) $row->nilai_akhir, 2), '0'), '.')
            : '-';

        return [
            'student'  => $row->student?->name ?? '-',
            'nisn'     => $row->student?->nisn ?? '-',
            'kelas'    => $row->kelas?->name ?? $row->nama_rombel ?? '-',
            'mapel'    => $row->mataPelajaran?->nama_mapel ?? '-',
            'semester' => $meta['full'],
            'score'    => $scoreFormatted,
            'label'    => $scoreMeta['label'],
            'badge'    => $scoreMeta['badge'],
            'tinggi'   => $row->deskripsi_tertinggi,
            'bimbing'  => $row->deskripsi_bimbingan,
        ];
    }

    /**
     * Bangun seluruh data tampilan leger matriks dengan paginasi per siswa (25 siswa/halaman).
     *
     * @return array{
     *     summary: array{total_rows: int, total_students: int, average_score: ?float},
     *     paginator: LengthAwarePaginator,
     *     semesterMeta: array<string, array{year: string, term: string, short: string, full: string}>,
     *     mapelColumns: array<int, array{id: int, name: string, short: string}>,
     *     studentRows: array<int, array<string, mixed>>,
     *     columnAverages: array<string, ?float>,
     *     isSingleMapel: bool
     * }
     */
    public function getMatrixDataProperty(): array
    {
        if (! $this->hasQueryTrigger) {
            return [
                'summary' => [
                    'total_rows'     => 0,
                    'total_students' => 0,
                    'average_score'  => null,
                ],
                'paginator'      => null,
                'semesterMeta'   => [],
                'mapelColumns'   => [],
                'studentRows'    => [],
                'columnAverages' => [],
                'isSingleMapel'  => false,
                'awaitingFilter' => true,
            ];
        }

        $scopeQuery = $this->scopeQuery();

        // 1. Statistik agregat dalam 1 query SQL ringan
        $agg = (clone $scopeQuery)
            ->selectRaw('COUNT(*) as total_rows, COUNT(DISTINCT erapor_nilais.student_id) as total_students, AVG(erapor_nilais.nilai_akhir) as avg_score')
            ->first();

        $summary = [
            'total_rows'     => (int) ($agg->total_rows ?? 0),
            'total_students' => (int) ($agg->total_students ?? 0),
            'average_score'  => $agg?->avg_score !== null ? round((float) $agg->avg_score, 2) : null,
        ];

        // 2. Paginasi per siswa (maks 25 siswa per halaman)
        $paginator = Siswa::query()
            ->select(['students.id', 'students.name', 'students.nisn', 'students.nis', 'students.status'])
            ->whereIn('students.id', (clone $scopeQuery)->select('erapor_nilais.student_id'))
            ->orderBy('students.name')
            ->paginate(25);

        $pageStudents = $paginator->getCollection();
        if ($pageStudents->isEmpty()) {
            return [
                'summary'        => $summary,
                'paginator'      => $paginator,
                'semesterMeta'   => [],
                'mapelColumns'   => [],
                'studentRows'    => [],
                'columnAverages' => [],
                'isSingleMapel'  => false,
                'awaitingFilter' => false,
            ];
        }

        // 3. Pasangan unik semester & mapel sesuai filter aktif
        $pairs = (clone $scopeQuery)
            ->selectRaw('DISTINCT erapor_nilais.mata_pelajaran_id, erapor_nilais.semester_id')
            ->get();

        $semesterIds = $pairs->pluck('semester_id')->map(fn ($s) => (string) $s)->unique()->sort()->values();
        $semesterMeta = [];
        foreach ($semesterIds as $sid) {
            $semesterMeta[$sid] = $this->formatSemesterMeta($sid);
        }

        $mapelIds = $pairs->pluck('mata_pelajaran_id')->unique()->values();
        $mapels = MataPelajaran::query()
            ->select(['id', 'dapodik_id', 'nama_mapel', 'kode_mapel', 'singkatan_rapor', 'urutan_rapor'])
            ->whereIn('id', $mapelIds)
            ->orderedForRapor()
            ->get();

        $mapelColumns = [];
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

            $mapelColumns[] = [
                'id'    => (int) $m->id,
                'name'  => $m->nama_mapel,
                'short' => $short,
            ];
        }

        // 4. Muat nilai HANYA untuk 25 siswa di halaman aktif (tanpa kolom deskripsi TEXT)
        $pageStudentIds = $pageStudents->pluck('id')->all();
        $pageItems = (clone $scopeQuery)
            ->select([
                'erapor_nilais.id',
                'erapor_nilais.student_id',
                'erapor_nilais.mata_pelajaran_id',
                'erapor_nilais.class_id',
                'erapor_nilais.semester_id',
                'erapor_nilais.nama_rombel',
                'erapor_nilais.nilai_akhir',
            ])
            ->with('kelas:id,name')
            ->whereIn('erapor_nilais.student_id', $pageStudentIds)
            ->get()
            ->groupBy('student_id');

        $studentRows = [];
        foreach ($pageStudents as $student) {
            $items = $pageItems->get($student->id, collect());
            $cells = [];
            $scores = [];
            $latestItem = $items->sortByDesc('semester_id')->first();

            foreach ($items as $item) {
                $cells["{$item->mata_pelajaran_id}|{$item->semester_id}"] = $item;
                if ($item->nilai_akhir !== null) {
                    $scores[] = (float) $item->nilai_akhir;
                }
            }

            $studentRows[] = [
                'student_id' => $student->id,
                'name'       => $student->name,
                'nisn'       => $student->nisn ?? '-',
                'nis'        => $student->nis,
                'status'     => $student->status ?? 'aktif',
                'kelas'      => $latestItem?->kelas?->name ?? $latestItem?->nama_rombel ?? '-',
                'cells'      => $cells,
                'avg'        => ! empty($scores) ? round(array_sum($scores) / count($scores), 2) : null,
            ];
        }

        // 5. Rata-rata tiap kolom (akurat untuk seluruh scope filter, bukan hanya 25 siswa)
        $avgRows = (clone $scopeQuery)
            ->selectRaw('erapor_nilais.mata_pelajaran_id, erapor_nilais.semester_id, AVG(erapor_nilais.nilai_akhir) as avg_score')
            ->whereNotNull('erapor_nilais.nilai_akhir')
            ->groupBy('erapor_nilais.mata_pelajaran_id', 'erapor_nilais.semester_id')
            ->get();

        $columnAverages = [];
        foreach ($avgRows as $ar) {
            $columnAverages["{$ar->mata_pelajaran_id}|{$ar->semester_id}"] = $ar->avg_score !== null
                ? round((float) $ar->avg_score, 1)
                : null;
        }

        return [
            'summary'        => $summary,
            'paginator'      => $paginator,
            'semesterMeta'   => $semesterMeta,
            'mapelColumns'   => $mapelColumns,
            'studentRows'    => $studentRows,
            'columnAverages' => $columnAverages,
            'isSingleMapel'  => count($mapelColumns) === 1,
            'awaitingFilter' => false,
        ];
    }
}
