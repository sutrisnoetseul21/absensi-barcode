<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Mobile\SchoolInfoController;
use App\Http\Controllers\Api\Mobile\AuthController;
use App\Http\Controllers\Api\Mobile\GuruPresensiController;
use App\Http\Controllers\Api\Mobile\GuruSholatDhuhurController;
use App\Http\Controllers\Api\Mobile\GuruSholatDhuhaController;
use App\Http\Controllers\Api\Mobile\GuruEkstrakurikulerController;
use App\Http\Controllers\Api\Mobile\GuruJurnalMengajarController;
use App\Http\Controllers\Api\Mobile\GuruIjinKehadiranController;
use App\Http\Controllers\Api\Mobile\GuruWali\GuruWaliDashboardController;
use App\Http\Controllers\Api\Mobile\GuruWali\GuruWaliJurnalController;
use App\Http\Controllers\Api\Mobile\GuruWali\GuruWaliKonsultasiController;
use App\Http\Controllers\Api\Mobile\GuruWali\GuruWaliLaporanController;
use App\Http\Controllers\Api\Mobile\DataSiswa\DataSiswaListController;
use App\Http\Controllers\Api\Mobile\DataSiswa\DataSiswaEditController;
use App\Http\Controllers\Api\Mobile\DataSiswa\DataSiswaCetakController;
use App\Http\Controllers\Api\Mobile\DataSiswa\DataSiswaProfileChangeController;
use App\Http\Controllers\Api\Mobile\Spikap\SpikapInboxController;
use App\Http\Controllers\Api\Mobile\Spikap\SpikapDetailController;
use App\Http\Controllers\Api\Mobile\Spikap\SpikapAnalitikController;
use App\Http\Controllers\Api\Mobile\Perpustakaan\PerpustakaanKatalogController;
use App\Http\Controllers\Api\Mobile\Perpustakaan\PerpustakaanPeminjamanController;
use App\Http\Controllers\Api\Mobile\Perpustakaan\PerpustakaanKunjunganController;
use App\Http\Controllers\Api\Mobile\Perpustakaan\PerpustakaanSiswaController;
use App\Http\Controllers\Api\Mobile\GuruProfilController;
use App\Http\Controllers\Api\Mobile\Siswa\SiswaDashboardController;
use App\Http\Controllers\Api\Mobile\Siswa\SiswaIjinKehadiranController;
use App\Http\Controllers\Api\Mobile\Siswa\SiswaGuruWaliController;
use App\Http\Controllers\Api\Mobile\Siswa\SiswaSpikapController;
use App\Http\Controllers\Api\Mobile\Siswa\SiswaPerpustakaanController;
use App\Http\Controllers\Api\Mobile\Siswa\SiswaKartuController;
use App\Http\Controllers\Api\Mobile\Siswa\SiswaProfilController;
use App\Http\Controllers\Api\DapodikBridgeController;
use App\Http\Controllers\Api\DirektoriLookupApiController;
use App\Http\Controllers\Api\PostingApiController;
use App\Http\Controllers\Api\ProfilApiController;
use App\Http\Controllers\Api\SetupApiController;
use App\Http\Controllers\Api\WebComponentApiController;
use App\Http\Controllers\Api\WebPageApiController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Mobile API Gateway (v1)
Route::prefix('v1')->group(function () {
    // 1. Informasi Identitas Sekolah (Publik, Dinamis dari tabel school_settings)
    Route::get('/school-info', [SchoolInfoController::class, 'index']);
    Route::get('/school-logo', [SchoolInfoController::class, 'logo']);

    // 2. Otentikasi Terpadu (Unified Login: NISN / NIP / Email) dengan Rate Limiting
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    // 2B. Endpoint Berkas & Ekspor dengan Temporary Signed URL (tanpa Bearer token di URL)
    Route::middleware(['signed', 'throttle:60,1'])->group(function () {
        Route::get('/guru/ijin-kehadiran/file-stream', [GuruIjinKehadiranController::class, 'streamFile'])
            ->name('api.mobile.ijin.file-stream');
        Route::get('/guru/spikap/lampiran/{id}', [SpikapDetailController::class, 'lampiran'])
            ->name('api.mobile.guru.spikap.lampiran');
        Route::get('/siswa/spikap/lampiran/{id}', [SiswaSpikapController::class, 'streamLampiran'])
            ->name('api.mobile.siswa.spikap.lampiran');
        Route::get('/siswa/spikap/lampiran/{id}/download', [SiswaSpikapController::class, 'downloadLampiran'])
            ->name('api.mobile.siswa.spikap.lampiran.download');
        Route::get('/guru/presensi/export-signed', [GuruPresensiController::class, 'exportReport'])
            ->name('api.mobile.guru.presensi.export-signed');
        Route::get('/guru/jurnal-mengajar/export-signed', [GuruJurnalMengajarController::class, 'export'])
            ->name('api.mobile.guru.jurnal.export-signed');
        Route::get('/guru/sholat-dhuhur/export-signed', [GuruSholatDhuhurController::class, 'exportReport'])
            ->name('api.mobile.guru.sholat-dhuhur.export-signed');
    });

    // 3. Modul Portal Guru (Wajib Sanctum Token + Role Guru/Admin)
    Route::prefix('guru')->middleware(['auth:sanctum', 'auth.mobile-guru', 'throttle:120,1'])->group(function () {
        Route::get('/dashboard-summary', [GuruPresensiController::class, 'dashboardSummary']);

        // Menu 1: Presensi Kelas (/portal-guru/akademik)
        Route::get('/presensi/dashboard', [GuruPresensiController::class, 'dashboard']);
        Route::get('/presensi/manual-input', [GuruPresensiController::class, 'getManualInput']);
        Route::post('/presensi/manual-input', [GuruPresensiController::class, 'saveManualInput']);
        Route::post('/presensi/send-wa', [GuruPresensiController::class, 'sendWaDirect']);
        Route::get('/presensi/export', [GuruPresensiController::class, 'exportReport']);
        Route::post('/presensi/export-link', [GuruPresensiController::class, 'exportLink']);
        Route::get('/presensi/student/{id}', [GuruPresensiController::class, 'studentDetail']);

        // Menu 2: Presensi Sholat Dhuhur (/portal-guru/sholat-dhuhur)
        Route::get('/sholat-dhuhur/dashboard', [GuruSholatDhuhurController::class, 'dashboard']);
        Route::get('/sholat-dhuhur/manual-input', [GuruSholatDhuhurController::class, 'getManualInput']);
        Route::post('/sholat-dhuhur/manual-input', [GuruSholatDhuhurController::class, 'saveManualInput']);
        Route::post('/sholat-dhuhur/sync-morning', [GuruSholatDhuhurController::class, 'syncFromMorning']);
        Route::post('/sholat-dhuhur/send-wa', [GuruSholatDhuhurController::class, 'sendWaDirect']);
        Route::get('/sholat-dhuhur/export', [GuruSholatDhuhurController::class, 'exportReport']);
        Route::post('/sholat-dhuhur/export-link', [GuruSholatDhuhurController::class, 'exportLink']);

        // Menu 2B: Presensi Sholat Dhuha (/portal-guru/sholat-dhuha)
        Route::get('/sholat-dhuha/dashboard', [GuruSholatDhuhaController::class, 'dashboard']);
        Route::get('/sholat-dhuha/manual-input', [GuruSholatDhuhaController::class, 'getManualInput']);
        Route::post('/sholat-dhuha/manual-input', [GuruSholatDhuhaController::class, 'saveManualInput']);
        Route::post('/sholat-dhuha/sync-morning', [GuruSholatDhuhaController::class, 'syncFromMorning']);
        Route::post('/sholat-dhuha/send-wa', [GuruSholatDhuhaController::class, 'sendWaDirect']);
        Route::get('/sholat-dhuha/export', [GuruSholatDhuhaController::class, 'exportReport']);

        // Menu 2C: Presensi Ekstrakurikuler Pembina (/portal-guru/ekstrakurikuler)
        Route::prefix('ekstrakurikuler')->group(function () {
            Route::get('/dashboard', [GuruEkstrakurikulerController::class, 'dashboard']);
            Route::post('/pertemuan', [GuruEkstrakurikulerController::class, 'createPertemuan']);
            Route::get('/pertemuan/{pertemuanId}', [GuruEkstrakurikulerController::class, 'showPertemuan']);
            Route::post('/pertemuan/{pertemuanId}/presensi', [GuruEkstrakurikulerController::class, 'savePresensi']);
            Route::delete('/pertemuan/{pertemuanId}', [GuruEkstrakurikulerController::class, 'deletePertemuan']);
        });

        // Menu 3: Jurnal Mengajar (/portal-guru/jurnal-mengajar)
        Route::get('/jurnal-mengajar', [GuruJurnalMengajarController::class, 'index']);
        Route::get('/jurnal-mengajar/form-options', [GuruJurnalMengajarController::class, 'formOptions']);
        Route::get('/jurnal-mengajar/students', [GuruJurnalMengajarController::class, 'students']);
        Route::get('/jurnal-mengajar/export', [GuruJurnalMengajarController::class, 'export']);
        Route::post('/jurnal-mengajar/export-link', [GuruJurnalMengajarController::class, 'exportLink']);
        Route::post('/jurnal-mengajar', [GuruJurnalMengajarController::class, 'store']);
        Route::get('/jurnal-mengajar/{id}', [GuruJurnalMengajarController::class, 'show']);
        Route::put('/jurnal-mengajar/{id}', [GuruJurnalMengajarController::class, 'update']);
        Route::delete('/jurnal-mengajar/{id}', [GuruJurnalMengajarController::class, 'destroy']);

        // Menu 4: Persetujuan Ijin (/portal-guru/ijin-kehadiran)
        Route::get('/ijin-kehadiran', [GuruIjinKehadiranController::class, 'index']);
        Route::get('/ijin-kehadiran/notification-check', [GuruIjinKehadiranController::class, 'notificationCheck']);
        Route::get('/ijin-kehadiran/{id}', [GuruIjinKehadiranController::class, 'show']);
        Route::post('/ijin-kehadiran/{id}/approve', [GuruIjinKehadiranController::class, 'approve']);
        Route::post('/ijin-kehadiran/{id}/reject', [GuruIjinKehadiranController::class, 'reject']);
        Route::post('/ijin-kehadiran/{id}/reset', [GuruIjinKehadiranController::class, 'reset']);

        // Menu 5: Guru Wali (SI-WALI) (/portal-guru/guru-wali/*)
        Route::prefix('guru-wali')->group(function () {
            // 1. Dashboard & Siswa Asuh
            Route::get('/dashboard', [GuruWaliDashboardController::class, 'dashboard']);

            // 2. Jurnal Bimbingan
            Route::get('/jurnal', [GuruWaliJurnalController::class, 'index']);
            Route::post('/jurnal/individual', [GuruWaliJurnalController::class, 'storeIndividual']);
            Route::post('/jurnal/klasikal', [GuruWaliJurnalController::class, 'storeKlasikal']);
            Route::get('/jurnal/{id}', [GuruWaliJurnalController::class, 'show']);
            Route::put('/jurnal/{id}', [GuruWaliJurnalController::class, 'update']);
            Route::delete('/jurnal/{id}', [GuruWaliJurnalController::class, 'destroy']);
            Route::post('/jurnal/{id}/rujuk-bk', [GuruWaliJurnalController::class, 'rujukBk']);

            // 3. Ruang Aman Cerita / Konsultasi
            Route::get('/konsultasi', [GuruWaliKonsultasiController::class, 'index']);
            Route::get('/konsultasi/{id}', [GuruWaliKonsultasiController::class, 'show']);
            Route::post('/konsultasi/{id}/pesan', [GuruWaliKonsultasiController::class, 'kirimPesan']);
            Route::post('/konsultasi/{id}/jadwalkan', [GuruWaliKonsultasiController::class, 'jadwalkan']);
            Route::post('/konsultasi/{id}/balas', [GuruWaliKonsultasiController::class, 'balas']);
            Route::post('/konsultasi/{id}/tolak', [GuruWaliKonsultasiController::class, 'tolak']);
            Route::post('/konsultasi/{id}/konversi-jurnal', [GuruWaliKonsultasiController::class, 'konversiJurnal']);

            // 4. Pemantauan & Cetak Laporan
            Route::get('/pemantauan', [GuruWaliLaporanController::class, 'pemantauan']);
            Route::get('/cetak/pdf', [GuruWaliLaporanController::class, 'cetakPdf']);
        });

        // Menu 6: Data Siswa (/portal-guru/data-siswa)
        Route::prefix('data-siswa')->group(function () {
            Route::get('/options', [DataSiswaListController::class, 'options']);
            Route::get('/students', [DataSiswaListController::class, 'students']);
            Route::get('/student/{id}', [DataSiswaEditController::class, 'detail']);
            Route::put('/student/{id}/biodata', [DataSiswaEditController::class, 'updateBiodata']);
            Route::patch('/student/{id}/no-hp', [DataSiswaEditController::class, 'updateNoHp']);
            Route::post('/student/{id}/ganti-password', [DataSiswaEditController::class, 'gantiPassword']);
            Route::post('/student/{id}/upload-foto', [DataSiswaEditController::class, 'uploadFoto']);
            Route::get('/student/{id}/cetak-kartu', [DataSiswaCetakController::class, 'cetakKartu']);
            Route::get('/student/{id}/cetak-biodata', [DataSiswaCetakController::class, 'cetakBiodata']);
            Route::get('/cetak-kartu-massal', [DataSiswaCetakController::class, 'cetakKartuMassal']);
            Route::get('/cetak-biodata-massal', [DataSiswaCetakController::class, 'cetakBiodataMassal']);

            // Review Perubahan Profil Siswa (Alamat & No. HP)
            Route::get('/change-requests', [DataSiswaProfileChangeController::class, 'index']);
            Route::post('/change-requests/{id}/approve', [DataSiswaProfileChangeController::class, 'approve']);
            Route::post('/change-requests/{id}/reject', [DataSiswaProfileChangeController::class, 'reject']);
        });

        // Menu 7: SPIKAP (/portal-guru/spikap) - Proteksi Khusus BK, Wali Kelas, dan Kepala Sekolah
        Route::prefix('spikap')->group(function () {
            Route::get('/check-access', [SpikapInboxController::class, 'checkAccess']);
            Route::get('/inbox', [SpikapInboxController::class, 'inbox']);
            Route::get('/laporan/{id}', [SpikapDetailController::class, 'detail']);
            Route::post('/laporan/{id}/status', [SpikapDetailController::class, 'updateStatus']);
            Route::get('/analitik', [SpikapAnalitikController::class, 'analitik']);
        });

        // Menu 8: Perpustakaan (/portal-guru/perpustakaan)
        Route::prefix('perpustakaan')->group(function () {
            Route::get('/summary', [PerpustakaanKatalogController::class, 'summary']);
            Route::get('/kategori', [PerpustakaanKatalogController::class, 'kategori']);
            Route::get('/katalog', [PerpustakaanKatalogController::class, 'katalog']);
            Route::get('/katalog/{id}', [PerpustakaanKatalogController::class, 'detail']);

            Route::get('/pinjaman-saya', [PerpustakaanPeminjamanController::class, 'pinjamanSaya']);
            Route::get('/riwayat-pinjaman', [PerpustakaanPeminjamanController::class, 'riwayatPinjaman']);

            Route::get('/kunjungan-saya', [PerpustakaanKunjunganController::class, 'kunjunganSaya']);

            Route::get('/kelas-ampu', [PerpustakaanSiswaController::class, 'kelasAmpu']);
            Route::get('/pinjaman-siswa', [PerpustakaanSiswaController::class, 'pinjamanSiswa']);
        });

        // Menu 9: Profil Saya (/portal-guru/profil)
        Route::prefix('profil')->group(function () {
            Route::get('/', [GuruProfilController::class, 'getProfile']);
            Route::post('/kontak', [GuruProfilController::class, 'updateContact']);
            Route::post('/foto', [GuruProfilController::class, 'updatePhoto']);
            Route::delete('/foto', [GuruProfilController::class, 'removePhoto']);
            Route::post('/password', [GuruProfilController::class, 'updatePassword']);
        });
    });

    // 4. Modul Portal Siswa (Wajib Sanctum Token + Role Siswa)
    Route::prefix('siswa')->middleware(['auth:sanctum', 'auth.mobile-siswa', 'throttle:120,1'])->group(function () {
        // Menu 1: Dashboard & Presensi / Kalender Akademik & Sholat Dhuhur
        Route::get('/dashboard-summary', [SiswaDashboardController::class, 'dashboardSummary']);
        Route::get('/akademik/dashboard', [SiswaDashboardController::class, 'akademikDashboard']);
        Route::get('/sholat-dhuhur/dashboard', [SiswaDashboardController::class, 'sholatDhuhurDashboard']);
        Route::get('/sholat-dhuha/dashboard', [SiswaDashboardController::class, 'sholatDhuhaDashboard']);
        Route::get('/presensi-kbm/dashboard', [SiswaDashboardController::class, 'presensiKbmDashboard']);
        Route::get('/ekstrakurikuler/dashboard', [SiswaDashboardController::class, 'ekstrakurikulerDashboard']);

        // Menu 2: Pengajuan Ijin Kehadiran
        Route::prefix('ijin-kehadiran')->group(function () {
            Route::get('/', [SiswaIjinKehadiranController::class, 'index']);
            Route::get('/check-holidays', [SiswaIjinKehadiranController::class, 'checkHolidays']);
            Route::post('/', [SiswaIjinKehadiranController::class, 'store']);
            Route::get('/{id}', [SiswaIjinKehadiranController::class, 'show']);
            Route::delete('/{id}', [SiswaIjinKehadiranController::class, 'destroy']);
        });

        // Menu 3: Guru Wali (SI-WALI)
        Route::prefix('guru-wali')->group(function () {
            Route::get('/dashboard', [SiswaGuruWaliController::class, 'dashboard']);
            Route::get('/konsultasi', [SiswaGuruWaliController::class, 'konsultasi']);
            Route::post('/konsultasi', [SiswaGuruWaliController::class, 'store']);
            Route::get('/konsultasi/{id}', [SiswaGuruWaliController::class, 'show']);
            Route::post('/konsultasi/{id}/pesan', [SiswaGuruWaliController::class, 'storePesan']);
            Route::delete('/konsultasi/{id}', [SiswaGuruWaliController::class, 'destroy']);
            Route::post('/konsultasi/{id}/feedback', [SiswaGuruWaliController::class, 'storeFeedback']);
            Route::get('/pendampingan-klasikal', [SiswaGuruWaliController::class, 'pendampinganKlasikal']);
        });

        // Menu 4: SPIKAP (Anti-Perundungan & Karakter)
        Route::prefix('spikap')->group(function () {
            Route::get('/dashboard', [SiswaSpikapController::class, 'dashboard']);
            Route::get('/laporan', [SiswaSpikapController::class, 'index']);
            Route::post('/laporan', [SiswaSpikapController::class, 'store']);
            Route::get('/laporan/{id}', [SiswaSpikapController::class, 'show']);
        });

        // Menu 5: Perpustakaan Siswa (Pinjaman Aktif, Riwayat, & Kunjungan)
        Route::prefix('perpustakaan')->group(function () {
            Route::get('/summary', [SiswaPerpustakaanController::class, 'summary']);
            Route::get('/pinjaman-aktif', [SiswaPerpustakaanController::class, 'pinjamanAktif']);
            Route::get('/riwayat-pinjam', [SiswaPerpustakaanController::class, 'riwayatPinjam']);
            Route::get('/riwayat-kunjungan', [SiswaPerpustakaanController::class, 'riwayatKunjungan']);
        });

        // Menu 6: Kartu Pelajar Digital & Unduh PDF
        Route::prefix('kartu')->group(function () {
            Route::get('/digital-info', [SiswaKartuController::class, 'digitalInfo']);
            Route::get('/download-pdf', [SiswaKartuController::class, 'downloadPdf']);
            Route::get('/biodata-pdf', [SiswaKartuController::class, 'biodataPdf']);
        });

        // Menu 7: Profil Saya & Akun Pelajar
        Route::prefix('profil')->group(function () {
            Route::get('/info', [SiswaProfilController::class, 'info']);
            Route::post('/update-kontak', [SiswaProfilController::class, 'updateKontak']);
            Route::post('/update-foto', [SiswaProfilController::class, 'updateFoto']);
            Route::delete('/hapus-foto', [SiswaProfilController::class, 'hapusFoto']);
            Route::post('/update-password', [SiswaProfilController::class, 'updatePassword']);
        });
    });

    // 5. Endpoint Terproteksi & Autentikasi Tambahan
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
    });

    // 6. Notifikasi & FCM Token (Sanctum + Fallback Token sesi lama, konsisten dengan menu mobile lain)
    Route::middleware('auth.mobile')->group(function () {
        Route::post('/auth/fcm-token', [AuthController::class, 'registerFcmToken']);
        Route::delete('/auth/fcm-token', [AuthController::class, 'deleteFcmToken']);

        // Notifikasi & Inbox
        Route::get('/notifications', [\App\Http\Controllers\Api\Mobile\NotificationInboxController::class, 'index']);
        Route::post('/notifications/{id}/read', [\App\Http\Controllers\Api\Mobile\NotificationInboxController::class, 'markAsRead']);
        Route::post('/notifications/read-all', [\App\Http\Controllers\Api\Mobile\NotificationInboxController::class, 'markAllAsRead']);
    });
});

