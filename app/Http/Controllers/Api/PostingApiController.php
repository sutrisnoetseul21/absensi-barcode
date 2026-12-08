<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreExternalPostRequest;
use App\Http\Requests\Api\UpdateExternalPostRequest;
use App\Models\WebArtikel;
use App\Models\WebGaleri;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

class PostingApiController extends Controller
{
    private const ARTIKEL_TYPES = ['berita', 'pengumuman', 'prestasi'];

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
     * GET /api/posts
     * Daftar postingan (berita, pengumuman, prestasi, galeri) dengan filter type, search, dan pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $validator = Validator::make($request->query(), [
            'type'     => ['nullable', 'string', 'in:berita,pengumuman,prestasi,galeri'],
            'search'   => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'page'     => ['nullable', 'integer', 'min:1'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Parameter query tidak valid.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $type = $request->query('type');
        $search = trim((string) $request->query('search', ''));
        $perPage = (int) $request->query('per_page', 15);
        $page = max(1, (int) $request->query('page', 1));

        if ($type !== null && in_array($type, self::ARTIKEL_TYPES, true)) {
            $paginator = $this->artikelQuery($type, $search)
                ->orderByRaw('COALESCE(published_at, created_at) DESC')
                ->paginate($perPage, ['*'], 'page', $page);

            $items = array_map(
                fn (WebArtikel $artikel): array => $this->serializeArtikel($artikel),
                $paginator->items()
            );

            return $this->paginatedResponse($items, $paginator);
        }

        if ($type === 'galeri') {
            $paginator = $this->galeriQuery($search)
                ->latest('created_at')
                ->paginate($perPage, ['*'], 'page', $page);

            $items = array_map(
                fn (WebGaleri $galeri): array => $this->serializeGaleri($galeri),
                $paginator->items()
            );

            return $this->paginatedResponse($items, $paginator);
        }

        // Tanpa filter type -> gabungkan artikel (berita, pengumuman, prestasi) & galeri
        $artikels = $this->artikelQuery(null, $search)
            ->get()
            ->map(function (WebArtikel $artikel): array {
                $sortAt = ($artikel->published_at ?? $artikel->created_at)?->getTimestamp() ?? 0;

                return [
                    'sort_at' => $sortAt,
                    'payload' => $this->serializeArtikel($artikel),
                ];
            });

        $galeris = $this->galeriQuery($search)
            ->get()
            ->map(function (WebGaleri $galeri): array {
                $sortAt = $galeri->created_at?->getTimestamp() ?? 0;

                return [
                    'sort_at' => $sortAt,
                    'payload' => $this->serializeGaleri($galeri),
                ];
            });

        $combined = $artikels->concat($galeris)
            ->sortByDesc('sort_at')
            ->values();

        $total = $combined->count();
        $sliced = $combined->forPage($page, $perPage)
            ->pluck('payload')
            ->values()
            ->all();

        $paginator = new LengthAwarePaginator($sliced, $total, $perPage, $page, [
            'path'  => $request->url(),
            'query' => $request->query(),
        ]);

        return $this->paginatedResponse($sliced, $paginator);
    }

    /**
     * GET /api/posts/{id}
     * Detail satu postingan berdasarkan UUID.
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $resolved = $this->findPostById($id, $request->query('type'));

        if ($resolved === null) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Postingan tidak ditemukan.',
            ], 404);
        }

        [$kind, $record] = $resolved;

        return response()->json([
            'status' => 'success',
            'data'   => $kind === 'artikel'
                ? $this->serializeArtikel($record)
                : $this->serializeGaleri($record),
        ]);
    }

    /**
     * POST /api/posts
     * Menerima postingan otomatis (berita, pengumuman, prestasi, galeri) dari layanan eksternal (Muse).
     */
    public function store(StoreExternalPostRequest $request): JsonResponse
    {
        $type = (string) $request->validated('type');

        if ($type === 'galeri') {
            return $this->storeGaleri($request);
        }

        return $this->storeArtikel($request, $type);
    }

    /**
     * PUT|PATCH|POST /api/posts/{id}
     * Edit postingan (judul, konten/caption, gambar, status publikasi).
     */
    public function update(UpdateExternalPostRequest $request, string $id): JsonResponse
    {
        $resolved = $this->findPostById($id, $request->query('type'));

        if ($resolved === null) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Postingan tidak ditemukan.',
            ], 404);
        }

