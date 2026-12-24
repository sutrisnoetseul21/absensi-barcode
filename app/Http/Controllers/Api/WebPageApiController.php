<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\PengaturanSekolah;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\WebFaq;
use App\Models\WebHalamanAkademik;
use App\Models\WebHalamanLayanan;
use App\Models\WebMicrosite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Throwable;

class WebPageApiController extends Controller
{
    // =========================================================================
    // 1. HALAMAN AKADEMIK (web_halaman_akademiks)
    // =========================================================================

    public function indexAkademik(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $kategori = trim((string) $request->query('kategori', ''));
        $activeOnly = filter_var($request->query('active_only', false), FILTER_VALIDATE_BOOLEAN);

        $items = WebHalamanAkademik::query()
            ->when($activeOnly, fn ($q) => $q->where('is_active', true))
            ->when($kategori !== '', fn ($q) => $q->where('kategori', $kategori))
            ->when($search !== '', fn ($q) => $q->where(function ($inner) use ($search): void {
                $inner->where('judul', 'like', "%{$search}%")
                    ->orWhere('deskripsi_singkat', 'like', "%{$search}%")
                    ->orWhere('kategori', 'like', "%{$search}%");
            }))
            ->orderBy('urutan')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (WebHalamanAkademik $item): array => $this->serializeAkademik($item))
            ->values();

