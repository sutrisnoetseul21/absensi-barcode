# 🛠️ Bab 01: Portal Setup & Instalasi Awal (`/portal-setup`)

**Portal Setup & Instalasi** adalah titik awal wajib sebelum sekolah mulai menginput data guru, data siswa, maupun menjalankan presensi harian.

- **Alamat URL**: `https://sekolah.haflaitsolution.id/portal-setup`
- **Hak Akses**: `super_admin` atau `admin_portal_setup`

---

## 1. Dashboard Ringkasan Setup (`/portal-setup`)

Halaman utama Portal Setup menampilkan **Checklist Kesiapan Awal Sistem** dengan indikator progres **0% hingga 100%** (5 Langkah Utama):

### Cara Membaca Layar Dashboard:
1. **Navigasi Sidebar & Topbar**:
   - Di sebelah kiri (atau tombol garis tiga `☰` pada Mode HP) terdapat 4 menu utama beserta badge status **`OK`** bila sudah terisi: **Ringkasan & Ceklist**, **Sekolah, Tahun & Kelas**, **Master Jabatan**, dan **Master Mata Pelajaran**.
   - Di kanan atas tersedia pintasan **Web Utama** dan **Pilih Portal**.
2. **Inisialisasi Sistem (*Khusus Instalasi Baru*)**:
   - Apabila muncul banner peringatan kuning *"Role & Pengaturan Inti Sistem Belum Terpasang"*, klik tombol **`Inisialisasi Sistem Sekarang`** satu kali untuk memasang role bawaan sistem.
   - Jika 5 langkah sudah beres, tampil banner hijau **`Fondasi Sistem Siap (5/5 OK)!`** beserta progress bar hijau 100%.
3. **5 Kartu Checklist & Tombol Aksi Langsung**:
   - **Langkah 1 — Identitas & Jenjang Sekolah**: Menampilkan nama sekolah, jenjang, dan alamat → tombol **`Ubah Identitas Sekolah →`**.
   - **Langkah 2 — Tahun Ajaran Aktif**: Menampilkan tahun ajaran & semester berjalan (contoh `2026/2027`, Semester `Ganjil`) → tombol **`Kelola / Tambah Tahun Ajaran →`**.
   - **Langkah 3 — Master Kelas / Rombel**: Menampilkan jumlah kelas terdaftar (contoh `9 Kelas`) → tombol **`Kelola Master Kelas →`**.
   - **Langkah 4 — Master Jabatan**: Menampilkan jumlah jabatan aktif (contoh `11 Jabatan`) → tombol **`Kelola Master Jabatan →`**.
   - **Langkah 5 — Master Mata Pelajaran**: Menampilkan jumlah mapel (contoh `11 Mapel`) → tombol **`Kelola Mata Pelajaran →`**.

| 🖥️ Mode Web (Desktop) | 📱 Mode HP — Dashboard | 📱 Mode HP — Menu Sidebar |
| :---: | :---: | :---: |
| ![Dashboard Portal Setup Web](assets/bab-01-portal-setup/web-01-dashboard.png) | ![Dashboard Portal Setup HP](assets/bab-01-portal-setup/hp-01-dashboard.png) | ![Sidebar Portal Setup HP](assets/bab-01-portal-setup/hp-01-sidebar.png) |

---

## 2. Setting Dasar 3 Tab (`/portal-setup/dasar`)

Halaman ini memiliki **3 Tab** yang harus diselesaikan berurutan. Tab 2 (*Tahun Ajaran*) dan Tab 3 (*Master Kelas*) otomatis terkunci hingga **Tab 1** selesai disimpan.

### A. Tab 1 — Identitas, Jenjang & Status Sekolah (`?tab=sekolah`)

1. **Perhatikan Status Gembok di Atas Form**:
   - Bila data sudah pernah disimpan, muncul banner kuning **`Mode Terkunci (Aman)`** dan kolom menjadi nonaktif (*abu-abu*). Klik **`Buka Kunci Edit`** / **`Buka Kunci untuk Edit`** dan masukkan password Super Admin bila ingin mengubah data.
