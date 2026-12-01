# Bab 02 — Portal Sistem (`/portal-sistem`)

Portal Sistem adalah pusat kendali **keamanan akses, pemeliharaan portal, tampilan tema, siaran notifikasi Android, pengaturan modul publik, dan notifikasi WhatsApp otomatis**.

> [!NOTE]
> **Fokus Tampilan Web (Desktop):** Sesuai kebutuhan operasional administrator, seluruh panduan pada Bab 02 ini difokuskan pada tampilan **Web (Laptop/Komputer)** karena pengelolaan hak akses, penjadwalan gateway WhatsApp, serta penyuntingan template pesan massal lebih nyaman dilakukan di layar lebar.

---

## 1. Dashboard Portal Sistem (`/portal-sistem`)

Halaman utama Portal Sistem langsung merangkum kondisi server dan akses dalam satu layar:

- **Status Sistem di Banner Atas**:
  - **WA Gateway**: Menampilkan status aktif/nonaktif koneksi WhatsApp (`Nonaktif` atau `Aktif`).
  - **Scheduler**: Memantau apakah penjadwal otomatis Laravel (`cron`/scheduler) berjalan normal (contoh: `Aktif (< 1 mnt)`).
- **4 Kartu Statistik Utama**:
  1. **Akun Staf/Admin** (`Total Akun Panel`) — jumlah seluruh akun non-siswa yang dapat masuk ke panel manajemen.
  2. **Super Admin** (`Akses Penuh Sistem`) — jumlah pemegang kendali penuh.
  3. **Admin Modul/Portal** (`Akademik, Presensi, Web, dll`) — jumlah operator portal tertentu.
  4. **Role Spatie Aktif** (`Izin Peran Sistem`) — jumlah role aktif di basis data.
- **3 Kelompok Menu**:
  1. **Manajemen Akses, Saklar & Tema**: *Manajemen User & Akses*, *Mode Maintenance & Pengumuman*, *Broadcast Pesan Aplikasi Android*, *Tema Sistem & Website*.
  2. **Gateway & Pengaturan Modul**: *Pengaturan Koneksi WhatsApp*, *Pengaturan Modul SPIKAP*, *Pengaturan Layanan Publik*, *Pengaturan Tracer Alumni*.
  3. **Pusat Notifikasi WhatsApp Otomatis**: *Notif WA Presensi Harian*, *Notif WA Jurnal Mengajar (KBM)*, *Notif WA SPIKAP (Konseling)*, *Notif WA Janjian Guru Wali*, *Notif WA Pelayanan Publik*.

![Dashboard Portal Sistem - Web](assets/bab-02-portal-sistem/web-01-dashboard.png)

---

## 2. Manajemen User & Hak Akses Portal

Menu **Manajemen User & Akses** memiliki pop-up pilihan cepat sebelum masuk ke halaman daftar atau tambah akun.

### a. Pop-up Menu Cepat Manajemen User & Akses

Saat mengklik kartu **Manajemen User & Akses** di Dashboard, muncul jendela pilihan:
- **Tambah User / Admin Baru** — langsung membuka formulir pembuatan akun baru (`/portal-sistem/users/create`).
- **Lihat & Atur Hak Akses Portal** — membuka tabel seluruh akun dan pengaturan role (`/portal-sistem/users`).

![Pop-up Manajemen User dan Akses - Web](assets/bab-02-portal-sistem/web-02-popup-users.png)

### b. Membuat User / Admin Baru (`/portal-sistem/users/create`)

1. Isi bagian **Informasi Akun & Pengguna**:
   - **Nama Lengkap** & **Alamat Email** (digunakan untuk login).
   - **No. HP / WhatsApp** (opsional, untuk notifikasi).
   - **Terhubung dengan Data Guru (Opsional)** — hubungkan dengan profil guru bila akun ini milik pendidik/wali kelas agar jadwal dan kelas ajarnya otomatis terbaca di Portal Guru.
   - **Password** & **Konfirmasi Password** (minimal 8 karakter).
2. Pada bagian **Hak Akses Panel (Role)**, centang role portal yang diberikan (misal `super_admin`, `admin_akademik`, `guru`, `petugas_perpustakaan`, dll).
3. Klik **Buat** untuk menyimpan.

![Buat User dan Akses Baru - Web](assets/bab-02-portal-sistem/web-03-users-create.png)