        return $this->listResponse($items->all());
    }

    public function showAkademik(string $id): JsonResponse
    {
        $item = WebHalamanAkademik::find($id);
        if (!$item) {
            return $this->notFoundResponse('Halaman akademik tidak ditemukan.');
        }

        return response()->json([
            'status' => 'success',
            'data'   => $this->serializeAkademik($item),
        ]);
    }

    public function storeAkademik(Request $request): JsonResponse
    {
        $validated = $this->validateOrFail($request->all(), [
            'judul'             => ['required', 'string', 'max:255'],
            'slug'              => ['nullable', 'string', 'max:255', 'unique:web_halaman_akademiks,slug'],
            'kategori'          => ['nullable', 'string', 'max:255'],
            'deskripsi_singkat' => ['nullable', 'string'],
            'konten'            => ['nullable', 'string'],
            'file_pdf'          => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'urutan'            => ['nullable', 'integer', 'min:0'],
            'is_active'         => ['nullable', 'boolean'],
        ]);
        if ($validated instanceof JsonResponse) {
            return $validated;
        }

        $storedPdf = null;

        try {
            if ($request->hasFile('file_pdf')) {
                $storedPdf = $request->file('file_pdf')->store('akademik-dokumen', 'public');
            }

            $judul = trim((string) $validated['judul']);
            $slugInput = $this->nullableTrimmed($validated['slug'] ?? null);
            $slug = $slugInput !== null
                ? Str::slug($slugInput)
                : $this->generateUniqueSlug(WebHalamanAkademik::class, $judul);

            $konten = $this->nullableTrimmed($validated['konten'] ?? null);

            $item = WebHalamanAkademik::create([
                'judul'             => $judul,
                'slug'              => $slug,
                'kategori'          => $this->nullableTrimmed($validated['kategori'] ?? null),
                'deskripsi_singkat' => $this->nullableTrimmed($validated['deskripsi_singkat'] ?? null),
                'konten'            => $konten !== null ? $this->formatRichParagraphs($konten) : null,
                'file_pdf'          => $storedPdf,
                'urutan'            => (int) ($validated['urutan'] ?? ((WebHalamanAkademik::max('urutan') ?? 0) + 1)),
                'is_active'         => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
            ]);

            return response()->json([
                'status'  => 'success',
                'message' => 'Halaman akademik berhasil ditambahkan.',
                'id'      => $item->id,
                'data'    => $this->serializeAkademik($item->fresh()),
            ], 201);
        } catch (Throwable $e) {
            if ($storedPdf && Storage::disk('public')->exists($storedPdf)) {
                Storage::disk('public')->delete($storedPdf);
            }

            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Terjadi kesalahan saat menyimpan halaman akademik.',
            ], 500);
        }
    }

    public function updateAkademik(Request $request, string $id): JsonResponse
    {
        $item = WebHalamanAkademik::find($id);
        if (!$item) {
            return $this->notFoundResponse('Halaman akademik tidak ditemukan.');
        }

        $allowed = ['judul', 'slug', 'kategori', 'deskripsi_singkat', 'konten', 'file_pdf', 'urutan', 'is_active'];
        if (!$this->hasAnyInput($request, $allowed)) {
            return $this->emptyPayloadResponse();
        }

        $validated = $this->validateOrFail($request->all(), [
            'judul'             => ['sometimes', 'required', 'string', 'max:255'],
            'slug'              => ['sometimes', 'required', 'string', 'max:255', 'unique:web_halaman_akademiks,slug,' . $item->id],
            'kategori'          => ['sometimes', 'nullable', 'string', 'max:255'],
            'deskripsi_singkat' => ['sometimes', 'nullable', 'string'],
            'konten'            => ['sometimes', 'nullable', 'string'],
            'file_pdf'          => ['sometimes', 'nullable', 'file', 'mimes:pdf', 'max:10240'],
            'urutan'            => ['sometimes', 'integer', 'min:0'],
            'is_active'         => ['sometimes', 'boolean'],
        ]);
        if ($validated instanceof JsonResponse) {
            return $validated;
        }

        $data = [];
        if ($request->exists('judul')) {
            $data['judul'] = trim((string) $validated['judul']);
        }
        if ($request->exists('slug')) {
            $data['slug'] = Str::slug((string) $validated['slug']);
        }
        foreach (['kategori', 'deskripsi_singkat'] as $field) {
            if ($request->exists($field)) {
                $data[$field] = $this->nullableTrimmed($validated[$field] ?? null);
            }
        }
        if ($request->exists('konten')) {
            $rawKonten = $this->nullableTrimmed($validated['konten'] ?? null);
            $data['konten'] = $rawKonten !== null ? $this->formatRichParagraphs($rawKonten) : null;
        }
        if ($request->exists('urutan')) {
            $data['urutan'] = (int) $validated['urutan'];
        }
        if ($request->exists('is_active')) {
            $data['is_active'] = (bool) $validated['is_active'];
        }

        $newPdf = null;
        $oldPdf = $item->file_pdf;

        try {
            if ($request->hasFile('file_pdf')) {
                $newPdf = $request->file('file_pdf')->store('akademik-dokumen', 'public');
                $data['file_pdf'] = $newPdf;
            }

            $item->update($data);
            $item->refresh();

            if ($newPdf !== null && $oldPdf && $oldPdf !== $item->file_pdf && Storage::disk('public')->exists($oldPdf)) {
                Storage::disk('public')->delete($oldPdf);
            }

            return response()->json([
                'status'  => 'success',
                'message' => 'Halaman akademik berhasil diperbarui.',
                'id'      => $item->id,
                'data'    => $this->serializeAkademik($item),
            ]);
        } catch (Throwable $e) {
            if ($newPdf && Storage::disk('public')->exists($newPdf)) {
                Storage::disk('public')->delete($newPdf);
            }

            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Terjadi kesalahan saat memperbarui halaman akademik.',
            ], 500);
        }
    }

    public function destroyAkademik(string $id): JsonResponse
    {
        $item = WebHalamanAkademik::find($id);
        if (!$item) {
            return $this->notFoundResponse('Halaman akademik tidak ditemukan.');
        }

        if ($item->file_pdf && Storage::disk('public')->exists($item->file_pdf)) {
            Storage::disk('public')->delete($item->file_pdf);
        }

        $item->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Halaman akademik berhasil dihapus.',
            'id'      => (int) $id,
        ]);
    }

    // =========================================================================
    // 2. HALAMAN LAYANAN PUBLIK (web_halaman_layanans)
    // =========================================================================

    public function indexLayanan(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $kategori = trim((string) $request->query('kategori', ''));
        $activeOnly = filter_var($request->query('active_only', false), FILTER_VALIDATE_BOOLEAN);

        $items = WebHalamanLayanan::query()
            ->when($activeOnly, fn ($q) => $q->where('is_active', true))
            ->when($kategori !== '', fn ($q) => $q->where('kategori', $kategori))
            ->when($search !== '', fn ($q) => $q->where(function ($inner) use ($search): void {
                $inner->where('judul', 'like', "%{$search}%")
                    ->orWhere('deskripsi_singkat', 'like', "%{$search}%")
                    ->orWhere('kategori', 'like', "%{$search}%");
            }))
            ->orderBy('urutan')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (WebHalamanLayanan $item): array => $this->serializeLayanan($item))
            ->values();

        return $this->listResponse($items->all());
    }

    public function showLayanan(string $id): JsonResponse
    {
        $item = WebHalamanLayanan::find($id);
        if (!$item) {
            return $this->notFoundResponse('Halaman layanan tidak ditemukan.');
        }

        return response()->json([
            'status' => 'success',
            'data'   => $this->serializeLayanan($item),
        ]);
    }

    public function storeLayanan(Request $request): JsonResponse
    {
        $validated = $this->validateOrFail($request->all(), [
            'judul'             => ['required', 'string', 'max:255'],
            'slug'              => ['nullable', 'string', 'max:255', 'unique:web_halaman_layanans,slug'],
            'kategori'          => ['nullable', 'string', 'max:255'],
            'deskripsi_singkat' => ['nullable', 'string'],
            'konten'            => ['nullable', 'string'],
            'file_pdf'          => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'biaya'             => ['nullable', 'string', 'max:255'],
            'waktu_layanan'     => ['nullable', 'string', 'max:255'],
            'urutan'            => ['nullable', 'integer', 'min:0'],
            'is_active'         => ['nullable', 'boolean'],
        ]);
        if ($validated instanceof JsonResponse) {
            return $validated;
        }

        $storedPdf = null;

        try {
            if ($request->hasFile('file_pdf')) {
                $storedPdf = $request->file('file_pdf')->store('layanan-pdf', 'public');
            }

            $judul = trim((string) $validated['judul']);
            $slugInput = $this->nullableTrimmed($validated['slug'] ?? null);
            $slug = $slugInput !== null
                ? Str::slug($slugInput)
                : $this->generateUniqueSlug(WebHalamanLayanan::class, $judul);

            $konten = $this->nullableTrimmed($validated['konten'] ?? null);

            $item = WebHalamanLayanan::create([
                'judul'             => $judul,
                'slug'              => $slug,
                'kategori'          => $this->nullableTrimmed($validated['kategori'] ?? null),
                'deskripsi_singkat' => $this->nullableTrimmed($validated['deskripsi_singkat'] ?? null),
                'konten'            => $konten !== null ? $this->formatRichParagraphs($konten) : null,
                'file_pdf'          => $storedPdf,
                'biaya'             => $this->nullableTrimmed($validated['biaya'] ?? null) ?? 'Gratis (Rp 0)',
                'waktu_layanan'     => $this->nullableTrimmed($validated['waktu_layanan'] ?? null) ?? '15 - 30 Menit',
                'urutan'            => (int) ($validated['urutan'] ?? ((WebHalamanLayanan::max('urutan') ?? 0) + 1)),
                'is_active'         => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
            ]);

            return response()->json([
                'status'  => 'success',
                'message' => 'Halaman layanan berhasil ditambahkan.',
                'id'      => $item->id,
                'data'    => $this->serializeLayanan($item->fresh()),
            ], 201);
        } catch (Throwable $e) {
            if ($storedPdf && Storage::disk('public')->exists($storedPdf)) {
                Storage::disk('public')->delete($storedPdf);
            }

            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Terjadi kesalahan saat menyimpan halaman layanan.',
            ], 500);
        }
    }

    public function updateLayanan(Request $request, string $id): JsonResponse
    {
        $item = WebHalamanLayanan::find($id);
        if (!$item) {
            return $this->notFoundResponse('Halaman layanan tidak ditemukan.');
        }

        $allowed = ['judul', 'slug', 'kategori', 'deskripsi_singkat', 'konten', 'file_pdf', 'biaya', 'waktu_layanan', 'urutan', 'is_active'];
        if (!$this->hasAnyInput($request, $allowed)) {
            return $this->emptyPayloadResponse();
        }

        $validated = $this->validateOrFail($request->all(), [
            'judul'             => ['sometimes', 'required', 'string', 'max:255'],
            'slug'              => ['sometimes', 'required', 'string', 'max:255', 'unique:web_halaman_layanans,slug,' . $item->id],
            'kategori'          => ['sometimes', 'nullable', 'string', 'max:255'],
            'deskripsi_singkat' => ['sometimes', 'nullable', 'string'],
            'konten'            => ['sometimes', 'nullable', 'string'],
            'file_pdf'          => ['sometimes', 'nullable', 'file', 'mimes:pdf', 'max:10240'],
            'biaya'             => ['sometimes', 'nullable', 'string', 'max:255'],
            'waktu_layanan'     => ['sometimes', 'nullable', 'string', 'max:255'],
            'urutan'            => ['sometimes', 'integer', 'min:0'],
            'is_active'         => ['sometimes', 'boolean'],
        ]);
        if ($validated instanceof JsonResponse) {
            return $validated;
        }

        $data = [];
        if ($request->exists('judul')) {
            $data['judul'] = trim((string) $validated['judul']);
        }
        if ($request->exists('slug')) {
            $data['slug'] = Str::slug((string) $validated['slug']);
        }
        foreach (['kategori', 'deskripsi_singkat'] as $field) {
            if ($request->exists($field)) {
                $data[$field] = $this->nullableTrimmed($validated[$field] ?? null);
            }
        }
        if ($request->exists('biaya')) {
            $data['biaya'] = $this->nullableTrimmed($validated['biaya'] ?? null) ?? 'Gratis (Rp 0)';
        }
        if ($request->exists('waktu_layanan')) {
            $data['waktu_layanan'] = $this->nullableTrimmed($validated['waktu_layanan'] ?? null) ?? '15 - 30 Menit';
        }
        if ($request->exists('konten')) {
            $rawKonten = $this->nullableTrimmed($validated['konten'] ?? null);
            $data['konten'] = $rawKonten !== null ? $this->formatRichParagraphs($rawKonten) : null;
        }
        if ($request->exists('urutan')) {
            $data['urutan'] = (int) $validated['urutan'];
        }
        if ($request->exists('is_active')) {
            $data['is_active'] = (bool) $validated['is_active'];
        }

        $newPdf = null;
        $oldPdf = $item->file_pdf;

        try {
            if ($request->hasFile('file_pdf')) {
                $newPdf = $request->file('file_pdf')->store('layanan-pdf', 'public');
                $data['file_pdf'] = $newPdf;
            }

            $item->update($data);
            $item->refresh();

            if ($newPdf !== null && $oldPdf && $oldPdf !== $item->file_pdf && Storage::disk('public')->exists($oldPdf)) {
                Storage::disk('public')->delete($oldPdf);
            }

            return response()->json([
                'status'  => 'success',
                'message' => 'Halaman layanan berhasil diperbarui.',
                'id'      => $item->id,
                'data'    => $this->serializeLayanan($item),
            ]);
        } catch (Throwable $e) {
            if ($newPdf && Storage::disk('public')->exists($newPdf)) {
                Storage::disk('public')->delete($newPdf);
            }

            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Terjadi kesalahan saat memperbarui halaman layanan.',
            ], 500);
        }
    }

    public function destroyLayanan(string $id): JsonResponse
    {
        $item = WebHalamanLayanan::find($id);
        if (!$item) {
            return $this->notFoundResponse('Halaman layanan tidak ditemukan.');
        }

        if ($item->file_pdf && Storage::disk('public')->exists($item->file_pdf)) {
            Storage::disk('public')->delete($item->file_pdf);
        }

        $item->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Halaman layanan berhasil dihapus.',
            'id'      => (int) $id,
        ]);
    }

    // =========================================================================
    // 3. FAQ (web_faqs)
    // =========================================================================

    public function indexFaq(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $kategori = trim((string) $request->query('kategori', ''));
        $activeOnly = filter_var($request->query('active_only', false), FILTER_VALIDATE_BOOLEAN);

        $items = WebFaq::query()
            ->when($activeOnly, fn ($q) => $q->where('is_active', true))
            ->when($kategori !== '', fn ($q) => $q->where('kategori', $kategori))
            ->when($search !== '', fn ($q) => $q->where(function ($inner) use ($search): void {
                $inner->where('pertanyaan', 'like', "%{$search}%")
                    ->orWhere('jawaban', 'like', "%{$search}%")
                    ->orWhere('kategori', 'like', "%{$search}%");
            }))
            ->orderBy('urutan')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (WebFaq $item): array => $this->serializeFaq($item))
            ->values();

        return $this->listResponse($items->all());
    }

    public function showFaq(string $id): JsonResponse
    {
        $item = WebFaq::find($id);
        if (!$item) {
            return $this->notFoundResponse('FAQ tidak ditemukan.');
        }

        return response()->json([
            'status' => 'success',
            'data'   => $this->serializeFaq($item),
        ]);
    }

    public function storeFaq(Request $request): JsonResponse
    {
        $validated = $this->validateOrFail($request->all(), [
            'kategori'   => ['nullable', 'string', 'max:100'],
            'pertanyaan' => ['required', 'string', 'max:500'],
            'jawaban'    => ['required', 'string', 'max:5000'],
            'urutan'     => ['nullable', 'integer', 'min:0'],
            'is_active'  => ['nullable', 'boolean'],
        ]);
        if ($validated instanceof JsonResponse) {
            return $validated;
        }

        $item = WebFaq::create([
            'kategori'   => $this->nullableTrimmed($validated['kategori'] ?? null) ?? 'Umum',
            'pertanyaan' => trim((string) $validated['pertanyaan']),
            'jawaban'    => trim((string) $validated['jawaban']),
            'urutan'     => (int) ($validated['urutan'] ?? ((WebFaq::max('urutan') ?? 0) + 1)),
            'is_active'  => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'FAQ berhasil ditambahkan.',
            'id'      => $item->id,
            'data'    => $this->serializeFaq($item->fresh()),
        ], 201);
    }

    public function updateFaq(Request $request, string $id): JsonResponse
    {
        $item = WebFaq::find($id);
        if (!$item) {
            return $this->notFoundResponse('FAQ tidak ditemukan.');
        }

        $allowed = ['kategori', 'pertanyaan', 'jawaban', 'urutan', 'is_active'];
        if (!$this->hasAnyInput($request, $allowed)) {
            return $this->emptyPayloadResponse();
        }

        $validated = $this->validateOrFail($request->all(), [
            'kategori'   => ['sometimes', 'required', 'string', 'max:100'],
            'pertanyaan' => ['sometimes', 'required', 'string', 'max:500'],
            'jawaban'    => ['sometimes', 'required', 'string', 'max:5000'],
            'urutan'     => ['sometimes', 'integer', 'min:0'],
            'is_active'  => ['sometimes', 'boolean'],
        ]);
        if ($validated instanceof JsonResponse) {
            return $validated;
        }

        $data = [];
        foreach (['kategori', 'pertanyaan', 'jawaban'] as $field) {
            if ($request->exists($field)) {
                $data[$field] = trim((string) $validated[$field]);
            }
        }
        if ($request->exists('urutan')) {
            $data['urutan'] = (int) $validated['urutan'];
        }
        if ($request->exists('is_active')) {
            $data['is_active'] = (bool) $validated['is_active'];
        }

        $item->update($data);

        return response()->json([
            'status'  => 'success',
            'message' => 'FAQ berhasil diperbarui.',
            'id'      => $item->id,
            'data'    => $this->serializeFaq($item->fresh()),
        ]);
    }

    public function destroyFaq(string $id): JsonResponse
    {
        $item = WebFaq::find($id);
        if (!$item) {
            return $this->notFoundResponse('FAQ tidak ditemukan.');
        }

        $item->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'FAQ berhasil dihapus.',
            'id'      => $id,
        ]);
    }

    // =========================================================================
    // 4. MICROSITE SEKOLAH (web_microsites)
    // =========================================================================

    public function indexMicrosite(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $kategori = trim((string) $request->query('kategori', ''));
        $activeOnly = filter_var($request->query('active_only', false), FILTER_VALIDATE_BOOLEAN);

        $items = WebMicrosite::query()
            ->when($activeOnly, fn ($q) => $q->where('is_active', true))
            ->when($kategori !== '', fn ($q) => $q->where('kategori', $kategori))
            ->when($search !== '', fn ($q) => $q->where(function ($inner) use ($search): void {
                $inner->where('judul', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%")
                    ->orWhere('url', 'like', "%{$search}%");
            }))
            ->orderBy('urutan')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (WebMicrosite $item): array => $this->serializeMicrosite($item))
            ->values();

        return $this->listResponse($items->all());
    }

    public function showMicrosite(string $id): JsonResponse
    {
        $item = WebMicrosite::find($id);
        if (!$item) {
            return $this->notFoundResponse('Microsite tidak ditemukan.');
        }

        return response()->json([
            'status' => 'success',
            'data'   => $this->serializeMicrosite($item),
        ]);
    }

    public function storeMicrosite(Request $request): JsonResponse
    {
        $validated = $this->validateOrFail($request->all(), [
            'judul'       => ['required', 'string', 'max:255'],
            'url'         => ['required', 'url', 'max:500'],
            'deskripsi'   => ['nullable', 'string', 'max:1000'],
            'kategori'    => ['nullable', 'string', 'max:100'],
            'icon'        => ['nullable', 'string', 'max:100'],
            'button_text' => ['nullable', 'string', 'max:100'],
            'urutan'      => ['nullable', 'integer', 'min:0'],
            'is_active'   => ['nullable', 'boolean'],
        ]);
        if ($validated instanceof JsonResponse) {
            return $validated;
        }

        $item = WebMicrosite::create([
            'judul'       => trim((string) $validated['judul']),
            'url'         => trim((string) $validated['url']),
            'deskripsi'   => $this->nullableTrimmed($validated['deskripsi'] ?? null),
            'kategori'    => $this->nullableTrimmed($validated['kategori'] ?? null) ?? 'Utama',
            'icon'        => $this->nullableTrimmed($validated['icon'] ?? null) ?? 'fas fa-globe',
            'button_text' => $this->nullableTrimmed($validated['button_text'] ?? null) ?? 'Kunjungi Microsite',
            'urutan'      => (int) ($validated['urutan'] ?? ((WebMicrosite::max('urutan') ?? 0) + 1)),
            'is_active'   => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Microsite berhasil ditambahkan.',
            'id'      => $item->id,
            'data'    => $this->serializeMicrosite($item->fresh()),
        ], 201);
    }

    public function updateMicrosite(Request $request, string $id): JsonResponse
    {
        $item = WebMicrosite::find($id);
        if (!$item) {
            return $this->notFoundResponse('Microsite tidak ditemukan.');
        }

        $allowed = ['judul', 'url', 'deskripsi', 'kategori', 'icon', 'button_text', 'urutan', 'is_active'];
        if (!$this->hasAnyInput($request, $allowed)) {
            return $this->emptyPayloadResponse();
        }

        $validated = $this->validateOrFail($request->all(), [
            'judul'       => ['sometimes', 'required', 'string', 'max:255'],
            'url'         => ['sometimes', 'required', 'url', 'max:500'],
            'deskripsi'   => ['sometimes', 'nullable', 'string', 'max:1000'],
            'kategori'    => ['sometimes', 'nullable', 'string', 'max:100'],
            'icon'        => ['sometimes', 'nullable', 'string', 'max:100'],
            'button_text' => ['sometimes', 'required', 'string', 'max:100'],
            'urutan'      => ['sometimes', 'integer', 'min:0'],
            'is_active'   => ['sometimes', 'boolean'],
        ]);
        if ($validated instanceof JsonResponse) {
            return $validated;
        }

        $data = [];
        foreach (['judul', 'url', 'button_text'] as $reqText) {
            if ($request->exists($reqText)) {
                $data[$reqText] = trim((string) $validated[$reqText]);
            }
        }
        if ($request->exists('deskripsi')) {
            $data['deskripsi'] = $this->nullableTrimmed($validated['deskripsi'] ?? null);
        }
        if ($request->exists('kategori')) {
            $data['kategori'] = $this->nullableTrimmed($validated['kategori'] ?? null) ?? 'Utama';
        }
        if ($request->exists('icon')) {
            $data['icon'] = $this->nullableTrimmed($validated['icon'] ?? null) ?? 'fas fa-globe';
        }
        if ($request->exists('urutan')) {
            $data['urutan'] = (int) $validated['urutan'];
        }
        if ($request->exists('is_active')) {
            $data['is_active'] = (bool) $validated['is_active'];
        }

        $item->update($data);

        return response()->json([
            'status'  => 'success',
            'message' => 'Microsite berhasil diperbarui.',
            'id'      => $item->id,
            'data'    => $this->serializeMicrosite($item->fresh()),
        ]);
    }

    public function destroyMicrosite(string $id): JsonResponse
    {
        $item = WebMicrosite::find($id);
        if (!$item) {
            return $this->notFoundResponse('Microsite tidak ditemukan.');
        }

        $item->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Microsite berhasil dihapus.',
            'id'      => (int) $id,
        ]);
    }

    // =========================================================================
    // 5. DIREKTORI MICROSITE GURU (teachers.microsite_url)
    // =========================================================================

    public function indexDirektoriGuru(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $hasMicrosite = $request->query('has_microsite');

        $items = Guru::query()
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->when($hasMicrosite !== null && $hasMicrosite !== '', function ($q) use ($hasMicrosite): void {
                if (filter_var($hasMicrosite, FILTER_VALIDATE_BOOLEAN)) {
                    $q->whereNotNull('microsite_url')->where('microsite_url', '!=', '');
                } else {
                    $q->where(function ($inner): void {
                        $inner->whereNull('microsite_url')->orWhere('microsite_url', '');
                    });
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'microsite_url', 'photo_path'])
            ->map(fn (Guru $guru): array => [
                'id'            => $guru->id,
                'nama'          => $guru->name,
                'microsite_url' => $guru->microsite_url ?: null,
                'foto_url'      => $guru->photo_path ? asset('storage/' . $guru->photo_path) : null,
            ])
            ->values();

        return $this->listResponse($items->all());
    }

    public function updateDirektoriGuru(Request $request, string $id): JsonResponse
    {
        $guru = Guru::find($id);
        if (!$guru) {
            return $this->notFoundResponse('Data guru tidak ditemukan.');
        }

        $hasMicrosite = $request->exists('microsite_url');
        $hasFoto = $request->hasFile('foto');

        if (!$hasMicrosite && !$hasFoto) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Minimal salah satu field microsite_url atau foto wajib disertakan.',
                'errors'  => [
                    'microsite_url' => ['Isi microsite_url atau upload file foto.'],
                    'foto'          => ['Isi microsite_url atau upload file foto.'],
                ],
            ], 422);
        }

        $validated = $this->validateOrFail($request->all(), [
            'microsite_url' => ['sometimes', 'nullable', 'url', 'max:500'],
            'foto'          => ['sometimes', 'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'foto.image' => 'File foto harus berupa gambar yang valid.',
            'foto.mimes' => 'Format foto harus jpg, jpeg, png, atau webp.',
            'foto.max'   => 'Ukuran maksimal foto adalah 10 MB.',
        ]);
        if ($validated instanceof JsonResponse) {
            return $validated;
        }

        $data = [];
        if ($hasMicrosite) {
            $data['microsite_url'] = $this->nullableTrimmed($validated['microsite_url'] ?? null);
        }

        $newPhotoPath = null;
        $oldPhotoPath = $guru->photo_path;

        try {
            if ($hasFoto) {
                $newPhotoPath = $this->storeCompressedPhoto($request->file('foto'), 'guru-photos');
                $data['photo_path'] = $newPhotoPath;
            }

            $guru->update($data);
            $guru->refresh();

            if ($newPhotoPath !== null && $oldPhotoPath && $oldPhotoPath !== $newPhotoPath && Storage::disk('public')->exists($oldPhotoPath)) {
                Storage::disk('public')->delete($oldPhotoPath);
            }

            $message = match (true) {
                $hasMicrosite && $hasFoto => 'Tautan microsite dan foto guru berhasil diperbarui.',
                $hasFoto                  => 'Foto guru berhasil diperbarui.',
                default                   => 'Tautan microsite guru berhasil diperbarui.',
            };

            return response()->json([
                'status'  => 'success',
                'message' => $message,
                'id'      => $guru->id,
                'data'    => [
                    'id'            => $guru->id,
                    'nama'          => $guru->name,
                    'microsite_url' => $guru->microsite_url ?: null,
                    'foto_url'      => $guru->photo_path ? asset('storage/' . $guru->photo_path) : null,
                ],
            ]);
        } catch (Throwable $e) {
            if ($newPhotoPath && Storage::disk('public')->exists($newPhotoPath)) {
                Storage::disk('public')->delete($newPhotoPath);
            }

            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Terjadi kesalahan saat memperbarui data guru.',
            ], 500);
        }
    }

    // =========================================================================
    // 6. DIREKTORI FOTO SISWA (students.photo_path — tanpa data sensitif)
    // =========================================================================

    public function indexDirektoriSiswa(Request $request): JsonResponse
    {
        $sekolah = PengaturanSekolah::current();
        $activeYearId = $sekolah?->academic_year_id_active ?? TahunAjaran::where('status', 'aktif')->value('id');

        $search = trim((string) $request->query('search', ''));
        $kelasFilter = trim((string) $request->query('kelas', ''));

        $items = Siswa::query()
            ->where('status', 'aktif')
            ->whereHas('enrollments', function ($q) use ($activeYearId, $kelasFilter): void {
                if ($activeYearId) {
                    $q->where('academic_year_id', $activeYearId);
                }
                $q->where('status', 'aktif');
                if ($kelasFilter !== '') {
                    $q->where(function ($k) use ($kelasFilter): void {
                        $k->where('class_id', $kelasFilter)
                            ->orWhereHas('kelas', fn ($ck) => $ck->where('name', $kelasFilter));
                    });
                }
            })
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->with(['enrollments' => function ($q) use ($activeYearId): void {
                if ($activeYearId) {
                    $q->where('academic_year_id', $activeYearId);
                }
                $q->where('status', 'aktif')->with('kelas:id,name');
            }])
            ->orderBy('name')
            ->get(['id', 'name', 'photo_path'])
            ->map(function (Siswa $siswa): array {
                $kelasName = $siswa->enrollments->first()?->kelas?->name;

                return [
                    'id'       => $siswa->id,
                    'nama'     => $siswa->name,
                    'kelas'    => $kelasName ?: null,
                    'foto_url' => $siswa->photo_path ? asset('storage/' . $siswa->photo_path) : null,
                ];
            })
            ->values();

        return $this->listResponse($items->all());
    }

    public function updateDirektoriSiswa(Request $request, string $id): JsonResponse
    {
        $siswa = Siswa::find($id);
        if (!$siswa) {
            return $this->notFoundResponse('Data siswa tidak ditemukan.');
        }

        if (!$request->hasFile('foto')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Field foto wajib disertakan (jpg, jpeg, png, atau webp, maks 10 MB).',
                'errors'  => ['foto' => ['Field foto wajib disertakan.']],
            ], 422);
        }

        $validated = $this->validateOrFail($request->all(), [
            'foto' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'foto.required' => 'Field foto wajib disertakan.',
            'foto.image'    => 'File foto harus berupa gambar yang valid.',
            'foto.mimes'    => 'Format foto harus jpg, jpeg, png, atau webp.',
            'foto.max'      => 'Ukuran maksimal foto adalah 10 MB.',
        ]);
        if ($validated instanceof JsonResponse) {
            return $validated;
        }

        $newPhotoPath = null;
        $oldPhotoPath = $siswa->photo_path;

        try {
            $newPhotoPath = $this->storeCompressedPhoto($request->file('foto'), 'siswa-photos');
            $siswa->update(['photo_path' => $newPhotoPath]);
            $siswa->refresh();

            if ($oldPhotoPath && $oldPhotoPath !== $newPhotoPath && Storage::disk('public')->exists($oldPhotoPath)) {
                Storage::disk('public')->delete($oldPhotoPath);
            }

            $sekolah = PengaturanSekolah::current();
            $activeYearId = $sekolah?->academic_year_id_active ?? TahunAjaran::where('status', 'aktif')->value('id');
            $enrollment = $siswa->enrollments()
                ->when($activeYearId, fn ($q) => $q->where('academic_year_id', $activeYearId))
                ->where('status', 'aktif')
                ->with('kelas:id,name')
                ->first();

            return response()->json([
                'status'  => 'success',
                'message' => 'Foto siswa berhasil diperbarui.',
                'id'      => $siswa->id,
                'data'    => [
                    'id'       => $siswa->id,
                    'nama'     => $siswa->name,
                    'kelas'    => $enrollment?->kelas?->name ?: null,
                    'foto_url' => $siswa->photo_path ? asset('storage/' . $siswa->photo_path) : null,
                ],
            ]);
        } catch (Throwable $e) {
            if ($newPhotoPath && Storage::disk('public')->exists($newPhotoPath)) {
                Storage::disk('public')->delete($newPhotoPath);
            }

            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Terjadi kesalahan saat memperbarui foto siswa.',
            ], 500);
        }
    }

    /**
     * Kompres dan simpan foto (guru/siswa) ke disk public dalam format JPEG < 1 MB.
     */
    private function storeCompressedPhoto(\Illuminate\Http\UploadedFile $file, string $directory, int $maxWidth = 800, int $startQuality = 80, int $maxBytes = 1048576): string
    {
        $manager = new ImageManager(Driver::class);
        $image = $manager->decodePath($file->getRealPath());

        if ($image->width() > $maxWidth) {
            $image->scaleDown(width: $maxWidth);
        }

        $qualitySteps = array_values(array_unique(array_filter(
            [$startQuality, 70, 60, 50],
            static fn (int $q): bool => $q <= $startQuality && $q >= 50
        )));

        $encoded = null;
        foreach ($qualitySteps as $q) {
            $encoded = $image->encodeUsingFileExtension('jpg', quality: $q);
            if (strlen((string) $encoded) < $maxBytes) {
                break;
            }
        }

        if ($encoded === null || strlen((string) $encoded) >= $maxBytes) {
            $minQuality = end($qualitySteps) ?: 50;
            for ($i = 0; $i < 12; $i++) {
                $currentWidth = $image->width();
                $currentHeight = $image->height();

                if ($currentWidth <= 160 && $currentHeight <= 160) {
                    break;
                }

                $nextWidth = max(160, (int) floor($currentWidth * 0.8));
                $nextHeight = max(160, (int) floor($currentHeight * 0.8));

                if ($nextWidth >= $currentWidth && $nextHeight >= $currentHeight) {
                    break;
                }

                $image->scaleDown(width: $nextWidth, height: $nextHeight);
                $encoded = $image->encodeUsingFileExtension('jpg', quality: $minQuality);

                if (strlen((string) $encoded) < $maxBytes) {
                    break;
                }
            }
        }

        $path = trim($directory, '/') . '/' . Str::uuid()->toString() . '.jpg';
        Storage::disk('public')->put($path, (string) $encoded);

        return $path;
    }

    // =========================================================================
    // HELPERS & SERIALIZERS
    // =========================================================================

    /**
     * @param  class-string<Model>  $modelClass
     */
    private function generateUniqueSlug(string $modelClass, string $judul): string
    {
        $base = Str::slug($judul) ?: 'halaman';
        $slug = $base;
        $counter = 1;

        while ($modelClass::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $rules
     * @return array<string, mixed>|JsonResponse
     */
    private function validateOrFail(array $input, array $rules): array|JsonResponse
    {
        $validator = Validator::make($input, $rules);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Validasi gagal. Periksa kembali data yang dikirim.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        return $validator->validated();
    }

    /**
     * @param  list<string>  $fields
     */
    private function hasAnyInput(Request $request, array $fields): bool
    {
        foreach ($fields as $field) {
            if ($request->exists($field) || $request->hasFile($field)) {
                return true;
            }
        }

        return false;
    }

    private function emptyPayloadResponse(): JsonResponse
    {
        return response()->json([
            'status'  => 'error',
            'message' => 'Minimal satu field harus dikirim untuk diperbarui.',
            'errors'  => ['payload' => ['Tidak ada data perubahan yang dikirim.']],
        ], 422);
    }

    private function notFoundResponse(string $message): JsonResponse
    {
        return response()->json([
            'status'  => 'error',
            'message' => $message,
        ], 404);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    private function listResponse(array $items): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data'   => $items,
            'meta'   => [
                'total' => count($items),
            ],
        ]);
    }

    private function nullableTrimmed(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }
        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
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

    private function serializeAkademik(WebHalamanAkademik $item): array
    {
        return [
            'id'                => $item->id,
            'judul'             => $item->judul,
            'slug'              => $item->slug,
            'kategori'          => $item->kategori,
            'deskripsi_singkat' => $item->deskripsi_singkat,
            'konten'            => $item->konten,
            'file_pdf_url'      => $item->file_pdf ? asset('storage/' . $item->file_pdf) : null,
            'urutan'            => (int) ($item->urutan ?? 0),
            'is_active'         => (bool) $item->is_active,
            'url'               => route('beranda.akademik', $item->slug),
            'created_at'        => $item->created_at?->toIso8601String(),
            'updated_at'        => $item->updated_at?->toIso8601String(),
        ];
    }

    private function serializeLayanan(WebHalamanLayanan $item): array
    {
        return [
            'id'                => $item->id,
            'judul'             => $item->judul,
            'slug'              => $item->slug,
            'kategori'          => $item->kategori,
            'deskripsi_singkat' => $item->deskripsi_singkat,
            'konten'            => $item->konten,
            'biaya'             => $item->biaya,
            'waktu_layanan'     => $item->waktu_layanan,
            'file_pdf_url'      => $item->file_pdf ? asset('storage/' . $item->file_pdf) : null,
            'urutan'            => (int) ($item->urutan ?? 0),
            'is_active'         => (bool) $item->is_active,
            'url'               => route('beranda.layanan', $item->slug),
            'created_at'        => $item->created_at?->toIso8601String(),
            'updated_at'        => $item->updated_at?->toIso8601String(),
        ];
    }

    private function serializeFaq(WebFaq $item): array
    {
        return [
            'id'         => $item->id,
            'kategori'   => $item->kategori,
            'pertanyaan' => $item->pertanyaan,
            'jawaban'    => $item->jawaban,
            'urutan'     => (int) ($item->urutan ?? 0),
            'is_active'  => (bool) $item->is_active,
            'url'        => route('beranda.faq'),
            'created_at' => $item->created_at?->toIso8601String(),
            'updated_at' => $item->updated_at?->toIso8601String(),
        ];
    }

    private function serializeMicrosite(WebMicrosite $item): array
    {
        return [
            'id'          => $item->id,
            'judul'       => $item->judul,
            'deskripsi'   => $item->deskripsi,
            'url'         => $item->url,
            'kategori'    => $item->kategori,
            'icon'        => $item->icon,
            'button_text' => $item->button_text,
            'urutan'      => (int) ($item->urutan ?? 0),
            'is_active'   => (bool) $item->is_active,
            'page_url'    => route('beranda.microsite'),
            'created_at'  => $item->created_at?->toIso8601String(),
            'updated_at'  => $item->updated_at?->toIso8601String(),
        ];
    }
}

