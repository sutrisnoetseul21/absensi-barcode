<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Livewire\WaliKelasLogin;
use App\Livewire\WaliKelasDashboard;
use App\Livewire\SiswaLogin;
use App\Livewire\SiswaDashboard;
use App\Livewire\SiswaProfil;
use App\Livewire\ForceChangePassword;

use App\Livewire\PublicDashboard;
use App\Livewire\PublicDashboardV1;
use App\Livewire\Public\KatalogPerpustakaan;
use App\Http\Controllers\BerandaController;

// Beranda Profil Sekolah (Halaman Publik Utama)
Route::get('/', [BerandaController::class, 'index'])->name('beranda');
Route::get('/profil', [BerandaController::class, 'profil'])->name('beranda.profil');
Route::get('/home', [BerandaController::class, 'index'])->name('home');
Route::get('/guru', [BerandaController::class, 'guru'])->name('guru.all');
Route::get('/direktori-guru', [BerandaController::class, 'guru'])->name('beranda.guru');
Route::get('/siswa', [BerandaController::class, 'siswa'])->name('siswa.all');
Route::get('/direktori-siswa', [BerandaController::class, 'siswa'])->name('beranda.siswa');
Route::get('/berita', [BerandaController::class, 'berita'])->name('berita.all');
Route::get('/pengumuman', [BerandaController::class, 'pengumuman'])->name('pengumuman.all');
Route::get('/prestasi', [BerandaController::class, 'prestasi'])->name('prestasi.all');
Route::get('/galeri', [BerandaController::class, 'galeri'])->name('galeri.all');
Route::get('/berita/{slug}', [BerandaController::class, 'artikel'])->name('beranda.artikel');
Route::get('/pengaduan', [BerandaController::class, 'pengaduan'])->name('pengaduan.index');
Route::post('/pengaduan', [BerandaController::class, 'pengaduanStore'])->name('pengaduan.store')->middleware('throttle:30,1');
Route::get('/akademik', [BerandaController::class, 'akademikIndex'])->name('beranda.akademik.index');
Route::get('/akademik/microsite', [BerandaController::class, 'microsite'])->name('beranda.microsite');
Route::get('/microsite', fn() => redirect()->route('beranda.microsite'));
Route::get('/akademik/{slug}', [BerandaController::class, 'halamanAkademik'])->name('beranda.akademik');
Route::get('/layanan-publik', [BerandaController::class, 'layananPublikIndex'])->name('beranda.layanan.index');
Route::get('/layanan-publik/{slug}', [BerandaController::class, 'halamanLayanan'])->name('beranda.layanan');
Route::get('/faq', [BerandaController::class, 'faq'])->name('beranda.faq');
Route::get('/alumni', [BerandaController::class, 'alumni'])->name('alumni.index');
Route::post('/alumni', [BerandaController::class, 'alumniStore'])->name('alumni.store')->middleware('throttle:30,1');

// ERP Portal Route (lama, dipertahankan)
Route::get('/erp-portal', fn() => view('erp-portal'))->name('erp.portal');

// Buku Panduan Interaktif HTML (/panduan)
Route::get('/panduan', function () {
    $file = base_path('docs/buku-panduan/index.html');
    abort_unless(is_file($file), 404);

    $assetBase = rtrim(url('/panduan/assets'), '/');
    $html = str_replace(
        ['"assets/', "'assets/"],
        ['"' . $assetBase . '/', "'" . $assetBase . '/'],
        (string) file_get_contents($file)
    );

    return \Illuminate\Support\Facades\Response::make($html, 200, [
        'Content-Type' => 'text/html; charset=UTF-8',
        'Cache-Control' => 'no-cache, must-revalidate',
    ]);
})->withoutMiddleware([
    \Illuminate\Session\Middleware\StartSession::class,
    \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
])->name('panduan.index');

Route::get('/panduan/assets/{path}', function (string $path) {
    $baseDir = realpath(base_path('docs/buku-panduan/assets'));
    abort_unless($baseDir !== false, 404);

    $target = realpath($baseDir . DIRECTORY_SEPARATOR . ltrim($path, '/'));
    abort_unless(
        $target !== false
        && str_starts_with($target, $baseDir . DIRECTORY_SEPARATOR)
        && is_file($target),
        404
    );

    return \Illuminate\Support\Facades\Response::file($target, [
        'Cache-Control' => 'no-cache, must-revalidate',
    ]);
})->where('path', '.*')
  ->withoutMiddleware([
      \Illuminate\Session\Middleware\StartSession::class,
      \Illuminate\View\Middleware\ShareErrorsFromSession::class,
      \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
  ])
  ->name('panduan.asset');

// Panduan Integrasi API Muse (HTML & Raw Markdown)
Route::get('/panduan-api-muse', function () {
    $file = base_path('docs/POSTING_API_MUSE.md');
    abort_unless(is_file($file), 404);

    $markdown = (string) file_get_contents($file);
    $htmlContent = \Illuminate\Support\Str::markdown($markdown, [
        'html_input' => 'strip',
        'allow_unsafe_links' => false,
    ]);
    $schoolName = \App\Models\PengaturanSekolah::current()?->school_name ?? config('app.name', 'Sekolah');

    return response()->view('panduan.api-muse', compact('htmlContent', 'schoolName'));
})->withoutMiddleware([
    \Illuminate\Session\Middleware\StartSession::class,
    \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
])->name('panduan.api-muse');

Route::get('/panduan-api-muse/raw', function () {
    $file = base_path('docs/POSTING_API_MUSE.md');
    abort_unless(is_file($file), 404);

    return \Illuminate\Support\Facades\Response::make((string) file_get_contents($file), 200, [
        'Content-Type' => 'text/markdown; charset=UTF-8',
        'Cache-Control' => 'no-cache, must-revalidate',
    ]);
})->withoutMiddleware([
    \Illuminate\Session\Middleware\StartSession::class,
    \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
])->name('panduan.api-muse.raw');

