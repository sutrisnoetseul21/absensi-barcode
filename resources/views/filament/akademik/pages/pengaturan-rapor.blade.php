<x-filament-panels::page>
    @php
        $rows = $this->mapelRows;
        $duplicates = $this->duplicateCodes;
        $totalRows = $rows->count();
    @endphp

    <div class="space-y-5">
        {{-- Ringkasan Info --}}
        <div class="rounded-xl border border-indigo-200/80 bg-indigo-50/70 p-4 text-sm text-indigo-900 dark:border-indigo-900/60 dark:bg-indigo-950/40 dark:text-indigo-100">
            <div class="font-semibold">Singkatan &amp; Urutan Mata Pelajaran di Rapor</div>
            <p class="mt-1 text-xs leading-relaxed text-indigo-800/90 dark:text-indigo-200/90">
                Pengaturan ini mengatur <strong>label singkatan</strong> serta <strong>urutan tampil kolom/baris mata pelajaran</strong> pada
                Portal Akademik/Admin, Portal Guru Wali Kelas, dan Portal Siswa.
                Atur urutan dengan mengetik angka atau menekan tombol panah <strong>▲ / ▼</strong>, lalu klik <strong>Simpan Pengaturan</strong>.
                <strong>Kode mapel sistem</strong> (CBT, Sholat, Dapodik) <strong>tidak ikut berubah</strong>.
            </p>
        </div>

        <form wire:submit="save" class="space-y-4">
            {{-- Toolbar Pencarian & Aksi --}}
            <div class="flex flex-col gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-xs sm:flex-row sm:items-center sm:justify-between dark:border-gray-700 dark:bg-gray-900">
                <div class="relative w-full sm:max-w-sm">
                    <input
                        type="text"
                        wire:model.live.debounce.250ms="search"
                        placeholder="Cari nama mapel, kode, atau singkatan..."
                        class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3.5 text-sm text-gray-900 placeholder:text-gray-400 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                    />
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <x-filament::button
                        type="button"
                        color="gray"
                        size="sm"
                        wire:click="fillDefaults"
                    >
                        Isi Default Standar
                    </x-filament::button>
                    <x-filament::button
                        type="submit"
                        color="primary"
                        size="sm"
                    >
                        Simpan Pengaturan
                    </x-filament::button>
                </div>
            </div>

            @if (! empty($duplicates))
                <div class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-xs text-amber-900 dark:border-amber-800 dark:bg-amber-950/50 dark:text-amber-200">
                    <strong>Peringatan duplikat:</strong> Singkatan
                    <span class="font-mono font-bold">{{ implode(', ', array_keys($duplicates)) }}</span>
                    dipakai lebih dari satu mata pelajaran. Di tabel leger rapor akan ditambahkan angka pembeda otomatis (mis. <code>2</code>).
                </div>
            @endif

            {{-- Tabel Editor Singkatan & Urutan --}}
            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xs dark:border-gray-700 dark:bg-gray-900">
                <div class="overflow-x-auto">
                    <table class="w-full divide-y divide-gray-200 text-sm dark:divide-gray-800">
                        <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:bg-gray-800/70 dark:text-gray-400">
                            <tr>
                                <th class="px-4 py-3 w-36">Urutan Rapor</th>
                                <th class="px-4 py-3">Mata Pelajaran</th>
                                <th class="px-4 py-3 w-28">Kode Sistem</th>
                                <th class="px-4 py-3 w-56">Singkatan Rapor</th>
                                <th class="px-4 py-3 w-24 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($rows as $idx => $mapel)
                                @php
                                    $key = (string) $mapel->id;
                                    $defaultLabel = \App\Models\MataPelajaran::defaultSingkatanRapor($mapel->nama_mapel, $mapel->dapodik_id);
                                    $defaultOrder = \App\Models\MataPelajaran::defaultUrutanRapor($mapel->nama_mapel, $mapel->dapodik_id);
                                    $currentVal = trim((string) ($labels[$key] ?? ''));
                                    $effective = $currentVal !== '' ? mb_strtoupper($currentVal) : ($defaultLabel ?? $mapel->getLabelSingkatRapor());
                                    $isDup = isset($duplicates[$effective]);
                                @endphp
                                <tr wire:key="mapel-row-{{ $mapel->id }}" class="hover:bg-gray-50/70 dark:hover:bg-gray-800/40">
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-1.5">
                                            <input
                                                type="number"
                                                min="1"
                                                max="999"
                                                wire:model.live.debounce.300ms="orders.{{ $key }}"
                                                placeholder="{{ $defaultOrder ?: '-' }}"
                                                class="h-9 w-16 rounded-lg border border-gray-300 bg-white px-2 text-center font-mono text-xs font-bold text-gray-900 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                                            />
                                            <div class="flex flex-col gap-0.5">
                                                <button
                                                    type="button"
                                                    wire:click="moveUp({{ $mapel->id }})"
                                                    @disabled($idx === 0)
                                                    title="Naikkan urutan"
                                                    class="inline-flex h-4 w-6 items-center justify-center rounded border border-gray-200 bg-gray-50 text-[9px] text-gray-600 hover:bg-gray-200 disabled:opacity-30 disabled:cursor-not-allowed dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300"
                                                >▲</button>
                                                <button
                                                    type="button"
                                                    wire:click="moveDown({{ $mapel->id }})"
                                                    @disabled($idx === $totalRows - 1)
                                                    title="Turunkan urutan"
                                                    class="inline-flex h-4 w-6 items-center justify-center rounded border border-gray-200 bg-gray-50 text-[9px] text-gray-600 hover:bg-gray-200 disabled:opacity-30 disabled:cursor-not-allowed dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300"
                                                >▼</button>
                                            </div>
                                        </div>
                                        @error("orders.{$key}")
                                            <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                                        @enderror
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-gray-900 dark:text-white">{{ $mapel->nama_mapel }}</div>
                                        @if ($mapel->dapodik_id)
                                            <div class="font-mono text-[11px] text-gray-400">ID Dapodik: {{ $mapel->dapodik_id }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex rounded-md bg-gray-100 px-2 py-0.5 font-mono text-xs font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                            {{ $mapel->kode_mapel ?: '-' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-2">
                                            <input
                                                type="text"
                                                maxlength="12"
                                                wire:model.live.debounce.300ms="labels.{{ $key }}"
                                                placeholder="{{ $defaultLabel ?: 'Mis. INDO' }}"
                                                class="h-9 w-28 rounded-lg border px-2.5 font-mono text-xs font-bold uppercase tracking-wide focus:outline-none focus:ring-2 {{ $isDup ? 'border-amber-400 bg-amber-50 text-amber-900 focus:border-amber-500 focus:ring-amber-500/20 dark:border-amber-700 dark:bg-amber-950/50 dark:text-amber-200' : 'border-gray-300 bg-white text-gray-900 focus:border-primary-500 focus:ring-primary-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white' }}"
                                            />
                                            @if ($isDup)
                                                <span class="inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800 dark:bg-amber-900/60 dark:text-amber-200">
                                                    Duplikat
                                                </span>
                                            @endif
                                        </div>
                                        @error("labels.{$key}")
                                            <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                                        @enderror
                                        @if ($defaultLabel || $defaultOrder)
                                            <div class="mt-1 text-[11px] text-gray-400">
                                                Default:
                                                @if ($defaultOrder)
                                                    <span>#{{ $defaultOrder }}</span>
                                                @endif
                                                @if ($defaultLabel)
                                                    <span class="font-mono font-semibold">{{ $defaultLabel }}</span>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        @if ($defaultLabel || $defaultOrder)
                                            <button
                                                type="button"
                                                wire:click="resetRow({{ $mapel->id }})"
                                                class="rounded-md px-2.5 py-1 text-xs font-medium text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800"
                                            >
                                                Default
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-sm text-gray-500">
                                        Tidak ada mata pelajaran yang cocok dengan pencarian.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="flex items-center justify-between border-t border-gray-200 bg-gray-50/70 px-4 py-3 dark:border-gray-800 dark:bg-gray-800/40">
                    <span class="text-xs text-gray-500 dark:text-gray-400">Menampilkan {{ $rows->count() }} mata pelajaran (diurutkan sesuai tampilan rapor).</span>
                    <x-filament::button type="submit" color="primary">
                        Simpan Pengaturan
                    </x-filament::button>
                </div>
            </div>
        </form>
    </div>
</x-filament-panels::page>
