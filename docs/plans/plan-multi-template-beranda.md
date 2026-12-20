# Implementation Plan — Multi-Template Tampilan Web Depan (Beranda)

Dokumen spesifikasi teknis siap eksekusi untuk membangun sistem **Multi-Template Website Depan (Beranda)** yang dapat dipilih melalui **`/portal-sistem/theme-settings-page`**, dimulai dari **4 template awal** (`classic`, `editorial`, `corporate`, `showcase`) dengan arsitektur registry yang mudah ditambah template baru di masa depan.

---

## 1. Konteks Codebase Saat Ini

- **Pengaturan Tema Saat Ini**:
  - Base page: `app/Filament/Pages/ThemeSettingsPage.php` (Filament v4 `Schema`, `Tabs`, `ColorPicker`, `Actions`).
  - Portal Sistem page: `app/Filament/Sistem/Pages/SistemThemeSettingsPage.php` (extends `ThemeSettingsPage`, slug `theme-settings-page`, akses `isSuperAdmin()` / `hasRole('admin_portal_sistem')`).
  - Saat ini hanya menyimpan 6 kolom warna (`theme_primary`, `theme_secondary`, `theme_accent`, `theme_warning`, `theme_danger`, `theme_info`) ke tabel `school_settings` (`App\Models\PengaturanSekolah`) dan menghapus cache `public_pengaturan_sekolah`.
- **Beranda Publik Saat Ini**:
  - Route: `GET /` → `App\Http\Controllers\BerandaController@index` (`routes/web.php`).
  - View utama: `resources/views/beranda/index.blade.php`.
  - Navbar: `resources/views/components/public-dashboard/navbar.blade.php` (`@props(['pengaturanSekolah' => null, 'alwaysDark' => false])`).
  - 12 section modular di `resources/views/beranda/sections/`:
    `hero`, `sambutan`, `profil`, `widget`, `statistik`, `fasilitas`, `guru`, `prestasi`, `berita`, `pengumuman`, `galeri`, `footer`.
- **Variabel Data dari `BerandaController::index()`**:
  - `$sekolah` (`PengaturanSekolah`), `$setting` (`WebSetting`), `$sarpras` (`Collection<WebSarpra>`), `$galeris` (`Collection<WebGaleri>`), `$pillars` (`Collection<WebPillar>`), `$artikels` (6 berita terbaru), `$pengumumans` (6 pengumuman terbaru), `$prestasis` (8 prestasi terbaru), `$stats` (`array` dari `HomepageStatsService`), `$webStats` (4 `WebStatistic`), `$quickLinks` (4 `WebQuickLink`), `$gurus` (`Collection<Guru>`).

---

## 2. Keputusan Arsitektur (Wajib Diikuti)

1. **Kolom Database**:
   - Tambah 1 kolom pada tabel `school_settings`:
     - `web_template`: `string(32)->default('classic')->after('theme_info')`
   - Jangan ubah skema `web_settings`, `web_artikels`, `web_galeris`, atau endpoint Posting API Muse.
2. **Central Template Registry (`app/Support/WebTemplateRegistry.php`)**:
   - Satu sumber kebenaran (*single source of truth*) untuk daftar template agar menambah template ke-5, ke-6, dst. cukup menambah 1 entri array + 1 folder Blade.
   - Struktur tiap entri:
     ```php
     'classic' => [
         'key'         => 'classic',
         'name'        => 'Klasik Modern (Default)',
         'tagline'     => 'Tata letak seimbang dengan hero penuh & slider guru',
         'description' => 'Tampilan standar yang familiar: hero penuh + running text, sambutan, visi-misi, widget 3 kolom, statistik, fasilitas, guru, prestasi, berita & galeri.',
         'view'        => 'beranda.templates.classic.index',
         'badge'       => 'Default',
         'accent_hint' => 'Cocok untuk semua jenis sekolah',
     ],
     ```
   - Method wajib pada `WebTemplateRegistry`:
     - `all(): array`
     - `keys(): array`
     - `exists(string $key): bool`
     - `resolve(?string $key): string` (fallback aman ke `'classic'`)
     - `viewFor(?string $key): string` (mengembalikan nama view Blade yang valid; jika view belum ada, fallback ke `'beranda.templates.classic.index'`)
     - `optionsForSelect(): array` (`['classic' => 'Klasik Modern (Default)', ...]`)
3. **Kombinasi Template × Palet Warna**:
   - Semua template **WAJIB** menggunakan CSS variable warna dinamis yang sudah ada (`--color-brand-primary`, `--color-brand-secondary`, `--color-brand-accent`, `--color-brand-warning`, `--color-brand-danger`, `--color-brand-info` dan kelas Tailwind `bg-brand-primary`, `text-brand-primary`, dll.) — **jangan hardcode warna brand tunggal** sehingga pelanggan bisa mengombinasikan 4 template × 6+ preset warna secara bebas.