// External Posting API (Muse Auto-Post: berita, pengumuman, prestasi, galeri — Tahap 0 & Tahap 2)
Route::prefix('posts')
    ->middleware(['auth.posting-api', 'throttle:30,1'])
    ->group(function () {
        Route::get('/ping', [PostingApiController::class, 'ping'])->name('api.posts.ping');
        Route::get('/', [PostingApiController::class, 'index'])->name('api.posts.index');
        Route::post('/', [PostingApiController::class, 'store'])->name('api.posts.store');
        Route::get('/{id}', [PostingApiController::class, 'show'])->name('api.posts.show');
        Route::match(['put', 'patch', 'post'], '/{id}', [PostingApiController::class, 'update'])->name('api.posts.update');
        Route::delete('/{id}', [PostingApiController::class, 'destroy'])->name('api.posts.destroy');
    });

// External Profil & Pengaturan Web API (Tahap 1 — Muse)
Route::prefix('profil')
    ->middleware(['auth.posting-api', 'throttle:30,1'])
    ->group(function () {
        Route::get('/', [ProfilApiController::class, 'show'])->name('api.profil.show');
        Route::put('/visi-misi', [ProfilApiController::class, 'updateVisiMisi'])->name('api.profil.visi-misi.update');
        Route::match(['patch', 'post'], '/pengaturan', [ProfilApiController::class, 'updatePengaturan'])->name('api.profil.pengaturan.update');
    });