### c. Daftar User & Ubah Password (`/portal-sistem/users`)

Di halaman daftar user (`/portal-sistem/users`), Super Admin dapat:
- Mencari akun menggunakan kotak **Cari** atau menandai banyak akun sekaligus.
- Melihat keterhubungan akun pada kolom **Terkait Guru** serta daftar **Hak Akses (Roles)** masing-masing.
- Mengklik tombol kunci **Ubah Password** pada baris akun untuk mereset kata sandi pengguna secara cepat tanpa harus mengedit profil lengkap.
- Mengklik **Edit** pada baris akun bila ingin mengubah nama, tautan guru, atau mencentang ulang hak akses role-nya.

![Daftar Manajemen User dan Akses - Web](assets/bab-02-portal-sistem/web-04-users-list.png)

---

## 3. Mode Maintenance Portal & Pengumuman Global (`/portal-sistem/maintenance-portal`)

Digunakan untuk menutup akses portal sementara saat perawatan sistem, membuka/menutup layanan formulir publik, serta menayangkan pengumuman resmi ke seluruh portal.

1. **Portal Siswa (Aplikasi & Web)** (`/portal-siswa`): Aktifkan saklar **Maintenance Mode Portal Siswa** untuk menutup akses siswa sementara dan isi **Pesan Maintenance untuk Siswa**.
2. **Portal Guru & Kurikulum** (`/portal-guru`): Aktifkan saklar **Maintenance Mode Portal Guru** dan isi **Pesan Maintenance untuk Guru** bila ada pemeliharaan di portal pengajar.

![Mode Maintenance Bagian 1 - Web](assets/bab-02-portal-sistem/web-05-maintenance-1.png)

3. **Portal Perpustakaan** (`/portal-perpustakaan`): Saklar maintenance terpisah untuk pustakawan.
4. **Formulir Pengaduan Publik (`/pengaduan`)**: Aktifkan atau nonaktifkan penerimaan pengaduan masyarakat secara terbuka, lalu atur **Pesan Saat Pengaduan Ditutup** jika sedang ditutup.

![Mode Maintenance Bagian 2 - Web](assets/bab-02-portal-sistem/web-05-maintenance-2.png)

5. **Tracer Study & Direktori Alumni (`/alumni`)**: Kontrol buka/tutup formulir isian lulusan secara publik beserta pesan penutupannya.
6. **Siaran Pengumuman Sistem Global**: Aktifkan saklar **Tampilkan Pengumuman Sistem** untuk menampilkan banner kuning/biru di **semua portal** (Siswa, Guru, Akademik, Presensi, Perpustakaan), lalu isi **Isi Teks Pengumuman Global**.
7. Klik **Simpan Pengaturan** di kiri bawah.

![Mode Maintenance Bagian 3 - Web](assets/bab-02-portal-sistem/web-05-maintenance-3.png)

---

## 4. Broadcast Notifikasi Aplikasi Android (`/portal-sistem/pesan-massal-android`)

Mengirim pengumuman pop-up langsung ke ponsel pengguna aplikasi Android sekolah melalui Firebase Cloud Messaging (FCM).

- **3 Kartu Ringkasan Perangkat Terhubung**: Memantau total HP terhubung (token FCM aktif), perangkat Siswa, dan perangkat Guru.
- **Konfigurasi Pesan**:
  1. Pilih **Target Penerima** (misalnya *Semua Pengguna (Siswa & Guru)*, hanya Siswa, atau hanya Guru).
  2. Tentukan **Masa Aktif Pesan (TTL / Kedaluwarsa di Server Firebase)** (default `1 Bulan / Maksimal (28 Hari)`).
  3. Isi **Judul Notifikasi** (maks. 100 karakter) dan **Isi Pesan / Pengumuman** (maks. 500 karakter).
  4. Klik **Kirim Pesan Massal Sekarang**.

![Broadcast Pesan Massal Android - Web](assets/bab-02-portal-sistem/web-06-pesan-massal-android.png)

---

## 5. Pengaturan Tema Sistem & Website (`/portal-sistem/theme-settings-page`)

Menyeragamkan warna identitas visual di seluruh portal internal dan halaman website publik.

