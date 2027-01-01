<?php

namespace Tests\Feature\PortalGuru;

use App\Livewire\WaliKelasStudentDetail;
use App\Models\Ekstrakurikuler;
use App\Models\EkstrakurikulerPertemuan;
use App\Models\EkstrakurikulerPresensi;
use App\Models\EkstrakurikulerSiswa;
use App\Models\EnrollmentSiswa;
use App\Models\EraporNilai;
use App\Models\Guru;
use App\Models\JurnalGuruWali;
use App\Models\JurnalPembelajaran;
use App\Models\JurnalPembelajaranPresensi;
use App\Models\Kelas;
use App\Models\KelompokGuruWali;
use App\Models\KelompokGuruWaliSiswa;
use App\Models\KonselingBk;
use App\Models\MataPelajaran;
use App\Models\PengaturanSekolah;
use App\Models\PresensiSholatDhuha;
use App\Models\PresensiSholatDhuhur;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class WaliKelasStudentDetailTabsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guru_wali_can_view_all_six_development_tabs_with_bk_privacy(): void
    {
        Carbon::setTestNow(Carbon::create(2027, 1, 15, 9, 0, 0, 'Asia/Jakarta'));

        try {
            $ta = TahunAjaran::create([
                'name'       => '2026/2027',
                'start_year' => 2026,
                'end_year'   => 2027,
                'status'     => 'aktif',
            ]);

            PengaturanSekolah::create([
                'school_name'             => 'SMP Uji Perkembangan',
                'academic_year_id_active' => $ta->id,
                'enable_presensi_kbm'     => true,
                'enable_sholat_dhuhur'    => true,
                'enable_sholat_dhuha'     => true,
                'enable_ekstrakurikuler'  => true,
            ]);

            $kelas = Kelas::create(['name' => '7A', 'grade_level' => 7]);
            $guruUser = User::factory()->create(['email' => 'guru.wali@sekolah.test']);
            $guru = Guru::create([
                'user_id' => $guruUser->id,
                'name'    => 'Pak Wali Pembimbing',
                'nip'     => '198001012010011001',
            ]);

            $siswa = Siswa::create([
                'name'            => 'Andi Perkembangan',
                'nisn'            => '0077777777',
                'nis'             => '777',
                'gender'          => 'L',
                'religion'        => 'Islam',
                'address'         => 'Jl. Melati No. 12',
                'nama_ayah'       => 'Bapak Andi',
                'no_hp_orang_tua' => '081234567890',
                'status'          => 'aktif',
            ]);

            EnrollmentSiswa::create([
                'student_id'       => $siswa->id,
                'class_id'         => $kelas->id,
                'academic_year_id' => $ta->id,
                'status'           => 'aktif',
            ]);

            $kelompok = KelompokGuruWali::firstOrCreate(
                ['teacher_id' => $guru->id],
                ['nama_kelompok' => 'Kelompok Pak Wali', 'status_aktif' => true]
            );
            $kelompok->update(['status_aktif' => true]);

            KelompokGuruWaliSiswa::create([
                'kelompok_id'  => $kelompok->id,
                'student_id'   => $siswa->id,
                'tahun_masuk'  => 2026,
                'status_aktif' => true,
            ]);

            // Jurnal Mengajar KBM (1 hadir, 1 tidak_mengikuti snapshot sakit)
            $mapel = MataPelajaran::create(['nama_mapel' => 'Matematika', 'kode_mapel' => 'MTK', 'kategori' => 'Umum']);
            $j1 = JurnalPembelajaran::create([
                'academic_year_id'      => $ta->id,
                'teacher_id'            => $guru->id,
                'class_id'              => $kelas->id,
                'mata_pelajaran_id'     => $mapel->id,
                'tanggal'               => '2027-01-10',
                'jam_mulai'             => 1,
                'durasi_jp'             => 2,
                'jam_selesai'           => 2,
                'jam_ke_label'          => 'Jam 1-2',
                'materi'                => 'Aljabar Linear',
                'uraian_materi'         => 'Pengenalan aljabar linear',
                'total_siswa'           => 1,
                'total_hadir'           => 1,
                'total_tidak_mengikuti' => 0,
                'created_by'            => $guruUser->id,
            ]);
            JurnalPembelajaranPresensi::create([
                'jurnal_pembelajaran_id'  => $j1->id,
                'student_id'              => $siswa->id,
                'status_jurnal'           => 'hadir',
                'status_gerbang_snapshot' => 'hadir',
            ]);

            $j2 = JurnalPembelajaran::create([
                'academic_year_id'      => $ta->id,
                'teacher_id'            => $guru->id,
                'class_id'              => $kelas->id,
                'mata_pelajaran_id'     => $mapel->id,
                'tanggal'               => '2027-01-12',
                'jam_mulai'             => 3,
                'durasi_jp'             => 2,
                'jam_selesai'           => 4,
                'jam_ke_label'          => 'Jam 3-4',
                'materi'                => 'Persamaan Kuadrat',
                'uraian_materi'         => 'Faktorisasi persamaan kuadrat',
                'total_siswa'           => 1,
                'total_hadir'           => 0,
                'total_tidak_mengikuti' => 1,
                'created_by'            => $guruUser->id,
            ]);
            JurnalPembelajaranPresensi::create([
                'jurnal_pembelajaran_id'  => $j2->id,
                'student_id'              => $siswa->id,
                'status_jurnal'           => 'tidak_mengikuti',
                'status_gerbang_snapshot' => 'sakit',
                'keterangan'              => 'Izin ke UKS',
            ]);

            // Nilai e-Rapor
            EraporNilai::create([
                'student_id'        => $siswa->id,
                'mata_pelajaran_id' => $mapel->id,
                'academic_year_id'  => $ta->id,
                'class_id'          => $kelas->id,
                'semester_id'       => '20261',
                'semester'          => 1,
                'nama_rombel'       => '7A',
                'nilai_akhir'       => 88,
                'predikat'          => 'B',
            ]);

            // Sholat Dhuhur, Dhuha & Ekskul
            PresensiSholatDhuhur::create([
                'academic_year_id' => $ta->id,
                'class_id'         => $kelas->id,
                'student_id'       => $siswa->id,
                'date'             => '2027-01-10',
                'status'           => 'hadir',
            ]);
            PresensiSholatDhuha::create([
                'academic_year_id' => $ta->id,
                'class_id'         => $kelas->id,
                'student_id'       => $siswa->id,
                'date'             => '2027-01-11',
                'status'           => 'ijin',
            ]);
            $ekskul = Ekstrakurikuler::create([
                'academic_year_id' => $ta->id,
                'nama_ekskul'      => 'Pramuka',
                'slug'             => 'pramuka',
                'status_aktif'     => true,
            ]);
            EkstrakurikulerSiswa::create([
                'ekstrakurikuler_id' => $ekskul->id,
                'student_id'         => $siswa->id,
                'status_aktif'       => true,
            ]);
            $pertemuan = EkstrakurikulerPertemuan::create([
                'ekstrakurikuler_id' => $ekskul->id,
                'pertemuan_ke'       => 1,
                'tanggal'            => '2027-01-12',
                'judul_kegiatan'     => 'Latihan Tali Temali',
                'created_by_user_id' => $guruUser->id,
            ]);
            EkstrakurikulerPresensi::create([
                'pertemuan_id'       => $pertemuan->id,
                'ekstrakurikuler_id' => $ekskul->id,
                'student_id'         => $siswa->id,
                'status'             => 'hadir',
            ]);

            // Jurnal Guru Wali & Konseling BK Rahasia
            JurnalGuruWali::create([
                'teacher_id'            => $guru->id,
                'kelompok_id'           => $kelompok->id,
                'student_id'            => $siswa->id,
                'tanggal_waktu'         => now(),
                'jenis_pendampingan'    => 'Individu',
                'kategori_pendampingan' => 'Akademik',
                'uraian_pembahasan'     => 'Diskusi target belajar semester genap.',
                'status_sesi'           => 'Selesai',
                'academic_year_id'      => $ta->id,
                'class_id'              => $kelas->id,
                'is_public_note'        => true,
            ]);

            $bkUser = User::factory()->create(['email' => 'bk@sekolah.test']);
            $bkGuru = Guru::create(['user_id' => $bkUser->id, 'name' => 'Bu Guru BK', 'nip' => '198102022010012002']);
            KonselingBk::create([
                'academic_year_id'            => $ta->id,
                'class_id'                    => $kelas->id,
                'teacher_id'                  => $bkGuru->id,
                'student_id'                  => $siswa->id,
                'tanggal_waktu'               => now(),
                'jenis_layanan'               => 'Individu',
                'bidang_bimbingan'            => 'Pribadi',
                'topik_masalah'               => 'Rahasia Sensitif Siswa',
                'uraian_kasus'                => 'Detail rahasia tidak boleh terlihat',
                'hasil_konseling'             => 'Hasil konseling rahasia',
                'status_kasus'                => \App\Enums\StatusKasus::DalamPenanganan,
                'rekomendasi_untuk_guru_wali' => 'Beri dukungan positif di kelas',
                'is_rahasia'                  => true,
            ]);

            $this->actingAs($guruUser);

            Livewire::test(WaliKelasStudentDetail::class, ['id' => $siswa->id, 'from' => 'guru-wali'])
                ->assertSee('Kembali ke Kelompok Guru Wali')
                ->assertSee('Jurnal Mengajar')
                ->assertSet('jurnalKbmCount', 2)
                ->assertSet('raporCount', 1)
                ->assertSet('jurnalWaliCount', 1)
                ->assertSet('ekskulCount', 1)
                ->call('setTab', 'jurnal_kbm')
                ->assertSee('Aljabar Linear')
                ->assertSee('Persamaan Kuadrat')
                ->assertSee('Izin ke UKS')
                ->assertSet('jurnalKbmSummary.hadir', 1)
                ->assertSet('jurnalKbmSummary.sakit', 1)
                ->call('setTab', 'rapor')
                ->assertSee('Matematika')
                ->assertSee('88')
                ->call('setTab', 'sholat_ekskul')
                ->assertSee('Presensi Sholat Dhuhur')
                ->assertSee('Presensi Sholat Dhuha')
                ->assertSee('Pramuka')
                ->call('setTab', 'pendampingan')
                ->assertSee('Diskusi target belajar semester genap.')
                ->assertSee('Sesi konseling bersifat rahasia')
                ->assertDontSee('Rahasia Sensitif Siswa')
                ->assertSee('Beri dukungan positif di kelas')
                ->call('setTab', 'biodata')
                ->assertSee('Jl. Melati No. 12')
                ->assertSee('Bapak Andi');
        } finally {
            Carbon::setTestNow();
        }
    }
}