4. **Shared Base Layout / Partials**:
   - Ekstrak `<head>` (favicon, Vite, font `Plus Jakarta Sans`, CSS variable `:root`, `@livewireStyles`) ke `resources/views/beranda/partials/head.blade.php` dan script umum (realtime clock, Swiper, `@livewireScripts`) ke `resources/views/beranda/partials/scripts.blade.php` agar semua template berbagi fondasi yang konsisten.
5. **Mode Pratinjau Admin (`?preview_template=<key>`)**:
   - Di `BerandaController::index(Request $request)`:
     - Cek `$previewKey = $request->query('preview_template')`.
     - Hanya aktifkan preview jika `$previewKey` valid (`WebTemplateRegistry::exists($previewKey)`) **DAN** user sedang login dengan hak akses admin (`auth()->user()?->isSuperAdmin() || auth()->user()?->hasRole('admin_portal_sistem')`).
     - Untuk pengunjung publik/non-admin, query `?preview_template=...` **diabaikan total** (tetap pakai `$sekolah->web_template`).
     - Saat mode preview aktif, tampilkan floating banner kecil di bawah layar (`resources/views/beranda/partials/preview-banner.blade.php`) berisi nama template yang sedang dipratinjau + tombol kembali ke `/portal-sistem/theme-settings-page`.
6. **Fitur Eksisting yang Wajib Tetap Berfungsi di SEMUA 4 Template**:
   - Fallback gambar hero: `$setting->hero_image` → `$sekolah?->hero_image_path` → `asset('hero-bg-school.png')`.
   - Running text dengan kecepatan terpisah: `$setting->running_text_speed` (desktop, default 20s) dan `$setting->running_text_speed_mobile` (mobile, default 30s), hanya tampil jika `$setting->running_text` terisi.
   - Sambutan Kepala Sekolah & Visi-Misi (dengan dukungan baca selengkapnya / tidak terlalu panjang di mobile).
   - Link CTA login/portal yang sadar status `@auth` (`/portal-siswa` untuk siswa, `/pilih-portal` untuk guru/admin, `/login` untuk tamu).
   - `<x-public-dashboard.navbar :pengaturanSekolah="$sekolah" />` (untuk template dengan background terang di atas, gunakan `:alwaysDark="false"` atau sesuaikan header agar kontras teks tetap terbaca jelas).
   - Penanganan aman untuk data kosong (`$artikels`, `$pengumumans`, `$prestasis`, `$galeris`, `$sarpras`, `$gurus`, `$quickLinks`, `$webStats` kosong tidak boleh menyebabkan error Blade).
   - Responsif mobile: hindari font terlalu besar di HP (`text-2xl sm:text-4xl lg:text-5xl`, bukan `text-5xl` di mobile) dan pastikan tidak ada horizontal overflow (`overflow-x-hidden`).

---

## 3. Blueprint Visual 4 Template Awal

### Template A — `classic` (*Klasik Modern — Default*)
- **View**: `resources/views/beranda/templates/classic/index.blade.php`
- **Desain**: 100% identik dengan `resources/views/beranda/index.blade.php` saat ini, tetap meng-`@include` seluruh `beranda.sections.*` eksisting agar **nol regresi** untuk sekolah yang sudah live.

### Template B — `editorial` (*Portal Berita / Majalah Sekolah*)
- **View**: `resources/views/beranda/templates/editorial/index.blade.php`
- **Karakter**: Fokus informasi & publikasi berita (ideal untuk sekolah yang rutin posting artikel/berita).
- **Urutan & Struktur Layout**:
  1. Navbar + Running Text bar tipis di atas/bawah navbar.
  2. **Hero Editorial (2 Kolom / Split 8:4)**:
     - Kiri (8 col): Berita terbaru #1 sebagai *Featured Headline Card* besar dengan foto cover, kategori, tanggal, ringkasan, dan link baca (fallback ke Hero Sekolah jika belum ada berita).
     - Kanan (4 col): Panel **Pengumuman Terbaru** (list vertikal rapi dengan badge tanggal) + tombol cepat **Masuk Portal / Login**.
  3. **Strip Statistik Ringkas** (4 kartu horizontal compact).
  4. **Grid Berita Terbaru + Sidebar Akses Cepat & Video YouTube** (8 col daftar berita terbaru kartu horizontal/grid; 4 col `quickLinks`, jadwal/jam realtime, & embed YouTube).
  5. **Band Profil & Sambutan Ringkas** (2 kolom sejajar: Sambutan Kepala Sekolah dengan foto bulat di kiri + Ringkasan Visi-Misi & tombol ke `/profil` di kanan).
  6. **Prestasi Unggulan** (kartu badge piala/kategori, 4 kolom desktop).
  7. **Tenaga Pendidik (Ringkas)** + tombol ke `/direktori-guru` + **Galeri Foto Masonry/Grid**.
  8. Footer (`beranda.sections.footer`).