// Hub Pemilihan Portal untuk pengguna yang sudah login
Route::get('/pilih-portal', function () {
    /** @var \App\Models\User|null $user */
    $user = Auth::user();
    if (!$user) {
        return redirect()->route('login');
    }
    $accessiblePortals = $user->getAccessiblePortals();
    if (count($accessiblePortals) === 1) {
        return redirect($accessiblePortals[0]['url']);
    }
    return view('pilih-portal', compact('accessiblePortals'));
})->middleware('auth')->name('pilih-portal');

// Route fallback untuk redirect unauthenticated users ke login
Route::redirect('/pilih-admin', '/login')->name('pilih-admin');
Route::redirect('/admin/login', '/login')->name('filament.admin.auth.login');
Route::get('/presensi', PublicDashboard::class)->name('public.dashboard');
Route::get('/presensi/dashboardv1', PublicDashboardV1::class)->name('public.dashboard.v1');
Route::get('/presensi/display', PublicDashboard::class)->name('public.display');

// API Client-Side JS Cache Katalog Buku
Route::get('/api/katalog-buku-cache', [\App\Http\Controllers\Api\KatalogApiController::class, 'getCatalogJson'])
    ->middleware('throttle:120,1')
    ->name('api.katalog-buku.cache');

// TinyMCE Editor Image Upload
Route::post('/admin/tinymce-upload', [\App\Http\Controllers\Admin\TinyMCEUploadController::class, 'upload'])
    ->middleware(['web', 'auth'])
    ->name('admin.tinymce.upload');

// Dashboard Publik Perpustakaan
Route::get('/perpustakaan', KatalogPerpustakaan::class)
    ->middleware('throttle:60,1')
    ->name('perpustakaan.dashboard');

// E-Library: Baca Buku Online
Route::get('/perpustakaan/buku/{buku}/baca', function (\App\Models\Buku $buku) {
    if (!$buku->file_pdf) {
        abort(404, 'Buku ini tidak memiliki file PDF untuk dibaca online.');
    }
    return view('baca-buku', compact('buku'));
})->name('perpustakaan.baca-buku');

// Redirect URL panel lama ke panel /admin terpadu
Route::redirect('/admin-akademik', '/admin');
Route::redirect('/admin-presensi', '/admin');
Route::redirect('/admin-perpustakaan', '/admin');
Route::any('/admin-akademik/{any}', fn() => redirect('/admin'))->where('any', '.*');
Route::any('/admin-presensi/{any}', fn() => redirect('/admin'))->where('any', '.*');

// Unified Login Route
Route::get('/login', \App\Livewire\Auth\UnifiedLogin::class)->name('login')->middleware('guest');

Route::post('/logout', function () {
    Auth::guard('web')->logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    return redirect('/');
})->name('logout');


