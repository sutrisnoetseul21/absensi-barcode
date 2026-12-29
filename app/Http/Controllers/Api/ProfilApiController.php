<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\UpdateProfilPengaturanRequest;
use App\Http\Requests\Api\UpdateProfilVisiMisiRequest;
use App\Models\PengaturanSekolah;
use App\Models\WebSetting;
use App\Support\WebTemplateRegistry;
use DOMDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProfilApiController extends Controller
{
    /**
     * GET /api/profil
     * Mengembalikan profil sekolah & pengaturan tampilan beranda.
     */
    public function show(): JsonResponse
    {
        $sekolah = PengaturanSekolah::current();
        $setting = WebSetting::instance();

        return response()->json([
            'status' => 'success',
            'data'   => $this->serializeProfil($sekolah, $setting),
        ]);
    }

    /**
     * PUT /api/profil/visi-misi
     * Mengubah visi (string), misi (array), dan tujuan (array, opsional).
     */
    public function updateVisiMisi(UpdateProfilVisiMisiRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $visi = trim((string) $validated['visi']);
        $misiItems = $this->normalizeItems($validated['misi']);

        $setting = WebSetting::instance();
        $data = [
            'visi' => $visi,
            'misi' => $this->buildOrderedListHtml($misiItems),
        ];

        if ($request->exists('tujuan')) {
            $tujuanItems = is_array($validated['tujuan'] ?? null)
                ? $this->normalizeItems($validated['tujuan'])
                : [];
            $data['tujuan'] = count($tujuanItems) > 0
                ? $this->buildOrderedListHtml($tujuanItems)
                : null;
        }

        $setting->update($data);
        $setting->refresh();
        $sekolah = PengaturanSekolah::current();

        return response()->json([
            'status'  => 'success',
            'message' => 'Visi dan misi sekolah berhasil diperbarui.',
            'url'     => route('beranda') . '#visi-misi',
            'data'    => $this->serializeProfil($sekolah, $setting),
        ]);
    }

    /**
     * PATCH /api/profil/pengaturan (juga menerima POST multipart untuk upload file)
     * Pembaruan parsial pengaturan web beranda & nama kepala sekolah.
     */
    public function updatePengaturan(UpdateProfilPengaturanRequest $request): JsonResponse
    {
        $setting = WebSetting::instance();
        $sekolah = PengaturanSekolah::current();

        $webData = [];
        $schoolData = [];
        $newUploadedPaths = [];
        $oldReplacedPaths = [];

        try {
            // Field teks polos langsung
            foreach (['kutipan_kepsek', 'running_text', 'link_youtube', 'link_tiktok', 'link_ig', 'link_fb', 'posisi_foto_kepsek'] as $field) {
                if ($request->exists($field)) {
                    $val = $request->input($field);
                    $webData[$field] = is_string($val) && trim($val) !== '' ? trim($val) : null;
                }
            }

            if ($request->exists('stat_tenaga_kependidikan')) {
                $val = $request->input('stat_tenaga_kependidikan');
                $webData['stat_tenaga_kependidikan'] = ($val === null || $val === '') ? 0 : (int) $val;
            }

            if ($request->exists('running_text_speed')) {
                $val = $request->input('running_text_speed');
                $webData['running_text_speed'] = ($val === null || $val === '') ? 20 : (int) $val;
            }

            if ($request->exists('running_text_speed_mobile')) {
                $val = $request->input('running_text_speed_mobile');
                $webData['running_text_speed_mobile'] = ($val === null || $val === '') ? 30 : (int) $val;
            }

            // Sambutan kepala sekolah (mendukung alias 'sambutan' atau 'sambutan_kepsek')
            if ($request->exists('sambutan_kepsek') || $request->exists('sambutan')) {
                $rawSambutan = $request->exists('sambutan_kepsek')
                    ? $request->input('sambutan_kepsek')
                    : $request->input('sambutan');
                $trimmed = is_string($rawSambutan) ? trim($rawSambutan) : '';
                $webData['sambutan_kepsek'] = $trimmed !== '' ? $this->formatRichParagraphs($trimmed) : null;
            }

            // Profil singkat
            if ($request->exists('profil_singkat')) {
                $rawProfil = $request->input('profil_singkat');
                $trimmed = is_string($rawProfil) ? trim($rawProfil) : '';
                $webData['profil_singkat'] = $trimmed !== '' ? $this->formatRichParagraphs($trimmed) : null;
            }

            // Visi, Misi, Tujuan opsional lewat PATCH pengaturan
            if ($request->exists('visi')) {
                $rawVisi = $request->input('visi');
                $trimmed = is_string($rawVisi) ? trim($rawVisi) : '';
                $webData['visi'] = $trimmed !== '' ? $trimmed : null;
            }

            foreach (['misi', 'tujuan'] as $listField) {
                if ($request->exists($listField)) {
                    $rawList = $request->input($listField);
                    $items = is_array($rawList) ? $this->normalizeItems($rawList) : [];
                    $webData[$listField] = count($items) > 0 ? $this->buildOrderedListHtml($items) : null;
                }
            }

            // Upload gambar (kompresi < 1 MB otomatis via WebSetting::saved + ResizesImages)
            foreach (['hero_image', 'foto_kepsek', 'struktur_organisasi'] as $imageField) {
                if ($request->hasFile($imageField)) {
                    $stored = $request->file($imageField)->store('web-profil', 'public');
                    $newUploadedPaths[] = $stored;

                    $oldPath = $setting->getAttribute($imageField);
                    if ($oldPath && $oldPath !== $stored) {
                        $oldReplacedPaths[] = $oldPath;
                    }

                    $webData[$imageField] = $stored;
                }
            }

            // Field pelengkap identitas sekolah (tanpa mengubah school_name / school_level / school_status)
            if ($request->exists('nama_kepala_sekolah')) {
                $rawName = $request->input('nama_kepala_sekolah');
                $schoolData['principal_name'] = is_string($rawName) && trim($rawName) !== '' ? trim($rawName) : null;
            }

            if ($request->exists('school_npsn') || $request->exists('npsn')) {
                $rawNpsn = $request->exists('school_npsn') ? $request->input('school_npsn') : $request->input('npsn');
                $schoolData['school_npsn'] = is_string($rawNpsn) && trim($rawNpsn) !== '' ? trim($rawNpsn) : null;
            }

            foreach (['school_address', 'kota', 'school_email', 'school_phone', 'principal_nip'] as $schoolField) {
                if ($request->exists($schoolField)) {
                    $val = $request->input($schoolField);
                    $schoolData[$schoolField] = is_string($val) && trim($val) !== '' ? trim($val) : null;
                }
            }

            if ($request->exists('web_template')) {
                $schoolData['web_template'] = WebTemplateRegistry::resolve((string) $request->input('web_template'));
            }

            foreach (['theme_primary', 'theme_secondary', 'theme_accent', 'theme_warning', 'theme_danger', 'theme_info'] as $themeField) {
                if ($request->exists($themeField)) {
                    $schoolData[$themeField] = strtolower(trim((string) $request->input($themeField)));
                }
            }

            $logoMap = [
                'school_logo'   => 'school_logo_path',
                'district_logo' => 'district_logo_path',
            ];
            foreach ($logoMap as $inputKey => $column) {
                if ($request->hasFile($inputKey)) {
                    $stored = $request->file($inputKey)->store('school-assets', 'public');
                    $newUploadedPaths[] = $stored;

                    $oldPath = $sekolah?->getAttribute($column);
                    if ($oldPath && $oldPath !== $stored) {
                        $oldReplacedPaths[] = $oldPath;
                    }

                    $schoolData[$column] = $stored;
                }
            }

            DB::transaction(function () use ($setting, &$sekolah, $webData, $schoolData): void {
                if (!empty($webData)) {
                    $setting->update($webData);
                }

                if (!empty($schoolData)) {
                    if ($sekolah) {
                        $sekolah->update($schoolData);
                    } else {
                        $sekolah = PengaturanSekolah::create(array_merge(
                            ['school_name' => (string) config('app.name', 'Sekolah')],
                            $schoolData
                        ));
                    }
                }
            });

            if (!empty($schoolData)) {
                Cache::forget('public_pengaturan_sekolah');
            }

            $setting->refresh();
            $sekolah = $sekolah ? $sekolah->fresh() : PengaturanSekolah::current();

            foreach ($oldReplacedPaths as $oldPath) {
                if (Storage::disk('public')->exists($oldPath)) {
                    Storage::disk('public')->delete($oldPath);
                }
            }

            return response()->json([
                'status'  => 'success',
                'message' => 'Pengaturan profil web berhasil diperbarui.',
                'url'     => route('beranda'),
                'data'    => $this->serializeProfil($sekolah, $setting),
            ]);
        } catch (Throwable $e) {
            foreach ($newUploadedPaths as $path) {
                if (Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
            }

            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Terjadi kesalahan saat memperbarui pengaturan profil.',
            ], 500);
        }
    }

    private function serializeProfil(?PengaturanSekolah $sekolah, WebSetting $setting): array
    {
        return [
            'nama_sekolah'             => $sekolah?->school_name,
            'school_npsn'              => $sekolah?->school_npsn,
            'school_level'             => $sekolah?->school_level,
            'school_status'            => $sekolah?->school_status,
            'school_address'           => $sekolah?->school_address,
            'kota'                     => $sekolah?->kota,
            'school_email'             => $sekolah?->school_email,
            'school_phone'             => $sekolah?->school_phone,
            'nama_kepala_sekolah'      => $sekolah?->principal_name,
            'principal_nip'            => $sekolah?->principal_nip,
            'school_logo_url'          => $sekolah?->school_logo_path ? asset('storage/' . $sekolah->school_logo_path) : null,
            'district_logo_url'        => $sekolah?->district_logo_path ? asset('storage/' . $sekolah->district_logo_path) : null,
            'web_template'             => WebTemplateRegistry::resolve($sekolah?->web_template),
            'available_templates'      => array_values(array_map(
                static fn (array $t): array => [
                    'key'         => $t['key'],
                    'name'        => $t['name'],
                    'tagline'     => $t['tagline'],
                    'description' => $t['description'],
                ],
                WebTemplateRegistry::all()
            )),
            'theme_primary'            => $sekolah?->theme_primary ?? '#0284c7',
            'theme_secondary'          => $sekolah?->theme_secondary ?? '#0369a1',
            'theme_accent'             => $sekolah?->theme_accent ?? '#10b981',
            'theme_warning'            => $sekolah?->theme_warning ?? '#f59e0b',
            'theme_danger'             => $sekolah?->theme_danger ?? '#ef4444',
            'theme_info'               => $sekolah?->theme_info ?? '#0ea5e9',
            'sambutan'                 => $this->htmlToPlainText($setting->sambutan_kepsek),
            'kutipan_kepsek'           => $setting->kutipan_kepsek,
            'profil_singkat'           => $this->htmlToPlainText($setting->profil_singkat),
            'visi'                     => $this->htmlToPlainText($setting->visi),
            'misi'                     => $this->parseListItems($setting->misi),
            'tujuan'                   => $this->parseListItems($setting->tujuan),
            'running_text'              => $setting->running_text,
            'running_text_speed'        => (int) ($setting->running_text_speed ?? 20),
            'running_text_speed_mobile' => (int) ($setting->running_text_speed_mobile ?? 30),
            'link_youtube'              => $setting->link_youtube,
            'link_tiktok'              => $setting->link_tiktok,
            'link_ig'                  => $setting->link_ig,
            'link_fb'                  => $setting->link_fb,
            'stat_tenaga_kependidikan' => (int) ($setting->stat_tenaga_kependidikan ?? 0),
            'posisi_foto_kepsek'       => $setting->posisi_foto_kepsek ?? 'top',
            'hero_image_url'           => $setting->hero_image ? asset('storage/' . $setting->hero_image) : null,
            'foto_kepsek_url'          => $setting->foto_kepsek ? asset('storage/' . $setting->foto_kepsek) : null,
            'struktur_organisasi_url'  => $setting->struktur_organisasi ? asset('storage/' . $setting->struktur_organisasi) : null,
            'url_beranda'              => route('beranda'),
            'url_profil'               => route('beranda.profil'),
        ];
    }

    /**
     * @param  array<int, mixed>  $items
     * @return list<string>
     */
    private function normalizeItems(array $items): array
    {
        $normalized = [];

        foreach ($items as $item) {
            if (!is_string($item)) {
                continue;
            }
            $clean = trim($item);
            if ($clean !== '') {
                $normalized[] = $clean;
            }
        }

        return $normalized;
    }

    /**
     * @param  list<string>  $items
     */
    private function buildOrderedListHtml(array $items): string
    {
        $lis = array_map(
            static fn (string $item): string => '<li>' . e($item) . '</li>',
            $items
        );

        return "<ol>\n    " . implode("\n    ", $lis) . "\n</ol>";
    }

    /**
     * Konversi isi HTML (`<ol>/<ul>/<li>` atau `<p>`) maupun plain text baris-per-baris menjadi array string bersih.
     *
     * @return list<string>
     */
    private function parseListItems(?string $raw): array
    {
        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }

        if (stripos($raw, '<li') !== false) {
            $dom = new DOMDocument('1.0', 'UTF-8');
            $internalErrors = libxml_use_internal_errors(true);
            $dom->loadHTML('<?xml encoding="utf-8" ?><div>' . $raw . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
            libxml_clear_errors();
            libxml_use_internal_errors($internalErrors);

            $items = [];
            foreach ($dom->getElementsByTagName('li') as $li) {
                $text = preg_replace('/\s+/u', ' ', trim(html_entity_decode($li->textContent, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                if ($text !== null && $text !== '') {
                    $items[] = $text;
                }
            }

            if (count($items) > 0) {
                return $items;
            }
        }

        $plain = $this->htmlToPlainText($raw) ?? '';
        $lines = preg_split('/\R+/', $plain) ?: [];
        $items = [];

        foreach ($lines as $line) {
            $clean = trim((string) preg_replace('/^(?:\d+[.)]|[-*•])\s*/u', '', trim($line)));
            if ($clean !== '') {
                $items[] = $clean;
            }
        }

        return $items;
    }

    private function htmlToPlainText(?string $raw): ?string
    {
        if (!is_string($raw) || trim($raw) === '') {
            return null;
        }

        $withBreaks = preg_replace('/<\s*br\s*\/?>/i', "\n", $raw) ?? $raw;
        $withBreaks = preg_replace('/<\/\s*(p|div|li|h[1-6])\s*>/i', "\n", $withBreaks) ?? $withBreaks;
        $stripped = strip_tags($withBreaks);
        $decoded = html_entity_decode($stripped, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $lines = array_map(
            static fn (string $line): string => trim(preg_replace('/[ \t]+/u', ' ', $line) ?? $line),
            preg_split('/\R/', $decoded) ?: []
        );

        $collapsed = preg_replace("/\n{3,}/", "\n\n", trim(implode("\n", $lines)));

        return $collapsed !== '' ? $collapsed : null;
    }

    private function formatRichParagraphs(string $rawBody): string
    {
        if (strip_tags($rawBody) !== $rawBody) {
            return $rawBody;
        }

        $normalized = str_replace(["\r\n", "\r"], "\n", $rawBody);
        $paragraphs = preg_split("/\n{2,}/", $normalized) ?: [$normalized];

        $htmlParagraphs = array_map(
            static fn (string $paragraph): string => '<p>' . nl2br(e(trim($paragraph)), false) . '</p>',
            array_filter($paragraphs, static fn (string $p): bool => trim($p) !== '')
        );

        return implode("\n", $htmlParagraphs);
    }
}