2. **Pilih Jenjang Sekolah**: Klik salah satu kartu:
   - **SD / MI** *(Kelas 1 – 6)*
   - **SMP / MTs** *(Kelas 7 – 9)*
   - **SMA / MA** *(Kelas X – XII)*
   - **SMK / MAK** *(Kelas X – XIII + Jurusan)*
3. **Pilih Status Sekolah**:
   - **Sekolah Negeri** *(label kepegawaian otomatis memakai NIP)*
   - **Sekolah Swasta / Yayasan** *(label kepegawaian otomatis memakai NIY / NUPTK)*
4. **Isi Identitas & Kontak Sekolah**:
   - **Nama Sekolah*** *(wajib)* & **Alamat Lengkap Sekolah*** *(wajib)*
   - **Kota / Kabupaten**, **Email Resmi Sekolah**, **Telepon Sekolah**
   - **Nama Kepala Sekolah** & **NIP / NIY Kepala Sekolah**
5. **Unggah Aset Visual** *(opsional, untuk Kartu OSIS, Rapor & Kop Surat)*:
   - **Logo Sekolah** (PNG/JPG, maks. 2MB)
   - **Logo Kabupaten / Pemda / Yayasan**
   - **Tanda Tangan Kepala Sekolah** (format PNG transparan)
6. Klik **`Simpan Identitas Sekolah`**, lalu klik **`Lanjut: Tahun Ajaran →`**.

| 🖥️ Mode Web — Bagian Atas (Jenjang & Identitas) | 🖥️ Mode Web — Bagian Bawah (Kontak, Kepsek & Logo) |
| :---: | :---: |
| ![Setup Identitas Sekolah Web 1](assets/bab-01-portal-setup/web-02-setup-dasar-sekolah-1.png) | ![Setup Identitas Sekolah Web 2](assets/bab-01-portal-setup/web-02-setup-dasar-sekolah-2.png) |

| 📱 Mode HP — Tab & Jenjang | 📱 Mode HP — Status & Biodata | 📱 Mode HP — Logo & Tombol Lanjut |
| :---: | :---: | :---: |
| ![Setup Identitas HP 1](assets/bab-01-portal-setup/hp-02-setup-dasar-sekolah-1.png) | ![Setup Identitas HP 2](assets/bab-01-portal-setup/hp-02-setup-dasar-sekolah-2.png) | ![Setup Identitas HP 3](assets/bab-01-portal-setup/hp-02-setup-dasar-sekolah-3.png) |

---

### B. Tab 2 — Tahun Ajaran Aktif (`?tab=tahun-ajaran`)

1. Di panel **Tambah Tahun Ajaran**:
   - Isi **Tahun Mulai** (contoh: `2026`) dan **Tahun Selesai** (contoh: `2027`).
   - Periksa kotak **Preview Label** (`2026/2027`).
   - Centang **`Langsung jadikan Tahun Ajaran Aktif`** bila tahun ajaran baru tersebut langsung digunakan.
   - Klik **`+ Simpan Tahun Ajaran`** *(atau buka kunci terlebih dahulu bila sedang dalam Mode Terkunci)*.
2. Di panel **Daftar Tahun Ajaran**:
   - Hanya ada **1 Tahun Ajaran** berstatus **`Aktif`** dalam satu waktu, lengkap dengan info jumlah rombel terhubung & enrollment siswa (contoh: `9 rombel terhubung • 27 enrollment siswa`).
   - Untuk tahun ajaran non-aktif (`Arsip`), tersedia tombol **`Jadikan Aktif`** dan **`Hapus`**.
3. Klik **`Lanjut: Master Kelas →`** di kanan atas panel daftar tahun ajaran.