// Kiosk Absensi Routes - Portal Presensi Kiosk
Route::prefix('portal-presensi')->group(function () {
    // Route Dashboard Utama Portal Presensi (hub kartu ringkas)
    Route::get('/', \App\Livewire\PortalPresensi\PortalPresensiHome::class)->middleware('auth.presensi')->name('portal-presensi.dashboard');

    Route::redirect('/login', '/login')->name('portal-presensi.login');

    Route::middleware('auth.presensi')->group(function () {
        Route::get('/kehadiran', \App\Livewire\PortalPresensiDashboard::class)->name('portal-presensi.kehadiran.dashboard');
        Route::get('/input-manual', \App\Livewire\PortalPresensi\InputPresensiManual::class)->name('portal-presensi.input-manual');
        Route::get('/rekap-kelas', \App\Livewire\PortalPresensi\RekapAbsensiKelas::class)->name('portal-presensi.rekap-kelas');
        Route::get('/rekap-sekolah', \App\Livewire\PortalPresensi\RekapAbsensiSekolah::class)->name('portal-presensi.rekap-sekolah');
        Route::get('/cetak-laporan', \App\Livewire\PortalPresensi\CetakLaporanPresensi::class)->name('portal-presensi.cetak-laporan');
        Route::get('/cetak-kartu', \App\Livewire\PortalPresensi\CetakKartuSiswa::class)->name('portal-presensi.cetak-kartu');
        Route::get('/setting-notifikasi', \App\Livewire\PortalPresensi\SettingNotifikasi::class)->name('portal-presensi.setting-notifikasi');
        Route::get('/pengaturan', \App\Livewire\PortalPresensi\PengaturanPresensi::class)->name('portal-presensi.pengaturan');

        // Submodul Presensi Sholat Dhuhur
        Route::prefix('sholat-dhuhur')->group(function () {
            Route::get('/', \App\Livewire\PortalPresensi\SholatDhuhur\DashboardSholatDhuhur::class)->name('portal-presensi.sholat-dhuhur.dashboard');
            Route::get('/input-manual', \App\Livewire\PortalPresensi\SholatDhuhur\InputManualSholatDhuhur::class)->name('portal-presensi.sholat-dhuhur.input-manual');
            Route::get('/laporan', \App\Livewire\PortalPresensi\SholatDhuhur\LaporanSholatDhuhur::class)->name('portal-presensi.sholat-dhuhur.laporan');
        });

        // Submodul Presensi Sholat Dhuha
        Route::prefix('sholat-dhuha')->group(function () {
            Route::get('/', \App\Livewire\PortalPresensi\SholatDhuha\DashboardSholatDhuha::class)->name('portal-presensi.sholat-dhuha.dashboard');
            Route::get('/input-manual', \App\Livewire\PortalPresensi\SholatDhuha\InputManualSholatDhuha::class)->name('portal-presensi.sholat-dhuha.input-manual');
            Route::get('/laporan', \App\Livewire\PortalPresensi\SholatDhuha\LaporanSholatDhuha::class)->name('portal-presensi.sholat-dhuha.laporan');
        });

        // Submodul Presensi Ekstrakurikuler
        Route::prefix('ekstrakurikuler')->name('portal-presensi.ekstrakurikuler.')->group(function () {
            Route::get('/', \App\Livewire\PortalPresensi\Ekstrakurikuler\DashboardEkstrakurikuler::class)->name('dashboard');
            Route::get('/input-manual', \App\Livewire\PortalPresensi\Ekstrakurikuler\InputManualEkstrakurikuler::class)->name('input-manual');
            Route::get('/laporan', \App\Livewire\PortalPresensi\Ekstrakurikuler\LaporanEkstrakurikuler::class)->name('laporan');
        });

        Route::post('/logout', function () {
            \Illuminate\Support\Facades\Auth::guard('web')->logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();
            return redirect('/');
        })->name('portal-presensi.logout');

        Route::get('/scan', \App\Livewire\AttendanceKiosk::class)->name('kiosk.scan');
        Route::post('/scan', function (\Illuminate\Http\Request $request, \App\Actions\ProcessScanAction $action) {
            $barcode = $request->input('barcode');
            if (!$barcode) {
                return response()->json(['status' => 'not_found']);
            }
            return response()->json($action->execute($barcode, $request->ip(), 'nisn'));
        })->middleware('throttle:60,1')->name('kiosk.process');

        Route::get('/scan-nis', \App\Livewire\AttendanceKioskNis::class)->name('kiosk.scan-nis');
        Route::post('/scan-nis', function (\Illuminate\Http\Request $request, \App\Actions\ProcessScanAction $action) {
            $barcode = $request->input('barcode');
            if (!$barcode) {
                return response()->json(['status' => 'not_found']);
            }
            return response()->json($action->execute($barcode, $request->ip(), 'nis'));
        })->middleware('throttle:60,1')->name('kiosk.process-nis');

        Route::get('/scan-sholat-dhuhur', \App\Livewire\AttendanceKioskSholatDhuhur::class)->name('kiosk.scan-sholat-dhuhur');
        Route::post('/scan-sholat-dhuhur', function (\Illuminate\Http\Request $request, \App\Actions\ProcessScanSholatDhuhurAction $action) {
            $barcode = $request->input('barcode');
            if (!$barcode) {
                return response()->json(['status' => 'not_found', 'message' => 'Barcode kosong.']);
            }
            return response()->json($action->execute($barcode, $request->ip()));
        })->middleware('throttle:60,1')->name('kiosk.process-sholat-dhuhur');

        Route::get('/scan-sholat-dhuha', \App\Livewire\AttendanceKioskSholatDhuha::class)->name('kiosk.scan-sholat-dhuha');
        Route::post('/scan-sholat-dhuha', function (\Illuminate\Http\Request $request, \App\Actions\ProcessScanSholatDhuhaAction $action) {
            $barcode = $request->input('barcode');
            if (!$barcode) {
                return response()->json(['status' => 'not_found', 'message' => 'Barcode kosong.']);
            }
            return response()->json($action->execute($barcode, $request->ip()));
        })->middleware('throttle:60,1')->name('kiosk.process-sholat-dhuha');

        // Route legacy / fallback untuk scanner presensi
        Route::get('/scanner', \App\Livewire\AttendanceKiosk::class);
        Route::get('/scanner-nis', \App\Livewire\AttendanceKioskNis::class);
        Route::get('/kiosk', \App\Livewire\AttendanceKiosk::class);

        // Route fallback untuk API lama jika ada
        Route::post('/scan/process', function (\Illuminate\Http\Request $request, \App\Actions\ProcessScanAction $action) {
            $barcode = $request->input('barcode');
            if (!$barcode) {
                return response()->json(['status' => 'not_found']);
            }
            return response()->json($action->execute((string) $barcode, $request->ip(), 'nisn'));
        })->middleware('throttle:60,1')->name('portal-presensi.scan.process');
    });

    // Kiosk Scanner Barcode Dinamis per Ekstrakurikuler (Pembina, Admin Akademik, Admin Presensi, Super Admin)
    Route::middleware('auth')->group(function () {
        Route::get('/scan-ekstrakurikuler/{slug}', \App\Livewire\AttendanceKioskEkstrakurikuler::class)
            ->name('kiosk.scan-ekstrakurikuler');
        Route::post('/scan-ekstrakurikuler/{slug}', function (
            string $slug,
            \Illuminate\Http\Request $request,
            \App\Actions\ProcessScanEkstrakurikulerAction $action
        ) {
            $ekskul = \App\Models\Ekstrakurikuler::where('slug', $slug)->firstOrFail();
            abort_unless($ekskul->canUserOpenKiosk(\Illuminate\Support\Facades\Auth::user()), 403);

            $barcode = trim((string) $request->input('barcode', ''));
            if ($barcode === '') {
                return response()->json(['status' => 'not_found', 'message' => 'Barcode kosong.']);
            }

            return response()->json(
                $action->execute($ekskul, $barcode, $request->ip(), $request->input('judul_kegiatan'))
            );
        })->middleware('throttle:60,1')->name('kiosk.process-ekstrakurikuler');
    });
});

