# 📖 Bab 00: Pendahuluan, Cara Login & Pilih Portal

Bab ini membahas langkah paling awal untuk masuk ke sistem **Smart School ERP & Presensi Barcode** melalui halaman login terpadu (`/login`) dan cara sistem mengarahkan pengguna sesuai hak akses/tugasnya.

---

## 1. Alur Masuk ke Sistem (Otomatis Sesuai Tugas)

```text
Buka URL Sekolah (/login)
   └──► Isi Username (Email / NIP / NISN) & Password
           └──► Selesaikan Verifikasi Keamanan
                   ├──► Jika hanya ditugaskan 1 portal (misal: hanya Guru / hanya Siswa / 1 Admin modul)
                   │      └──► Langsung diarahkan ke portal yang ditugaskan
                   └──► Jika memiliki > 1 portal (misal: Super Admin, atau Guru + Petugas Perpus)
                          └──► Tampil layar Pilih Portal (/pilih-portal) berisi portal sesuai tugasnya
```

> [!IMPORTANT]
> **Pengarahan Otomatis (Single Portal)**: Apabila seorang pengguna hanya bertugas sebagai **Guru** (tanpa tugas tambahan portal lain), **Siswa**, atau hanya diberi akses **1 portal tertentu** (misalnya khusus **Portal Presensi** saja), maka setelah berhasil login pengguna akan **langsung masuk ke portal tersebut** tanpa melewati layar `/pilih-portal`.

> [!TIP]
> Aplikasi mendukung tampilan **Web (Desktop/Laptop)** maupun **HP (Smartphone)** secara responsif. Di bawah ini disertakan tangkapan layar untuk kedua mode tersebut.

---

## 2. Halaman Login Terpadu (`/login`)

- **Alamat URL**: `https://sekolah.haflaitsolution.id/login`
- **Siapa yang bisa masuk**: Semua pengguna (*Super Admin, Admin Modul, Guru/GTK, Petugas Presensi, Pustakawan, dan Siswa*).

### Langkah-langkah Login:
1. Buka alamat `/login` melalui browser di laptop/PC maupun HP.
2. Pada kolom **Username / NISN / Email**, masukkan salah satu identitas akun Anda:
   - **Super Admin / Admin**: alamat email akun admin (contoh: `admin@smpn1majenang.sch.id`).
   - **Guru / GTK**: email login, NIP, atau prefix username.
   - **Siswa**: NISN siswa atau email login siswa (contoh: `0013260001`).
3. Masukkan **Password** akun Anda.
4. Centang **Ingat sesi ini** (*opsional*) bila memakai perangkat pribadi.
5. Selesaikan verifikasi keamanan pada formulir (*widget keamanan Turnstile atau pertanyaan hitung angka*).
6. Klik tombol **Masuk ke Sistem**.

### Tampilan Halaman Login

| 🖥️ Mode Web (Desktop `1440×900`) | 📱 Mode HP (Mobile `390×844`) |
| :---: | :---: |
| ![Tampilan Web Halaman Login](assets/bab-00-pendahuluan/web-01-login.png) | ![Tampilan HP Halaman Login](assets/bab-00-pendahuluan/hp-01-login.png) |

---

## 3. Layar Hub Pilih Portal (`/pilih-portal`)

- **Alamat URL**: `https://sekolah.haflaitsolution.id/pilih-portal`
- Layar ini **hanya tampil** bagi pengguna yang memiliki **lebih dari satu akses portal** (contoh: *Super Admin*, atau *Guru yang merangkap sebagai Petugas Perpustakaan / Admin Akademik*).
- Kartu yang tampil **otomatis menyesuaikan tugas akun** tersebut — portal yang tidak ditugaskan tidak akan dimunculkan.

### Daftar Kartu Portal (Tampilan Penuh Super Admin):
1. **Beranda (`/`)**: Kembali ke halaman utama portal layanan publik sekolah.
2. **Portal Guru (`/portal-guru`)**: Monitoring absensi kelas binaan, permohonan ijin siswa, Jurnal Mengajar, SI-WALI, BK, dan profil guru.
3. **Portal Presensi (`/portal-presensi`)**: Dashboard rekap absensi, Kiosk scanner gerbang, input presensi manual, cetak laporan & kartu presensi.
4. **Portal Perpustakaan (`/portal-perpustakaan`)**: Katalog buku, sirkulasi peminjaman, buku tamu pengunjung & barcode buku.
5. **Portal Web (`/portal-web`)**: *Command center* untuk mengelola artikel, berita, pengumuman, prestasi, layanan publik, alumni, dan halaman depan sekolah.
6. **Portal Setup & Instalasi (`/portal-setup`)**: Konfigurasi awal identitas sekolah, tahun ajaran aktif, struktur kelas, jabatan, dan mata pelajaran sebelum operasional.
7. **Portal Akademik (`/portal-akademik`)**: Manajemen data guru, siswa, rombongan belajar, enrollment kelas, supervisi jurnal, SI-WALI, ekstrakurikuler, dan operasional kurikulum.
8. **Portal Sistem (`/portal-sistem`)**: Manajemen akun admin, hak akses portal, gateway WhatsApp, mode maintenance, tema, serta broadcast notifikasi Android.
9. **Keluar**: Mengakhiri sesi dan keluar dari akun.

*(Catatan: Untuk akun **Siswa**, karena hanya memiliki akses **Portal Siswa (`/portal-siswa`)**, setelah login siswa langsung masuk ke Portal Siswa secara otomatis).*

> [!IMPORTANT]
> **Status Portal Terkunci Sebelum Setup**: Apabila **Identitas Sekolah** (*Nama Sekolah & Alamat*) di `/portal-setup/dasar` belum pernah disimpan, portal operasional selain **Portal Setup** dan **Portal Sistem** akan tampil berlabel **`Terkunci`**. Silakan lanjut ke **[Bab 01: Portal Setup (`/portal-setup`)](01-portal-setup.md)** untuk membukanya.

### A. Tampilan Hub Pilih Portal Penuh (Super Admin)

| 🖥️ Mode Web (Desktop) | 📱 Mode HP — Bagian 1 | 📱 Mode HP — Bagian 2 |
| :---: | :---: | :---: |
| ![Tampilan Web Pilih Portal Lengkap](assets/bab-00-pendahuluan/web-02-pilih-portal.png) | ![Tampilan HP Pilih Portal Bagian 1](assets/bab-00-pendahuluan/hp-02-pilih-portal.png) | ![Tampilan HP Pilih Portal Bagian 2](assets/bab-00-pendahuluan/hp-02-pilih-portal-2.png) |

### B. Contoh Tampilan Akun dengan Tugas Tertentu
Pada contoh di bawah ini, akun guru ditugaskan merangkap sebagai **Petugas Perpustakaan**, sehingga kartu yang muncul hanya **Beranda**, **Portal Guru**, **Portal Perpustakaan**, dan **Keluar**:

| 🖥️ Contoh Tampilan Pilih Portal Sesuai Tugas (Guru + Perpustakaan) |
| :---: |
| ![Pilih Portal Akun Guru dan Perpustakaan](assets/bab-00-pendahuluan/web-03-pilih-portal-terbatas.png) |

---

## 4. Navigasi Selanjutnya
- 👉 Lanjutkan ke **[Bab 01: Setup & Instalasi Awal (`/portal-setup`)](01-portal-setup.md)** atau buka versi interaktif **[Buku Panduan Web HTML](index.html)**.
