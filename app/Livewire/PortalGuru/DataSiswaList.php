<?php

namespace App\Livewire\PortalGuru;

use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\StudentProfileChangeRequest;
use App\Models\TahunAjaran;
use App\Notifications\ProfileChangeRequestResultNotification;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Livewire\WithFileUploads;
use App\Exports\SiswaUpdateDataByClassExport;
use App\Exports\SiswaUpdateNoHpByClassExport;
use App\Imports\SiswaUpdateDataImport;
use App\Imports\SiswaUpdateNoHpImport;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class DataSiswaList extends Component
{
    use WithPagination;
    use WithFileUploads;

    // Filters
    public $academicYears = [];
    public $selectedAcademicYearId;
    public $classes = [];
    public $selectedClassId = null;
    public bool $hasSubmittedFilter = false;

    // Search & Select
    public $search = '';
    public $selectAll = false;
    public $selectedStudents = [];

    // Edit Data
    public $showEditDataModal = false;
    public $editDataStudentId = null;
    public $editDataNisn = '';
    public $editDataNis = '';
    public $editDataName = '';
    public $editDataPhoto = null;
    public $editDataCurrentPhotoUrl = null;
    public $editDataRemovePhoto = false;
    public $editDataBirthPlace = '';
    public $editDataBirthDate = '';
    public $editDataAddress = '';
    public $editDataNoHp = '';

    // Additional Full Biodata Fields
    public $editDataGender = '';
    public $editDataReligion = '';
    public $editDataPreviousSchool = '';
    public $editDataAdmissionDate = '';
    public $editDataAdmissionClass = '';
    public $editDataFamilyStatus = '';
    public $editDataChildOrder = '';

    public $editDataNamaAyah = '';
    public $editDataPekerjaanAyah = '';
    public $editDataNamaIbu = '';
    public $editDataPekerjaanIbu = '';
    public $editDataNamaWali = '';
    public $editDataPekerjaanWali = '';
    public $editDataNoHpOrtu = '';

    // Edit No HP Only
    public $showEditNoHpModal = false;
    public $editNoHpStudentId = null;
    public $editNoHpSiswa = '';
    public $editNoHpOrtu = '';

    // Change Password
    public $showChangePasswordModal = false;
    public $changePasswordStudentId = null;
    public $newPassword = '';
    public $newPasswordConfirmation = '';

    // Upload Data
    public $showUploadModal = false;
    public $uploadType = 'data';
    public $uploadFile;
    public $previewRows = [];
    public $previewSummary = [];
    public $importError = '';
    public $isProcessingImport = false;

    // Upload Foto Massal (ZIP)
    public $showUploadFotoModal = false;
    public $uploadFotoZip = null;

    // Pop-up Cetak Biodata Raport (override sementara, tidak mengubah DB)
    public bool $showCetakBiodataModal = false;
    public string $cetakBiodataMode = 'batch';
    public ?string $cetakBiodataStudentId = null;
    public string $cetakBiodataTargetLabel = '';
    public ?string $cetakBiodataExistingAdmissionDate = null;
    public string $cetakNamaKepsek = '';
    public string $cetakNipKepsek = '';
    public string $cetakTempatRapor = '';
    public string $cetakTanggalRapor = '';
    public ?string $cetakTanggalMasuk = null;
    public $uploadFotoError = '';
    public $isProcessingFoto = false;
    public $uploadFotoReport = null;

    // Review Ajuan Perubahan Profil (Alamat & No. HP Siswa)
    public bool $showProfileChangeModal = false;
    public string $profileChangeStatusFilter = 'pending';
    public ?string $rejectingChangeRequestId = null;
    public string $rejectChangeReason = '';

    public function mount(): void
    {
        $user = Auth::user();
        if (!$user || !$user->isWaliKelasAktif()) {
            abort(403, 'Akses ditolak: Anda tidak memiliki penugasan kelas binaan aktif.');
        }

        $this->academicYears = TahunAjaran::orderBy('start_year', 'desc')->get();

        $activeYear = TahunAjaran::where('status', 'aktif')->first() ?? $this->academicYears->first();
        if ($activeYear) {
            $this->selectedAcademicYearId = $activeYear->id;
        }

        $this->loadClasses();

        if (request()->query('tab') === 'review') {
            $this->showProfileChangeModal = true;
        }
    }

    public function loadClasses(): void
    {
        if (!$this->selectedAcademicYearId) {
            $this->classes = collect();
            $this->selectedClassId = null;
            return;
        }

        $user = Auth::user();
        if (!$user->isSuperAdmin() && !$user->hasAnyRole(['super_admin', 'admin_presensi'])) {
            if ($user->hasRole('wali_kelas') && $user->teacher === null) {
                abort(403, 'Akses Ditolak: Data profil guru Anda belum ditautkan oleh Admin.');
            }
        }

        $isAdminMode = $user->isSuperAdmin() || $user->hasAnyRole(['super_admin', 'admin_presensi']);
        $hasBypass   = $user->can('portal_guru:akses_semua_kelas');

        if (!$isAdminMode && !$hasBypass) {
            $actor = $user->teacher ?? $user->guru;
            $this->classes = Kelas::where(function ($q) use ($actor) {
                $q->whereHas('kelasAjarans', function ($query) use ($actor) {
                    $query->where('academic_year_id', $this->selectedAcademicYearId)
                        ->where('teacher_id', $actor?->id);
                })->orWhereHas('guruKelasPantau', function ($query) use ($actor) {
                    $query->where('academic_year_id', $this->selectedAcademicYearId)
                        ->where('teacher_id', $actor?->id);
                });
            })->orderBy('name', 'asc')->get();
        } else {
            $this->classes = Kelas::whereHas('kelasAjarans', function ($query) {
                $query->where('academic_year_id', $this->selectedAcademicYearId);
            })->orderBy('name', 'asc')->get();
        }

        if ($this->classes->isNotEmpty()) {
            if (!collect($this->classes)->contains('id', $this->selectedClassId)) {
                $this->selectedClassId = collect($this->classes)->first()->id;
            }
        } else {
            $this->selectedClassId = null;
        }
    }

    public function updatedSelectedAcademicYearId(): void
    {
        $this->hasSubmittedFilter = false;
        $this->loadClasses();
    }

    public function updatedSelectedClassId(): void
    {
        $user = Auth::user();
        if (!$user->isSuperAdmin() && !$user->hasAnyRole(['super_admin', 'admin_presensi'])) {
            if ($user->hasRole('wali_kelas') && $user->teacher === null) {
                abort(403, 'Akses Ditolak: Data profil guru tidak lengkap.');
            }
        }

        $isAdminMode = $user->isSuperAdmin() || $user->hasAnyRole(['super_admin', 'admin_presensi']);
        $hasBypass   = $user->can('portal_guru:akses_semua_kelas');

        if (!$isAdminMode && !$hasBypass) {
            if (!collect($this->classes)->contains('id', $this->selectedClassId)) {
                abort(403, 'Unauthorized action. Anda tidak memiliki akses ke kelas ini.');
            }
        }
        $this->hasSubmittedFilter = false;
    }

    public function filterData(): void
    {
        if (!$this->selectedClassId) {
            session()->flash('warning', 'Silakan pilih Kelas terlebih dahulu sebelum memproses.');
            return;
        }

        $this->hasSubmittedFilter = true;
        $this->resetPage();
        $this->selectedStudents = [];
        $this->selectAll = false;
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedSelectAll($value)
    {
        if ($value) {
            $this->selectedStudents = $this->getStudentsQuery()->pluck('id')->map(fn($id) => (string)$id)->toArray();
        } else {
            $this->selectedStudents = [];
        }
    }

    public function getStudentsQuery()
    {
        if (!$this->hasSubmittedFilter || !$this->selectedClassId) {
            return Siswa::query()->whereRaw('1 = 0');
        }

        return Siswa::query()
            ->where('status', 'aktif')
            ->whereHas('enrollments', function ($q) {
                $q->where('class_id', $this->selectedClassId)
                  ->where('academic_year_id', $this->selectedAcademicYearId)
                  ->where('status', 'aktif');
            })
            ->when($this->search, function ($q) {
                $q->where(function ($query) {
                    $query->where('name', 'like', '%' . $this->search . '%')
                          ->orWhere('nisn', 'like', '%' . $this->search . '%')
                          ->orWhere('nis', 'like', '%' . $this->search . '%');
                });
            })
            ->orderBy('name');
    }

    public function getStudentsProperty()
    {
        return $this->getStudentsQuery()->paginate(15);
    }

    public function cetakKartu(string $studentId)
    {
        $url = route('siswa.cetak-kartu-login', $studentId);
        $this->dispatch('open-url', url: $url);
    }

    public function cetakTerpilih()
    {
        if (empty($this->selectedStudents)) {
            session()->flash('error', 'Tidak ada siswa yang dipilih.');
            return;
        }

        $ids = implode(',', $this->selectedStudents);
        $url = route('siswa.cetak-kartu-login-massal', ['ids' => $ids]);
        $this->dispatch('open-url', url: $url);
    }

    public function cetakSemua()
    {
        $records = $this->getStudentsQuery()->get();
        if ($records->isEmpty()) {
            session()->flash('error', 'Tidak ada data siswa untuk kelas ini.');
            return;
        }

        $ids = $records->pluck('id')->implode(',');
        $url = route('siswa.cetak-kartu-login-massal', ['ids' => $ids]);
        $this->dispatch('open-url', url: $url);
    }

    public function cetakBiodata(string $studentId)
    {
        $siswa = Siswa::find($studentId);
        if (!$siswa) {
            session()->flash('error', 'Data siswa tidak ditemukan.');
            return;
        }

        $defaults = $this->resolveDefaultBiodataPrintMeta();

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.biodata-siswa', [
            'siswa' => $siswa,
            'namaKepsek' => $defaults['namaKepsek'],
            'nipKepsek' => $defaults['nipKepsek'],
            'namaKota' => $defaults['namaKota'],
            'tanggalRapor' => $defaults['tanggalRapor'],
            'tanggalMasukOverride' => null,
        ]);

        return response()->streamDownload(
            fn () => print($pdf->output()),
            'Biodata-Raport-' . \Illuminate\Support\Str::slug($siswa->name) . '.pdf'
        );
    }

    public function cetakBiodataSemua()
    {
        $siswas = $this->getStudentsQuery()->get();
        if ($siswas->isEmpty()) {
            session()->flash('error', 'Tidak ada data siswa aktif di kelas ini.');
            return;
        }

        $defaults = $this->resolveDefaultBiodataPrintMeta();

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.biodata-siswa-batch', [
            'siswas' => $siswas,
            'namaKepsek' => $defaults['namaKepsek'],
            'nipKepsek' => $defaults['nipKepsek'],
            'namaKota' => $defaults['namaKota'],
            'tanggalRapor' => $defaults['tanggalRapor'],
            'tanggalMasukOverride' => null,
        ]);

        $kelasName = \App\Models\Kelas::find($this->selectedClassId)?->name ?? 'Kelas';
        return response()->streamDownload(
            fn () => print($pdf->output()),
            'Biodata-Raport-Kelas-' . \Illuminate\Support\Str::slug($kelasName) . '.pdf'
        );
    }

    public function openCetakBiodataModal(?string $studentId = null): void
    {
        $this->resetValidation();

        if ($studentId !== null) {
            $siswa = Siswa::find($studentId);
            if (!$siswa) {
                session()->flash('error', 'Data siswa tidak ditemukan.');
                return;
            }
            $this->cetakBiodataMode = 'single';
            $this->cetakBiodataStudentId = $siswa->id;
            $this->cetakBiodataTargetLabel = $siswa->name;
            $this->cetakBiodataExistingAdmissionDate = $siswa->admission_date
                ? \Carbon\Carbon::parse($siswa->admission_date)->format('Y-m-d')
                : null;
        } else {
            if (!$this->getStudentsQuery()->exists()) {
                session()->flash('error', 'Tidak ada data siswa aktif di kelas ini.');
                return;
            }
            $this->cetakBiodataMode = 'batch';
            $this->cetakBiodataStudentId = null;
            $this->cetakBiodataTargetLabel = \App\Models\Kelas::find($this->selectedClassId)?->name ?? 'Kelas';
            $this->cetakBiodataExistingAdmissionDate = null;
        }

        $defaults = $this->resolveDefaultBiodataPrintMeta();
        $this->cetakNamaKepsek = $defaults['namaKepsek'];
        $this->cetakNipKepsek = $defaults['nipKepsek'];
        $this->cetakTempatRapor = $defaults['namaKota'];
        $this->cetakTanggalRapor = $defaults['tanggalRapor'];
        $this->cetakTanggalMasuk = null;

        $this->showCetakBiodataModal = true;
        $this->dispatch('modal-open');
    }

    public function closeCetakBiodataModal(): void
    {
        $this->showCetakBiodataModal = false;
        $this->resetValidation();
        $this->dispatch('modal-close');
    }

    public function prosesCetakBiodata()
    {
        $this->validate([
            'cetakNamaKepsek'   => 'required|string|max:255',
            'cetakNipKepsek'    => 'nullable|string|max:100',
            'cetakTempatRapor'  => 'required|string|max:100',
            'cetakTanggalRapor' => 'required|date',
            'cetakTanggalMasuk' => 'nullable|date',
        ], [
            'cetakNamaKepsek.required'   => 'Nama Kepala Sekolah wajib diisi.',
            'cetakTempatRapor.required'  => 'Tempat / Kota TTD wajib diisi.',
            'cetakTanggalRapor.required' => 'Tanggal Rapor wajib diisi.',
            'cetakTanggalRapor.date'     => 'Format Tanggal Rapor tidak valid.',
            'cetakTanggalMasuk.date'     => 'Format Tanggal Masuk tidak valid.',
        ]);

        $namaKepsek = trim($this->cetakNamaKepsek);
        $nipKepsek = trim((string) $this->cetakNipKepsek);
        $namaKota = trim($this->cetakTempatRapor);
        $tanggalRapor = $this->cetakTanggalRapor;
        $tanggalMasukOverride = !empty($this->cetakTanggalMasuk) ? $this->cetakTanggalMasuk : null;

        if ($this->cetakBiodataMode === 'single') {
            $siswa = Siswa::find($this->cetakBiodataStudentId);
            if (!$siswa) {
                $this->closeCetakBiodataModal();
                session()->flash('error', 'Data siswa tidak ditemukan.');
                return;
            }

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.biodata-siswa', [
                'siswa' => $siswa,
                'namaKepsek' => $namaKepsek,
                'nipKepsek' => $nipKepsek,
                'namaKota' => $namaKota,
                'tanggalRapor' => $tanggalRapor,
                'tanggalMasukOverride' => $tanggalMasukOverride,
            ]);

            $this->closeCetakBiodataModal();

            return response()->streamDownload(
                fn () => print($pdf->output()),
                'Biodata-Raport-' . \Illuminate\Support\Str::slug($siswa->name) . '.pdf'
            );
        }

        $siswas = $this->getStudentsQuery()->get();
        if ($siswas->isEmpty()) {
            $this->closeCetakBiodataModal();
            session()->flash('error', 'Tidak ada data siswa aktif di kelas ini.');
            return;
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.biodata-siswa-batch', [
            'siswas' => $siswas,
            'namaKepsek' => $namaKepsek,
            'nipKepsek' => $nipKepsek,
            'namaKota' => $namaKota,
            'tanggalRapor' => $tanggalRapor,
            'tanggalMasukOverride' => $tanggalMasukOverride,
        ]);

        $kelasName = \App\Models\Kelas::find($this->selectedClassId)?->name ?? 'Kelas';
        $this->closeCetakBiodataModal();

        return response()->streamDownload(
            fn () => print($pdf->output()),
            'Biodata-Raport-Kelas-' . \Illuminate\Support\Str::slug($kelasName) . '.pdf'
        );
    }

    private function resolveDefaultBiodataPrintMeta(): array
    {
        $settings = \App\Models\PengaturanSekolah::first();
        $kepsek = \App\Models\Guru::whereHas('jabatans', function ($q) {
            $q->where('nama_jabatan', 'like', '%Kepala Sekolah%')
              ->where(function ($q2) {
                  $q2->whereNull('teacher_jabatan.tanggal_selesai')
                     ->orWhere('teacher_jabatan.tanggal_selesai', '>=', now()->toDateString());
              });
        })->first();

        return [
            'namaKepsek'   => (string) ($kepsek ? $kepsek->name : ($settings?->principal_name ?? config('school.kepala_sekolah_nama', ''))),
            'nipKepsek'    => (string) ($kepsek ? ($kepsek->nip ?? '') : ($settings?->principal_nip ?? config('school.kepala_sekolah_nip', ''))),
            'namaKota'     => (string) ($settings?->tempat_rapor ?? ($settings?->kota ?? config('school.kota', ''))),
            'tanggalRapor' => $settings?->tanggal_rapor ? $settings->tanggal_rapor->format('Y-m-d') : now()->format('Y-m-d'),
        ];
    }

    // --- FITUR EXPORT / UPDATE EXCEL ---

    public function downloadDataExcel()
    {
        if (!$this->selectedClassId || !$this->selectedAcademicYearId) {
            session()->flash('warning', 'Silakan pilih kelas terlebih dahulu.');
            return;
        }

        $kelas = Kelas::find($this->selectedClassId);
        $safeClassName = str_replace(['/', '\\'], '-', $kelas?->name ?? 'Kelas');
        $fileName = 'Data_Siswa_' . $safeClassName . '.xlsx';

        return Excel::download(new SiswaUpdateDataByClassExport($this->selectedClassId, $this->selectedAcademicYearId), $fileName);
    }

    public function downloadNoHpExcel()
    {
        if (!$this->selectedClassId || !$this->selectedAcademicYearId) {
            session()->flash('warning', 'Silakan pilih kelas terlebih dahulu.');
            return;
        }

        $kelas = Kelas::find($this->selectedClassId);
        $safeClassName = str_replace(['/', '\\'], '-', $kelas?->name ?? 'Kelas');
        $fileName = 'Update_NoHP_Siswa_' . $safeClassName . '.xlsx';

        return Excel::download(new SiswaUpdateNoHpByClassExport($this->selectedClassId, $this->selectedAcademicYearId), $fileName);
    }

    public function openUploadModal($type = 'data')
    {
        $this->uploadType = $type;
        $this->resetUploadState();
        $this->showUploadModal = true;
    }

    public function closeUploadModal()
    {
        $this->showUploadModal = false;
        $this->resetUploadState();
    }

    private function resetUploadState()
    {
        $this->uploadFile = null;
        $this->previewRows = [];
        $this->previewSummary = [];
        $this->importError = '';
        $this->isProcessingImport = false;
    }

    public function updatedUploadFile()
    {
        $this->previewRows = [];
        $this->previewSummary = [];
        $this->importError = '';

        if (!$this->uploadFile) return;

        try {
            $filePath = $this->uploadFile->getRealPath();
            $data = Excel::toArray(new \stdClass, $filePath);

            if (empty($data[0])) {
                $this->importError = 'File Excel kosong.';
                return;
            }

            $sheet = $data[0];
            $headers = $sheet[0] ?? [];

            if (strtolower(trim((string)($headers[0] ?? ''))) !== 'id') {
                $this->importError = 'Format berkas salah. Kolom pertama harus berupa ID. Pastikan Anda mengunggah file hasil dari tombol Download Data (Excel).';
                return;
            }

            $allRows = array_slice($sheet, 1);
            $rows = array_filter($allRows, fn($row) => trim((string)($row[0] ?? '')) !== '');

            if (empty($rows)) {
                $this->importError = 'Tidak ada baris data siswa yang terisi ID-nya.';
                return;
            }

            foreach (array_slice($rows, 0, 100) as $row) {
                $id   = trim((string)($row[0] ?? ''));
                $name = trim((string)($row[1] ?? ''));

                if ($this->uploadType === 'data') {
                    $nisn = trim((string)($row[1] ?? '')); // Wait, in full data Name is col 3
                    $name = trim((string)($row[3] ?? ''));
                    $this->previewRows[] = [
                        'id' => substr($id, 0, 8) . '...',
                        'col1' => $nisn,
                        'col2' => $name,
                        'status' => 'Siap Diperiksa',
                    ];
                } else {
                    $name = trim((string)($row[1] ?? '')); // In No HP, Name is col 1
                    $hp_siswa = trim((string)($row[2] ?? ''));
                    $hp_ortu = trim((string)($row[3] ?? ''));

                    $this->previewRows[] = [
                        'id' => substr($id, 0, 8) . '...',
                        'col1' => $name,
                        'col2' => "Siswa: $hp_siswa, Ortu: $hp_ortu",
                        'status' => 'Siap Diperiksa',
                    ];
                }
            }

            $this->previewSummary = [
                'total' => count($rows),
                'truncated' => count($rows) > 100
            ];

        } catch (\Exception $e) {
            $this->importError = 'Gagal membaca file: ' . $e->getMessage();
        }
    }

    public function processUpload()
    {
        if (!$this->uploadFile) {
            $this->importError = 'Silakan pilih file Excel terlebih dahulu.';
            return;
        }

        $this->isProcessingImport = true;

        try {
            $filePath = $this->uploadFile->getRealPath();

            if ($this->uploadType === 'nohp') {
                $importer = new SiswaUpdateNoHpImport();
            } else {
                $importer = new SiswaUpdateDataImport();
            }

            Excel::import($importer, $filePath);

            $summary = $importer->getSummary();

            $this->closeUploadModal();
            $this->resetPage(); // Refresh data

            session()->flash('success', "Proses Update Selesai! {$summary['berhasil']} data berhasil diperbarui. {$summary['skip']} data dilewati.");
        } catch (\Exception $e) {
            $this->importError = 'Gagal memproses file: ' . $e->getMessage();
        }

        $this->isProcessingImport = false;
    }

    public function openUploadFotoModal(): void
    {
        if (!$this->selectedClassId || !$this->hasSubmittedFilter) {
            session()->flash('warning', 'Silakan pilih dan tampilkan data Kelas terlebih dahulu.');
            return;
        }

        $this->resetUploadFotoState();
        $this->showUploadFotoModal = true;
        $this->dispatch('modal-open');
    }

    public function closeUploadFotoModal(): void
    {
        $this->showUploadFotoModal = false;
        $this->resetUploadFotoState();
        $this->dispatch('modal-close');
    }

    public function resetUploadFotoState(): void
    {
        $this->uploadFotoZip = null;
        $this->uploadFotoError = '';
        $this->isProcessingFoto = false;
    }

    public function clearUploadFotoReport(): void
    {
        $this->uploadFotoReport = null;
    }

    public function processUploadFoto(): void
    {
        if (!$this->selectedClassId || !$this->selectedAcademicYearId) {
            $this->uploadFotoError = 'Silakan pilih kelas terlebih dahulu.';
            return;
        }

        $user = Auth::user();
        $isAdminMode = $user->isSuperAdmin() || $user->hasAnyRole(['super_admin', 'admin_presensi']);
        $hasBypass   = $user->can('portal_guru:akses_semua_kelas');
        if (!$isAdminMode && !$hasBypass) {
            if (!collect($this->classes)->contains('id', $this->selectedClassId)) {
                $this->uploadFotoError = 'Unauthorized: Anda tidak memiliki hak akses ke kelas ini.';
                return;
            }
        }

        $this->validate([
            'uploadFotoZip' => 'required|file|mimes:zip|max:102400',
        ], [
            'uploadFotoZip.required' => 'Silakan pilih file ZIP terlebih dahulu.',
            'uploadFotoZip.mimes' => 'File harus berformat ZIP (.zip).',
            'uploadFotoZip.max' => 'Ukuran file ZIP maksimal 100MB.',
        ]);

        $studentsInClass = Siswa::where('status', 'aktif')
            ->whereHas('enrollments', function ($q) {
                $q->where('class_id', $this->selectedClassId)
                  ->where('academic_year_id', $this->selectedAcademicYearId)
                  ->where('status', 'aktif');
            })
            ->get();

        if ($studentsInClass->isEmpty()) {
            $this->uploadFotoError = 'Tidak ada siswa aktif yang terdaftar di kelas ini.';
            return;
        }

        $byNisn = [];
        $byNis = [];
        foreach ($studentsInClass as $s) {
            if ($s->nisn) {
                $byNisn[trim((string)$s->nisn)] = $s;
            }
            if ($s->nis) {
                $byNis[trim((string)$s->nis)] = $s;
            }
        }

        $this->isProcessingFoto = true;

        try {
            $zipPath = $this->uploadFotoZip->getRealPath();
            $zip = new \ZipArchive;

            if ($zip->open($zipPath) !== true) {
                $this->uploadFotoError = 'Gagal membuka file ZIP. Pastikan file ZIP tidak rusak atau terproteksi password.';
                $this->isProcessingFoto = false;
                return;
            }

            $extractPath = storage_path('app/private/tmp/zip_guru_' . auth()->id() . '_' . time());
            if (!file_exists($extractPath)) {
                mkdir($extractPath, 0755, true);
            }
            $zip->extractTo($extractPath);
            $zip->close();

            $allFiles = File::allFiles($extractPath);
            $imageManager = new ImageManager(new Driver());

            $successCount = 0;
            $ignoredCount = 0;
            $successList = [];
            $ignoredList = [];

            $destDir = storage_path('app/public/siswa-photos');
            if (!file_exists($destDir)) {
                mkdir($destDir, 0755, true);
            }

            foreach ($allFiles as $file) {
                // Lewati file metadata Mac OS atau file tersembunyi
                if (str_contains($file->getPathname(), '__MACOSX') || str_starts_with($file->getFilename(), '.')) {
                    continue;
                }

                $ext = strtolower($file->getExtension());
                if (!in_array($ext, ['jpg', 'jpeg', 'png'])) {
                    $ignoredCount++;
                    $ignoredList[] = [
                        'file' => $file->getFilename(),
                        'reason' => 'Format bukan gambar (.jpg, .jpeg, .png)'
                    ];
                    continue;
                }

                $identifier = trim($file->getFilenameWithoutExtension());

                // Cocokkan ke NISN terlebih dahulu, lalu NIS
                $siswa = $byNisn[$identifier] ?? ($byNis[$identifier] ?? null);

                if (!$siswa) {
                    $ignoredCount++;
                    $ignoredList[] = [
                        'file' => $file->getFilename(),
                        'reason' => 'Bukan siswa kelas ini / NISN tidak cocok'
                    ];
                    continue;
                }

                try {
                    $image = $imageManager->decode($file->getPathname());
                    $image->scaleDown(width: 500, height: 500);

                    $newFilename = Str::random(24) . '.' . $ext;
                    $targetPath = $destDir . '/' . $newFilename;

                    if ($ext === 'png') {
                        $image->save($targetPath);
                    } else {
                        $image->save($targetPath, 80);
                    }

                    // Hapus foto lama jika ada
                    if ($siswa->photo_path && Storage::disk('public')->exists($siswa->photo_path)) {
                        Storage::disk('public')->delete($siswa->photo_path);
                    }

                    $siswa->update([
                        'photo_path' => 'siswa-photos/' . $newFilename,
                    ]);

                    $successCount++;
                    $successList[] = [
                        'name' => $siswa->name,
                        'nisn' => $siswa->nisn ?? $siswa->nis,
                        'file' => $file->getFilename()
                    ];
                } catch (\Exception $e) {
                    $ignoredCount++;
                    $ignoredList[] = [
                        'file' => $file->getFilename(),
                        'reason' => 'Gagal memproses gambar: ' . $e->getMessage()
                    ];
                }
            }

            // Bersihkan folder ekstrak sementara
            File::deleteDirectory($extractPath);

            $kelas = Kelas::find($this->selectedClassId);
            $kelasName = $kelas?->name ?? 'Kelas Terpilih';

            $this->uploadFotoReport = [
                'kelas' => $kelasName,
                'successCount' => $successCount,
                'ignoredCount' => $ignoredCount,
                'successList' => array_slice($successList, 0, 50),
                'ignoredList' => array_slice($ignoredList, 0, 50),
                'hasMoreSuccess' => count($successList) > 50,
                'hasMoreIgnored' => count($ignoredList) > 50,
            ];

            $this->closeUploadFotoModal();
            $this->resetPage(); // Refresh tabel

            if ($successCount > 0) {
                session()->flash('success', "Upload Foto Selesai! Berhasil memperbarui {$successCount} foto siswa kelas {$kelasName}. {$ignoredCount} berkas diabaikan (bukan siswa kelas ini / format tidak sesuai).");
            } else {
                session()->flash('warning', "Tidak ada foto yang diperbarui untuk kelas {$kelasName}. {$ignoredCount} berkas diabaikan karena tidak ada yang cocok dengan NISN/NIS siswa di kelas ini.");
            }
        } catch (\Exception $e) {
            $this->uploadFotoError = 'Terjadi kesalahan saat memproses upload foto: ' . $e->getMessage();
        }

        $this->isProcessingFoto = false;
    }


    public function openEditDataModal($studentId)
    {
        $student = Siswa::find($studentId);
        if ($student) {
            $this->editDataStudentId = $student->id;
            $this->editDataNisn = $student->nisn ?? '';
            $this->editDataNis = $student->nis ?? '';
            $this->editDataName = $student->name ?? '';
            $this->editDataCurrentPhotoUrl = $student->photo_path ? Storage::url($student->photo_path) : null;
            $this->editDataPhoto = null;
            $this->editDataRemovePhoto = false;
            $this->editDataBirthPlace = $student->birth_place ?? '';
            $this->editDataBirthDate = $student->birth_date ? $student->birth_date->format('Y-m-d') : '';
            $this->editDataAddress = $student->address ?? '';
            $this->editDataNoHp = $student->no_hp ?? '';

            $this->editDataGender = $student->gender ?? '';
            $this->editDataReligion = $student->religion ?? '';
            $this->editDataPreviousSchool = $student->previous_school ?? '';
            $this->editDataAdmissionDate = $student->admission_date ? $student->admission_date->format('Y-m-d') : '';
            $this->editDataAdmissionClass = $student->admission_class ?? '';
            $this->editDataFamilyStatus = $student->family_status ?? '';
            $this->editDataChildOrder = $student->child_order ?? '';

            $this->editDataNamaAyah = $student->nama_ayah ?? '';
            $this->editDataPekerjaanAyah = $student->pekerjaan_ayah ?? '';
            $this->editDataNamaIbu = $student->nama_ibu ?? '';
            $this->editDataPekerjaanIbu = $student->pekerjaan_ibu ?? '';
            $this->editDataNamaWali = $student->nama_wali ?? '';
            $this->editDataPekerjaanWali = $student->pekerjaan_wali ?? '';
            $this->editDataNoHpOrtu = $student->no_hp_orang_tua ?? '';

            $this->showEditDataModal = true;
            $this->dispatch('modal-open');
        }
    }

    public function closeEditDataModal()
    {
        $this->showEditDataModal = false;
        $this->editDataStudentId = null;
        $this->reset([
            'editDataNisn', 'editDataNis', 'editDataName', 'editDataBirthPlace', 'editDataBirthDate', 'editDataAddress', 'editDataNoHp',
            'editDataGender', 'editDataReligion', 'editDataPreviousSchool', 'editDataAdmissionDate', 'editDataAdmissionClass', 'editDataFamilyStatus', 'editDataChildOrder',
            'editDataNamaAyah', 'editDataPekerjaanAyah', 'editDataNamaIbu', 'editDataPekerjaanIbu', 'editDataNamaWali', 'editDataPekerjaanWali', 'editDataNoHpOrtu',
            'editDataPhoto', 'editDataCurrentPhotoUrl', 'editDataRemovePhoto'
        ]);
        $this->dispatch('modal-close');
    }

    public function saveEditData()
    {
        $this->validate([
            'editDataPhoto' => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
            'editDataBirthPlace' => 'nullable|string|max:100',
            'editDataBirthDate' => 'nullable|date',
            'editDataAddress' => 'nullable|string|max:500',
            'editDataNoHp' => 'nullable|string|max:20',
            'editDataGender' => 'nullable|in:L,P',
            'editDataReligion' => 'nullable|string|max:50',
            'editDataPreviousSchool' => 'nullable|string|max:255',
            'editDataAdmissionDate' => 'nullable|date',
            'editDataAdmissionClass' => 'nullable|string|max:20',
            'editDataFamilyStatus' => 'nullable|string|max:50',
            'editDataChildOrder' => 'nullable|integer|min:1|max:20',
            'editDataNamaAyah' => 'nullable|string|max:255',
            'editDataPekerjaanAyah' => 'nullable|string|max:255',
            'editDataNamaIbu' => 'nullable|string|max:255',
            'editDataPekerjaanIbu' => 'nullable|string|max:255',
            'editDataNamaWali' => 'nullable|string|max:255',
            'editDataPekerjaanWali' => 'nullable|string|max:255',
            'editDataNoHpOrtu' => 'nullable|string|max:50',
        ]);

        if ($this->editDataStudentId) {
            $student = Siswa::find($this->editDataStudentId);
            if ($student) {
                // NISN, NIS, dan Name sekarang hanya bisa diubah melalui halaman Admin
                $student->birth_place = $this->editDataBirthPlace;
                $student->birth_date = $this->editDataBirthDate ?: null;
                $student->address = $this->editDataAddress;

                // Normalisasi no_hp seperti sebelumnya
                $hpSiswa = $this->editDataNoHp;
                if (!empty($hpSiswa)) {
                    $hpSiswa = preg_replace('/[^0-9]/', '', $hpSiswa);
                    if (str_starts_with($hpSiswa, '0')) $hpSiswa = '62' . substr($hpSiswa, 1);
                }
                $student->no_hp = $hpSiswa ?: null;

                $student->gender = $this->editDataGender ?: null;
                $student->religion = $this->editDataReligion ?: null;
                $student->previous_school = $this->editDataPreviousSchool;
                $student->admission_date = $this->editDataAdmissionDate ?: null;
                $student->admission_class = $this->editDataAdmissionClass;
                $student->family_status = $this->editDataFamilyStatus ?: null;
                $student->child_order = $this->editDataChildOrder ?: null;

                $student->nama_ayah = $this->editDataNamaAyah;
                $student->pekerjaan_ayah = $this->editDataPekerjaanAyah;
                $student->nama_ibu = $this->editDataNamaIbu;
                $student->pekerjaan_ibu = $this->editDataPekerjaanIbu;
                $student->nama_wali = $this->editDataNamaWali;
                $student->pekerjaan_wali = $this->editDataPekerjaanWali;

                $hpOrtu = $this->editDataNoHpOrtu;
                if (!empty($hpOrtu)) {
                    $hpOrtu = preg_replace('/[^0-9]/', '', $hpOrtu);
                    if (str_starts_with($hpOrtu, '0')) $hpOrtu = '62' . substr($hpOrtu, 1);
                }
                $student->no_hp_orang_tua = $hpOrtu ?: null;

                // Handle update / remove photo
                if ($this->editDataRemovePhoto) {
                    if ($student->photo_path && Storage::disk('public')->exists($student->photo_path)) {
                        Storage::disk('public')->delete($student->photo_path);
                    }
                    $student->photo_path = null;
                } elseif ($this->editDataPhoto) {
                    try {
                        $imageManager = new ImageManager(new Driver());
                        $image = $imageManager->decode($this->editDataPhoto->getRealPath());
                        $image->scaleDown(width: 500, height: 500);
                        $ext = strtolower($this->editDataPhoto->guessExtension() ?: $this->editDataPhoto->extension() ?: 'jpg');
                        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                            $ext = 'jpg';
                        }
                        $newFilename = Str::random(24) . '.' . $ext;
                        $destDir = storage_path('app/public/siswa-photos');
                        if (!file_exists($destDir)) {
                            mkdir($destDir, 0755, true);
                        }
                        $targetPath = $destDir . '/' . $newFilename;

                        if ($ext === 'png') {
                            $image->save($targetPath);
                        } else {
                            $image->save($targetPath, 80);
                        }

                        if ($student->photo_path && Storage::disk('public')->exists($student->photo_path)) {
                            Storage::disk('public')->delete($student->photo_path);
                        }

                        $student->photo_path = 'siswa-photos/' . $newFilename;
                    } catch (\Exception $e) {
                        // Lanjutkan jika gagal memproses foto
                    }
                }

                $student->save();
                session()->flash('success', 'Data siswa berhasil diperbarui.');
            }
        }
        $this->closeEditDataModal();
    }

    public function openEditNoHpModal($studentId)
    {
        $student = Siswa::find($studentId);
        if ($student) {
            $this->editNoHpStudentId = $student->id;
            $this->editNoHpSiswa = $student->no_hp ?? '';
            $this->editNoHpOrtu = $student->no_hp_orang_tua ?? '';

            $this->showEditNoHpModal = true;
            $this->dispatch('modal-open');
        }
    }

    public function closeEditNoHpModal()
    {
        $this->showEditNoHpModal = false;
        $this->editNoHpStudentId = null;
        $this->reset(['editNoHpSiswa', 'editNoHpOrtu']);
        $this->dispatch('modal-close');
    }

    public function saveEditNoHp()
    {
        $this->validate([
            'editNoHpSiswa' => 'nullable|string|max:20',
            'editNoHpOrtu' => 'nullable|string|max:20',
        ]);

        if ($this->editNoHpStudentId) {
            $student = Siswa::find($this->editNoHpStudentId);
            if ($student) {
                // Validasi/bersihkan format seperti pada Import No HP
                $hpSiswa = $this->editNoHpSiswa;
                $hpOrtu = $this->editNoHpOrtu;

                if (!empty($hpSiswa)) {
                    $hpSiswa = preg_replace('/[^0-9]/', '', $hpSiswa);
                    if (str_starts_with($hpSiswa, '0')) $hpSiswa = '62' . substr($hpSiswa, 1);
                }
                if (!empty($hpOrtu)) {
                    $hpOrtu = preg_replace('/[^0-9]/', '', $hpOrtu);
                    if (str_starts_with($hpOrtu, '0')) $hpOrtu = '62' . substr($hpOrtu, 1);
                }

                $student->no_hp = $hpSiswa ?: null;
                $student->no_hp_orang_tua = $hpOrtu ?: null;
                $student->save();

                session()->flash('success', 'Nomor HP Siswa & Orang Tua berhasil diperbarui.');
            }
        }
        $this->closeEditNoHpModal();
    }

    public function openChangePasswordModal($studentId)
    {
        $student = Siswa::find($studentId);
        if ($student) {
            if (!$student->user_id) {
                session()->flash('error', 'Siswa ini belum memiliki akun / belum terhubung dengan akun login.');
                return;
            }
            $this->changePasswordStudentId = $student->id;
            $this->newPassword = '';
            $this->newPasswordConfirmation = '';
            $this->showChangePasswordModal = true;
            $this->dispatch('modal-open');
        }
    }

    public function closeChangePasswordModal()
    {
        $this->showChangePasswordModal = false;
        $this->changePasswordStudentId = null;
        $this->newPassword = '';
        $this->newPasswordConfirmation = '';
        $this->dispatch('modal-close');
    }

    public function saveNewPassword()
    {
        $this->validate([
            'newPassword' => 'required|string|min:6|same:newPasswordConfirmation',
            'newPasswordConfirmation' => 'required|string',
        ], [
            'newPassword.same' => 'Konfirmasi password tidak cocok.',
            'newPassword.min' => 'Password minimal 6 karakter.'
        ]);

        if ($this->changePasswordStudentId) {
            $student = Siswa::find($this->changePasswordStudentId);
            if ($student && $student->user_id) {
                $user = \App\Models\User::find($student->user_id);
                if ($user) {
                    $user->password = \Illuminate\Support\Facades\Hash::make($this->newPassword);
                    // Opsi tambahan: $user->must_change_password = true; jika ingin memaksa mereka mengganti saat login pertama kali
                    $user->save();
                    session()->flash('success', 'Password akun siswa berhasil diubah.');
                }
            }
        }
        $this->closeChangePasswordModal();
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Review & Persetujuan Perubahan Alamat / No. HP Siswa (Wali Kelas)
    // ──────────────────────────────────────────────────────────────────────────

    private function buildScopedProfileChangeQuery()
    {
        $user = Auth::user();
        $activeYear = TahunAjaran::where('status', 'aktif')->first()
            ?? TahunAjaran::find($this->selectedAcademicYearId);

        $isAdminOrBypass = $user->isSuperAdmin()
            || $user->hasAnyRole(['super_admin', 'admin_presensi'])
            || $user->can('portal_guru:akses_semua_kelas');

        $query = StudentProfileChangeRequest::query()
            ->with(['student.enrollmentAktif.kelas', 'reviewer']);

        if (!$isAdminOrBypass) {
            $actor = $user->teacher ?? $user->guru;
            $accessibleClassIds = [];
            if ($actor && $activeYear) {
                $accessibleClassIds = array_unique(array_merge(
                    $actor->kelasAjarans()->where('academic_year_id', $activeYear->id)->pluck('class_id')->toArray(),
                    $actor->kelasPantau()->where('academic_year_id', $activeYear->id)->pluck('class_id')->toArray()
                ));
            }

            if (empty($accessibleClassIds) || !$activeYear) {
                return $query->whereRaw('1 = 0');
            }

            $query->whereHas('student.enrollments', function ($q) use ($accessibleClassIds, $activeYear) {
                $q->whereIn('class_id', $accessibleClassIds)
                  ->where('academic_year_id', $activeYear->id)
                  ->where('status', 'aktif');
            });
        }

        return $query;
    }

    private function canReviewProfileChangeRequest(StudentProfileChangeRequest $changeRequest): bool
    {
        $user = Auth::user();
        $isAdminOrBypass = $user->isSuperAdmin()
            || $user->hasAnyRole(['super_admin', 'admin_presensi'])
            || $user->can('portal_guru:akses_semua_kelas');
        if ($isAdminOrBypass) {
            return true;
        }

        $activeYear = TahunAjaran::where('status', 'aktif')->first()
            ?? TahunAjaran::find($this->selectedAcademicYearId);
        $actor = $user->teacher ?? $user->guru;

        if (!$actor || !$activeYear || !$changeRequest->student) {
            return false;
        }

        $accessibleClassIds = array_unique(array_merge(
            $actor->kelasAjarans()->where('academic_year_id', $activeYear->id)->pluck('class_id')->toArray(),
            $actor->kelasPantau()->where('academic_year_id', $activeYear->id)->pluck('class_id')->toArray()
        ));

        if (empty($accessibleClassIds)) {
            return false;
        }

        return $changeRequest->student->enrollments()
            ->whereIn('class_id', $accessibleClassIds)
            ->where('academic_year_id', $activeYear->id)
            ->where('status', 'aktif')
            ->exists();
    }

    public function getPendingProfileChangeCountProperty(): int
    {
        return (clone $this->buildScopedProfileChangeQuery())
            ->where('status', 'pending')
            ->count();
    }

    public function getProfileChangeRequestsProperty()
    {
        if (!$this->showProfileChangeModal) {
            return collect();
        }

        $query = $this->buildScopedProfileChangeQuery();
        if (in_array($this->profileChangeStatusFilter, ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $this->profileChangeStatusFilter);
        }

        return $query
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('updated_at')
            ->limit(100)
            ->get();
    }

    public function openProfileChangeModal(string $status = 'pending'): void
    {
        $this->profileChangeStatusFilter = in_array($status, ['pending', 'approved', 'rejected', 'all'], true)
            ? $status
            : 'pending';
        $this->rejectingChangeRequestId = null;
        $this->rejectChangeReason = '';
        $this->showProfileChangeModal = true;
        $this->dispatch('modal-open');
    }

    public function closeProfileChangeModal(): void
    {
        $this->showProfileChangeModal = false;
        $this->rejectingChangeRequestId = null;
        $this->rejectChangeReason = '';
        $this->dispatch('modal-close');
    }

    public function setProfileChangeFilter(string $status): void
    {
        if (in_array($status, ['pending', 'approved', 'rejected', 'all'], true)) {
            $this->profileChangeStatusFilter = $status;
            $this->rejectingChangeRequestId = null;
            $this->rejectChangeReason = '';
        }
    }

    public function approveProfileChange(string $requestId): void
    {
        $changeRequest = StudentProfileChangeRequest::with(['student.user', 'student.enrollmentAktif.kelas'])
            ->find($requestId);

        if (!$changeRequest) {
            session()->flash('error', 'Pengajuan perubahan profil tidak ditemukan.');
            return;
        }

        if (!$this->canReviewProfileChangeRequest($changeRequest)) {
            session()->flash('error', 'Anda tidak memiliki akses untuk menyetujui pengajuan siswa ini.');
            return;
        }

        if ($changeRequest->status !== 'pending') {
            session()->flash('warning', 'Pengajuan ini sudah diproses sebelumnya.');
            return;
        }

        $student = $changeRequest->student;
        if (!$student) {
            session()->flash('error', 'Data siswa terkait tidak ditemukan.');
            return;
        }

        DB::transaction(function () use ($changeRequest, $student) {
            $updates = [];
            if ($changeRequest->new_address !== null) {
                $updates['address'] = $changeRequest->new_address;
            }
            if ($changeRequest->new_no_hp !== null) {
                $updates['no_hp'] = $changeRequest->new_no_hp;
            }
            if (!empty($updates)) {
                $student->update($updates);
            }

            $changeRequest->update([
                'status'           => 'approved',
                'reviewed_by'      => Auth::id(),
                'reviewed_at'      => now(),
                'rejection_reason' => null,
            ]);
        });

        $changeRequest->refresh()->loadMissing(['student.user', 'reviewer']);

        try {
            if ($changeRequest->student?->user) {
                $changeRequest->student->user->notify(
                    new ProfileChangeRequestResultNotification($changeRequest)
                );
            }
        } catch (\Throwable $e) {
            // Abaikan error pengiriman notifikasi agar persetujuan tetap tersimpan
        }

        $this->rejectingChangeRequestId = null;
        $this->rejectChangeReason = '';

        session()->flash('success', "Perubahan profil {$student->name} berhasil disetujui dan langsung diterapkan.");
    }

    public function startRejectProfileChange(string $requestId): void
    {
        $this->rejectingChangeRequestId = $requestId;
        $this->rejectChangeReason = '';
        $this->resetErrorBag('rejectChangeReason');
    }

    public function cancelRejectProfileChange(): void
    {
        $this->rejectingChangeRequestId = null;
        $this->rejectChangeReason = '';
        $this->resetErrorBag('rejectChangeReason');
    }

    public function confirmRejectProfileChange(): void
    {
        $this->validate([
            'rejectChangeReason' => 'required|string|min:3|max:500',
        ], [
            'rejectChangeReason.required' => 'Alasan penolakan wajib diisi agar siswa mengetahui penyebabnya.',
            'rejectChangeReason.min'      => 'Alasan penolakan minimal 3 karakter.',
        ]);

        if (!$this->rejectingChangeRequestId) {
            return;
        }

        $changeRequest = StudentProfileChangeRequest::with(['student.user', 'student.enrollmentAktif.kelas'])
            ->find($this->rejectingChangeRequestId);

        if (!$changeRequest) {
            session()->flash('error', 'Pengajuan perubahan profil tidak ditemukan.');
            return;
        }

        if (!$this->canReviewProfileChangeRequest($changeRequest)) {
            session()->flash('error', 'Anda tidak memiliki akses untuk memproses pengajuan siswa ini.');
            return;
        }

        if ($changeRequest->status !== 'pending') {
            session()->flash('warning', 'Pengajuan ini sudah diproses sebelumnya.');
            return;
        }

        $changeRequest->update([
            'status'           => 'rejected',
            'reviewed_by'      => Auth::id(),
            'reviewed_at'      => now(),
            'rejection_reason' => trim($this->rejectChangeReason),
        ]);

        $changeRequest->refresh()->loadMissing(['student.user', 'reviewer']);

        try {
            if ($changeRequest->student?->user) {
                $changeRequest->student->user->notify(
                    new ProfileChangeRequestResultNotification($changeRequest)
                );
            }
        } catch (\Throwable $e) {
            // Abaikan error pengiriman notifikasi
        }

        $studentName = $changeRequest->student?->name ?? 'siswa';
        $this->rejectingChangeRequestId = null;
        $this->rejectChangeReason = '';

        session()->flash('success', "Pengajuan perubahan profil {$studentName} telah ditolak.");
    }

    #[Layout('components.layouts.portal')]
    public function render()
    {
        return view('livewire.portal-guru.data-siswa-list', [
            'students'                  => $this->students,
            'pendingProfileChangeCount' => $this->pendingProfileChangeCount,
            'profileChangeRequests'     => $this->profileChangeRequests,
        ])->title('Data Siswa - Portal Guru');
    }
}