Route::middleware('auth')->group(function () {

    // Cetak Kartu Routes
    Route::get('/admin/siswa/{siswa}/cetak-kartu', [\App\Http\Controllers\SiswaCetakController::class, 'cetakKartu'])->name('siswa.cetak-kartu');
    Route::get('/admin/siswa/{siswa}/cetak-kartu-login', [\App\Http\Controllers\SiswaCetakController::class, 'cetakKartuLogin'])->name('siswa.cetak-kartu-login');
    Route::get('/admin/siswa/cetak-kartu-massal', [\App\Http\Controllers\SiswaCetakController::class, 'cetakKartuMassal'])->name('siswa.cetak-kartu-massal');
    Route::get('/admin/siswa/cetak-kartu-login-massal', [\App\Http\Controllers\SiswaCetakController::class, 'cetakKartuLoginMassal'])->name('siswa.cetak-kartu-login-massal');
    Route::get('/admin/siswa/cetak-kartu-login-jpeg-zip', [\App\Http\Controllers\SiswaCetakController::class, 'cetakKartuLoginJpegZip'])->name('siswa.cetak-kartu-login-jpeg-zip');
    Route::get('/admin/ujian-akademik/{ujian}/cetak-kartu', [\App\Http\Controllers\UjianCetakController::class, 'cetakKartu'])->name('ujian.cetak-kartu');

    // Cetak Barcode Perpustakaan Routes
    Route::get('/admin/perpustakaan/buku/{buku}/cetak-barcode', [\App\Http\Controllers\EksemplarCetakController::class, 'cetakBarcode'])->name('perpustakaan.cetak-barcode');
    Route::get('/admin/perpustakaan/eksemplar/{eksemplar}/cetak-barcode', [\App\Http\Controllers\EksemplarCetakController::class, 'cetakBarcodeEksemplar'])->name('perpustakaan.cetak-barcode-eksemplar');
    Route::get('/admin/perpustakaan/eksemplar/cetak-barcode-massal', [\App\Http\Controllers\EksemplarCetakController::class, 'cetakBarcodeMassal'])->name('perpustakaan.cetak-barcode-massal');

    // Cetak Label Spine Buku Routes
    Route::get('/admin/perpustakaan/buku/{buku}/cetak-label-spine', [\App\Http\Controllers\EksemplarCetakController::class, 'cetakLabelSpine'])->name('perpustakaan.cetak-label-spine');
    Route::get('/admin/perpustakaan/eksemplar/{eksemplar}/cetak-label-spine', [\App\Http\Controllers\EksemplarCetakController::class, 'cetakLabelSpineEksemplar'])->name('perpustakaan.cetak-label-spine-eksemplar');
    Route::get('/admin/perpustakaan/buku/cetak/label-spine-massal', [\App\Http\Controllers\EksemplarCetakController::class, 'cetakLabelSpineMassal'])->name('perpustakaan.cetak-label-spine-massal');

    // Cetak Label Gabungan Buku Routes
    Route::get('/admin/perpustakaan/buku/{buku}/cetak-label-gabungan', [\App\Http\Controllers\EksemplarCetakController::class, 'cetakLabelGabungan'])->name('perpustakaan.cetak-label-gabungan');
    Route::get('/admin/perpustakaan/eksemplar/{eksemplar}/cetak-label-gabungan', [\App\Http\Controllers\EksemplarCetakController::class, 'cetakLabelGabunganEksemplar'])->name('perpustakaan.cetak-label-gabungan-eksemplar');
    Route::get('/admin/perpustakaan/buku/cetak/label-gabungan-massal', [\App\Http\Controllers\EksemplarCetakController::class, 'cetakLabelGabunganMassal'])->name('perpustakaan.cetak-label-gabungan-massal');

    // Kiosk Sirkulasi Perpustakaan Routes
    Route::get('/admin/perpustakaan/sirkulasi', \App\Livewire\SirkulasiKiosk::class)->name('perpustakaan.sirkulasi');
    Route::post('/admin/perpustakaan/sirkulasi/process', function (\Illuminate\Http\Request $request, \App\Actions\ProcessSirkulasiAction $action) {
        return response()->json($action->execute($request->all(), Auth::id()));
    })->name('perpustakaan.sirkulasi.process');

    // Kiosk Kunjungan Perpustakaan Routes
    Route::get('/perpustakaan/kunjungan', \App\Livewire\KunjunganKiosk::class)->middleware('auth.perpus')->name('perpustakaan.kunjungan');
    Route::post('/perpustakaan/kunjungan/process', function (\Illuminate\Http\Request $request, \App\Actions\ProcessKunjunganAction $action) {
        $barcode = $request->input('barcode');
        $tujuan = $request->input('tujuan_kunjungan', 'Membaca / Belajar');
        return response()->json($action->execute((string) $barcode, Auth::id(), (string) $tujuan));
    })->middleware(['throttle:60,1', 'auth.perpus'])->name('perpustakaan.kunjungan.process');

    // Download laporan hasil import siswa (PPDB)
    Route::get('/admin/import/download-laporan', function () {
        $reportKey = 'import_laporan_' . Auth::id();
        $results   = cache()->get($reportKey);

        if (empty($results)) {
            abort(404, 'Laporan tidak ditemukan atau sudah kedaluwarsa (maks. 30 menit).');
        }

        // Hapus dari cache setelah didownload
        cache()->forget($reportKey);

        $filename = 'laporan-import-siswa-' . now()->format('Ymd-His') . '.xlsx';
        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\SiswaImportLaporanExport($results),
            $filename
        );
    })->name('admin.import.download-laporan');

    // Route Download Template & Data Excel
    Route::get('/admin/siswa/download-template', function () {
        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\SiswaBaruTemplateExport,
            'template_siswa_baru.xlsx'
        );
    })->name('admin.siswa.download-template');

    Route::get('/admin/siswa/download-data', function (\Illuminate\Http\Request $request) {
        $classId = $request->query('class_id');
        if ($classId && $classId !== 'all') {
            $activeYearId = \App\Models\PengaturanSekolah::current()?->academic_year_id_active;
            $kelas = \App\Models\Kelas::find($classId);
            if ($kelas && $activeYearId) {
                $slug = \Illuminate\Support\Str::slug($kelas->name, '_');
                return \Maatwebsite\Excel\Facades\Excel::download(
                    new \App\Exports\SiswaUpdateDataByClassExport($kelas->id, $activeYearId),
                    "update_data_siswa_kelas_{$slug}.xlsx"
                );
            }
        }

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\SiswaUpdateDataExport,
            'update_data_siswa_semua_kelas.xlsx'
        );
    })->name('admin.siswa.download-data');

    Route::get('/admin/siswa/download-nohp', function (\Illuminate\Http\Request $request) {
        $classId = $request->query('class_id');
        if ($classId && $classId !== 'all') {
            $activeYearId = \App\Models\PengaturanSekolah::current()?->academic_year_id_active;
            $kelas = \App\Models\Kelas::find($classId);
            if ($kelas && $activeYearId) {
                $slug = \Illuminate\Support\Str::slug($kelas->name, '_');
                return \Maatwebsite\Excel\Facades\Excel::download(
                    new \App\Exports\SiswaUpdateNoHpByClassExport($kelas->id, $activeYearId),
                    "update_kontak_siswa_kelas_{$slug}.xlsx"
                );
            }
        }

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\SiswaUpdateNoHpExport,
            'update_kontak_siswa_semua_kelas.xlsx'
        );
    })->name('admin.siswa.download-nohp');

    Route::get('/admin/guru/download-template', function () {
        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\GuruTemplateExport,
            'template_guru.xlsx'
        );
    })->name('admin.guru.download-template');

    Route::get('/admin/kelas/download-template', function () {
        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\KelasTemplateExport,
            'template_kelas.xlsx'
        );
    })->name('admin.kelas.download-template');

    // Katalog Buku: Unduh PDF & Excel (dengan filter koleksi & mapel)
    Route::get('/admin/perpustakaan/katalog-buku/pdf', [\App\Http\Controllers\KatalogBukuController::class, 'downloadPdf'])
        ->name('perpustakaan.katalog-buku.pdf');
    Route::get('/admin/perpustakaan/katalog-buku/excel', [\App\Http\Controllers\KatalogBukuController::class, 'downloadExcel'])
        ->name('perpustakaan.katalog-buku.excel');

    // Inventaris Buku: Unduh PDF & Excel (dengan filter status)
    Route::get('/admin/perpustakaan/inventaris-buku/pdf', [\App\Http\Controllers\KatalogBukuController::class, 'downloadInventarisPdf'])
        ->name('perpustakaan.inventaris-buku.pdf');
    Route::get('/admin/perpustakaan/inventaris-buku/excel', [\App\Http\Controllers\KatalogBukuController::class, 'downloadInventarisExcel'])
        ->name('perpustakaan.inventaris-buku.excel');

    // Peminjaman Buku: Unduh PDF & Excel
    Route::get('/admin/perpustakaan/peminjaman-buku/pdf', [\App\Http\Controllers\KatalogBukuController::class, 'downloadPeminjamanPdf'])
        ->name('perpustakaan.peminjaman-buku.pdf');
    Route::get('/admin/perpustakaan/peminjaman-buku/excel', [\App\Http\Controllers\KatalogBukuController::class, 'downloadPeminjamanExcel'])
        ->name('perpustakaan.peminjaman-buku.excel');

    // Peminjaman Buku Paket: Unduh PDF & Excel
    Route::get('/admin/perpustakaan/peminjaman-paket/pdf', [\App\Http\Controllers\KatalogBukuController::class, 'downloadPeminjamanPaketPdf'])
        ->name('perpustakaan.peminjaman-paket.pdf');
    Route::get('/admin/perpustakaan/peminjaman-paket/excel', [\App\Http\Controllers\KatalogBukuController::class, 'downloadPeminjamanPaketExcel'])
        ->name('perpustakaan.peminjaman-paket.excel');

    // Kunjungan Perpustakaan: Unduh PDF & Excel
    Route::get('/admin/perpustakaan/kunjungan-perpustakaan/pdf', [\App\Http\Controllers\KatalogBukuController::class, 'downloadKunjunganPdf'])
        ->name('perpustakaan.kunjungan.pdf');
    Route::get('/admin/perpustakaan/kunjungan-perpustakaan/excel', [\App\Http\Controllers\KatalogBukuController::class, 'downloadKunjunganExcel'])
        ->name('perpustakaan.kunjungan.excel');
});


