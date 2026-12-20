# Dokumentasi Multi-Template Web Depan (Beranda)

Panduan arsitektur, daftar template, cara mengganti/pratinjau tampilan, dan panduan menambah template baru (**E/F/dst.**) pada halaman depan sekolah (`GET /`).

---

## 1. Gambaran Umum

- **Lokasi Pengaturan**: **`/portal-sistem/theme-settings-page`** (tab **Tampilan Web Depan**).
- **Akses**: `super_admin` dan `admin_portal_sistem`.
- **Kolom Database**: `school_settings.web_template` (`string(32)`, default `'classic'`).
- **Registry Pusat**: `App\Support\WebTemplateRegistry` (`app/Support/WebTemplateRegistry.php`).
- **Cache yang Di-invalidate**: `public_pengaturan_sekolah`.
- **Kombinasi Palet Warna**: Seluruh 6 template memakai CSS variable dinamis (`--color-brand-primary`, `--color-brand-secondary`, `--color-brand-accent`, `--color-brand-warning`, `--color-brand-danger`, `--color-brand-info`), sehingga bebas dipadukan dengan preset warna (*Ocean Blue*, *Emerald Green*, *Rose Sunset*, *Amber Gold*, *Monochrome Dark*, atau palet kustom).

---

## 2. Daftar 6 Template Tersedia

| Key | Nama | View Blade | Karakter |
| :--- | :--- | :--- | :--- |
| **`classic`** *(default)* | Klasik Modern (Default) | `resources/views/beranda/templates/classic/index.blade.php` | Layout seimbang standar: hero penuh + running text, sambutan, visi-misi, widget 3 kolom, statistik, fasilitas, slider guru, prestasi, berita & pengumuman 2 kolom, galeri. |
| **`editorial`** | Portal Berita / Editorial | `resources/views/beranda/templates/editorial/index.blade.php` | Masthead warna brand + jam realtime, **hero split 8:4** (headline berita utama + pengumuman), strip statistik, grid berita + sidebar akses cepat/YouTube, sambutan & visi-misi ringkas, prestasi, guru ringkas, galeri. |
| **`corporate`** | Instansi Resmi & Elegan | `resources/views/beranda/templates/corporate/index.blade.php` | Hero formal cerah, **floating stat bar** (`-mt-10`), running text sejajar, blok pimpinan & visi-misi sejajar + pilar keunggulan, blok layanan publik & akses cepat, fasilitas, berita formal, prestasi, guru, galeri. |
| **`showcase`** | Visual Modern / Bento | `resources/views/beranda/templates/showcase/index.blade.php` | Hero *full-bleed* cerah dengan running text di bawah hero, **bento grid 12 kolom** (profil & visi-misi, sambutan, statistik gradient, akses cepat, YouTube), galeri besar 16:10, prestasi visual, berita `rounded-3xl`, fasilitas & guru. |
| **`academy`** | Akademi Elegan | `resources/views/beranda/templates/academy/index.blade.php` | Hero *full-bleed* cerah + **dock kaca transparan** pilar/akses cepat di dasar hero, berita editorial 4 kolom bersih (*borderless*), *split feed* prestasi & pengumuman bernuansa *warm stone*, pita sambutan & visi-misi, fasilitas, guru, galeri. |
| **`teladan`** | Portal Teladan | `resources/views/beranda/templates/teladan/index.blade.php` | Hero kampus cerah dengan **bilah pencarian pil melayang** di tengah, **dashboard 3 kolom** tepat di bawah hero (sorotan prestasi, kartu pengumuman ber-header brand, sambutan kepsek), pita berita dengan lencana tanggal emas, statistik, prestasi, fasilitas, guru, galeri. |

---

## 3. Shared Partials

Semua template berbagi partials yang sama di `resources/views/beranda/partials/`:
- `head.blade.php` — title, favicon, Vite CSS/JS, font `Plus Jakarta Sans`, CSS variable warna dinamis, `@livewireStyles`.
- `scripts.blade.php` — jam realtime (`#jam-sekarang`), inisialisasi Swiper `.guru-slider` (guarded), `@livewireScripts`.
- `running-text.blade.php` — marquee dengan kecepatan terpisah desktop (`running_text_speed`) dan mobile (`running_text_speed_mobile`).
- `preview-banner.blade.php` — banner mengambang khusus mode pratinjau admin.