// External Web Beranda Dinamis API (Tahap 3 — Muse)
Route::prefix('web')
    ->middleware(['auth.posting-api', 'throttle:30,1'])
    ->group(function () {
        // Sarana Prasarana (WebSarpra)
        Route::get('/sarpras', [WebComponentApiController::class, 'indexSarpras'])->name('api.web.sarpras.index');
        Route::post('/sarpras', [WebComponentApiController::class, 'storeSarpras'])->name('api.web.sarpras.store');
        Route::get('/sarpras/{id}', [WebComponentApiController::class, 'showSarpras'])->name('api.web.sarpras.show');
        Route::match(['put', 'patch', 'post'], '/sarpras/{id}', [WebComponentApiController::class, 'updateSarpras'])->name('api.web.sarpras.update');
        Route::delete('/sarpras/{id}', [WebComponentApiController::class, 'destroySarpras'])->name('api.web.sarpras.destroy');

        // Pilar Keunggulan (WebPillar)
        Route::get('/pilar-keunggulan', [WebComponentApiController::class, 'indexPilar'])->name('api.web.pilar.index');
        Route::post('/pilar-keunggulan', [WebComponentApiController::class, 'storePilar'])->name('api.web.pilar.store');
        Route::get('/pilar-keunggulan/{id}', [WebComponentApiController::class, 'showPilar'])->name('api.web.pilar.show');
        Route::match(['put', 'patch'], '/pilar-keunggulan/{id}', [WebComponentApiController::class, 'updatePilar'])->name('api.web.pilar.update');
        Route::delete('/pilar-keunggulan/{id}', [WebComponentApiController::class, 'destroyPilar'])->name('api.web.pilar.destroy');

        // Statistik Beranda (WebStatistic)
        Route::get('/statistik', [WebComponentApiController::class, 'indexStatistik'])->name('api.web.statistik.index');
        Route::post('/statistik', [WebComponentApiController::class, 'storeStatistik'])->name('api.web.statistik.store');
        Route::get('/statistik/{id}', [WebComponentApiController::class, 'showStatistik'])->name('api.web.statistik.show');
        Route::match(['put', 'patch'], '/statistik/{id}', [WebComponentApiController::class, 'updateStatistik'])->name('api.web.statistik.update');
        Route::delete('/statistik/{id}', [WebComponentApiController::class, 'destroyStatistik'])->name('api.web.statistik.destroy');

        // Akses Cepat (WebQuickLink)
        Route::get('/akses-cepat', [WebComponentApiController::class, 'indexAksesCepat'])->name('api.web.akses-cepat.index');
        Route::post('/akses-cepat', [WebComponentApiController::class, 'storeAksesCepat'])->name('api.web.akses-cepat.store');
        Route::get('/akses-cepat/{id}', [WebComponentApiController::class, 'showAksesCepat'])->name('api.web.akses-cepat.show');
        Route::match(['put', 'patch'], '/akses-cepat/{id}', [WebComponentApiController::class, 'updateAksesCepat'])->name('api.web.akses-cepat.update');
        Route::delete('/akses-cepat/{id}', [WebComponentApiController::class, 'destroyAksesCepat'])->name('api.web.akses-cepat.destroy');

        // Menu Aplikasi Navbar (WebAplikasi)
        Route::get('/menu-aplikasi', [WebComponentApiController::class, 'indexMenuAplikasi'])->name('api.web.menu-aplikasi.index');
        Route::post('/menu-aplikasi', [WebComponentApiController::class, 'storeMenuAplikasi'])->name('api.web.menu-aplikasi.store');
        Route::get('/menu-aplikasi/{id}', [WebComponentApiController::class, 'showMenuAplikasi'])->name('api.web.menu-aplikasi.show');
        Route::match(['put', 'patch'], '/menu-aplikasi/{id}', [WebComponentApiController::class, 'updateMenuAplikasi'])->name('api.web.menu-aplikasi.update');
        Route::delete('/menu-aplikasi/{id}', [WebComponentApiController::class, 'destroyMenuAplikasi'])->name('api.web.menu-aplikasi.destroy');

        // Halaman Akademik (WebHalamanAkademik — Tahap 4)
        Route::get('/halaman-akademik', [WebPageApiController::class, 'indexAkademik'])->name('api.web.halaman-akademik.index');
        Route::post('/halaman-akademik', [WebPageApiController::class, 'storeAkademik'])->name('api.web.halaman-akademik.store');
        Route::get('/halaman-akademik/{id}', [WebPageApiController::class, 'showAkademik'])->name('api.web.halaman-akademik.show');
        Route::match(['put', 'patch', 'post'], '/halaman-akademik/{id}', [WebPageApiController::class, 'updateAkademik'])->name('api.web.halaman-akademik.update');
        Route::delete('/halaman-akademik/{id}', [WebPageApiController::class, 'destroyAkademik'])->name('api.web.halaman-akademik.destroy');

        // Halaman Layanan Publik (WebHalamanLayanan — Tahap 4)
        Route::get('/halaman-layanan', [WebPageApiController::class, 'indexLayanan'])->name('api.web.halaman-layanan.index');
        Route::post('/halaman-layanan', [WebPageApiController::class, 'storeLayanan'])->name('api.web.halaman-layanan.store');
        Route::get('/halaman-layanan/{id}', [WebPageApiController::class, 'showLayanan'])->name('api.web.halaman-layanan.show');
        Route::match(['put', 'patch', 'post'], '/halaman-layanan/{id}', [WebPageApiController::class, 'updateLayanan'])->name('api.web.halaman-layanan.update');
        Route::delete('/halaman-layanan/{id}', [WebPageApiController::class, 'destroyLayanan'])->name('api.web.halaman-layanan.destroy');

        // FAQ (WebFaq — Tahap 4)
        Route::get('/faq', [WebPageApiController::class, 'indexFaq'])->name('api.web.faq.index');
        Route::post('/faq', [WebPageApiController::class, 'storeFaq'])->name('api.web.faq.store');
        Route::get('/faq/{id}', [WebPageApiController::class, 'showFaq'])->name('api.web.faq.show');
        Route::match(['put', 'patch'], '/faq/{id}', [WebPageApiController::class, 'updateFaq'])->name('api.web.faq.update');
        Route::delete('/faq/{id}', [WebPageApiController::class, 'destroyFaq'])->name('api.web.faq.destroy');

        // Microsite Sekolah (WebMicrosite — Tahap 4)
        Route::get('/microsite', [WebPageApiController::class, 'indexMicrosite'])->name('api.web.microsite.index');
        Route::post('/microsite', [WebPageApiController::class, 'storeMicrosite'])->name('api.web.microsite.store');
        Route::get('/microsite/{id}', [WebPageApiController::class, 'showMicrosite'])->name('api.web.microsite.show');
        Route::match(['put', 'patch'], '/microsite/{id}', [WebPageApiController::class, 'updateMicrosite'])->name('api.web.microsite.update');
        Route::delete('/microsite/{id}', [WebPageApiController::class, 'destroyMicrosite'])->name('api.web.microsite.destroy');

        // Direktori Microsite & Foto Guru (teachers.microsite_url & teachers.photo_path)
        Route::get('/direktori-guru', [WebPageApiController::class, 'indexDirektoriGuru'])->name('api.web.direktori-guru.index');
        Route::match(['put', 'patch', 'post'], '/direktori-guru/{id}', [WebPageApiController::class, 'updateDirektoriGuru'])->name('api.web.direktori-guru.update');

        // Direktori Foto Siswa (students.photo_path)
        Route::get('/direktori-siswa', [WebPageApiController::class, 'indexDirektoriSiswa'])->name('api.web.direktori-siswa.index');
        Route::match(['put', 'patch', 'post'], '/direktori-siswa/{id}', [WebPageApiController::class, 'updateDirektoriSiswa'])->name('api.web.direktori-siswa.update');

        // Pencarian, Tugas Mengajar/Wali Kelas & Ganti Password Siswa/Guru (tanpa data sensitif)
        Route::get('/cari-siswa', [DirektoriLookupApiController::class, 'cariSiswa'])->name('api.web.cari-siswa');
        Route::get('/cari-guru', [DirektoriLookupApiController::class, 'cariGuru'])->name('api.web.cari-guru');
        Route::get('/tugas-guru', [DirektoriLookupApiController::class, 'tugasGuru'])->name('api.web.tugas-guru');
        Route::post('/ganti-password-siswa', [DirektoriLookupApiController::class, 'gantiPasswordSiswa'])->name('api.web.ganti-password-siswa');
        Route::post('/ganti-password-guru', [DirektoriLookupApiController::class, 'gantiPasswordGuru'])->name('api.web.ganti-password-guru');
    });

