<?php

namespace App\Livewire\PortalGuru;

use App\Exports\LegerNilaiRaporExport;
use App\Models\EnrollmentSiswa;
use App\Models\EraporNilai;
use App\Models\Kelas;
use App\Models\KelasAjaran;
use App\Models\MataPelajaran;
use App\Models\PengaturanSekolah;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

#[Layout('components.layouts.portal')]
class WaliKelasNilaiRapor extends Component
{
    public string $selectedClassId = '';

    public string $selectedMapelId = '';

    public string $search = '';

    #[Locked]
    public ?string $activeYearId = null;

    #[Locked]
    public ?string $activeYearName = null;

    /** @var array<int, string> */
    #[Locked]
    public array $allowedClassIds = [];

    #[Locked]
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
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->selectedMapelId = '';

        if (! empty($this->allowedClassIds) && ! in_array($this->selectedClassId, $this->allowedClassIds, true)) {
            $this->selectedClassId = $this->allowedClassIds[0];
        }
    }

    /**
     * Daftar semester yang tersedia untuk ekspor Excel siswa di kelas perwalian terpilih
     * (mencakup seluruh riwayat semester siswa kelas aktif).
     *
     * @return array<string, string>
     */
    public function getExportSemesterOptionsProperty(): array
    {
        $selectedClass = ($this->selectedClassId !== '' && in_array($this->selectedClassId, $this->allowedClassIds, true))
            ? $this->selectedClassId
            : ($this->allowedClassIds[0] ?? '');

        if ($selectedClass === '') {
            return [];
        }

        $enrolledIds = $this->activeYearId
            ? EnrollmentSiswa::where('class_id', $selectedClass)
                ->where('academic_year_id', $this->activeYearId)
                ->pluck('student_id')
            : collect();

        $query = EraporNilai::query()->select('semester_id')->distinct();
        if ($enrolledIds->isNotEmpty()) {
            $query->whereIn('student_id', $enrolledIds);
        } else {
            $query->where('class_id', $selectedClass)
                ->when($this->activeYearId !== null, fn ($q) => $q->where('academic_year_id', $this->activeYearId));
        }

        $options = [];
        foreach ($query->orderByDesc('semester_id')->pluck('semester_id') as $sid) {
            $sidStr = (string) $sid;
            $options[$sidStr] = $this->formatSemesterMeta($sidStr)['full'];
        }

        return $options;
    }

    public function exportExcel(?string $semesterId = null)
    {
        if (! Auth::check() || empty($this->allowedClassIds)) {
            abort(403);
        }

        $selectedClass = ($this->selectedClassId !== '' && in_array($this->selectedClassId, $this->allowedClassIds, true))
            ? $this->selectedClassId
            : ($this->allowedClassIds[0] ?? '');

        if ($selectedClass === '' || ! in_array($selectedClass, $this->allowedClassIds, true)) {
            abort(403);
        }

        $targetSemester = ($semesterId !== null && trim($semesterId) !== '') ? trim($semesterId) : null;
        $mapelFilter = $this->selectedMapelId !== '' ? $this->selectedMapelId : null;
        $className = Kelas::where('id', $selectedClass)->value('name') ?? 'Kelas';
        $filename = LegerNilaiRaporExport::makeFilename($className, $targetSemester);

        return Excel::download(
            new LegerNilaiRaporExport($selectedClass, $targetSemester, $mapelFilter, null, $this->search),
            $filename,
        );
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
                'badge' => 'bg-slate-100 text-slate-600 ring-slate-200',
            ];
        }

        if ($score >= 90) {
            return [
                'label' => 'Sangat Baik',
                'badge' => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
            ];
        }

        if ($score >= 85) {
            return [
                'label' => 'Baik',
                'badge' => 'bg-blue-100 text-blue-800 ring-blue-200',
            ];
        }

        return [
            'label' => 'Cukup',
            'badge' => 'bg-amber-100 text-amber-800 ring-amber-200',
        ];
    }

    /**
     * Muat detail capaian kompetensi 1 sel saja tanpa me-render ulang tabel leger.
     *
     * @return array<string, string|null>|null
     */
    #[Renderless]
    public function loadNilaiDetail(string $nilaiId): ?array
    {
        if (! Auth::check() || empty($this->allowedClassIds)) {
            return null;
        }

        $row = EraporNilai::query()
            ->select([
                'id',
                'student_id',
                'mata_pelajaran_id',
                'semester_id',
                'nilai_akhir',
                'deskripsi_tertinggi',
                'deskripsi_bimbingan',
            ])
            ->with(['student:id,name,nisn', 'mataPelajaran:id,nama_mapel'])
            ->where('id', $nilaiId)
            ->whereIn('class_id', $this->allowedClassIds)
            ->when($this->activeYearId !== null, fn ($q) => $q->where('academic_year_id', $this->activeYearId))
            ->first();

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
            'mapel'    => $row->mataPelajaran?->nama_mapel ?? '-',
            'semester' => $meta['full'],
            'score'    => $scoreFormatted,
            'label'    => $scoreMeta['label'],
            'badge'    => $scoreMeta['badge'],
            'tinggi'   => $row->deskripsi_tertinggi,
            'bimbing'  => $row->deskripsi_bimbingan,
        ];
    }

    public function render()
    {
        $classes = Kelas::whereIn('id', $this->allowedClassIds)
            ->orderBy('grade_level')
            ->orderBy('name')
            ->pluck('name', 'id');

        $selectedClass = ($this->selectedClassId !== '' && in_array($this->selectedClassId, $this->allowedClassIds, true))
            ? $this->selectedClassId
            : ($this->allowedClassIds[0] ?? '');

        $classScopeQuery = EraporNilai::query()
            ->where('erapor_nilais.class_id', $selectedClass)
            ->when($this->activeYearId !== null, fn ($q) => $q->where('erapor_nilais.academic_year_id', $this->activeYearId));

        // Opsi dropdown mapel: prioritaskan mapel yang benar-benar ada di kelas ini (TA aktif)
        $availableMapelIds = (clone $classScopeQuery)->select('mata_pelajaran_id')->distinct()->pluck('mata_pelajaran_id');
        $mapelOptions = MataPelajaran::whereIn('id', $availableMapelIds)
            ->orderedForRapor()
            ->pluck('nama_mapel', 'id');

        $allItems = (clone $classScopeQuery)
            ->select([
                'erapor_nilais.id',
                'erapor_nilais.student_id',
                'erapor_nilais.mata_pelajaran_id',
                'erapor_nilais.semester_id',
                'erapor_nilais.nilai_akhir',
            ])
            ->with(['student:id,name,nisn,nis,status', 'mataPelajaran:id,dapodik_id,nama_mapel,kode_mapel,singkatan_rapor,urutan_rapor'])
            ->when($this->selectedMapelId !== '', fn ($q) => $q->where('erapor_nilais.mata_pelajaran_id', $this->selectedMapelId))
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%' . trim($this->search) . '%';
                $q->whereHas('student', function ($sq) use ($term) {
                    $sq->where('name', 'like', $term)
                        ->orWhere('nisn', 'like', $term)
                        ->orWhere('nis', 'like', $term);
                });
            })
            ->get();

        // Semester TA aktif (kronologis naik: Ganjil -> Genap)
        $semesterIds = $allItems->pluck('semester_id')->map(fn ($s) => (string) $s)->unique()->sort()->values();
        $semesterMeta = [];
        foreach ($semesterIds as $sid) {
            $semesterMeta[$sid] = $this->formatSemesterMeta($sid);
        }

        // Daftar mapel sebagai kolom matriks (urut sesuai urutan_rapor di Pengaturan Rapor)
        $mapelColumns = [];
        foreach ($allItems->groupBy('mata_pelajaran_id') as $mId => $items) {
            $m = $items->first()?->mataPelajaran;
            $nama = $m?->nama_mapel ?? '-';
            $mapelColumns[] = [
                'id'    => (int) $mId,
                'name'  => $nama,
                'short' => $m ? $m->getLabelSingkatRapor() : '-',
                'order' => $m?->urutan_rapor ?? 9999,
            ];
        }
        usort($mapelColumns, fn ($a, $b) => $a['order'] !== $b['order']
            ? $a['order'] <=> $b['order']
            : strcmp($a['name'], $b['name']));

        // Pastikan label singkatan unik bila ada dua mapel berinisial sama
        $seenShorts = [];
        foreach ($mapelColumns as &$col) {
            $base = $col['short'];
            if (isset($seenShorts[$base])) {
                $seenShorts[$base]++;
                $col['short'] = $base . $seenShorts[$base];
            } else {
                $seenShorts[$base] = 1;
            }
        }
        unset($col);

        // Baris matriks per siswa (urut alfabetis nama siswa)
        $studentRows = [];
        foreach ($allItems->groupBy('student_id') as $studentId => $items) {
            $student = $items->first()?->student;
            $cells = [];
            $scores = [];

            foreach ($items as $item) {
                $key = "{$item->mata_pelajaran_id}|{$item->semester_id}";
                $cells[$key] = $item;
                if ($item->nilai_akhir !== null) {
                    $scores[] = (float) $item->nilai_akhir;
                }
            }

            $studentRows[] = [
                'student_id' => $studentId,
                'name'       => $student?->name ?? '-',
                'nisn'       => $student?->nisn ?? '-',
                'nis'        => $student?->nis,
                'status'     => $student?->status ?? 'aktif',
                'cells'      => $cells,
                'avg'        => ! empty($scores) ? round(array_sum($scores) / count($scores), 2) : null,
            ];
        }
        usort($studentRows, fn ($a, $b) => strcmp($a['name'], $b['name']));

        // Rata-rata kolom (per mapel + semester)
        $columnAverages = [];
        foreach ($mapelColumns as $col) {
            foreach ($semesterIds as $sid) {
                $vals = $allItems
                    ->where('mata_pelajaran_id', $col['id'])
                    ->where('semester_id', $sid)
                    ->whereNotNull('nilai_akhir');
                $columnAverages["{$col['id']}|{$sid}"] = $vals->isNotEmpty()
                    ? round((float) $vals->avg('nilai_akhir'), 1)
                    : null;
            }
        }

        $numericAll = $allItems->whereNotNull('nilai_akhir');
        $avgScore = $numericAll->isNotEmpty()
            ? round((float) $numericAll->avg('nilai_akhir'), 2)
            : null;

        return view('livewire.portal-guru.wali-kelas-nilai-rapor', [
            'classes'        => $classes,
            'mapels'         => $mapelOptions,
            'semesterMeta'   => $semesterMeta,
            'mapelColumns'   => $mapelColumns,
            'studentRows'    => $studentRows,
            'columnAverages' => $columnAverages,
            'studentCount'   => count($studentRows),
            'avgScore'       => $avgScore,
            'activeYearName' => $this->activeYearName,
            'isSingleMapel'  => count($mapelColumns) === 1,
        ])->title('Nilai Rapor Kelas — Wali Kelas');
    }
}
