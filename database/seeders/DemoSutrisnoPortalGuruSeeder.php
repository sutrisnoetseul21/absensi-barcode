<?php

namespace Database\Seeders;

use App\Enums\KategoriSentimen;
use App\Enums\StatusKasus;
use App\Enums\StatusPengajuan;
use App\Enums\StudentFeedbackEmoji;
use App\Helpers\UsernameHelper;
use App\Models\EksemplarBuku;
use App\Models\Ekstrakurikuler;
use App\Models\EkstrakurikulerPertemuan;
use App\Models\EkstrakurikulerPresensi;
use App\Models\EnrollmentSiswa;
use App\Models\Guru;
use App\Models\Jabatan;
use App\Models\JurnalGuruWali;
use App\Models\Kelas;
use App\Models\KelasAjaran;
use App\Models\KelompokGuruWali;
use App\Models\KonselingBk;
use App\Models\KonsultasiGuruWali;
use App\Models\LeaveRequest;
use App\Models\Peminjaman;
use App\Models\PengaturanSekolah;
use App\Models\Pengumuman;
use App\Models\Presensi;
use App\Models\PresensiSholatDhuhur;
use App\Models\Siswa;
use App\Models\SpikapLaporan;
use App\Models\SpikapLogStatus;
use App\Models\TahunAjaran;
use App\Models\TeacherClassAccess;
use App\Models\TeacherJabatan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class DemoSutrisnoPortalGuruSeeder extends Seeder
{
    /**
     * Mengisi peran lengkap & data realistis untuk akun Sutrisno, S.Pd. (NIP 199102052020121015)
     * agar seluruh 11 menu Portal Guru tampil penuh dan terisi rapi untuk panduan / demo.
     */
    public function run(): void
    {
        $guru = Guru::where('nip', '199102052020121015')->first();

        if (!$guru) {
            $this->command?->error('Guru dengan NIP 199102052020121015 tidak ditemukan.');
            return;
        }

        $schoolSetting = PengaturanSekolah::current();
        $activeYearId = $schoolSetting?->academic_year_id_active
            ?? TahunAjaran::where('status', 'aktif')->value('id');

        if (!$activeYearId) {
            $this->command?->error('Tahun Ajaran aktif belum tersedia.');
            return;
        }

        DB::transaction(function () use ($guru, $activeYearId) {
            // 1. Pastikan User terhubung & must_change_password = false
            $roleWaliKelas = Role::firstOrCreate(['name' => 'wali_kelas', 'guard_name' => 'web']);
            $user = $guru->user;
            if (!$user) {
                $email = UsernameHelper::generateForGuru($guru->name, $guru->nip) . '@' . (config('school.email_domain') ?: 'sekolah.sch.id');
                $user = User::firstWhere('email', $email);
                if ($user) {
                    $user->update([
                        'teacher_id'           => $guru->id,
                        'must_change_password' => false,
                    ]);
                }
            } else {
                $user->update(['must_change_password' => false]);
            }
            if ($user && !$user->hasRole($roleWaliKelas)) {
                $user->assignRole($roleWaliKelas);
            }

            // 2. Tambahkan Jabatan Tambahan: Guru BK (aktif tanpa tanggal selesai)
            $jabatanBk = Jabatan::firstOrCreate(['nama_jabatan' => 'Guru BK']);
            TeacherJabatan::updateOrCreate(
                [
                    'teacher_id' => $guru->id,
                    'jabatan_id' => $jabatanBk->id,
                ],
                [
                    'tanggal_mulai'   => Carbon::now()->startOfMonth()->toDateString(),
                    'tanggal_selesai' => null,
                ]
            );

            // 3. Jadikan Sutrisno sebagai Wali Kelas 7A (Tahun Ajaran Aktif)
            $kelas7A = Kelas::where('name', '7A')->first() ?? Kelas::orderBy('name')->first();
            $kelasBinaanId = null;

            if ($kelas7A) {
                $kelasAjaran = KelasAjaran::firstOrCreate(
                    [
                        'class_id'         => $kelas7A->id,
                        'academic_year_id' => $activeYearId,
                    ],
                    [
                        'id'         => (string) Str::uuid(),
                        'teacher_id' => $guru->id,
                    ]
                );
                $kelasAjaran->update(['teacher_id' => $guru->id]);
                $kelasBinaanId = $kelas7A->id;

                // Tambahkan Kelas Pantau BK (7A, 7B, 7C)
                $pantauClasses = Kelas::whereIn('name', ['7A', '7B', '7C'])->pluck('id');
                foreach ($pantauClasses as $cid) {
                    TeacherClassAccess::firstOrCreate(
                        [
                            'teacher_id'       => $guru->id,
                            'class_id'         => $cid,
                            'academic_year_id' => $activeYearId,
                        ],
                        ['id' => (string) Str::uuid()]
                    );
                }
            }

            // 4. Jadikan Pembina Ekstrakurikuler (PRAMUKA atau ekskul aktif pertama)
            $ekskul = Ekstrakurikuler::where('academic_year_id', $activeYearId)
                ->where('status_aktif', true)
                ->orderBy('nama_ekskul')
                ->first();

            if ($ekskul) {
                $ekskul->pembinas()->syncWithoutDetaching([$guru->id]);

                // Pastikan ada minimal 1 pertemuan materi
                $pertemuan = EkstrakurikulerPertemuan::firstOrCreate(
                    [
                        'ekstrakurikuler_id' => $ekskul->id,
                        'tanggal'            => '2026-11-20',
                    ],
                    [
                        'id'                    => (string) Str::uuid(),
                        'pertemuan_ke'          => 1,
                        'judul_kegiatan'        => 'PBB Dasar & Sandi Morse',
                        'catatan_pembina'       => 'Anggota antusias mengikuti latihan baris-berbaris dan semaphore.',
                        'created_by_teacher_id' => $guru->id,
                        'created_by_user_id'    => $user?->id,
                        'status_sesi'           => 'selesai',
                    ]
                );

                $anggotaIds = $ekskul->anggotaAktif()->pluck('student_id');
                foreach ($anggotaIds as $idx => $sid) {
                    EkstrakurikulerPresensi::firstOrCreate(
                        [
                            'pertemuan_id' => $pertemuan->id,
                            'student_id'   => $sid,
                        ],
                        [
                            'id'                 => (string) Str::uuid(),
                            'ekstrakurikuler_id' => $ekskul->id,
                            'status'             => $idx === 0 ? 'hadir' : 'izin',
                            'scan_time'          => $idx === 0 ? '15:10:00' : null,
                            'is_manual_input'    => true,
                            'manual_input_by_id' => $guru->id,
                            'manual_input_by_type' => Guru::class,
                            'manual_input_at'    => Carbon::parse('2026-11-20 15:30:00'),
                            'manual_input_user_id' => $user?->id,
                            'keterangan'         => $idx === 0 ? null : 'Izin lomba olimpiade',
                        ]
                    );
                }
            }

            // 5. Ambil Siswa Kelas Binaan (7A) untuk data Presensi, Dhuhur, Ijin, & SPIKAP
            $enrollments7A = EnrollmentSiswa::with('siswa')
                ->where('academic_year_id', $activeYearId)
                ->when($kelasBinaanId, fn ($q) => $q->where('class_id', $kelasBinaanId))
                ->where('status', 'aktif')
                ->get();

            $schoolDates = [
                '2026-11-16',
                '2026-11-17',
                '2026-11-18',
                '2026-11-19',
                '2026-11-20',
            ];

            foreach ($enrollments7A as $sIdx => $enr) {
                $siswa = $enr->siswa;
                if (!$siswa) {
                    continue;
                }

                foreach ($schoolDates as $dIdx => $tgl) {
                    // Variasi realistis: siswa 0 mayoritas hadir, siswa 1 sesekali terlambat, siswa 2 sempat izin 1 hari
                    $status = 'hadir';
                    $scanTime = '06:42:15';
                    $lateMin = 0;

                    if ($sIdx === 1 && $dIdx === 3) {
                        $status = 'telat';
                        $scanTime = '07:14:20';
                        $lateMin = 14;
                    } elseif ($sIdx === 2 && $dIdx === 2) {
                        $status = 'izin';
                        $scanTime = null;
                    }

                    Presensi::firstOrCreate(
                        [
                            'student_id' => $siswa->id,
                            'date'       => $tgl,
                        ],
                        [
                            'id'              => (string) Str::uuid(),
                            'enrollment_id'   => $enr->id,
                            'class_id'        => $enr->class_id,
                            'academic_year_id'=> $activeYearId,
                            'scan_time'       => $scanTime,
                            'scan_out_time'   => $status !== 'izin' ? '13:35:00' : null,
                            'status'          => $status,
                            'status_pulang'   => $status !== 'izin' ? 'tepat_waktu' : null,
                            'late_minutes'    => $lateMin,
                            'note'            => $status === 'izin' ? 'Izin acara keluarga' : null,
                            'is_manual_input' => $status === 'izin',
                            'source'          => $status === 'izin' ? 'manual' : 'kiosk',
                        ]
                    );

                    // Presensi Sholat Dhuhur
                    $dhuhurStatus = ($sIdx === 2 && $dIdx === 2) ? 'ijin' : 'hadir';
                    PresensiSholatDhuhur::firstOrCreate(
                        [
                            'student_id' => $siswa->id,
                            'date'       => $tgl,
                        ],
                        [
                            'id'                  => (string) Str::uuid(),
                            'academic_year_id'    => $activeYearId,
                            'class_id'            => $enr->class_id,
                            'enrollment_id'       => $enr->id,
                            'status'              => $dhuhurStatus,
                            'keterangan'          => $dhuhurStatus === 'ijin' ? 'Izin keluarga' : null,
                            'input_by_teacher_id' => $guru->id,
                        ]
                    );
                }
            }

            // 6. Permohonan Ijin Kehadiran (1 Pending untuk badge notifikasi + 1 Approved)
            if ($enrollments7A->isNotEmpty()) {
                $siswaPending = $enrollments7A->first()->siswa;
                if ($siswaPending && !LeaveRequest::where('student_id', $siswaPending->id)->where('status', 'pending')->exists()) {
                    LeaveRequest::create([
                        'student_id'       => $siswaPending->id,
                        'academic_year_id' => $activeYearId,
                        'type'             => 'sakit',
                        'duration_days'    => 1,
                        'start_date'       => Carbon::today()->addDay()->toDateString(),
                        'end_date'         => Carbon::today()->addDay()->toDateString(),
                        'reason'           => 'Demam dan batuk sejak semalam, surat keterangan dokter menyusul.',
                        'status'           => 'pending',
                    ]);
                }

                $siswaApproved = $enrollments7A->last()->siswa;
                if ($siswaApproved && !LeaveRequest::where('student_id', $siswaApproved->id)->where('status', 'approved')->exists()) {
                    LeaveRequest::create([
                        'student_id'       => $siswaApproved->id,
                        'academic_year_id' => $activeYearId,
                        'type'             => 'ijin',
                        'duration_days'    => 1,
                        'start_date'       => '2026-11-18',
                        'end_date'         => '2026-11-18',
                        'reason'           => 'Menghadiri acara keluarga di luar kota.',
                        'status'           => 'approved',
                        'approved_by'      => $user?->id ?? $guru->id,
                        'approved_by_type' => $user ? User::class : Guru::class,
                        'approved_at'      => Carbon::parse('2026-11-18 06:45:00'),
                    ]);
                }
            }

            // 7. Data SI-WALI (Kelompok Sutrisno: JurnalGuruWali & KonsultasiGuruWali)
            $kelompok = KelompokGuruWali::firstOrCreate(
                ['teacher_id' => $guru->id],
                [
                    'id'            => (string) Str::uuid(),
                    'nama_kelompok' => 'Kelompok Sutrisno',
                    'status_aktif'  => true,
                ]
            );
            $kelompok->update(['status_aktif' => true]);

            $anggotaKelompok = $kelompok->anggotaAktif()->with('siswa')->get();
            if ($anggotaKelompok->isEmpty() && $enrollments7A->isNotEmpty()) {
                foreach ($enrollments7A->take(2) as $enr) {
                    $kelompok->anggota()->firstOrCreate(
                        ['student_id' => $enr->student_id],
                        [
                            'id'           => (string) Str::uuid(),
                            'tahun_masuk'  => 2026,
                            'status_aktif' => true,
                        ]
                    );
                }
                $anggotaKelompok = $kelompok->anggotaAktif()->with('siswa')->get();
            }

            if ($anggotaKelompok->isNotEmpty()) {
                $siswa1 = $anggotaKelompok->first()->siswa;
                $siswa2 = $anggotaKelompok->last()->siswa;

                $enr1ClassId = EnrollmentSiswa::where('student_id', $siswa1->id)->where('academic_year_id', $activeYearId)->value('class_id') ?? $kelasBinaanId;
                $enr2ClassId = EnrollmentSiswa::where('student_id', $siswa2->id)->where('academic_year_id', $activeYearId)->value('class_id') ?? $kelasBinaanId;

                if (JurnalGuruWali::where('teacher_id', $guru->id)->count() < 3) {
                    $jurnalsData = [
                        [
                            'student_id'            => $siswa1->id,
                            'class_id'              => $enr1ClassId,
                            'tanggal_waktu'         => Carbon::parse('2026-11-10 10:15:00'),
                            'jenis_pendampingan'    => 'Individu',
                            'kategori_pendampingan' => 'Akademik',
                            'uraian_pembahasan'     => 'Membahas target peningkatan nilai Bahasa Indonesia dan strategi membaca cepat untuk persiapan PAS Ganjil.',
                            'status_sesi'           => 'Tuntas / Selesai',
                            'rujukan_kolaborasi'    => 'Mandiri',
                            'rencana_tindak_lanjut' => 'Siswa membuat ringkasan 2 teks bacaan per minggu dan dilaporkan setiap Jumat.',
                            'kategori_sentimen'     => KategoriSentimen::Positif,
                        ],
                        [
                            'student_id'            => $siswa2->id,
                            'class_id'              => $enr2ClassId,
                            'tanggal_waktu'         => Carbon::parse('2026-11-14 09:30:00'),
                            'jenis_pendampingan'    => 'Kelompok Kecil',
                            'kategori_pendampingan' => 'Karakter & Kedisiplinan',
                            'uraian_pembahasan'     => 'Evaluasi kedisiplinan datang pagi, kesiapan seragam, dan pembiasaan sholat dhuhur tepat waktu.',
                            'status_sesi'           => 'Tuntas / Selesai',
                            'rujukan_kolaborasi'    => 'Mandiri',
                            'rencana_tindak_lanjut' => 'Menerapkan jadwal tidur maksimal pukul 21.30 WIB agar berangkat lebih awal.',
                            'kategori_sentimen'     => KategoriSentimen::Positif,
                        ],
                        [
                            'student_id'            => $siswa1->id,
                            'class_id'              => $enr1ClassId,
                            'tanggal_waktu'         => Carbon::parse('2026-11-19 11:00:00'),
                            'jenis_pendampingan'    => 'Individu',
                            'kategori_pendampingan' => 'Sosial & Psikologis',
                            'uraian_pembahasan'     => 'Siswa menyampaikan kesulitan mengatur fokus belajar di rumah karena situasi keluarga dan butuh pendampingan konseling lebih lanjut.',
                            'status_sesi'           => 'Dalam Pemantauan',
                            'rujukan_kolaborasi'    => 'Guru BK',
                            'rencana_tindak_lanjut' => 'Dirujuk ke layanan Bimbingan dan Konseling untuk sesi asesmen lanjutan.',
                            'kategori_sentimen'     => KategoriSentimen::Netral,
                        ],
                    ];

                    foreach ($jurnalsData as $jd) {
                        $jurnal = JurnalGuruWali::create(array_merge($jd, [
                            'teacher_id'       => $guru->id,
                            'kelompok_id'      => $kelompok->id,
                            'academic_year_id' => $activeYearId,
                            'is_public_note'   => true,
                        ]));
                    }
                }

                // Konsultasi SI-WALI: 1 Menunggu Konfirmasi + 1 Selesai dengan Refleksi
                if (!KonsultasiGuruWali::where('teacher_id', $guru->id)->where('status_pengajuan', StatusPengajuan::MenungguKonfirmasi->value)->exists()) {
                    KonsultasiGuruWali::create([
                        'student_id'           => $siswa1->id,
                        'teacher_id'           => $guru->id,
                        'kelompok_id'          => $kelompok->id,
                        'academic_year_id'     => $activeYearId,
                        'class_id'             => $enr1ClassId,
                        'kategori_pendampingan'=> 'Minat & Bakat / Ekskul',
                        'topik_konsultasi'     => 'Ingin bertanya tentang persiapan lomba cipta puisi tingkat kabupaten',
                        'detail_permasalahan'  => 'Assalamualaikum Pak Sutrisno, saya ingin berkonsultasi mengenai draf puisi untuk seleksi FLS2N bulan depan.',
                        'mode_konsultasi'      => 'Tatap Muka',
                        'usulan_tanggal_waktu' => Carbon::today()->addDays(2)->setTime(10, 0),
                        'status_pengajuan'     => StatusPengajuan::MenungguKonfirmasi,
                    ]);
                }

                if (!KonsultasiGuruWali::where('teacher_id', $guru->id)->where('status_pengajuan', StatusPengajuan::Selesai->value)->exists()) {
                    KonsultasiGuruWali::create([
                        'student_id'             => $siswa2->id,
                        'teacher_id'             => $guru->id,
                        'kelompok_id'            => $kelompok->id,
                        'academic_year_id'       => $activeYearId,
                        'class_id'               => $enr2ClassId,
                        'kategori_pendampingan'  => 'Akademik',
                        'topik_konsultasi'       => 'Cara membagi waktu belajar menjelang ujian semester',
                        'detail_permasalahan'    => 'Saya sering bingung menentukan prioritas mata pelajaran saat belajar di malam hari.',
                        'mode_konsultasi'        => 'Pesan Portal',
                        'usulan_tanggal_waktu'   => Carbon::parse('2026-11-12 13:00:00'),
                        'jadwal_pasti'           => Carbon::parse('2026-11-12 13:15:00'),
                        'status_pengajuan'       => StatusPengajuan::Selesai,
                        'tanggapan_guru'         => 'Gunakan teknik belajar blok 25 menit fokus dan 5 menit istirahat, dahulukan mapel esok hari.',
                        'student_feedback_rating'=> 5,
                        'student_feedback_emoji' => StudentFeedbackEmoji::Lega,
                        'student_feedback_note'  => 'Terima kasih Pak, jadwal belajar saya jadi jauh lebih teratur.',
                    ]);
                }
            }

            // 8. Data Konseling BK milik Sutrisno
            if ($enrollments7A->isNotEmpty() && KonselingBk::where('teacher_id', $guru->id)->count() < 2) {
                $siswaBk1 = $enrollments7A->first();
                $siswaBk2 = $enrollments7A->last();

                KonselingBk::create([
                    'academic_year_id'            => $activeYearId,
                    'class_id'                    => $siswaBk1->class_id,
                    'teacher_id'                  => $guru->id,
                    'student_id'                  => $siswaBk1->student_id,
                    'is_rujukan'                  => false,
                    'tanggal_waktu'               => Carbon::parse('2026-11-15 09:00:00'),
                    'jenis_layanan'               => 'Konseling Individu',
                    'bidang_bimbingan'            => 'Belajar',
                    'topik_masalah'               => 'Manajemen Waktu & Konsentrasi Belajar',
                    'uraian_kasus'                => 'Siswa mengeluhkan sulit fokus ketika mengerjakan tugas kelompok dan kurang percaya diri berbicara di kelas.',
                    'pendekatan_teknik'           => 'Behavioristik & Self-Management',
                    'hasil_konseling'             => 'Siswa menyepakati kontrak belajar harian dan target aktif bertanya minimal 1x per pelajaran.',
                    'rencana_tindak_lanjut'       => 'Evaluasi perkembangan 2 minggu lagi bersama Wali Kelas.',
                    'status_kasus'                => StatusKasus::DalamPenanganan,
                    'rekomendasi_untuk_guru_wali' => 'Mohon pantau keaktifan siswa saat diskusi kelas dan beri apresiasi positif.',
                    'is_rahasia'                  => true,
                ]);

                KonselingBk::create([
                    'academic_year_id'            => $activeYearId,
                    'class_id'                    => $siswaBk2->class_id,
                    'teacher_id'                  => $guru->id,
                    'student_id'                  => $siswaBk2->student_id,
                    'is_rujukan'                  => false,
                    'tanggal_waktu'               => Carbon::parse('2026-11-18 10:30:00'),
                    'jenis_layanan'               => 'Bimbingan Kelompok',
                    'bidang_bimbingan'            => 'Sosial',
                    'topik_masalah'               => 'Etika Pergaulan Sehat & Anti-Perundungan di Sekolah',
                    'uraian_kasus'                => 'Pendampingan preventif tentang komunikasi asertif antarteman sebaya di lingkungan kelas 7.',
                    'pendekatan_teknik'           => 'Group Discussion & Role Play',
                    'hasil_konseling'             => 'Peserta memahami batasan candaan dan cara melapor melalui SPIKAP.',
                    'rencana_tindak_lanjut'       => 'Sesi tuntas, dokumentasi diteruskan ke program kelas.',
                    'status_kasus'                => StatusKasus::TuntasSelesai,
                    'rekomendasi_untuk_guru_wali' => null,
                    'is_rahasia'                  => false,
                ]);
            }

            // 9. Data SPIKAP (1 Darurat, 1 Biasa Investigasi ke Wali Kelas, 1 Biasa Selesai ke Guru BK)
            if ($enrollments7A->isNotEmpty() && SpikapLaporan::count() === 0) {
                $siswaPelapor1 = $enrollments7A->first()->siswa;
                $siswaPelapor2 = $enrollments7A->last()->siswa;

                $lap1 = SpikapLaporan::create([
                    'student_id'        => $siswaPelapor1->id,
                    'sifat_laporan'     => 'darurat',
                    'jenis_perundungan' => 'fisik',
                    'uraian_kejadian'   => 'Terjadi aksi dorong-mendorong hingga tas terjatuh dan merusak buku catatan siswa di koridor belakang seusai jam istirahat kedua.',
                    'lokasi_kejadian'   => 'Koridor Belakang Ruang Kelas 7',
                    'waktu_kejadian'    => Carbon::parse('2026-11-20 10:15:00'),
                    'tujuan_penerima'   => null,
                    'status'            => 'diterima',
                ]);
                SpikapLogStatus::create([
                    'laporan_id'         => $lap1->id,
                    'status_lama'        => null,
                    'status_baru'        => 'diterima',
                    'catatan'            => 'Laporan darurat masuk dari Portal Siswa dan diteruskan otomatis ke Wali Kelas & Tim Darurat.',
                    'changed_by_user_id' => null,
                ]);

                $lap2 = SpikapLaporan::create([
                    'student_id'        => $siswaPelapor2->id,
                    'sifat_laporan'     => 'biasa',
                    'jenis_perundungan' => 'verbal',
                    'uraian_kejadian'   => 'Ada ejekan berulang terhadap logat berbicara saat presentasi kelompok pelajaran IPA.',
                    'lokasi_kejadian'   => 'Ruang Kelas 7A',
                    'waktu_kejadian'    => Carbon::parse('2026-11-18 09:40:00'),
                    'tujuan_penerima'   => 'wali_kelas',
                    'status'            => 'dalam_investigasi',
                    'last_handled_by'   => $guru->id,
                ]);
                SpikapLogStatus::create([
                    'laporan_id'         => $lap2->id,
                    'status_lama'        => 'diterima',
                    'status_baru'        => 'dalam_investigasi',
                    'catatan'            => 'Sedang dijadwalkan pemanggilan dan mediasi terbatas oleh Wali Kelas.',
                    'changed_by_user_id' => $user?->id,
                ]);

                $lap3 = SpikapLaporan::create([
                    'student_id'        => $siswaPelapor1->id,
                    'sifat_laporan'     => 'biasa',
                    'jenis_perundungan' => 'digital',
                    'uraian_kejadian'   => 'Penyebaran stiker foto teman tanpa izin di grup obrolan kelas. Sudah dilakukan klarifikasi dan penghapusan stiker.',
                    'lokasi_kejadian'   => 'Grup WhatsApp Kelas',
                    'waktu_kejadian'    => Carbon::parse('2026-11-12 16:00:00'),
                    'tujuan_penerima'   => 'guru_bk',
                    'status'            => 'selesai',
                    'last_handled_by'   => $guru->id,
                ]);
                SpikapLogStatus::create([
                    'laporan_id'         => $lap3->id,
                    'status_lama'        => 'dalam_investigasi',
                    'status_baru'        => 'selesai',
                    'catatan'            => 'Kedua pihak sudah berdamai, meminta maaf, dan berkomitmen menjaga etika bermedia sosial.',
                    'changed_by_user_id' => $user?->id,
                ]);
            }

            // 10. Pinjaman Buku Pribadi Guru (jika ada eksemplar tersedia)
            $hasActivePinjam = Peminjaman::where('peminjam_type', 'guru')
                ->where('peminjam_id', $guru->id)
                ->where('status', 'dipinjam')
                ->exists();

            if (!$hasActivePinjam) {
                $eksemplar = EksemplarBuku::where('status', 'tersedia')->first();
                if ($eksemplar) {
                    Peminjaman::create([
                        'eksemplar_id'        => $eksemplar->id,
                        'peminjam_type'       => 'guru',
                        'peminjam_id'         => $guru->id,
                        'tipe_peminjaman'     => 'reguler',
                        'tanggal_pinjam'      => Carbon::parse('2026-11-18')->toDateString(),
                        'tanggal_jatuh_tempo' => Carbon::parse('2026-11-25')->toDateString(),
                        'status'              => 'dipinjam',
                        'catatan'             => 'Referensi bahan ajar Bahasa Indonesia kelas 7',
                    ]);
                    $eksemplar->update(['status' => 'dipinjam']);
                }
            }

            // 11. Pengumuman Aktif di Dashboard Guru
            if (Pengumuman::aktifSekarang()->count() === 0) {
                Pengumuman::create([
                    'judul'           => 'Persiapan Penilaian Akhir Semester (PAS) Ganjil 2026/2027',
                    'isi'             => 'Mohon seluruh Bapak/Ibu Guru menuntaskan pengisian Jurnal Mengajar dan pendampingan SI-WALI bulan November sebelum 30 November 2026.',
                    'tipe'            => 'penting',
                    'aktif'           => true,
                    'tanggal_mulai'   => Carbon::today()->subDays(3)->toDateString(),
                    'tanggal_selesai' => Carbon::today()->addDays(14)->toDateString(),
                    'urutan'          => 1,
                ]);
                Pengumuman::create([
                    'judul'           => 'Optimalisasi Scan Sholat Dhuhur & Ekstrakurikuler',
                    'isi'             => 'Pembina ekskul dan Wali Kelas dimohon memastikan kartu barcode anggota terpindai di Kiosk saat kegiatan berlangsung.',
                    'tipe'            => 'info',
                    'aktif'           => true,
                    'tanggal_mulai'   => Carbon::today()->subDays(2)->toDateString(),
                    'tanggal_selesai' => Carbon::today()->addDays(20)->toDateString(),
                    'urutan'          => 2,
                ]);
            }
        });

        $this->command?->info('DemoSutrisnoPortalGuruSeeder selesai: seluruh peran dan data contoh Portal Guru untuk NIP 199102052020121015 telah diisi.');
    }
}