- **Tab Preset Cepat**: Pilih salah satu dari 6 skema warna siap pakai (*Ocean Blue*, *Emerald Green*, *Rose Sunset*, *Amber Gold*, *Monochrome Dark*, atau *Default Bawaan (Indigo Slate)*).
- **Tab Palet Manual**: Atur kode warna HEX secara presisi jika sekolah memiliki warna branding khusus.
- Tersedia tombol **Reset ke Tema Bawaan** di kanan atas untuk mengembalikan warna standar kapan saja.

![Pengaturan Tema Sistem dan Website - Web](assets/bab-02-portal-sistem/web-07-tema.png)

---

## 6. Pengaturan Koneksi Gateway WhatsApp (`/portal-sistem/koneksi-wa`)

Menghubungkan aplikasi dengan server **Evolution API** sebagai mesin pengirim notifikasi WhatsApp resmi sekolah.

1. Pastikan banner **Status Sistem & Worker** menunjukkan **Scheduler & Queue Worker: Aktif** (agar antrean pesan terkirim otomatis dan aman dari blokir).
2. Aktifkan saklar **Aktifkan Layanan WhatsApp Gateway (Global)**.
3. **Konfigurasi Server Evolution API**: URL server (`Base URL`) dan `API Key` dikelola di file `.env` server demi keamanan, sedangkan di halaman ini Anda mengisi **Nama Instance / Session** dan **Nomor WA Pengirim**.
4. **Pengaturan Keamanan & Jam Kirim (Anti-Ban)**:
   - Atur **Jeda Antar Pesan (Detik)** (disarankan minimal 5 detik).
   - Atur **Jam Mulai Kirim** (contoh `06:00`) dan **Jam Selesai Kirim** (contoh `17:00`) agar pesan tidak terkirim tengah malam.
5. Gunakan tombol **Test Koneksi Evolution API** di kanan atas untuk memastikan instance terhubung.

![Pengaturan Koneksi Gateway WhatsApp - Web](assets/bab-02-portal-sistem/web-08-koneksi-wa.png)

---

## 7. Pengaturan Modul Aplikasi (SPIKAP, Layanan Publik & Tracer Alumni)

Kelompok menu ini mengatur identitas, teks tampilan, dan otoritas khusus di tiap modul publik/konseling:

### a. Pengaturan Modul SPIKAP (`/portal-sistem/pengaturan-spikap`)

Mengatur **Identitas Modul** (*Nama Aplikasi/Menu*, *Sub-Judul*, *Slug URL Publik* misal `spikap`, serta *Kepanjangan / Nama Resmi*) dan **Pengaturan Wewenang Kasus Darurat**, yaitu memilih peran mana saja (**Kepala Sekolah**, **Guru BK**, **Wali Kelas**, **Waka Kesiswaan**) yang berhak menerima dan menindaklanjuti laporan berisiko tinggi (seperti perundungan berat, kekerasan, atau kerahasiaan tinggi).

![Pengaturan Modul SPIKAP - Web](assets/bab-02-portal-sistem/web-09-pengaturan-spikap.png)

### b. Pengaturan Modul Layanan Publik & Pengaduan (`/portal-sistem/pengaturan-layanan-publik`)

- **Bagian 1 — Identitas & Tampilan Formulir Publik (`/pengaduan`)**: Mengisi *Judul Halaman Pengaduan*, *Sub-Judul*, *Deskripsi Pengantar*, dan *Teks Tombol Kirim Laporan*. (Catatan: saklar buka/tutup formulir berada di menu *Mode Maintenance Portal*).

![Pengaturan Layanan Publik Bagian 1 - Web](assets/bab-02-portal-sistem/web-10-layanan-publik-1.png)

- **Bagian 2 — Gambar Visi & Misi, Maklumat, SP4N-LAPOR! & IKM**: Mengunggah poster/gambar **Visi & Misi Pelayanan**, menuliskan **Maklumat Pelayanan Sekolah**, serta menyematkan tautan eksternal resmi (*Link SP4N-LAPOR!*, *Link SIPPN MenPANRB*, *Link Halo Pengaduan Daerah*, dan *Link Survei Kepuasan Masyarakat (IKM)*).

![Pengaturan Layanan Publik Bagian 2 - Web](assets/bab-02-portal-sistem/web-10-layanan-publik-2.png)

### c. Pengaturan Modul Tracer Study Alumni (`/portal-sistem/pengaturan-tracer-alumni`)

Mengatur **Judul Besar Banner**, **Teks Tombol Formulir**, dan **Deskripsi Pengantar** pada halaman publik pelacakan alumni (`/alumni`).