`resources/views/beranda/index.blade.php` berfungsi sebagai wrapper fallback menuju `WebTemplateRegistry::viewFor(...)`.

---

## 4. Mode Pratinjau Admin (`?preview_template=<key>`)

- URL contoh: `https://domain-sekolah.sch.id/?preview_template=showcase`
- **Keamanan**: Parameter `preview_template` **hanya aktif** jika:
  1. Key valid di `WebTemplateRegistry::exists($key)`, **dan**
  2. Pengguna sedang login sebagai `super_admin` atau `admin_portal_sistem`.
- Untuk tamu, siswa, atau role lain, parameter ini **diabaikan total** dan beranda tetap memakai template tersimpan di database.

---

## 5. Cara Menambah Template Baru (Template E / F / dst.) — 2 Langkah

### Langkah 1: Daftarkan di `app/Support/WebTemplateRegistry.php`
Tambahkan 1 entri baru di method `all()`:
```php
'islamic' => [
    'key'         => 'islamic',
    'name'        => 'Madrasah / Islami',
    'tagline'     => 'Nuansa religius modern dengan aksen geometris halus',
    'description' => 'Cocok untuk madrasah atau sekolah berbasis Islam terpadu.',
    'view'        => 'beranda.templates.islamic.index',
    'badge'       => 'Baru',
    'accent_hint' => 'Cocok untuk MTs / MA / SMPIT',
],
```

### Langkah 2: Buat File View Blade
Buat `resources/views/beranda/templates/islamic/index.blade.php` dengan menyertakan partial wajib:
- `@include('beranda.partials.head')`
- `<x-public-dashboard.navbar :pengaturanSekolah="$sekolah" />`
- `@include('beranda.partials.running-text', ['wrapperClass' => '...'])`
- `@include('beranda.sections.footer')`
- `@include('beranda.partials.preview-banner')`
- `@include('beranda.partials.scripts')`

*(Opsional)* Tambahkan mini wireframe SVG di `resources/views/filament/forms/components/web-template-picker.blade.php` agar kartu template baru tampil menonjol di `/portal-sistem/theme-settings-page`. Badge otomatis berubah menjadi **`Siap Pakai`** begitu file view tersedia.

### Variabel Data yang Tersedia di Semua Template
`$sekolah`, `$setting`, `$sarpras`, `$galeris`, `$pillars`, `$artikels`, `$pengumumans`, `$prestasis`, `$stats`, `$webStats`, `$quickLinks`, `$gurus`, `$activeTemplate`, `$isPreviewTemplate`.

---

## 6. Pengujian Otomatis

| File Test | Cakupan |
| :--- | :--- |
| `tests/Feature/Web/WebTemplateStage1Test.php` | Registry & fallback, render default `classic`, simpan/normalisasi di `SistemThemeSettingsPage` + cache invalidation, keamanan `?preview_template=...`. |
| `tests/Feature/Web/WebTemplateStage2Test.php` | Kesiapan view `editorial` & `corporate`, render data lengkap & kosong, preview admin tanpa fallback notice. |
| `tests/Feature/Web/WebTemplateStage3Test.php` | Kesiapan seluruh view, render `showcase` data lengkap & kosong, perpindahan berurutan lintas semua template. |
| `tests/Feature/Web/WebTemplateStage4Test.php` | Kesiapan & render template `academy` dan `teladan` (data lengkap, kosong, search bar, pillar dock, preview admin). |

Jalankan:
```bash
php artisan test tests/Feature/Web/
```

---

## 7. Langkah Deploy di Server

```bash
git pull origin main
php artisan migrate --force
php artisan optimize:clear
php artisan view:cache
```

Setelah deploy, buka **`/portal-sistem/theme-settings-page`** → tab **Tampilan Web Depan** → klik **Pratinjau ↗** untuk mencoba masing-masing template menggunakan data sekolah asli, lalu pilih template favorit dan klik **Simpan Pengaturan**.