// External Setup Master, Tahun Ajaran & Kenaikan Kelas API (Muse — Aturan Ketat)
Route::prefix('setup')
    ->middleware(['auth.posting-api', 'throttle:30,1'])
    ->group(function () {
        // Tahun Ajaran (hanya lihat & tambah berurutan status arsip saat sakelar aktif)
        Route::get('/tahun-ajaran', [SetupApiController::class, 'indexTahunAjaran'])->name('api.setup.tahun-ajaran.index');
        Route::post('/tahun-ajaran', [SetupApiController::class, 'storeTahunAjaran'])->name('api.setup.tahun-ajaran.store');

        // Kenaikan Kelas (wajib sakelar aktif, dukung simulasi dry_run, JSON & upload Excel .xlsx)
        Route::get('/naik-kelas/kandidat', [SetupApiController::class, 'kandidatNaikKelas'])->name('api.setup.naik-kelas.kandidat');
        Route::get('/naik-kelas/template', [SetupApiController::class, 'templateNaikKelas'])->name('api.setup.naik-kelas.template');
        Route::post('/naik-kelas', [SetupApiController::class, 'executeNaikKelas'])->name('api.setup.naik-kelas.execute');

        // Master Kelas (tanpa delete)
        Route::get('/kelas', [SetupApiController::class, 'indexKelas'])->name('api.setup.kelas.index');
        Route::post('/kelas', [SetupApiController::class, 'storeKelas'])->name('api.setup.kelas.store');
        Route::match(['put', 'patch'], '/kelas/{id}', [SetupApiController::class, 'updateKelas'])->name('api.setup.kelas.update');

        // Master Jabatan
        Route::get('/jabatan', [SetupApiController::class, 'indexJabatan'])->name('api.setup.jabatan.index');
        Route::post('/jabatan', [SetupApiController::class, 'storeJabatan'])->name('api.setup.jabatan.store');
        Route::match(['put', 'patch'], '/jabatan/{id}', [SetupApiController::class, 'updateJabatan'])->name('api.setup.jabatan.update');
        Route::delete('/jabatan/{id}', [SetupApiController::class, 'destroyJabatan'])->name('api.setup.jabatan.destroy');

        // Master Mata Pelajaran
        Route::get('/mapel', [SetupApiController::class, 'indexMapel'])->name('api.setup.mapel.index');
        Route::post('/mapel', [SetupApiController::class, 'storeMapel'])->name('api.setup.mapel.store');
        Route::match(['put', 'patch'], '/mapel/{id}', [SetupApiController::class, 'updateMapel'])->name('api.setup.mapel.update');
        Route::delete('/mapel/{id}', [SetupApiController::class, 'destroyMapel'])->name('api.setup.mapel.destroy');
    });