// Resolve dynamic slug for SPIKAP / Modul Aduan
$spikapSlug = 'spikap';
try {
    if (\Illuminate\Support\Facades\Schema::hasTable('spikap_notif_settings')) {
        $setting = \App\Models\SpikapNotifSetting::first();
        if ($setting) {
            $spikapSlug = $setting->getSlugUrl();
        }
    }
} catch (\Throwable $e) {
    $spikapSlug = 'spikap';
}
if (empty($spikapSlug)) {
    $spikapSlug = 'spikap';
}

// Cetak & Export Supervisi Guru Wali untuk Portal Akademik (tidak terikat middleware maintenance:guru / auth.wali)
Route::prefix('portal-akademik/guru-wali-supervisi')
    ->middleware('auth')
    ->name('akademik.guru-wali.')
    ->group(function () {
        Route::get('/cetak/individual/print', [\App\Http\Controllers\GuruWaliCetakController::class, 'cetakIndividual'])->name('cetak.individual.print');
        Route::get('/cetak/individual/pdf', [\App\Http\Controllers\GuruWaliCetakController::class, 'pdfIndividual'])->name('cetak.individual.pdf');
        Route::get('/cetak/individual/massal-print', [\App\Http\Controllers\GuruWaliCetakController::class, 'cetakIndividualMassal'])->name('cetak.individual.massal.print');
        Route::get('/cetak/individual/massal-pdf', [\App\Http\Controllers\GuruWaliCetakController::class, 'pdfIndividualMassal'])->name('cetak.individual.massal.pdf');
        Route::get('/cetak/kelompok/print', [\App\Http\Controllers\GuruWaliCetakController::class, 'cetakKelompok'])->name('cetak.kelompok.print');
        Route::get('/cetak/kelompok/pdf', [\App\Http\Controllers\GuruWaliCetakController::class, 'pdfKelompok'])->name('cetak.kelompok.pdf');
        Route::get('/export/excel', [\App\Http\Controllers\GuruWaliCetakController::class, 'excelRekap'])->name('export.excel');
    });