![Pengaturan Tracer Study Alumni - Web](assets/bab-02-portal-sistem/web-11-tracer-alumni.png)

---

## 8. Pusat Notifikasi WhatsApp Otomatis

Seluruh notifikasi WhatsApp dipisahkan per modul agar admin bebas menyalakan, menjadwalkan jam potong (*Cut-off Time*), melakukan kirim manual terbatas, dan menyunting template pesan menggunakan *placeholder* dinamis (seperti `{nama}`, `{kelas}`, `{jam}`, `{tanggal}`).

### a. Notifikasi WA Presensi Harian (`/portal-sistem/wa-presensi`)

Halaman ini memiliki **7 Tab Terpisah** lengkap dengan kalender status hari efektif/libur dan info aktivitas *Scheduler*.

1. **Tab 1 — Notifikasi Kehadiran Siswa (Hadir, Terlambat & Sakit/Izin/Alpa)**: Mengatur saklar dan template WA ke orang tua saat siswa scan tepat waktu, terlambat, atau berstatus Sakit/Izin/Alpa.

![WA Presensi Tab 1 Hadir dan Terlambat - Web](assets/bab-02-portal-sistem/web-12-wa-presensi-1-hadir-telat.png)

![WA Presensi Tab 1 Sakit Izin Alpa - Web](assets/bab-02-portal-sistem/web-12-wa-presensi-2-sakit-izin-alpa.png)

2. **Tab 2 — Notifikasi Belum Hadir (Cut-off)**: Mengatur **Jam Pengecekan Otomatis (Cut-off Time)** (misal `07:30 AM`) untuk mengirim pengingat otomatis ke siswa/orang tua yang belum melakukan scan masuk. Dilengkapi tombol **Kirim Manual Notif Belum Hadir (Maks 5x/Hari)** dengan pengaman hari libur.

![WA Presensi Tab 2 Belum Hadir - Web](assets/bab-02-portal-sistem/web-12-wa-presensi-3-belum-hadir.png)

3. **Tab 3 — Notifikasi Sholat Dhuhur**: Mengirim pengingat/laporan otomatis ke siswa & orang tua bagi siswa yang belum tercatat absen jamaah Dhuhur melewati *Cut-off Time*, lengkap dengan tombol **Kirim Manual**.

![WA Presensi Tab 3 Sholat Dhuhur - Web](assets/bab-02-portal-sistem/web-12-wa-presensi-4-sholat-dhuhur.png)

4. **Tab 4 — Notifikasi Ekstrakurikuler**: Mengirim pemberitahuan ketidakhadiran ekskul setelah sesi berakhir sesuai jadwal, ditambah tombol **Kirim Manual Notif Ekskul Hari Ini**.

![WA Presensi Tab 4 Ekstrakurikuler - Web](assets/bab-02-portal-sistem/web-12-wa-presensi-5-ekstrakurikuler.png)

5. **Tab 5 — Notifikasi Ijin Online**: Mengatur 2 alur pesan: **(1) Pengajuan Ijin Online (Oleh Siswa)** yang dikirim ke Wali Kelas/Petugas, dan **(2) Persetujuan Ijin Online (Oleh Guru)** yang dikirim kembali ke Siswa/Orang Tua saat disetujui atau ditolak.

![WA Presensi Tab 5 Ijin Online - Web](assets/bab-02-portal-sistem/web-12-wa-presensi-6-ijin-online.png)

6. **Tab 6 — Laporan Harian Kelas (Untuk Wali Kelas)**: Rekapitulasi daftar siswa hadir/terlambat/belum hadir per kelas yang dikirim otomatis setiap hari ke masing-masing **Wali Kelas** pada *Cut-off Time* (misal `08:00 AM`).

![WA Presensi Tab 6 Laporan Harian Wali Kelas - Web](assets/bab-02-portal-sistem/web-12-wa-presensi-7-laporan-harian.png)

7. **Tab 7 — Rekap Seluruh Sekolah (Untuk Kepala Sekolah)**: *Helicopter View* ringkasan persentase kehadiran seluruh tingkat/angkatan sekolah yang dikirim otomatis ke **Kepala Sekolah** pada jam yang ditentukan (misal `08:15 AM`).

![WA Presensi Tab 7 Rekap Kepala Sekolah - Web](assets/bab-02-portal-sistem/web-12-wa-presensi-8-rekap-sekolah.png)

