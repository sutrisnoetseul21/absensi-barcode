<?php

namespace App\Livewire\PortalSiswa;

use App\Models\EraporNilai;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.portal')]
class SiswaNilaiRapor extends Component
{
    public string $selectedSemester = '';

    public function mount(): void
    {
        $user = Auth::user();
        if (! $user || ! $user->student) {
            abort(403, 'Akses ditolak: Anda tidak memiliki profil siswa.');
        }

        $latest = EraporNilai::where('student_id', $user->student->id)
            ->select('semester_id')
            ->distinct()
            ->orderByDesc('semester_id')
            ->value('semester_id');

        if ($latest) {
            $this->selectedSemester = (string) $latest;
        }
    }

    public function selectSemester(string $semesterId): void
    {
        $this->selectedSemester = $semesterId;
    }

    /**
     * Format semester_id ("20261") menjadi tahun ajaran & label semester.
     *
     * @return array{year: string, term: string, full: string}
     */
    private function formatSemesterParts(string $sidStr): array
    {
        if (preg_match('/^(\d{4})(\d)$/', $sidStr, $m)) {
            $start = (int) $m[1];
            $end = $start + 1;
            $term = $m[2] === '2' ? 'Genap' : 'Ganjil';

            return [
                'year' => "{$start}/{$end}",
                'term' => $term,
                'full' => "{$start}/{$end} {$term}",
            ];
        }

        return [
            'year' => $sidStr,
            'term' => '',
            'full' => $sidStr,
        ];
    }

    public function render()
    {
        $user = Auth::user();
        $siswa = $user?->student;
        if (! $siswa) {
            abort(403, 'Akses ditolak: Anda tidak memiliki profil siswa.');
        }

        $allNilais = EraporNilai::with(['mataPelajaran:id,nama_mapel,kode_mapel,urutan_rapor', 'kelas:id,name'])
            ->where('student_id', $siswa->id)
            ->orderBy('semester_id')
            ->orderBy('mata_pelajaran_id')
            ->get();

        // Daftar semester kronologis (kiri -> kanan) untuk tabel matriks desktop
        $semesterIds = $allNilais->pluck('semester_id')->map(fn ($s) => (string) $s)->unique()->sort()->values();

        $semesterMeta = [];
        $availableSemesters = [];
        foreach ($semesterIds->reverse() as $sidStr) {
            $parts = $this->formatSemesterParts($sidStr);
            $availableSemesters[$sidStr] = $parts['full'];
        }
        foreach ($semesterIds as $sidStr) {
            $semesterMeta[$sidStr] = $this->formatSemesterParts($sidStr);
        }

        // Susun baris matriks per mata pelajaran (urut mata_pelajaran_id)
        $groupedByMapel = $allNilais->groupBy('mata_pelajaran_id');
        $matrixRows = [];
        foreach ($groupedByMapel as $mapelId => $items) {
            $first = $items->first();
            $scoresBySmt = [];
            $numericScores = [];
            foreach ($items as $item) {
                $sid = (string) $item->semester_id;
                $scoresBySmt[$sid] = $item;
                if ($item->nilai_akhir !== null) {
                    $numericScores[] = (float) $item->nilai_akhir;
                }
            }

            $matrixRows[] = [
                'mapel_id'   => $mapelId,
                'mapel_name' => $first?->mataPelajaran?->nama_mapel ?? '-',
                'order'      => $first?->mataPelajaran?->urutan_rapor ?? 9999,
                'scores'     => $scoresBySmt,
                'avg'        => ! empty($numericScores) ? round(array_sum($numericScores) / count($numericScores), 2) : null,
            ];
        }

        usort($matrixRows, fn ($a, $b) => $a['order'] !== $b['order']
            ? $a['order'] <=> $b['order']
            : strcmp($a['mapel_name'], $b['mapel_name']));

        // Rata-rata per semester (untuk baris footer matriks)
        $semesterAverages = [];
        foreach ($semesterIds as $sidStr) {
            $smtItems = $allNilais->where('semester_id', $sidStr)->whereNotNull('nilai_akhir');
            $semesterAverages[$sidStr] = $smtItems->isNotEmpty()
                ? round((float) $smtItems->avg('nilai_akhir'), 2)
                : null;
        }

        // Data khusus tampilan mobile (1 semester terpilih, grid kartu 2 kolom)
        if ($this->selectedSemester === '' && $semesterIds->isNotEmpty()) {
            $this->selectedSemester = (string) $semesterIds->last();
        }
        $nilais = $allNilais->where('semester_id', $this->selectedSemester)->values();
        $avgScore = $nilais->isNotEmpty()
            ? round((float) $nilais->avg('nilai_akhir'), 2)
            : null;

        // Rata-rata keseluruhan untuk kartu gradasi desktop (jika > 1 semester)
        $overallAvg = $allNilais->whereNotNull('nilai_akhir')->isNotEmpty()
            ? round((float) $allNilais->whereNotNull('nilai_akhir')->avg('nilai_akhir'), 2)
            : null;

        return view('livewire.portal-siswa.siswa-nilai-rapor', [
            'siswa'              => $siswa,
            'availableSemesters' => $availableSemesters,
            'semesterMeta'       => $semesterMeta,
            'matrixRows'         => $matrixRows,
            'semesterAverages'   => $semesterAverages,
            'overallAvg'         => $overallAvg,
            'nilais'             => $nilais,
            'avgScore'           => $avgScore,
        ])->title('Nilai Rapor — Portal Siswa');
    }
}