        [$kind, $record] = $resolved;
        $requestedType = $request->input('type');

        if ($kind === 'artikel') {
            if ($requestedType === 'galeri') {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Validasi gagal. Postingan artikel tidak dapat diubah menjadi tipe galeri.',
                    'errors'  => ['type' => ['Tipe galeri menggunakan tabel terpisah.']],
                ], 422);
            }

            return $this->updateArtikel($request, $record);
        }

        if ($requestedType !== null && in_array($requestedType, self::ARTIKEL_TYPES, true)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Validasi gagal. Postingan galeri tidak dapat diubah menjadi tipe artikel.',
                'errors'  => ['type' => ['Tipe artikel menggunakan tabel terpisah.']],
            ], 422);
        }

        return $this->updateGaleri($request, $record);
    }

    /**
     * DELETE /api/posts/{id}
     * Menghapus (soft-delete) satu postingan.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $resolved = $this->findPostById($id, $request->query('type'));

        if ($resolved === null) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Postingan tidak ditemukan.',
            ], 404);
        }

        [$kind, $record] = $resolved;
        $type = $kind === 'artikel' ? $record->tipe : 'galeri';
        $record->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Postingan berhasil dihapus.',
            'id'      => $record->id,
            'type'    => $type,
        ]);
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

    private function updateArtikel(UpdateExternalPostRequest $request, WebArtikel $artikel): JsonResponse
    {
        $data = [];
        $newPath = null;
        $oldPath = $artikel->thumbnail;

        if ($request->exists('type') && in_array($request->input('type'), self::ARTIKEL_TYPES, true)) {
            $data['tipe'] = $request->input('type');
        }

        if ($request->exists('title')) {
            $data['judul'] = trim((string) $request->input('title'));
        }

        if ($request->exists('content') || $request->exists('caption')) {
            $rawBody = trim((string) ($request->exists('content') ? $request->input('content') : $request->input('caption')));
            if ($rawBody === '') {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Validasi gagal. Field content atau caption artikel tidak boleh kosong.',
                    'errors'  => ['content' => ['Konten artikel tidak boleh kosong.']],
                ], 422);
            }
            $data['konten'] = $this->formatArticleContent($rawBody);
        }

        if ($request->exists('meta_description')) {
            $meta = trim((string) ($request->input('meta_description') ?? ''));
            $data['meta_description'] = $meta !== '' ? $meta : null;
        }

        if ($request->exists('is_published')) {
            $published = filter_var($request->input('is_published'), FILTER_VALIDATE_BOOLEAN);
            $data['is_published'] = $published;
            if ($published && $artikel->published_at === null) {
                $data['published_at'] = now();
            }
        }

        try {
            if ($request->hasFile('image')) {
                $newPath = $request->file('image')->store('web-artikel', 'public');
                $data['thumbnail'] = $newPath;
            }

            $artikel->update($data);
            $artikel->refresh();

            if ($newPath !== null && $oldPath && $oldPath !== $artikel->thumbnail && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }

            return response()->json([
                'status'    => 'success',
                'message'   => 'Postingan berhasil diperbarui.',
                'id'        => $artikel->id,
                'type'      => $artikel->tipe,
                'slug'      => $artikel->slug,
                'title'     => $artikel->judul,
                'url'       => route('beranda.artikel', $artikel->slug),
                'image_url' => $artikel->thumbnail ? asset('storage/' . $artikel->thumbnail) : null,
                'data'      => $this->serializeArtikel($artikel),
            ]);
        } catch (Throwable $e) {
            if ($newPath && Storage::disk('public')->exists($newPath)) {
                Storage::disk('public')->delete($newPath);
            }

            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Terjadi kesalahan saat memperbarui postingan.',
            ], 500);
        }
    }

    private function updateGaleri(UpdateExternalPostRequest $request, WebGaleri $galeri): JsonResponse
    {
        $data = [];
        $newPath = null;
        $oldPath = $galeri->foto_path;

        if ($request->exists('title')) {
            $data['judul'] = trim((string) $request->input('title'));
        }

        if ($request->exists('caption') || $request->exists('content')) {
            $rawCaption = trim((string) ($request->exists('caption') ? $request->input('caption') : $request->input('content')));
            if (mb_strlen($rawCaption) > 1000) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Validasi gagal. Caption galeri maksimal 1000 karakter.',
                    'errors'  => ['caption' => ['Caption galeri maksimal 1000 karakter.']],
                ], 422);
            }
            $data['keterangan'] = $rawCaption !== '' ? $rawCaption : null;
        }

        try {
            if ($request->hasFile('image')) {
                $newPath = $request->file('image')->store('web-galeri', 'public');
                $data['foto_path'] = $newPath;
            }

            $galeri->update($data);
            $galeri->refresh();

            if ($newPath !== null && $oldPath && $oldPath !== $galeri->foto_path && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }

            return response()->json([
                'status'    => 'success',
                'message'   => 'Foto galeri berhasil diperbarui.',
                'id'        => $galeri->id,
                'type'      => 'galeri',
                'title'     => $galeri->judul,
                'url'       => route('galeri.all'),
                'image_url' => $galeri->foto_path ? asset('storage/' . $galeri->foto_path) : null,
                'data'      => $this->serializeGaleri($galeri),
            ]);
        } catch (Throwable $e) {
            if ($newPath && Storage::disk('public')->exists($newPath)) {
                Storage::disk('public')->delete($newPath);
            }

            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Terjadi kesalahan saat memperbarui foto galeri.',
            ], 500);
        }
    }

    private function artikelQuery(?string $type, string $search)
    {
        return WebArtikel::query()
            ->when($type !== null, fn ($q) => $q->where('tipe', $type), fn ($q) => $q->whereIn('tipe', self::ARTIKEL_TYPES))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($inner) use ($search): void {
                    $inner->where('judul', 'like', "%{$search}%")
                        ->orWhere('konten', 'like', "%{$search}%");
                });
            });
    }

    private function galeriQuery(string $search)
    {
        return WebGaleri::query()
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($inner) use ($search): void {
                    $inner->where('judul', 'like', "%{$search}%")
                        ->orWhere('keterangan', 'like', "%{$search}%");
                });
            });
    }

    /**
     * @return array{0: 'artikel'|'galeri', 1: WebArtikel|WebGaleri}|null
     */
    private function findPostById(string $id, ?string $typeHint = null): ?array
    {
        if ($typeHint === 'galeri') {
            $galeri = WebGaleri::find($id);
            return $galeri ? ['galeri', $galeri] : null;
        }

        if ($typeHint !== null && in_array($typeHint, self::ARTIKEL_TYPES, true)) {
            $artikel = WebArtikel::whereIn('tipe', self::ARTIKEL_TYPES)->find($id);
            return $artikel ? ['artikel', $artikel] : null;
        }

        $artikel = WebArtikel::whereIn('tipe', self::ARTIKEL_TYPES)->find($id);
        if ($artikel) {
            return ['artikel', $artikel];
        }

        $galeri = WebGaleri::find($id);
        if ($galeri) {
            return ['galeri', $galeri];
        }

        return null;
    }

    private function serializeArtikel(WebArtikel $artikel): array
    {
        return [
            'id'               => $artikel->id,
            'type'             => $artikel->tipe,
            'title'            => $artikel->judul,
            'slug'             => $artikel->slug,
            'content'          => $artikel->konten,
            'meta_description' => $artikel->meta_description,
            'is_published'     => (bool) $artikel->is_published,
            'published_at'     => $artikel->published_at?->toIso8601String(),
            'created_at'       => $artikel->created_at?->toIso8601String(),
            'updated_at'       => $artikel->updated_at?->toIso8601String(),
            'url'              => route('beranda.artikel', $artikel->slug),
            'image_url'        => $artikel->thumbnail ? asset('storage/' . $artikel->thumbnail) : null,
        ];
    }

    private function serializeGaleri(WebGaleri $galeri): array
    {
        return [
            'id'               => $galeri->id,
            'type'             => 'galeri',
            'title'            => $galeri->judul,
            'slug'             => null,
            'caption'          => $galeri->keterangan,
            'urutan'           => (int) $galeri->urutan,
            'is_published'     => true,
            'published_at'     => $galeri->created_at?->toIso8601String(),
            'created_at'       => $galeri->created_at?->toIso8601String(),
            'updated_at'       => $galeri->updated_at?->toIso8601String(),
            'url'              => route('galeri.all'),
            'image_url'        => $galeri->foto_path ? asset('storage/' . $galeri->foto_path) : null,
        ];
    }

    private function paginatedResponse(array $items, LengthAwarePaginator $paginator): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data'   => $items,
            'meta'   => [
                'current_page' => $paginator->currentPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
                'last_page'    => $paginator->lastPage(),
            ],
        ]);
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