| 🖥️ Mode Web (Desktop) | 📱 Mode HP — Form Tambah | 📱 Mode HP — Daftar Tahun Ajaran |
| :---: | :---: | :---: |
| ![Setup Tahun Ajaran Web](assets/bab-01-portal-setup/web-03-setup-dasar-tahun-ajaran.png) | ![Setup Tahun Ajaran HP 1](assets/bab-01-portal-setup/hp-03-setup-dasar-tahun-ajaran-1.png) | ![Setup Tahun Ajaran HP 2](assets/bab-01-portal-setup/hp-03-setup-dasar-tahun-ajaran-2.png) |

---

### C. Tab 3 — Master Kelas (`?tab=kelas`)

Anda dapat membuat seluruh kelas per tingkat dalam hitungan detik:

1. **Generate Massal Kelas** *(Panel Kiri Atas)*:
   - Pilih **Tingkat** (misal `Kelas 7 (SMP)`), **Format Tingkat** (`Angka (7, 10)` atau `Romawi (VII, X)`), **Pola Akhiran** (`Huruf (A, B, C...)` atau `Angka`), dan **Jumlah Rombel** (contoh `3`).
   - *(Khusus SMA/SMK)* Isi kolom **Jurusan / Kompetensi Keahlian** (misal `TKJ`, `RPL`, `MIPA`).
   - Cek kotak **Preview Nama Kelas** (contoh badge `7A`, `7B`, `7C`), lalu klik **`Generate 3 Kelas Sekaligus`**.
2. **Tambah Kelas Satuan** *(Panel Kiri Bawah)*: Untuk menambah satu kelas khusus secara manual.
3. **Daftar Kelas Terdaftar** *(Panel Kanan)*:
   - Kelas otomatis dikelompokkan per tingkat (`TINGKAT 7`, `TINGKAT 8`, `TINGKAT 9`) beserta jumlah siswa masing-masing (misal `3 siswa`).
   - Setiap kartu kelas memiliki tombol **`Edit`** dan **`Hapus`**.
   - Klik **`Lihat Ringkasan Ceklist →`** untuk kembali ke dashboard setup.

| 🖥️ Mode Web (Desktop) | 📱 Mode HP (Mobile) |
| :---: | :---: |
| ![Setup Master Kelas Web](assets/bab-01-portal-setup/web-04-setup-dasar-kelas.png) | ![Setup Master Kelas HP](assets/bab-01-portal-setup/hp-04-setup-dasar-kelas.png) |

---

## 3. Master Jabatan Sekolah (`/portal-setup/jabatan`)

Menu ini terbuka setelah **Identitas Sekolah, Tahun Ajaran Aktif, dan Master Kelas** selesai (`OK`).

1. **Sinkron Jabatan Standar** *(Panel Kiri Atas)*:
   - Sistem menampilkan badge seluruh jabatan standar jenjang terkait (*Kepala Sekolah, Waka Kurikulum, Waka Kesiswaan, Waka Sarpras, Waka Humas, Guru BK, Operator, Tata Usaha, Pustakawan, Pembina Ekstrakurikuler, Kepala Lab*) beserta tanda centang `✓` jika sudah terpasang.
   - Klik **`Sinkronkan Jabatan Standar`** (buka gembok bila masih terkunci).
2. **Tambah Jabatan Tambahan** *(Panel Kiri Bawah)*:
   - Isi **Nama Jabatan** khusus sekolah (contoh: *Bendahara BOS, Kaprog TKJ*), lalu klik **`+ Tambah Jabatan`**. Jabatan ini otomatis muncul di pengaturan penerima WhatsApp & profil guru.
3. **Daftar Jabatan Terdaftar** *(Panel Kanan)*:
   - Jabatan berlabel **`Wajib SMP`** & **`Inti Sistem`** (seperti *Kepala Sekolah, Guru BK, para Waka*) berstatus **`Terproteksi`** agar integrasi WA dan SPIKAP tidak terganggu.
   - Jabatan di luar inti sistem (seperti *Operator, Tata Usaha*) menampilkan tombol **`Edit`** dan **`Hapus`**, beserta info jumlah guru yang menjabat.