// Dapodik Local Bridge API (Windows .exe Client — 4 Kunci + HMAC-SHA256)
Route::prefix('v1/dapodik-bridge')
    ->middleware(['auth.dapodik-bridge', 'throttle:120,1'])
    ->group(function () {
        Route::post('/ping', [DapodikBridgeController::class, 'ping'])->name('api.dapodik-bridge.ping');
        Route::post('/sync-sekolah', [DapodikBridgeController::class, 'syncSekolah'])->name('api.dapodik-bridge.sync-sekolah');
        Route::post('/sync-gtk', [DapodikBridgeController::class, 'syncGtk'])->name('api.dapodik-bridge.sync-gtk');
        Route::post('/sync-rombel', [DapodikBridgeController::class, 'syncRombel'])->name('api.dapodik-bridge.sync-rombel');
        Route::post('/sync-siswa', [DapodikBridgeController::class, 'syncSiswa'])->name('api.dapodik-bridge.sync-siswa');
        Route::post('/sync-ekskul', [DapodikBridgeController::class, 'syncEkskul'])->name('api.dapodik-bridge.sync-ekskul');
        Route::post('/sync-guru-wali', [DapodikBridgeController::class, 'syncGuruWali'])->name('api.dapodik-bridge.sync-guru-wali');
        Route::post('/sync-nilai-rapor', [DapodikBridgeController::class, 'syncNilaiRapor'])->name('api.dapodik-bridge.sync-nilai-rapor');
        Route::post('/update-alamat', [DapodikBridgeController::class, 'updateAlamat'])->name('api.dapodik-bridge.update-alamat');
    });