// Wali Kelas Routes (Portal Guru)
Route::prefix('portal-guru')->middleware('maintenance:guru')->group(function () use ($spikapSlug) {
    Route::redirect('/login', '/login')->name('portal-guru.login');

    // Route untuk semua Guru (tidak harus Wali Kelas)
    Route::middleware('auth')->group(function () {
        Route::get('/nilai', \App\Livewire\PortalGuru\DaftarNilai::class)->name('portal-guru.nilai');
        Route::get('/jurnal-mengajar', \App\Livewire\PortalGuru\JurnalMengajar\JurnalMengajarList::class)->name('portal-guru.jurnal-mengajar');
        Route::get('/jurnal-mengajar/tambah', \App\Livewire\PortalGuru\JurnalMengajar\JurnalMengajarForm::class)->name('portal-guru.jurnal-mengajar.create');
        Route::get('/jurnal-mengajar/{id}/edit', \App\Livewire\PortalGuru\JurnalMengajar\JurnalMengajarForm::class)->name('portal-guru.jurnal-mengajar.edit');
        Route::get('/jurnal-mengajar/cetak-pdf', [\App\Http\Controllers\JurnalMengajarCetakController::class, 'cetak'])->name('portal-guru.jurnal-mengajar.cetak');
        Route::get('/jurnal-mengajar/download-excel', [\App\Http\Controllers\JurnalMengajarCetakController::class, 'excel'])->name('portal-guru.jurnal-mengajar.excel');
        Route::get('/ekstrakurikuler/{slug?}', \App\Livewire\PortalGuru\Ekstrakurikuler\GuruEkstrakurikuler::class)->name('portal-guru.ekstrakurikuler');
    });

    Route::middleware('auth.wali')->group(function () {
        Route::get('/', \App\Livewire\GuruMainDashboard::class)->name('portal-guru.dashboard');
        Route::get('/akademik', WaliKelasDashboard::class)->name('portal-guru.akademik');
        Route::get('/sholat-dhuhur', \App\Livewire\PortalGuru\SholatDhuhur\WaliKelasSholatDhuhur::class)->name('portal-guru.sholat-dhuhur');
        Route::get('/sholat-dhuha', \App\Livewire\PortalGuru\SholatDhuha\WaliKelasSholatDhuha::class)->name('portal-guru.sholat-dhuha');
        Route::get('/perpustakaan', \App\Livewire\GuruPerpustakaan::class)->name('portal-guru.perpustakaan');
        Route::get('/siswa/{id}', \App\Livewire\WaliKelasStudentDetail::class)->name('portal-guru.student-detail');
        Route::get('/data-siswa', \App\Livewire\PortalGuru\DataSiswaList::class)->name('portal-guru.data-siswa');
        Route::get('/nilai-rapor', \App\Livewire\PortalGuru\WaliKelasNilaiRapor::class)->name('portal-guru.nilai-rapor');

        Route::get('/ijin-kehadiran', \App\Livewire\PortalGuru\IjinKehadiranList::class)->name('portal-guru.ijin');
        Route::get('/ijin-kehadiran/{id}', \App\Livewire\PortalGuru\IjinKehadiranDetail::class)->name('portal-guru.ijin.detail');
        Route::get('/profil', \App\Livewire\GuruProfil::class)->name('portal-guru.profil');
        Route::get('/ganti-password', ForceChangePassword::class)->name('portal-guru.ganti-password');

        // Guru Wali Routes (Permendikdasmen No. 11/2025)
        Route::prefix('guru-wali')->name('portal-guru.guru-wali.')->group(function () {
            Route::get('/kelompok', \App\Livewire\PortalGuru\GuruWali\KelompokSaya::class)->name('kelompok');
            Route::get('/jurnal', \App\Livewire\PortalGuru\GuruWali\JurnalList::class)->name('jurnal');
            Route::get('/jurnal/tambah', \App\Livewire\PortalGuru\GuruWali\JurnalForm::class)->name('jurnal.create');
            Route::get('/jurnal/kelompok', \App\Livewire\PortalGuru\GuruWali\JurnalKelompokForm::class)->name('jurnal.kelompok');
            Route::get('/jurnal/{id}/edit', \App\Livewire\PortalGuru\GuruWali\JurnalForm::class)->name('jurnal.edit');
            Route::get('/konsultasi', \App\Livewire\PortalGuru\GuruWali\KonsultasiList::class)->name('konsultasi');
            Route::get('/pemantauan', \App\Livewire\PortalGuru\GuruWali\PemantauanBulanan::class)->name('pemantauan');
            Route::get('/cetak', \App\Livewire\PortalGuru\GuruWali\CetakLaporanGuruWali::class)->name('cetak');
            Route::get('/cetak/individual/print', [\App\Http\Controllers\GuruWaliCetakController::class, 'cetakIndividual'])->name('cetak.individual.print');
            Route::get('/cetak/individual/pdf', [\App\Http\Controllers\GuruWaliCetakController::class, 'pdfIndividual'])->name('cetak.individual.pdf');
            Route::get('/cetak/individual/massal-print', [\App\Http\Controllers\GuruWaliCetakController::class, 'cetakIndividualMassal'])->name('cetak.individual.massal.print');
            Route::get('/cetak/individual/massal-pdf', [\App\Http\Controllers\GuruWaliCetakController::class, 'pdfIndividualMassal'])->name('cetak.individual.massal.pdf');
            Route::get('/cetak/kelompok/print', [\App\Http\Controllers\GuruWaliCetakController::class, 'cetakKelompok'])->name('cetak.kelompok.print');
            Route::get('/cetak/kelompok/pdf', [\App\Http\Controllers\GuruWaliCetakController::class, 'pdfKelompok'])->name('cetak.kelompok.pdf');

            // Dasbor Analitik (Command Center)
            Route::get('/analitik', \App\Livewire\PortalGuru\GuruWali\DashboardAnalitik::class)->name('analitik');
        });

        // Bimbingan & Konseling (Guru BK) Routes
        Route::prefix('bk')->name('portal-guru.bk.')->group(function () {
            Route::get('/rujukan', \App\Livewire\PortalGuru\Bk\RujukanKasusList::class)->name('rujukan');
            Route::get('/konseling', \App\Livewire\PortalGuru\Bk\KonselingList::class)->name('konseling');
            Route::get('/konseling/tambah', \App\Livewire\PortalGuru\Bk\KonselingForm::class)->name('konseling.create');
            Route::get('/konseling/{id}/edit', \App\Livewire\PortalGuru\Bk\KonselingForm::class)->name('konseling.edit');
            Route::get('/siswa-binaan', \App\Livewire\PortalGuru\Bk\SiswaBinaanList::class)->name('siswa-binaan');
        });

        Route::post('/logout', function () {
            Auth::guard('web')->logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();
            return redirect('/');
        })->name('portal-guru.logout');
    });

    // SPIKAP Guru Routes (Dijaga oleh middleware khusus auth.spikap-guru)
    Route::middleware('auth.spikap-guru')->group(function () use ($spikapSlug) {
        Route::get("/{$spikapSlug}", \App\Livewire\PortalGuru\SpikapInbox::class)->name('portal-guru.spikap');
        Route::get("/{$spikapSlug}/analitik", \App\Livewire\PortalGuru\SpikapAnalitik::class)->name('portal-guru.spikap.analitik');
        Route::get("/{$spikapSlug}/{id}", \App\Livewire\PortalGuru\SpikapDetail::class)->name('portal-guru.spikap.detail');

        // Fallback auto-redirect jika slug bukan 'spikap' (mencegah broken link lama)
        if ($spikapSlug !== 'spikap') {
            Route::get('/spikap', fn() => redirect()->route('portal-guru.spikap'));
            Route::get('/spikap/analitik', fn() => redirect()->route('portal-guru.spikap.analitik'));
            Route::get('/spikap/{id}', fn($id) => redirect()->route('portal-guru.spikap.detail', $id));
        }
    });
});

