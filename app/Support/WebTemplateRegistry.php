<?php

namespace App\Support;

use Illuminate\Support\Facades\View;

class WebTemplateRegistry
{
    public const DEFAULT = 'classic';

    /**
     * Daftar seluruh template website depan (Beranda).
     * Untuk menambah template baru, tambahkan 1 entri di sini dan buat file Blade view-nya.
     *
     * @return array<string, array{key: string, name: string, tagline: string, description: string, view: string, badge: string, accent_hint: string}>
     */
    public static function all(): array
    {
        return [
            'classic' => [
                'key'         => 'classic',
                'name'        => 'Klasik Modern (Default)',
                'tagline'     => 'Tata letak seimbang dengan hero penuh & slider guru',
                'description' => 'Tampilan standar yang familiar: hero penuh + running text, sambutan, visi-misi, widget 3 kolom, statistik, fasilitas, guru, prestasi, berita & galeri.',
                'view'        => 'beranda.templates.classic.index',
                'badge'       => 'Default',
                'accent_hint' => 'Cocok untuk semua jenis sekolah',
            ],
            'editorial' => [
                'key'         => 'editorial',
                'name'        => 'Portal Berita / Editorial',
                'tagline'     => 'Sorotan headline berita & pengumuman bergaya majalah sekolah',
                'description' => 'Hero split 8:4 menampilkan berita utama & daftar pengumuman terbaru, strip statistik ringkas, grid berita + sidebar akses cepat, sambutan & profil, prestasi, dan galeri.',
                'view'        => 'beranda.templates.editorial.index',
                'badge'       => 'Tahap 2',
                'accent_hint' => 'Ideal untuk sekolah aktif publikasi',
            ],
            'corporate' => [
                'key'         => 'corporate',
                'name'        => 'Instansi Resmi & Elegan',
                'tagline'     => 'Gaya formal berwibawa dengan floating stat bar & pilar visi-misi',
                'description' => 'Hero tegas dengan bar statistik mengambang di bawahnya, blok pimpinan & visi-misi sejajar, layanan publik & akses cepat menonjol, fasilitas, berita formal, serta galeri.',
                'view'        => 'beranda.templates.corporate.index',
                'badge'       => 'Tahap 2',
                'accent_hint' => 'Cocok untuk sekolah negeri / resmi',
            ],
            'showcase' => [
                'key'         => 'showcase',
                'name'        => 'Visual Modern / Bento',
                'tagline'     => 'Hero sinematik & bento grid modern kaya visual kegiatan',
                'description' => 'Hero full-bleed modern, bento grid asimetris 12 kolom untuk profil, sambutan, statistik & akses cepat, galeri & prestasi visual besar, serta kartu berita rounded-3xl.',
                'view'        => 'beranda.templates.showcase.index',
                'badge'       => 'Tahap 3',
                'accent_hint' => 'Menarik untuk promosi PPDB & dokumentasi',
            ],
            'academy' => [
                'key'         => 'academy',
                'name'        => 'Akademi Elegan',
                'tagline'     => 'Hero cerah full-bleed dengan dock kaca pilar & berita editorial',
                'description' => 'Tampilan cerah dan tenang: foto kampus penuh tanpa overlay gelap, dock akses cepat kaca transparan di bawah hero, grid berita 4 kolom bersih, serta feed prestasi & pengumuman.',
                'view'        => 'beranda.templates.academy.index',
                'badge'       => 'Baru',
                'accent_hint' => 'Cocok untuk sekolah modern, boarding & unggulan',
            ],
            'teladan' => [
                'key'         => 'teladan',
                'name'        => 'Portal Teladan',
                'tagline'     => 'Hero cerah dengan bilah pencarian melayang & dashboard 3 kolom',
                'description' => 'Foto kampus cerah dengan bilah pencarian pil melayang di tengah, baris dashboard 3 kolom (sorotan, kartu pengumuman & sambutan) tepat di bawah hero, dan pita berita berwibawa.',
                'view'        => 'beranda.templates.teladan.index',
                'badge'       => 'Baru',
                'accent_hint' => 'Ideal untuk sekolah favorit & portal informasi cepat',
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::all());
    }

    public static function exists(?string $key): bool
    {
        return is_string($key) && array_key_exists($key, self::all());
    }

    public static function get(?string $key): ?array
    {
        return self::exists($key) ? self::all()[$key] : null;
    }

    /**
     * Kembalikan key template yang valid (fallback aman ke 'classic').
     */
    public static function resolve(?string $key): string
    {
        return self::exists($key) ? $key : self::DEFAULT;
    }

    /**
     * Kembalikan nama view Blade yang valid.
     * Jika view template belum dibuat, fallback aman ke template classic.
     */
    public static function viewFor(?string $key): string
    {
        $resolved = self::resolve($key);
        $view = self::all()[$resolved]['view'];

        if (View::exists($view)) {
            return $view;
        }

        return self::all()[self::DEFAULT]['view'];
    }

    public static function isViewReady(?string $key): bool
    {
        $entry = self::get($key);
        if (! $entry) {
            return false;
        }

        return View::exists($entry['view']);
    }

    /**
     * @return array<string, string>
     */
    public static function optionsForSelect(): array
    {
        $options = [];
        foreach (self::all() as $key => $meta) {
            $options[$key] = $meta['name'];
        }

        return $options;
    }
}