### Template C — `corporate` (*Instansi Resmi & Elegan*)
- **View**: `resources/views/beranda/templates/corporate/index.blade.php`
- **Karakter**: Formal, berwibawa, terstruktur seperti portal resmi instansi pendidikan unggulan.
- **Urutan & Struktur Layout**:
  1. Navbar + **Hero Formal** (foto sekolah dengan overlay gelap elegan, tipografi tegas, badge akreditasi/portal resmi, 2 tombol CTA utama) + Running Text.
  2. **Floating Stat Bar** (`-mt-10` tumpang tindih ringan di bawah hero): 4 metrik utama sekolah (`$stats` / `$webStats`) dalam satu container putih bersih ber-shadow.
  3. **Blok Pimpinan & Visi-Misi Sejajar (2 Kolom)**:
     - Kiri: Kartu Sambutan Kepala Sekolah formal (foto, nama, jabatan, kutipan, tombol baca selengkapnya).
     - Kanan: Kartu Visi, Misi bernomor, & Pilar Keunggulan (`$pillars`).
  4. **Layanan Publik & Akses Cepat** (kartu ikon menonjol dari `$quickLinks` + tautan ke `/layanan-publik`, `/akademik`, `/faq`).
  5. **Fasilitas / Sarana Prasarana** (grid bersih 3–4 kolom).
  6. **Berita & Pengumuman Formal** (tab atau 2 kolom rapi) + **Prestasi Sekolah**.
  7. **Direktori Guru & Galeri Kegiatan** + Footer.

### Template D — `showcase` (*Visual Modern / Bento*)
- **View**: `resources/views/beranda/templates/showcase/index.blade.php`
- **Karakter**: Modern, segar, kaya visual — cocok untuk promosi PPDB & menampilkan foto kegiatan sekolah.
- **Urutan & Struktur Layout**:
  1. Navbar + **Full-Bleed Cinematic Hero** (`min-h-[78vh]`, teks tengah/kiri modern, pill badge, CTA kontras tinggi) + Running Text bergaya pill/modern.
  2. **Bento Grid Unggulan** (layout CSS Grid 12 kolom asimetris):
     - Kartu besar: Profil & Visi-Misi Sekolah.
     - Kartu sedang: Sambutan Kepala Sekolah + foto.
     - Kartu metrik: Statistik Siswa/Guru/Prestasi dengan aksen gradient `brand-primary`.
     - Kartu Akses Cepat (`$quickLinks`) & Video YouTube.
  3. **Galeri & Prestasi Visual Besar** (foto galeri 16:9 / 4:3 dengan hover zoom & caption overlay + slider/grid prestasi).
  4. **Berita & Pengumuman Modern** (kartu dengan sudut `rounded-3xl`, gambar dominan, badge kategori).
  5. **Fasilitas & Tenaga Pendidik** (kartu modern) + Footer.

---

## 4. Pembagian Tahap Eksekusi

### Tahap 1 — Pondasi Multi-Template, Panel Pilih Tema & Live Preview
1. **Migrasi**:
   - Buat `database/migrations/2026_12_21_100000_add_web_template_to_school_settings_table.php` (tambah kolom `web_template`, string 32, default `'classic'`).
2. **Model & Registry**:
   - Update `app/Models/PengaturanSekolah.php`: tambah `'web_template'` ke `$fillable`.
   - Buat `app/Support/WebTemplateRegistry.php` dengan 4 definisi template (`classic`, `editorial`, `corporate`, `showcase`) + helper `all()`, `exists()`, `resolve()`, `viewFor()`.
3. **Partials & Template Classic**:
   - Buat `resources/views/beranda/partials/head.blade.php`, `resources/views/beranda/partials/scripts.blade.php`, `resources/views/beranda/partials/running-text.blade.php`, dan `resources/views/beranda/partials/preview-banner.blade.php`.
   - Buat `resources/views/beranda/templates/classic/index.blade.php` (mempertahankan 100% tampilan eksisting).
   - Update `resources/views/beranda/index.blade.php` menjadi wrapper/fallback (atau langsung arahkan `BerandaController::index()` ke `WebTemplateRegistry::viewFor($activeTemplate)`).
4. **Controller (`app/Http/Controllers/BerandaController.php`)**:
   - Update `index(Request $request): View` untuk:
     - Membaca `$sekolah?->web_template` via `WebTemplateRegistry::resolve(...)`.
     - Mendukung `?preview_template=<key>` khusus admin (`isSuperAdmin()` / `hasRole('admin_portal_sistem')`).
     - Mengirim `$activeTemplate` dan `$isPreviewTemplate` ke view.