// Siswa Routes (Portal Siswa)
Route::prefix('portal-siswa')->middleware('maintenance:siswa')->group(function () use ($spikapSlug) {
    Route::redirect('/login', '/login')->name('portal-siswa.login');

    Route::middleware('auth.siswa')->group(function () use ($spikapSlug) {
        Route::get('/', \App\Livewire\SiswaMainDashboard::class)->name('portal-siswa.dashboard');
        Route::get('/akademik', SiswaDashboard::class)->name('portal-siswa.akademik');
        Route::get('/sholat-dhuhur', \App\Livewire\PortalSiswa\SiswaSholatDhuhur::class)->name('portal-siswa.sholat-dhuhur');
        Route::get('/sholat-dhuha', \App\Livewire\PortalSiswa\SiswaSholatDhuha::class)->name('portal-siswa.sholat-dhuha');
        Route::get('/jurnal-kbm', \App\Livewire\PortalSiswa\SiswaJurnalKbm::class)->name('portal-siswa.jurnal-kbm');
        Route::get('/ekstrakurikuler/{slug?}', \App\Livewire\PortalSiswa\SiswaEkstrakurikuler::class)->name('portal-siswa.ekstrakurikuler');
        Route::get('/profil', SiswaProfil::class)->name('portal-siswa.profil');
        Route::get('/ganti-password', ForceChangePassword::class)->name('portal-siswa.ganti-password');
        Route::get('/perpustakaan', \App\Livewire\SiswaPerpustakaan::class)->name('portal-siswa.perpustakaan');
        Route::get('/cetak-kartu', [\App\Http\Controllers\SiswaCetakController::class, 'cetakKartuMandiri'])->name('portal-siswa.cetak-kartu');

        Route::get('/ijin-kehadiran', \App\Livewire\PortalSiswa\IjinKehadiranList::class)->name('portal-siswa.ijin');
        Route::get('/ijin-kehadiran/form/{id?}', \App\Livewire\PortalSiswa\IjinKehadiranForm::class)->name('portal-siswa.ijin.form');

        // SPIKAP — Anti-Perundungan / Modul Aduan Siswa
        Route::get("/{$spikapSlug}", \App\Livewire\PortalSiswa\SpikapLaporanList::class)->name('portal-siswa.spikap');
        Route::get("/{$spikapSlug}/form", \App\Livewire\PortalSiswa\SpikapLaporanForm::class)->name('portal-siswa.spikap.form');

        // Konsultasi & Bimbingan Guru Wali (Permendikdasmen No. 11/2025)
        Route::get('/konsultasi-guru-wali', \App\Livewire\PortalSiswa\KonsultasiGuruWaliList::class)->name('portal-siswa.guru-wali');
        Route::get('/nilai', \App\Livewire\PortalSiswa\SiswaNilai::class)->name('portal-siswa.nilai');
        Route::get('/nilai-rapor', \App\Livewire\PortalSiswa\SiswaNilaiRapor::class)->name('portal-siswa.nilai-rapor');

        // Fallback auto-redirect jika slug bukan 'spikap' (mencegah broken link lama)
        if ($spikapSlug !== 'spikap') {
            Route::get('/spikap', fn() => redirect()->route('portal-siswa.spikap'));
            Route::get('/spikap/form', fn() => redirect()->route('portal-siswa.spikap.form'));
        }


        Route::post('/logout', function () {
            Auth::guard('web')->logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();
            return redirect('/');
        })->name('portal-siswa.logout');
    });
});

// SPIKAP Lampiran Routes (Akses file bukti dengan proteksi auth & authorization)
Route::middleware('auth')->prefix('spikap/lampiran')->name('spikap.lampiran.')->group(function () {
    Route::get('/{lampiran}', [\App\Http\Controllers\SpikapLampiranController::class, 'show'])->name('show');
    Route::get('/{lampiran}/download', [\App\Http\Controllers\SpikapLampiranController::class, 'download'])->name('download');
});

// Portal Web Sekolah Routes
Route::prefix('portal-web')->group(function () {
    Route::redirect('/login', '/login')->name('portal-web.login');

    Route::middleware('auth.web')->group(function () {
        Route::get('/', \App\Livewire\PortalWeb\Dashboard::class)->name('portal-web.dashboard');
        Route::get('/artikel', \App\Livewire\PortalWeb\Artikel::class)->name('portal-web.artikel');
        Route::get('/akademik', \App\Livewire\PortalWeb\HalamanAkademik::class)->name('portal-web.akademik');
        Route::get('/microsite', \App\Livewire\PortalWeb\Microsite::class)->name('portal-web.microsite');
        Route::get('/prestasi', \App\Livewire\PortalWeb\Prestasi::class)->name('portal-web.prestasi');
        Route::get('/galeri', \App\Livewire\PortalWeb\Galeri::class)->name('portal-web.galeri');
        Route::get('/alumni', \App\Livewire\PortalWeb\Alumni::class)->name('portal-web.alumni');
        Route::get('/alumni/jenjang', \App\Livewire\PortalWeb\AlumniJenjang::class)->name('portal-web.alumni.jenjang');
        Route::redirect('/alumni/pengaturan', '/portal-sistem/pengaturan-tracer-alumni')->name('portal-web.alumni.pengaturan');
        Route::get('/akses-cepat', \App\Livewire\PortalWeb\AksesCepat::class)->name('portal-web.akses-cepat');
        Route::get('/menu-aplikasi', \App\Livewire\PortalWeb\MenuAplikasi::class)->name('portal-web.menu-aplikasi');
        Route::get('/sarpras', \App\Livewire\PortalWeb\Sarpras::class)->name('portal-web.sarpras');
        Route::get('/pilar-keunggulan', \App\Livewire\PortalWeb\PilarKeunggulan::class)->name('portal-web.pilar-keunggulan');
        Route::get('/statistik', \App\Livewire\PortalWeb\Statistik::class)->name('portal-web.statistik');
        Route::get('/pengaturan', \App\Livewire\PortalWeb\Pengaturan::class)->name('portal-web.pengaturan');

        Route::prefix('pelayanan')->name('portal-web.pelayanan.')->group(function () {
            Route::get('/data', \App\Livewire\PortalWeb\PengaduanData::class)->name('data');
            Route::get('/kategori', \App\Livewire\PortalWeb\PengaduanKategori::class)->name('kategori');
            Route::get('/halaman', \App\Livewire\PortalWeb\HalamanLayanan::class)->name('halaman');
            Route::get('/faq', \App\Livewire\PortalWeb\FaqSetting::class)->name('faq');
            Route::redirect('/pengaturan', '/portal-sistem/pengaturan-layanan-publik')->name('pengaturan');
        });

        Route::post('/logout', function () {
            Auth::guard('web')->logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();
            return redirect('/');
        })->name('portal-web.logout');
    });
});

