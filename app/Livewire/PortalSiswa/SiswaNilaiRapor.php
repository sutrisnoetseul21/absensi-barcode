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

    public function render()
    {
        $user = Auth::user();
        $siswa = $user?->student;
        if (! $siswa) {
            abort(403, 'Akses ditolak: Anda tidak memiliki profil siswa.');
        }

        $availableSemesters = EraporNilai::where('student_id', $siswa->id)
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

        $nilais = collect();
        if ($this->selectedSemester !== '') {
            $nilais = EraporNilai::with(['mataPelajaran:id,nama_mapel,kode_mapel', 'kelas:id,name'])
                ->where('student_id', $siswa->id)
                ->where('semester_id', $this->selectedSemester)
                ->orderBy('mata_pelajaran_id')
                ->get();
        }

        $avgScore = $nilais->isNotEmpty()
            ? round((float) $nilais->avg('nilai_akhir'), 2)
            : null;

        return view('livewire.portal-siswa.siswa-nilai-rapor', [
            'siswa'              => $siswa,
            'availableSemesters' => $availableSemesters,
            'nilais'             => $nilais,
            'avgScore'           => $avgScore,
        ])->title('Nilai Rapor — Portal Siswa');
    }
}