---

### b. Notifikasi WA & Android Jurnal Mengajar / KBM (`/portal-sistem/wa-jurnal-mengajar`)

Mengatur **2 saluran terpisah** saat guru mencatat ketidakhadiran siswa (Alpa/Sakit/Izin/Terlambat) atau pelanggaran/kejadian di dalam jam pelajaran:
- **Bagian 1 — Saluran WhatsApp (Ke Wali Kelas & Orang Tua)**: Aktifkan dan sunting template laporan real-time ketika terjadi ketidakhadiran/catatan penting di kelas.

![WA Jurnal Mengajar Bagian 1 WhatsApp - Web](assets/bab-02-portal-sistem/web-13-wa-jurnal-1.png)

- **Bagian 2 — Saluran Push Notifikasi Android (FCM) & Placeholder**: Aktifkan pengiriman notifikasi pop-up ke aplikasi Android Siswa dan Wali Kelas, lengkap dengan daftar panduan *placeholder* (`{nama_siswa}`, `{mapel}`, `{guru}`, `{jam_ke}`, dll).

![WA Jurnal Mengajar Bagian 2 FCM Android - Web](assets/bab-02-portal-sistem/web-13-wa-jurnal-2.png)

---

### c. Notifikasi WA SPIKAP (`/portal-sistem/wa-spikap`)

Mengatur alur komunikasi sistem konseling & laporan kasus siswa:
1. **Laporan Darurat Masuk** (ditujukan ke **Kepala Sekolah & Tim Darurat**) + **Laporan Biasa Masuk** (ke **Guru BK / Wali Kelas**).

![WA SPIKAP Bagian 1 Darurat dan Biasa - Web](assets/bab-02-portal-sistem/web-14-wa-spikap-1.png)

2. **Tanda Terima & Apresiasi Laporan** (ke **Siswa Pelapor & Orang Tua**) agar pelapor yakin laporannya sudah masuk ke sistem.

![WA SPIKAP Bagian 2 Tanda Terima Siswa dan Ortu - Web](assets/bab-02-portal-sistem/web-14-wa-spikap-2.png)

3. **Perkembangan Penanganan (Update Status)** (ke **Siswa & Orang Tua**) ketika status laporan berubah (*Diproses*, *Dalam Mediasi*, atau *Selesai*).

![WA SPIKAP Bagian 3 Update Status - Web](assets/bab-02-portal-sistem/web-14-wa-spikap-3.png)

---

### d. Notifikasi WA Janjian Guru Wali (`/portal-sistem/wa-guru-wali`)

Dikhususkan untuk penjadwalan **pertemuan/konseling tatap muka** antara siswa dengan Guru Wali (sementara pesan chat biasa tetap berjalan real-time di dalam portal):
- **Bagian 1 — Saat Siswa Mengajukan Janji Temu Baru** (notifikasi ke **Guru Wali**).

![WA Guru Wali Bagian 1 Pengajuan Janji - Web](assets/bab-02-portal-sistem/web-15-wa-guru-wali-1.png)

- **Bagian 2 — Saat Janjian Diterima / Dijadwalkan** (konfirmasi waktu & tempat ke **Siswa & Orang Tua**).

![WA Guru Wali Bagian 2 Konfirmasi Jadwal - Web](assets/bab-02-portal-sistem/web-15-wa-guru-wali-2.png)

---

### e. Notifikasi WA Pelayanan Publik (`/portal-sistem/wa-pelayanan-publik`)

Mengelola notifikasi otomatis untuk formulir pengaduan terbuka (`/pengaduan`):
- **Bagian 1 — Pengaduan Baru Masuk** (notifikasi ke **Petugas / Kepala Sekolah** + **Tanda Terima & Nomor Tiket** ke **Pelapor**).

![WA Pelayanan Publik Bagian 1 Tiket Masuk - Web](assets/bab-02-portal-sistem/web-16-wa-pelayanan-publik-1.png)

- **Bagian 2 — Update Status & Tindak Lanjut Pengaduan** ke **Pelapor** (sistem otomatis melewati pengiriman WA jika pelapor tidak mencantumkan nomor HP).

![WA Pelayanan Publik Bagian 2 Update Status - Web](assets/bab-02-portal-sistem/web-16-wa-pelayanan-publik-2.png)