// Portal Setup & Instalasi Routes
Route::prefix('portal-setup')->group(function () {
    Route::redirect('/login', '/login')->name('portal-setup.login');

    Route::middleware('auth.setup')->group(function () {
        Route::get('/', \App\Livewire\PortalSetup\Dashboard::class)->name('portal-setup.dashboard');
        Route::get('/dasar', \App\Livewire\PortalSetup\SetupDasar::class)->name('portal-setup.dasar');
        Route::get('/jabatan', \App\Livewire\PortalSetup\MasterJabatan::class)->name('portal-setup.jabatan');
        Route::get('/mapel', \App\Livewire\PortalSetup\MasterMapel::class)->name('portal-setup.mapel');

        Route::post('/logout', function () {
            Auth::guard('web')->logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();
            return redirect('/');
        })->name('portal-setup.logout');
    });
});

// Petugas Perpustakaan Routes (Portal Perpustakaan)
Route::prefix('portal-perpustakaan')->middleware('maintenance:perpustakaan')->group(function () {
    Route::redirect('/login', '/login')->name('portal-perpustakaan.login');

    Route::middleware('auth.perpus')->group(function () {
        Route::get('/', \App\Livewire\PetugasPerpusDashboard::class)->name('portal-perpustakaan.dashboard');
        Route::get('/buku', \App\Livewire\PetugasPerpusBuku::class)->name('portal-perpustakaan.buku');
        Route::get('/riwayat-hapus-buku', \App\Livewire\PortalPerpustakaan\RiwayatHapusBuku::class)->name('portal-perpustakaan.riwayat-hapus-buku');
        Route::get('/inventaris', \App\Livewire\PetugasPerpusInventaris::class)->name('portal-perpustakaan.inventaris');
        Route::get('/sirkulasi', \App\Livewire\PetugasPerpusSirkulasi::class)->name('portal-perpustakaan.sirkulasi');
        Route::get('/peminjaman', \App\Livewire\PetugasPerpusPeminjaman::class)->name('portal-perpustakaan.peminjaman');
        Route::get('/peminjaman-paket', \App\Livewire\PetugasPerpusPeminjamanPaket::class)->name('portal-perpustakaan.peminjaman-paket');
        Route::get('/peminjaman-paket/tambah', \App\Livewire\PetugasPerpusSirkulasiPaket::class)->name('portal-perpustakaan.peminjaman-paket.tambah');
        Route::post('/peminjaman-paket/process', function (\Illuminate\Http\Request $request, \App\Actions\ProcessSirkulasiPaketAction $action) {
            return response()->json($action->execute($request->all(), Auth::id()));
        })->name('portal-perpustakaan.peminjaman-paket.process');
        Route::get('/kunjungan', \App\Livewire\PetugasPerpusKunjungan::class)->name('portal-perpustakaan.kunjungan');
        Route::get('/cetak-kartu', \App\Livewire\PortalPresensi\CetakKartuSiswa::class)->name('portal-perpustakaan.cetak-kartu');
        Route::get('/klasifikasi-ddc', \App\Livewire\PortalPerpustakaan\KlasifikasiDdc::class)->name('portal-perpustakaan.klasifikasi-ddc');
        Route::get('/ganti-password', ForceChangePassword::class)->name('portal-perpustakaan.ganti-password');

        // Kiosk Sirkulasi (Mode Layar Penuh)
        Route::get('/sirkulasi-kiosk', \App\Livewire\SirkulasiKiosk::class)->name('portal-perpustakaan.sirkulasi-kiosk');
        Route::post('/sirkulasi-kiosk/process', function (\Illuminate\Http\Request $request, \App\Actions\ProcessSirkulasiAction $action) {
            return response()->json($action->execute($request->all(), Auth::id()));
        })->name('portal-perpustakaan.sirkulasi-kiosk.process');

        Route::post('/logout', function () {
            Auth::guard('web')->logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();
            return redirect('/');
        })->name('portal-perpustakaan.logout');
    });
});

/*
|--------------------------------------------------------------------------
| Routes Publik: Konfirmasi Ijin Siswa via WhatsApp
|--------------------------------------------------------------------------
| Tidak memerlukan autentikasi. Dilindungi dengan:
| - Token 8 karakter Base62 (regex constraint)
| - Throttle 20 request/menit
| - Single-use guard (update atomik di controller)
| - URL media memakai Temporary Signed Route (expired 6 jam)
*/
Route::middleware('throttle:20,1')->group(function () {
    Route::get('/ijin-approval/{token}', [\App\Http\Controllers\LeaveRequestApprovalController::class, 'show'])
        ->name('ijin.approval.show')
        ->where('token', '[A-Za-z0-9]{8}');

    Route::post('/ijin-approval/{token}/action', [\App\Http\Controllers\LeaveRequestApprovalController::class, 'action'])
        ->name('ijin.approval.action')
        ->where('token', '[A-Za-z0-9]{8}');
});

Route::get('/ijin-media/{leaveRequestId}/{index}', [\App\Http\Controllers\LeaveRequestApprovalController::class, 'media'])
    ->name('ijin.media')
    ->middleware('signed')
    ->where(['leaveRequestId' => '[0-9a-f\-]{36}', 'index' => '[0-9]+']);

