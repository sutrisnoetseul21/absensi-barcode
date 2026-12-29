<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WebAplikasi;
use App\Models\WebPillar;
use App\Models\WebQuickLink;
use App\Models\WebSarpra;
use App\Models\WebStatistic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Throwable;

class WebComponentApiController extends Controller
{
    private const PILLAR_THEMES = ['blue', 'emerald', 'amber', 'teal', 'purple', 'rose', 'indigo'];

    // =========================================================================
    // 1. SARPRAS (web_sarpras)
    // =========================================================================

    public function indexSarpras(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $items = WebSarpra::query()
            ->when($search !== '', fn ($q) => $q->where(function ($inner) use ($search): void {
                $inner->where('nama_fasilitas', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%");
            }))
            ->orderBy('urutan')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (WebSarpra $item): array => $this->serializeSarpra($item))
            ->values();

        return $this->listResponse($items->all());
    }

    public function showSarpras(string $id): JsonResponse
    {
        $item = WebSarpra::find($id);
        if (!$item) {
            return $this->notFoundResponse('Data sarpras tidak ditemukan.');
        }

        return response()->json([
            'status' => 'success',
            'data'   => $this->serializeSarpra($item),
        ]);
    }

    public function storeSarpras(Request $request): JsonResponse
    {
        $validated = $this->validateOrFail($request->all(), [
            'nama_fasilitas' => ['required', 'string', 'max:255'],
            'deskripsi'      => ['nullable', 'string', 'max:255'],
            'icon'           => ['nullable', 'string', 'max:100'],
            'color'          => ['nullable', 'string', 'max:100'],
            'urutan'         => ['nullable', 'integer', 'min:0'],
            'foto'           => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);
        if ($validated instanceof JsonResponse) {
            return $validated;
        }

        $storedFoto = null;

        try {
            if ($request->hasFile('foto')) {
                $storedFoto = $request->file('foto')->store('web-sarpras', 'public');
            }

            $item = WebSarpra::create([
                'nama_fasilitas' => trim((string) $validated['nama_fasilitas']),
                'deskripsi'      => $this->nullableTrimmed($validated['deskripsi'] ?? null),
                'icon'           => $this->nullableTrimmed($validated['icon'] ?? null) ?? 'fas fa-check-circle',
                'color'          => $this->nullableTrimmed($validated['color'] ?? null) ?? 'text-slate-500',
                'urutan'         => (int) ($validated['urutan'] ?? ((WebSarpra::max('urutan') ?? 0) + 1)),
                'foto'           => $storedFoto,
            ]);

            $item->refresh();

            return response()->json([
                'status'  => 'success',
                'message' => 'Data sarpras berhasil ditambahkan.',
                'id'      => $item->id,
                'data'    => $this->serializeSarpra($item),
            ], 201);
        } catch (Throwable $e) {
            if ($storedFoto && Storage::disk('public')->exists($storedFoto)) {
                Storage::disk('public')->delete($storedFoto);
            }

            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Terjadi kesalahan saat menyimpan data sarpras.',
            ], 500);
        }
    }

    public function updateSarpras(Request $request, string $id): JsonResponse
    {
        $item = WebSarpra::find($id);
        if (!$item) {
            return $this->notFoundResponse('Data sarpras tidak ditemukan.');
        }

        $allowed = ['nama_fasilitas', 'deskripsi', 'icon', 'color', 'urutan', 'foto'];
        if (!$this->hasAnyInput($request, $allowed)) {
            return $this->emptyPayloadResponse();
        }

        $validated = $this->validateOrFail($request->all(), [
            'nama_fasilitas' => ['sometimes', 'required', 'string', 'max:255'],
            'deskripsi'      => ['sometimes', 'nullable', 'string', 'max:255'],
            'icon'           => ['sometimes', 'nullable', 'string', 'max:100'],
            'color'          => ['sometimes', 'nullable', 'string', 'max:100'],
            'urutan'         => ['sometimes', 'integer', 'min:0'],
            'foto'           => ['sometimes', 'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);
        if ($validated instanceof JsonResponse) {
            return $validated;
        }

        $data = [];
        if ($request->exists('nama_fasilitas')) {
            $data['nama_fasilitas'] = trim((string) $validated['nama_fasilitas']);
        }
        if ($request->exists('deskripsi')) {
            $data['deskripsi'] = $this->nullableTrimmed($validated['deskripsi'] ?? null);
        }
        if ($request->exists('icon')) {
            $data['icon'] = $this->nullableTrimmed($validated['icon'] ?? null);
        }
        if ($request->exists('color')) {
            $data['color'] = $this->nullableTrimmed($validated['color'] ?? null);
        }
        if ($request->exists('urutan')) {
            $data['urutan'] = (int) $validated['urutan'];
        }

        $newFoto = null;
        $oldFoto = $item->foto;

        try {
            if ($request->hasFile('foto')) {
                $newFoto = $request->file('foto')->store('web-sarpras', 'public');
                $data['foto'] = $newFoto;
            }

            $item->update($data);
            $item->refresh();

            if ($newFoto !== null && $oldFoto && $oldFoto !== $item->foto && Storage::disk('public')->exists($oldFoto)) {
                Storage::disk('public')->delete($oldFoto);
            }

            return response()->json([
                'status'  => 'success',
                'message' => 'Data sarpras berhasil diperbarui.',
                'id'      => $item->id,
                'data'    => $this->serializeSarpra($item),
            ]);
        } catch (Throwable $e) {
            if ($newFoto && Storage::disk('public')->exists($newFoto)) {
                Storage::disk('public')->delete($newFoto);
            }

            report($e);

            return response()->json([
                'status'  => 'error',
                'message' => 'Terjadi kesalahan saat memperbarui data sarpras.',
            ], 500);
        }
    }

    public function destroySarpras(string $id): JsonResponse
    {
        $item = WebSarpra::find($id);
        if (!$item) {
            return $this->notFoundResponse('Data sarpras tidak ditemukan.');
        }

        $item->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Data sarpras berhasil dihapus.',
            'id'      => $item->id,
        ]);
    }

    // =========================================================================
    // 2. PILAR KEUNGGULAN (web_pillars)
    // =========================================================================

    public function indexPilar(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $activeOnly = filter_var($request->query('active_only', false), FILTER_VALIDATE_BOOLEAN);

        $items = WebPillar::query()
            ->when($activeOnly, fn ($q) => $q->where('is_active', true))
            ->when($search !== '', fn ($q) => $q->where(function ($inner) use ($search): void {
                $inner->where('title', 'like', "%{$search}%")
                    ->orWhere('tag', 'like', "%{$search}%")
                    ->orWhere('desc', 'like', "%{$search}%");
            }))
            ->orderBy('urutan')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (WebPillar $item): array => $this->serializePilar($item))
            ->values();

        return $this->listResponse($items->all());
    }

    public function showPilar(string $id): JsonResponse
    {
        $item = WebPillar::find($id);
        if (!$item) {
            return $this->notFoundResponse('Pilar keunggulan tidak ditemukan.');
        }

        return response()->json([
            'status' => 'success',
            'data'   => $this->serializePilar($item),
        ]);
    }

    public function storePilar(Request $request): JsonResponse
    {
        $validated = $this->validateOrFail($request->all(), [
            'title'       => ['required', 'string', 'max:255'],
            'tag'         => ['nullable', 'string', 'max:100'],
            'desc'        => ['nullable', 'string', 'max:1000'],
            'icon'        => ['nullable', 'string', 'max:100'],
            'color_theme' => ['nullable', 'string', Rule::in(self::PILLAR_THEMES)],
            'link'        => ['nullable', 'url', 'max:500'],
            'urutan'      => ['nullable', 'integer', 'min:0'],
            'is_active'   => ['nullable', 'boolean'],
        ]);
        if ($validated instanceof JsonResponse) {
            return $validated;
        }

        $item = WebPillar::create([
            'title'       => trim((string) $validated['title']),
            'tag'         => $this->nullableTrimmed($validated['tag'] ?? null),
            'desc'        => $this->nullableTrimmed($validated['desc'] ?? null),
            'icon'        => $this->nullableTrimmed($validated['icon'] ?? null) ?? 'fas fa-star',
            'color_theme' => $validated['color_theme'] ?? 'blue',
            'link'        => $this->nullableTrimmed($validated['link'] ?? null),
            'urutan'      => (int) ($validated['urutan'] ?? ((WebPillar::max('urutan') ?? 0) + 1)),
            'is_active'   => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Pilar keunggulan berhasil ditambahkan.',
            'id'      => $item->id,
            'data'    => $this->serializePilar($item->fresh()),
        ], 201);
    }

    public function updatePilar(Request $request, string $id): JsonResponse
    {
        $item = WebPillar::find($id);
        if (!$item) {
            return $this->notFoundResponse('Pilar keunggulan tidak ditemukan.');
        }

        $allowed = ['title', 'tag', 'desc', 'icon', 'color_theme', 'link', 'urutan', 'is_active'];
        if (!$this->hasAnyInput($request, $allowed)) {
            return $this->emptyPayloadResponse();
        }

        $validated = $this->validateOrFail($request->all(), [
            'title'       => ['sometimes', 'required', 'string', 'max:255'],
            'tag'         => ['sometimes', 'nullable', 'string', 'max:100'],
            'desc'        => ['sometimes', 'nullable', 'string', 'max:1000'],
            'icon'        => ['sometimes', 'required', 'string', 'max:100'],
            'color_theme' => ['sometimes', 'required', 'string', Rule::in(self::PILLAR_THEMES)],
            'link'        => ['sometimes', 'nullable', 'url', 'max:500'],
            'urutan'      => ['sometimes', 'integer', 'min:0'],
            'is_active'   => ['sometimes', 'boolean'],
        ]);
        if ($validated instanceof JsonResponse) {
            return $validated;
        }

        $data = [];
        foreach (['title', 'icon', 'color_theme'] as $reqText) {
            if ($request->exists($reqText)) {
                $data[$reqText] = trim((string) $validated[$reqText]);
            }
        }
        foreach (['tag', 'desc', 'link'] as $optText) {
            if ($request->exists($optText)) {
                $data[$optText] = $this->nullableTrimmed($validated[$optText] ?? null);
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
            'message' => 'Pilar keunggulan berhasil diperbarui.',
            'id'      => $item->id,
            'data'    => $this->serializePilar($item->fresh()),
        ]);
    }

    public function destroyPilar(string $id): JsonResponse
    {
        $item = WebPillar::find($id);
        if (!$item) {
            return $this->notFoundResponse('Pilar keunggulan tidak ditemukan.');
        }

        $item->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Pilar keunggulan berhasil dihapus.',
            'id'      => $item->id,
        ]);
    }

    // =========================================================================
    // 3. STATISTIK BERANDA (web_statistics)
    // =========================================================================

    public function indexStatistik(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $items = WebStatistic::query()
            ->when($search !== '', fn ($q) => $q->where(function ($inner) use ($search): void {
                $inner->where('label', 'like', "%{$search}%")
                    ->orWhere('value', 'like', "%{$search}%");
            }))
            ->orderBy('order')
            ->orderBy('id')
            ->get()
            ->map(fn (WebStatistic $item): array => $this->serializeStatistik($item))
            ->values();

        return $this->listResponse($items->all());
    }

    public function showStatistik(string $id): JsonResponse
    {
        $item = WebStatistic::find($id);
        if (!$item) {
            return $this->notFoundResponse('Data statistik tidak ditemukan.');
        }

        return response()->json([
            'status' => 'success',
            'data'   => $this->serializeStatistik($item),
        ]);
    }

    public function storeStatistik(Request $request): JsonResponse
    {
        $validated = $this->validateOrFail($request->all(), [
            'icon'  => ['nullable', 'string', 'max:100'],
            'value' => ['required', 'string', 'max:100'],
            'label' => ['required', 'string', 'max:255'],
            'order' => ['nullable', 'integer', 'min:0'],
        ]);
        if ($validated instanceof JsonResponse) {
            return $validated;
        }

        $item = WebStatistic::create([
            'icon'  => $this->nullableTrimmed($validated['icon'] ?? null) ?? 'fas fa-chart-bar',
            'value' => trim((string) $validated['value']),
            'label' => trim((string) $validated['label']),
            'order' => (int) ($validated['order'] ?? ((WebStatistic::max('order') ?? 0) + 1)),
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Data statistik berhasil ditambahkan.',
            'id'      => $item->id,
            'data'    => $this->serializeStatistik($item->fresh()),
        ], 201);
    }

    public function updateStatistik(Request $request, string $id): JsonResponse
    {
        $item = WebStatistic::find($id);
        if (!$item) {
            return $this->notFoundResponse('Data statistik tidak ditemukan.');
        }

        $allowed = ['icon', 'value', 'label', 'order'];
        if (!$this->hasAnyInput($request, $allowed)) {
            return $this->emptyPayloadResponse();
        }

        $validated = $this->validateOrFail($request->all(), [
            'icon'  => ['sometimes', 'required', 'string', 'max:100'],
            'value' => ['sometimes', 'required', 'string', 'max:100'],
            'label' => ['sometimes', 'required', 'string', 'max:255'],
            'order' => ['sometimes', 'integer', 'min:0'],
        ]);
        if ($validated instanceof JsonResponse) {
            return $validated;
        }

        $data = [];
        foreach (['icon', 'value', 'label'] as $field) {
            if ($request->exists($field)) {
                $data[$field] = trim((string) $validated[$field]);
            }
        }
        if ($request->exists('order')) {
            $data['order'] = (int) $validated['order'];
        }

        $item->update($data);

        return response()->json([
            'status'  => 'success',
            'message' => 'Data statistik berhasil diperbarui.',
            'id'      => $item->id,
            'data'    => $this->serializeStatistik($item->fresh()),
        ]);
    }

    public function destroyStatistik(string $id): JsonResponse
    {
        $item = WebStatistic::find($id);
        if (!$item) {
            return $this->notFoundResponse('Data statistik tidak ditemukan.');
        }

        $item->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Data statistik berhasil dihapus.',
            'id'      => $item->id,
        ]);
    }

    // =========================================================================
    // 4. AKSES CEPAT (web_quick_links)
    // =========================================================================

    public function indexAksesCepat(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $activeOnly = filter_var($request->query('active_only', false), FILTER_VALIDATE_BOOLEAN);

        $items = WebQuickLink::query()
            ->when($activeOnly, fn ($q) => $q->where('is_active', true))
            ->when($search !== '', fn ($q) => $q->where(function ($inner) use ($search): void {
                $inner->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('url', 'like', "%{$search}%");
            }))
            ->orderBy('order')
            ->orderBy('title')
            ->get()
            ->map(fn (WebQuickLink $item): array => $this->serializeAksesCepat($item))
            ->values();

        return $this->listResponse($items->all());
    }

    public function showAksesCepat(string $id): JsonResponse
    {
        $item = WebQuickLink::find($id);
        if (!$item) {
            return $this->notFoundResponse('Akses cepat tidak ditemukan.');
        }

        return response()->json([
            'status' => 'success',
            'data'   => $this->serializeAksesCepat($item),
        ]);
    }

    public function storeAksesCepat(Request $request): JsonResponse
    {
        $validated = $this->validateOrFail($request->all(), [
            'title'       => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'url'         => ['required', 'url', 'max:500'],
            'icon'        => ['nullable', 'string', 'max:100'],
            'color_class' => ['nullable', 'string', 'max:100'],
            'is_active'   => ['nullable', 'boolean'],
            'order'       => ['nullable', 'integer', 'min:0'],
        ]);
        if ($validated instanceof JsonResponse) {
            return $validated;
        }

        $item = WebQuickLink::create([
            'title'       => trim((string) $validated['title']),
            'description' => $this->nullableTrimmed($validated['description'] ?? null),
            'url'         => trim((string) $validated['url']),
            'icon'        => $this->nullableTrimmed($validated['icon'] ?? null) ?? 'fas fa-link',
            'color_class' => $this->nullableTrimmed($validated['color_class'] ?? null) ?? 'bg-blue-500',
            'is_active'   => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
            'order'       => (int) ($validated['order'] ?? ((WebQuickLink::max('order') ?? 0) + 1)),
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Akses cepat berhasil ditambahkan.',
            'id'      => $item->id,
            'data'    => $this->serializeAksesCepat($item->fresh()),
        ], 201);
    }

    public function updateAksesCepat(Request $request, string $id): JsonResponse
    {
        $item = WebQuickLink::find($id);
        if (!$item) {
            return $this->notFoundResponse('Akses cepat tidak ditemukan.');
        }

        $allowed = ['title', 'description', 'url', 'icon', 'color_class', 'is_active', 'order'];
        if (!$this->hasAnyInput($request, $allowed)) {
            return $this->emptyPayloadResponse();
        }

        $validated = $this->validateOrFail($request->all(), [
            'title'       => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:500'],
            'url'         => ['sometimes', 'required', 'url', 'max:500'],
            'icon'        => ['sometimes', 'required', 'string', 'max:100'],
            'color_class' => ['sometimes', 'required', 'string', 'max:100'],
            'is_active'   => ['sometimes', 'boolean'],
            'order'       => ['sometimes', 'integer', 'min:0'],
        ]);
        if ($validated instanceof JsonResponse) {
            return $validated;
        }

        $data = [];
        foreach (['title', 'url', 'icon', 'color_class'] as $reqText) {
            if ($request->exists($reqText)) {
                $data[$reqText] = trim((string) $validated[$reqText]);
            }
        }
        if ($request->exists('description')) {
            $data['description'] = $this->nullableTrimmed($validated['description'] ?? null);
        }
        if ($request->exists('is_active')) {
            $data['is_active'] = (bool) $validated['is_active'];
        }
        if ($request->exists('order')) {
            $data['order'] = (int) $validated['order'];
        }

        $item->update($data);

        return response()->json([
            'status'  => 'success',
            'message' => 'Akses cepat berhasil diperbarui.',
            'id'      => $item->id,
            'data'    => $this->serializeAksesCepat($item->fresh()),
        ]);
    }

    public function destroyAksesCepat(string $id): JsonResponse
    {
        $item = WebQuickLink::find($id);
        if (!$item) {
            return $this->notFoundResponse('Akses cepat tidak ditemukan.');
        }

        $item->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Akses cepat berhasil dihapus.',
            'id'      => $item->id,
        ]);
    }

    // =========================================================================
    // 5. MENU APLIKASI NAVBAR (web_aplikasis)
    // =========================================================================

    public function indexMenuAplikasi(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $activeOnly = $request->boolean('active_only');
        $isActiveParam = $request->query('is_active');

        $query = WebAplikasi::query()
            ->when($search !== '', fn ($q) => $q->where(function ($inner) use ($search): void {
                $inner->where('name', 'like', "%{$search}%")
                    ->orWhere('url', 'like', "%{$search}%");
            }));

        if ($activeOnly) {
            $query->where('is_active', true);
        } elseif ($isActiveParam !== null && $isActiveParam !== '') {
            $query->where('is_active', filter_var($isActiveParam, FILTER_VALIDATE_BOOLEAN));
        }

        $items = $query
            ->orderBy('order')
            ->orderBy('name')
            ->get()
            ->map(fn (WebAplikasi $item): array => $this->serializeMenuAplikasi($item))
            ->values();

        return $this->listResponse($items->all());
    }

    public function showMenuAplikasi(string $id): JsonResponse
    {
        $item = WebAplikasi::find($id);
        if (!$item) {
            return $this->notFoundResponse('Menu aplikasi tidak ditemukan.');
        }

        return response()->json([
            'status' => 'success',
            'data'   => $this->serializeMenuAplikasi($item),
        ]);
    }

    public function storeMenuAplikasi(Request $request): JsonResponse
    {
        $validated = $this->validateOrFail($request->all(), [
            'name'       => ['required', 'string', 'max:255'],
            'url'        => ['required', 'url', 'max:500'],
            'icon'       => ['nullable', 'string', 'max:100'],
            'icon_color' => ['nullable', 'string', 'max:100'],
            'is_active'  => ['nullable', 'boolean'],
            'order'      => ['nullable', 'integer', 'min:0'],
        ]);
        if ($validated instanceof JsonResponse) {
            return $validated;
        }

        $item = WebAplikasi::create([
            'name'       => trim((string) $validated['name']),
            'url'        => trim((string) $validated['url']),
            'icon'       => $this->nullableTrimmed($validated['icon'] ?? null) ?? 'fas fa-th-large',
            'icon_color' => $this->nullableTrimmed($validated['icon_color'] ?? null) ?? 'text-blue-500',
            'is_active'  => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
            'order'      => (int) ($validated['order'] ?? ((WebAplikasi::max('order') ?? 0) + 1)),
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Menu aplikasi berhasil ditambahkan.',
            'id'      => $item->id,
            'data'    => $this->serializeMenuAplikasi($item->fresh()),
        ], 201);
    }

    public function updateMenuAplikasi(Request $request, string $id): JsonResponse
    {
        $item = WebAplikasi::find($id);
        if (!$item) {
            return $this->notFoundResponse('Menu aplikasi tidak ditemukan.');
        }

        $allowed = ['name', 'url', 'icon', 'icon_color', 'is_active', 'order'];
        if (!$this->hasAnyInput($request, $allowed)) {
            return $this->emptyPayloadResponse();
        }

        $validated = $this->validateOrFail($request->all(), [
            'name'       => ['sometimes', 'required', 'string', 'max:255'],
            'url'        => ['sometimes', 'required', 'url', 'max:500'],
            'icon'       => ['sometimes', 'nullable', 'string', 'max:100'],
            'icon_color' => ['sometimes', 'required', 'string', 'max:100'],
            'is_active'  => ['sometimes', 'boolean'],
            'order'      => ['sometimes', 'integer', 'min:0'],
        ]);
        if ($validated instanceof JsonResponse) {
            return $validated;
        }

        $data = [];
        foreach (['name', 'url', 'icon_color'] as $reqText) {
            if ($request->exists($reqText)) {
                $data[$reqText] = trim((string) $validated[$reqText]);
            }
        }
        if ($request->exists('icon')) {
            $data['icon'] = $this->nullableTrimmed($validated['icon'] ?? null) ?? 'fas fa-th-large';
        }
        if ($request->exists('is_active')) {
            $data['is_active'] = (bool) $validated['is_active'];
        }
        if ($request->exists('order')) {
            $data['order'] = (int) $validated['order'];
        }

        $item->update($data);

        return response()->json([
            'status'  => 'success',
            'message' => 'Menu aplikasi berhasil diperbarui.',
            'id'      => $item->id,
            'data'    => $this->serializeMenuAplikasi($item->fresh()),
        ]);
    }

    public function destroyMenuAplikasi(string $id): JsonResponse
    {
        $item = WebAplikasi::find($id);
        if (!$item) {
            return $this->notFoundResponse('Menu aplikasi tidak ditemukan.');
        }

        $item->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Menu aplikasi berhasil dihapus.',
            'id'      => $item->id,
        ]);
    }

    // =========================================================================
    // HELPERS & SERIALIZERS
    // =========================================================================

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

    private function serializeSarpra(WebSarpra $item): array
    {
        return [
            'id'             => $item->id,
            'nama_fasilitas' => $item->nama_fasilitas,
            'deskripsi'      => $item->deskripsi,
            'icon'           => $item->icon,
            'color'          => $item->color,
            'urutan'         => (int) ($item->urutan ?? 0),
            'foto_url'       => $item->foto ? asset('storage/' . $item->foto) : null,
            'created_at'     => $item->created_at?->toIso8601String(),
            'updated_at'     => $item->updated_at?->toIso8601String(),
        ];
    }

    private function serializePilar(WebPillar $item): array
    {
        return [
            'id'          => $item->id,
            'title'       => $item->title,
            'tag'         => $item->tag,
            'desc'        => $item->desc,
            'icon'        => $item->icon,
            'color_theme' => $item->color_theme,
            'link'        => $item->link,
            'urutan'      => (int) ($item->urutan ?? 0),
            'is_active'   => (bool) $item->is_active,
            'created_at'  => $item->created_at?->toIso8601String(),
            'updated_at'  => $item->updated_at?->toIso8601String(),
        ];
    }

    private function serializeStatistik(WebStatistic $item): array
    {
        return [
            'id'         => $item->id,
            'icon'       => $item->icon,
            'value'      => $item->value,
            'label'      => $item->label,
            'order'      => (int) ($item->order ?? 0),
            'created_at' => $item->created_at?->toIso8601String(),
            'updated_at' => $item->updated_at?->toIso8601String(),
        ];
    }

    private function serializeAksesCepat(WebQuickLink $item): array
    {
        return [
            'id'          => $item->id,
            'title'       => $item->title,
            'description' => $item->description,
            'url'         => $item->url,
            'icon'        => $item->icon,
            'color_class' => $item->color_class,
            'is_active'   => (bool) $item->is_active,
            'order'       => (int) ($item->order ?? 0),
            'created_at'  => $item->created_at?->toIso8601String(),
            'updated_at'  => $item->updated_at?->toIso8601String(),
        ];
    }

    private function serializeMenuAplikasi(WebAplikasi $item): array
    {
        return [
            'id'         => $item->id,
            'name'       => $item->name,
            'url'        => $item->url,
            'icon'       => $item->icon,
            'icon_color' => $item->icon_color,
            'is_active'  => (bool) $item->is_active,
            'order'      => (int) ($item->order ?? 0),
            'created_at' => $item->created_at?->toIso8601String(),
            'updated_at' => $item->updated_at?->toIso8601String(),
        ];
    }
}