5. **UI Pemilihan Template di `/portal-sistem/theme-settings-page`**:
   - Update `app/Filament/Pages/ThemeSettingsPage.php`:
     - Tambah Tab baru **"Tampilan Web Depan"** (ikon `heroicon-o-window`) di `Tabs::make('Pengaturan Tema')`.
     - Gunakan custom Blade view field (`ViewField` atau `Radio` + preview cards via `resources/views/filament/forms/components/web-template-picker.blade.php`) yang menampilkan 4 kartu template: wireframe SVG mini berbeda untuk tiap template, nama, deskripsi singkat, badge *"Dipilih"*, dan tombol **"Pratinjau ↗"** (`url('/?preview_template=' . $key)`, `target="_blank"`).
   - Update `app/Filament/Sistem/Pages/SistemThemeSettingsPage.php` (dan `ThemeSettingsPage::save()`):
     - Ikut menyimpan `'web_template' => WebTemplateRegistry::resolve($data['web_template'] ?? null)` ke `PengaturanSekolah` dan memanggil `Cache::forget('public_pengaturan_sekolah')`.
6. **Feature Test Tahap 1**:
   - Buat `tests/Feature/Web/WebTemplateStage1Test.php`:
     - Default `web_template` merender template `classic`.
     - Menyimpan `web_template` lewat `SistemThemeSettingsPage` tersimpan ke database dan menghapus cache.
     - Fallback aman ke `classic` jika `web_template` di DB tidak valid.
     - `?preview_template=editorial` hanya aktif untuk Super Admin / `admin_portal_sistem`, dan diabaikan untuk tamu & siswa.

### Tahap 2 — Implementasi Template B (`editorial`) & Template C (`corporate`)
1. Buat `resources/views/beranda/templates/editorial/index.blade.php` (+ sub-partials jika perlu di `resources/views/beranda/templates/editorial/sections/`).
2. Buat `resources/views/beranda/templates/corporate/index.blade.php` (+ sub-partials jika perlu di `resources/views/beranda/templates/corporate/sections/`).
3. Pastikan keduanya:
   - Memakai `beranda.partials.head`, `beranda.partials.scripts`, `beranda.partials.running-text`, `beranda.partials.preview-banner`, `<x-public-dashboard.navbar>`, dan `beranda.sections.footer`.
   - Tidak mematahkan tampilan saat data berita/galeri/prestasi/guru kosong.
   - Mematuhi CSS variable warna dinamis dan responsif mobile.
4. **Feature Test Tahap 2** (`tests/Feature/Web/WebTemplateStage2Test.php`):
   - Render `GET /` dengan `web_template = 'editorial'` (dengan data lengkap & data kosong) → `200`, tampil nama sekolah, berita, pengumuman, running text.
   - Render `GET /` dengan `web_template = 'corporate'` (dengan data lengkap & data kosong) → `200`, tampil nama sekolah, visi-misi, statistik, quick links.

### Tahap 3 — Implementasi Template D (`showcase`), Polish & Dokumentasi
1. Buat `resources/views/beranda/templates/showcase/index.blade.php`.
2. Audit responsivitas mobile & tablet seluruh 4 template (padding, ukuran heading, grid collapse, tidak ada horizontal scroll).
3. **Feature Test Tahap 3** (`tests/Feature/Web/WebTemplateStage3Test.php`):
   - Render `GET /` dengan `web_template = 'showcase'` (data lengkap & data kosong) → `200`.
   - Uji perpindahan seluruh 4 template secara berurutan tanpa error.
4. Buat dokumentasi di `docs/MULTI_TEMPLATE_BERANDA.md` (termasuk panduan cara menambah Template E/F di masa depan dalam 2 langkah).

---

## 5. Checklist Verifikasi Wajib untuk AI Agent Pelaksana

Setiap selesai 1 tahap, jalankan dan pastikan semuanya lulus:
1. `php -l` pada seluruh file PHP baru/diubah.
2. `php artisan test tests/Feature/Web/WebTemplateStage*.php` → seluruh test **PASS**.
3. `php artisan view:cache && php artisan view:clear` → seluruh Blade terkompilasi tanpa syntax error.
4. Pastikan `tests/Feature/` existing terkait beranda/posting API (jika ada) tetap lulus tanpa regresi.
5. **Batasan Penting**:
   - Jangan ubah tampilan/perilaku template `classic`.
   - Jangan hardcode nama sekolah (selalu gunakan `$sekolah?->school_name`).
   - Jangan commit/push sebelum diminta user, dan jangan menyentuh file migrasi lama yang tidak terkait.
