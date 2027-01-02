<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use App\Models\PengaturanSekolah;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class SiswaCetakController extends Controller
{
    public function cetakKartu(Siswa $siswa)
    {
        $settings = PengaturanSekolah::current();
        return view('pdf.kartu-osis', [
            'student' => $siswa,
            'settings' => $settings,
        ]);
    }

    public function cetakKartuLogin(Siswa $siswa)
    {
        $settings = PengaturanSekolah::current();
        return view('pdf.kartu-login-siswa', [
            'student' => $siswa,
            'settings' => $settings,
        ]);
    }

    public function cetakKartuMandiri(Request $request)
    {
        $user = auth()->user();
        if (!$user || !$user->student) {
            abort(403, 'Akses ditolak. Hanya akun siswa yang dapat mencetak kartu mandiri.');
        }

        $student = $user->student;
        $settings = PengaturanSekolah::current();

        if ($request->query('download') == '1') {
            $generator = new \Picqer\Barcode\BarcodeGeneratorPNG();
            $barcodeData = $student->barcode_code ?? $student->nisn ?? 'NO-BARCODE';
            $barcodeImage = base64_encode($generator->getBarcode($barcodeData, $generator::TYPE_CODE_128, 2, 50));

            $logoBase64 = null;
            if ($settings?->school_logo_path && file_exists(public_path('storage/' . $settings->school_logo_path))) {
                $logoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents(public_path('storage/' . $settings->school_logo_path)));
            } elseif ($settings?->district_logo_path && file_exists(public_path('storage/' . $settings->district_logo_path))) {
                $logoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents(public_path('storage/' . $settings->district_logo_path)));
            }

            $photoBase64 = null;
            if ($student->photo_path && file_exists(public_path('storage/' . $student->photo_path))) {
                $photoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents(public_path('storage/' . $student->photo_path)));
            }

            $enrollment = $student->enrollmentAktif;
            $className = $enrollment?->kelas?->name ?? '-';

            $mode = $settings?->barcode_scan_mode ?? 'nisn';
            $isNisMode = $mode === 'nis';
            $identifierLabel = $isNisMode ? 'NIS' : 'NISN';
            $identifierValue = $isNisMode ? $student->nis : $student->nisn;

            $pdf = Pdf::loadView('pdf.kartu-siswa-download', [
                'student'         => $student,
                'settings'        => $settings,
                'className'       => $className,
                'barcodeImage'    => $barcodeImage,
                'logoBase64'      => $logoBase64,
                'photoBase64'     => $photoBase64,
                'identifierLabel' => $identifierLabel,
                'identifierValue' => $identifierValue,
            ])->setPaper([0, 0, 153.07, 243.78], 'portrait');

            return response()->streamDownload(
                fn() => print($pdf->output()),
                'Kartu_Siswa_' . ($student->nisn ?? $student->id) . '.pdf'
            );
        }

        $type = $request->query('type', 'kartu-siswa');
        $view = ($type === 'kartu-presensi') ? 'pdf.kartu-osis' : 'pdf.kartu-login-siswa';

        return view($view, [
            'student' => $student,
            'settings' => $settings,
        ]);
    }

    public function cetakKartuMassal(Request $request)
    {
        $idsString = $request->query('ids', '');
        if (empty($idsString)) {
            abort(400, 'Parameter IDs tidak boleh kosong');
        }
        
        $ids = explode(',', $idsString);
        $students = Siswa::whereIn('id', $ids)->get();

        if ($students->isEmpty()) {
            abort(404, 'Data siswa tidak ditemukan');
        }

        $settings = PengaturanSekolah::current();
        return view('pdf.kartu-osis-massal', [
            'students' => $students,
            'settings' => $settings,
        ]);
    }

    public function cetakKartuLoginMassal(Request $request)
    {
        $idsString = $request->query('ids', '');
        if (empty($idsString)) {
            abort(400, 'Parameter IDs tidak boleh kosong');
        }

        $ids = explode(',', $idsString);
        $students = Siswa::whereIn('id', $ids)->get();

        if ($students->isEmpty()) {
            abort(404, 'Data siswa tidak ditemukan');
        }

        $settings = PengaturanSekolah::current();
        return view('pdf.kartu-login-siswa-massal', [
            'students' => $students,
            'settings' => $settings,
        ]);
    }

    public function cetakKartuLoginJpegZip(Request $request)
    {
        $idsString = trim((string) $request->query('ids', ''));
        if ($idsString === '') {
            abort(400, 'Parameter IDs tidak boleh kosong');
        }

        $ids = array_values(array_filter(array_map('trim', explode(',', $idsString))));
        $students = Siswa::with('enrollmentAktif.kelas')
            ->whereIn('id', $ids)
            ->orderBy('name')
            ->get();

        if ($students->isEmpty()) {
            abort(404, 'Data siswa tidak ditemukan');
        }

        $settings = PengaturanSekolah::current();
        $label = trim((string) $request->query('label', ''));
        if ($label === '') {
            $firstClass = $students->first()?->enrollmentAktif?->kelas?->name;
            $label = $firstClass ?: 'Massal';
        }
        $safeLabel = preg_replace('/[^A-Za-z0-9_-]+/', '_', $label) ?: 'Massal';
        $zipFilename = 'Kartu_Siswa_' . trim($safeLabel, '_') . '.zip';

        $logoDataUri = $this->storageImageToDataUri($settings?->school_logo_path)
            ?? $this->storageImageToDataUri($settings?->district_logo_path);

        $generator = new \Picqer\Barcode\BarcodeGeneratorPNG();
        $mode = $settings?->barcode_scan_mode ?? 'nisn';
        $isNisMode = $mode === 'nis';
        $identifierLabel = $isNisMode ? 'NIS' : 'NISN';

        $isSingle = $students->count() === 1;

        $cards = $students->values()->map(function (Siswa $student, int $index) use ($generator, $isNisMode, $identifierLabel, $isSingle) {
            $identifierValue = $isNisMode ? ($student->nis ?: '-') : ($student->nisn ?: '-');
            $barcodeData = $student->barcode_code ?? ($isNisMode ? $student->nis : $student->nisn) ?? 'NO-BARCODE';
            $barcodeBase64 = base64_encode($generator->getBarcode((string) $barcodeData, $generator::TYPE_CODE_128, 2, 60));

            $cleanName = preg_replace('/[\/\\\\:*?"<>|]+/', '', (string) $student->name) ?? 'siswa';
            $cleanName = trim(preg_replace('/\s+/', ' ', $cleanName) ?? 'siswa');
            $lowerName = mb_strtolower($cleanName ?: 'siswa');
            $filename = $isSingle ? ($lowerName . '.jpeg') : (($index + 1) . ' ' . $lowerName . '.jpeg');

            return [
                'id'               => $student->id,
                'name'             => $student->name,
                'class_name'       => $student->enrollmentAktif?->kelas?->name ?? '-',
                'identifier_label' => $identifierLabel,
                'identifier_value' => $identifierValue,
                'barcode_data_uri' => 'data:image/png;base64,' . $barcodeBase64,
                'photo_data_uri'   => $this->storageImageToDataUri($student->photo_path),
                'filename'         => $filename,
            ];
        })->values();

        $targetFilename = $isSingle ? $cards->first()['filename'] : $zipFilename;

        return view('pdf.kartu-login-siswa-jpeg-zip', [
            'cards'          => $cards,
            'settings'       => $settings,
            'logoDataUri'    => $logoDataUri,
            'zipFilename'    => $zipFilename,
            'targetFilename' => $targetFilename,
            'isSingle'       => $isSingle,
            'label'          => $label,
            'host'           => $request->getHost(),
        ]);
    }

    private function storageImageToDataUri(?string $relativePath): ?string
    {
        if (! $relativePath) {
            return null;
        }

        $fullPath = public_path('storage/' . ltrim($relativePath, '/'));
        if (! is_file($fullPath)) {
            return null;
        }

        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png'         => 'image/png',
            'webp'        => 'image/webp',
            'gif'         => 'image/gif',
            'svg'         => 'image/svg+xml',
            default       => @mime_content_type($fullPath) ?: 'image/png',
        };

        $contents = @file_get_contents($fullPath);
        if ($contents === false) {
            return null;
        }

        return 'data:' . $mime . ';base64,' . base64_encode($contents);
    }
}