| 🖥️ Mode Web (Desktop) | 📱 Mode HP (Mobile) |
| :---: | :---: |
| ![Master Jabatan Web](assets/bab-01-portal-setup/web-05-master-jabatan.png) | ![Master Jabatan HP](assets/bab-01-portal-setup/hp-05-master-jabatan.png) |

---

## 4. Master Mata Pelajaran (`/portal-setup/mapel`)

Langkah ke-5 sebelum mengisi bidang mata pelajaran Guru dan Pembelajaran Kelas:

1. **Sinkron Mapel Standar** *(Panel Kiri Atas)*:
   - Menampilkan badge **Daftar Mapel Standar** sesuai jenjang (contoh SMP: `PAI`, `PPKN`, `BIND`, `MTK`, `IPA`, `IPS`, `BING`, `PJOK`, `INF`, `SBK`, `BK`) dengan centang hijau `✓` jika sudah aktif.
   - Klik **`Sinkronkan Mapel Standar`** / **`Sinkron Ulang Mapel Standar`** untuk melengkapi mapel standar tanpa duplikasi. *(Untuk jenjang SMK, sinkronisasi mengisi mapel umum; mapel kejuruan ditambah lewat form di bawahnya)*.
2. **Tambah Mapel Tambahan** *(Panel Kiri Bawah)*:
   - Isi **Nama Mata Pelajaran*** (misal *Bahasa Daerah*, *Tahfidz Al-Quran*), **Kode Mapel** (*opsional*), dan **Kategori** (`Umum`, `Pilihan`, `Kejuruan`, `Muatan Lokal`), lalu klik **`+ Tambah Mata Pelajaran`**.
3. **Daftar Mata Pelajaran** *(Panel Kanan)*:
   - Menampilkan daftar lengkap beserta Kode Mapel, Kategori, dan jumlah penggunaan (`9 pengajaran • 0 ujian`).
   - Mapel yang sudah digunakan di Pembelajaran atau Ujian akan menampilkan tombol **`Edit`** dan label **`Dipakai`** (terproteksi dari hapus).

| 🖥️ Mode Web (Desktop) | 📱 Mode HP — Sinkron Mapel Standar | 📱 Mode HP — Form & Daftar Mapel |
| :---: | :---: | :---: |
| ![Master Mata Pelajaran Web](assets/bab-01-portal-setup/web-06-master-mapel.png) | ![Master Mapel HP 1](assets/bab-01-portal-setup/hp-06-master-mapel-1.png) | ![Master Mapel HP 2](assets/bab-01-portal-setup/hp-06-master-mapel-2.png) |

---

## 5. Keamanan Gembok Edit (*Proteksi Setup Dasar & Jabatan*)

Begitu Setup Dasar (Tab 1–3) dan Jabatan Wajib sudah berstatus **OK**, form masuk ke **Mode Terkunci (Aman)** agar data pondasi sekolah tidak berubah secara tidak sengaja:

1. Klik tombol oranye **`Buka Kunci Edit`** / **`Buka Gembok Edit`** di banner kuning (atau tombol di bawah form).
2. Masukkan password akun **Super Admin** pada modal *Verifikasi Super Admin*, lalu klik **`Verifikasi & Buka Kunci`**.
3. Lakukan perubahan yang diperlukan, lalu klik **`Kunci Kembali`** / **`Kunci Gembok Kembali`** bila sudah selesai.

> [!IMPORTANT]
> Setelah kelima langkah di `/portal-setup` berstatus **OK (100%)**, seluruh portal operasional pada `/pilih-portal` otomatis terbuka. Lanjutkan ke **[Bab 02: Portal Sistem (`/portal-sistem`)](02-portal-sistem.md)**.

---

## 6. Navigasi
- ⬅️ Sebelumnya: **[Bab 00: Pendahuluan, Login & Pilih Portal](00-pendahuluan-login-dan-pilih-portal.md)**
- ➡️ Selanjutnya: **[Bab 02: Portal Sistem (`/portal-sistem`)](02-portal-sistem.md)**
- 🌐 Versi Web HTML: **[Buka Buku Panduan HTML (`index.html`)](index.html#bab-01)**
