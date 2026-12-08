<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreExternalPostRequest;
use App\Models\WebArtikel;
use App\Models\WebGaleri;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class PostingApiController extends Controller
{
    /**
     * GET /api/posts/ping
     * Verifikasi koneksi dan validitas Bearer token.
     */
    public function ping(): JsonResponse
    {
        return response()->json([
            'status'    => 'ok',
            'message'   => 'Posting API aktif dan token valid.',
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * POST /api/posts
     * Menerima postingan otomatis (berita, pengumuman, galeri) dari layanan eksternal (Muse).
     */
    public function store(StoreExternalPostRequest $request): JsonResponse
    {
        $type = (string) $request->validated('type');

        if ($type === 'galeri') {
            return $this->storeGaleri($request);
        }

        return $this->storeArtikel($request, $type);
    }

    private function storeArtikel(StoreExternalPostRequest $request, string $type): JsonResponse
    {
        $title = trim((string) $request->validated('title'));
        $rawBody = trim((string) ($request->input('content') ?? $request->input('caption') ?? ''));
        $formattedContent = $this->formatArticleContent($rawBody);

        $metaDescription = trim((string) ($request->input('meta_description') ?? ''));
        if ($metaDescription === '') {
            $plainText = preg_replace('/\s+/', ' ', trim(strip_tags($rawBody))) ?? '';
            $metaDescription = Str::limit($plainText, 160, '');
        }

        $storedPath = null;

        try {
            if ($request->hasFile('image')) {
                $storedPath = $request->file('image')->store('web-artikel', 'public');
            }

            $artikel = WebArtikel::create([
                'judul'            => $title,
                'tipe'             => $type,
                'konten'           => $formattedContent,
                'thumbnail'        => $storedPath,
                'meta_description' => $metaDescription !== '' ? $metaDescription : null,
                'is_published'     => true,
                'published_at'     => now(),
            ]);

            $artikel->refresh();

            return response()->json([
                'status'    => 'success',
                'id'        => $artikel->id,
                'type'      => $type,
                'slug'      => $artikel->slug,
                'title'     => $artikel->judul,
                'url'       => route('beranda.artikel', $artikel->slug),
                'image_url' => $artikel->thumbnail ? asset('storage/' . $artikel->thumbnail) : null,
            ], 201);
        } catch (Throwable $e) {
            if ($storedPath && Storage::disk('public')->exists($storedPath)) {
                Storage::disk('public')->delete($storedPath);
            }

            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Terjadi kesalahan saat menyimpan postingan.',
            ], 500);
        }
    }

    private function storeGaleri(StoreExternalPostRequest $request): JsonResponse
    {
        $title = trim((string) $request->validated('title'));
        $caption = trim((string) ($request->input('caption') ?? $request->input('content') ?? ''));
        $keterangan = $caption !== '' ? Str::limit($caption, 1000, '') : null;

        $files = $request->uploadedGalleryImages();
        $storedPaths = [];

        try {
            $createdItems = DB::transaction(function () use ($files, $title, $keterangan, &$storedPaths) {
                $records = [];

                foreach ($files as $file) {
                    $path = $file->store('web-galeri', 'public');
                    $storedPaths[] = $path;

                    $galeri = WebGaleri::create([
                        'judul'      => $title,
                        'keterangan' => $keterangan,
                        'foto_path'  => $path,
                        'urutan'     => 0,
                    ]);

                    $galeri->refresh();

                    // Catat path final (misal jika dikonversi dari .png/.webp ke .jpg)
                    if ($galeri->foto_path && !in_array($galeri->foto_path, $storedPaths, true)) {
                        $storedPaths[] = $galeri->foto_path;
                    }

                    $records[] = $galeri;
                }

                return $records;
            });

            $first = $createdItems[0];

            return response()->json([
                'status' => 'success',
                'id'     => $first->id,
                'type'   => 'galeri',
                'url'    => route('galeri.all'),
                'count'  => count($createdItems),
                'items'  => array_map(static fn (WebGaleri $item): array => [
                    'id'        => $item->id,
                    'title'     => $item->judul,
                    'image_url' => $item->foto_path ? asset('storage/' . $item->foto_path) : null,
                ], $createdItems),
            ], 201);
        } catch (Throwable $e) {
            foreach ($storedPaths as $path) {
                if (Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
            }

            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Terjadi kesalahan saat menyimpan galeri.',
            ], 500);
        }
    }

    /**
     * Jika konten berupa plain text (misalnya caption IG/FB), ubah paragraf & baris baru
     * menjadi HTML paragraf yang rapi. Jika sudah mengandung HTML, simpan apa adanya.
     */
    private function formatArticleContent(string $rawBody): string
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

