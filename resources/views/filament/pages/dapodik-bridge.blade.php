<x-filament-panels::page>
    @php
        $stats = $this->bridgeStats;
        $pendingChanges = $this->pendingChanges;
        $missingStudents = $this->pendingMissingStudents;
        $conflicts = $this->pendingConflicts;
        $logs = $this->recentLogs;
        $totalReview = $stats['pending_changes'] + $stats['pending_missing'] + $stats['pending_conflicts'];
    @endphp

    {{-- Ringkasan Status Bridge --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Status Bridge</div>
            <div class="mt-1 flex items-center gap-2">
                @if ($stats['enabled'] && $stats['has_key'] && $stats['has_npsn'])
                    <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300">
                        Aktif & Siap
                    </span>
                @elseif ($stats['enabled'])
                    <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-700 dark:bg-amber-900/40 dark:text-amber-300">
                        NPSN / Key Kosong
                    </span>
                @else
                    <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                        Nonaktif
                    </span>
                @endif
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Sinkron Terakhir</div>
            <div class="mt-1 text-sm font-semibold text-gray-900 dark:text-white">{{ $stats['last_sync_at'] }}</div>
            @if ($stats['last_sync_exact'])
                <div class="text-[11px] text-gray-500">{{ $stats['last_sync_exact'] }}</div>
            @endif
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Guru / Tendik</div>
            <div class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">
                {{ number_format($stats['teachers_guru']) }}
                <span class="text-sm font-normal text-gray-500">/ {{ number_format($stats['teachers_tendik']) }} TU</span>
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Kelas / Ekskul / Siswa</div>
            <div class="mt-1 text-xl font-bold text-gray-900 dark:text-white">
                {{ number_format($stats['classes']) }}
                <span class="text-sm font-normal text-gray-500">/ {{ number_format($stats['ekskul']) }} / {{ number_format($stats['students_active']) }}</span>
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Antrean Review</div>
            <div class="mt-1 text-2xl font-bold {{ $totalReview > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                {{ number_format($totalReview) }}
            </div>
        </div>
    </div>

    {{-- Navigasi 5 Tab --}}
    <div class="border-b border-gray-200 dark:border-gray-700">
        <nav class="-mb-px flex flex-wrap gap-x-6 gap-y-2" aria-label="Tabs">
            <button
                type="button"
                wire:click="$set('activeTab', 'config')"
                class="whitespace-nowrap border-b-2 px-1 py-3 text-sm font-medium transition {{ $activeTab === 'config' ? 'border-amber-500 text-amber-600 dark:text-amber-400' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 dark:text-gray-400' }}"
            >
                Koneksi & 4 Kunci
            </button>

            <button
                type="button"
                wire:click="$set('activeTab', 'changes')"
                class="inline-flex items-center gap-2 whitespace-nowrap border-b-2 px-1 py-3 text-sm font-medium transition {{ $activeTab === 'changes' ? 'border-amber-500 text-amber-600 dark:text-amber-400' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 dark:text-gray-400' }}"
            >
                Review Perubahan
                @if ($stats['pending_changes'] > 0)
                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-700 dark:bg-amber-900/50 dark:text-amber-300">
                        {{ $stats['pending_changes'] }}
                    </span>
                @endif
            </button>

            <button
                type="button"
                wire:click="$set('activeTab', 'missing')"
                class="inline-flex items-center gap-2 whitespace-nowrap border-b-2 px-1 py-3 text-sm font-medium transition {{ $activeTab === 'missing' ? 'border-amber-500 text-amber-600 dark:text-amber-400' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 dark:text-gray-400' }}"
            >
                Siswa Tidak di Dapodik
                @if ($stats['pending_missing'] > 0)
                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-700 dark:bg-amber-900/50 dark:text-amber-300">
                        {{ $stats['pending_missing'] }}
                    </span>
                @endif
            </button>

            <button
                type="button"
                wire:click="$set('activeTab', 'conflicts')"
                class="inline-flex items-center gap-2 whitespace-nowrap border-b-2 px-1 py-3 text-sm font-medium transition {{ $activeTab === 'conflicts' ? 'border-amber-500 text-amber-600 dark:text-amber-400' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 dark:text-gray-400' }}"
            >
                Konflik NISN (VervalPD)
                @if ($stats['pending_conflicts'] > 0)
                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-700 dark:bg-amber-900/50 dark:text-amber-300">
                        {{ $stats['pending_conflicts'] }}
                    </span>
                @endif
            </button>

            <button
                type="button"
                wire:click="$set('activeTab', 'logs')"
                class="whitespace-nowrap border-b-2 px-1 py-3 text-sm font-medium transition {{ $activeTab === 'logs' ? 'border-amber-500 text-amber-600 dark:text-amber-400' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 dark:text-gray-400' }}"
            >
                Riwayat Sinkronisasi
            </button>
        </nav>
    </div>

    {{-- TAB 1: Konfigurasi --}}
    @if ($activeTab === 'config')
        <form wire:submit="save" class="space-y-6">
            {{ $this->form }}

            <div class="flex justify-end">
                <x-filament::button type="submit" color="primary">
                    Simpan Pengaturan Bridge
                </x-filament::button>
            </div>
        </form>
    @endif

    {{-- TAB 2: Review Perubahan & Reaktivasi --}}
    @if ($activeTab === 'changes')
        @php
            $categoryCounts = $this->changeCategoryCounts;
            $categories = \App\Services\DapodikBridge\DapodikReviewActionService::CATEGORIES;
            $activeCatLabel = $categories[$changeCategoryFilter]['label'] ?? 'Semua';
            $activeCatTotal = $categoryCounts[$changeCategoryFilter] ?? 0;
            $reviewService = app(\App\Services\DapodikBridge\DapodikReviewActionService::class);
        @endphp
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 px-4 py-3 dark:border-gray-700">
                <div>
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Antrean Review Perubahan Data & Reaktivasi</h3>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        Pilih filter kategori di bawah untuk menyetujui atau menolak perubahan secara spesifik (mis. hanya <strong>NIS</strong>, <strong>Alamat</strong>, atau <strong>Orang Tua</strong>) tanpa menyentuh kolom lain.
                    </p>
                </div>
                @if ($activeCatTotal > 0)
                    <div class="flex flex-wrap items-center gap-2">
                        <x-filament::button
                            size="xs"
                            color="success"
                            wire:click="approveFilteredCategory"
                            wire:confirm="Setujui dan terapkan SEMUA {{ $activeCatTotal }} perubahan pada kategori '{{ $activeCatLabel }}'?"
                        >
                            @if ($changeCategoryFilter === 'all')
                                Setujui Semua ({{ $activeCatTotal }})
                            @else
                                Setujui "{{ $activeCatLabel }}" ({{ $activeCatTotal }})
                            @endif
                        </x-filament::button>
                        <x-filament::button
                            size="xs"
                            color="gray"
                            wire:click="rejectFilteredCategory"
                            wire:confirm="Tolak SEMUA {{ $activeCatTotal }} perubahan pada kategori '{{ $activeCatLabel }}' (data ERP lama dipertahankan)?"
                        >
                            @if ($changeCategoryFilter === 'all')
                                Tolak Semua
                            @else
                                Tolak "{{ $activeCatLabel }}"
                            @endif
                        </x-filament::button>
                    </div>
                @endif
            </div>

            {{-- Filter Kategori Pill --}}
            <div class="flex flex-wrap items-center gap-1.5 border-b border-gray-200 bg-gray-50/80 px-4 py-2.5 dark:border-gray-700 dark:bg-gray-800/40">
                @foreach ($categories as $catKey => $catMeta)
                    @php
                        $cnt = $categoryCounts[$catKey] ?? 0;
                        $isActive = $changeCategoryFilter === $catKey;
                    @endphp
                    <button
                        type="button"
                        wire:click="setChangeCategory('{{ $catKey }}')"
                        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium transition {{ $isActive ? 'bg-amber-500 text-white shadow-sm' : 'bg-white text-gray-700 ring-1 ring-inset ring-gray-300 hover:bg-gray-100 dark:bg-gray-900 dark:text-gray-300 dark:ring-gray-700 dark:hover:bg-gray-800' }}"
                    >
                        <span>{{ $catMeta['label'] }}</span>
                        <span class="rounded-full px-1.5 py-0.2 text-[11px] font-semibold {{ $isActive ? 'bg-amber-600/80 text-white' : ($cnt > 0 ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-300' : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400') }}">
                            {{ $cnt }}
                        </span>
                    </button>
                @endforeach
            </div>

            @if (! empty($selectedChangeIds))
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-amber-200 bg-amber-50 px-4 py-2 text-xs dark:border-amber-800 dark:bg-amber-950/40">
                    <span class="font-semibold text-amber-800 dark:text-amber-300">
                        {{ count($selectedChangeIds) }} item dipilih
                        @if ($changeCategoryFilter !== 'all')
                            (hanya kolom kategori <strong>{{ $activeCatLabel }}</strong>)
                        @endif
                    </span>
                    <div class="flex items-center gap-2">
                        <x-filament::button
                            size="xs"
                            color="success"
                            wire:click="approveSelectedChanges"
                            wire:confirm="Setujui {{ count($selectedChangeIds) }} item terpilih pada kategori '{{ $activeCatLabel }}'?"
                        >
                            Setujui Terpilih
                        </x-filament::button>
                        <x-filament::button
                            size="xs"
                            color="danger"
                            wire:click="rejectSelectedChanges"
                            wire:confirm="Tolak {{ count($selectedChangeIds) }} item terpilih pada kategori '{{ $activeCatLabel }}'?"
                        >
                            Tolak Terpilih
                        </x-filament::button>
                    </div>
                </div>
            @endif

            @if ($pendingChanges->isEmpty())
                <div class="p-8 text-center text-sm text-gray-500 dark:text-gray-400">
                    Tidak ada perubahan data pada kategori <strong>{{ $activeCatLabel }}</strong>.
                </div>
            @else
                @if ($activeCatTotal > $pendingChanges->count())
                    <div class="border-b border-gray-200 bg-gray-50 px-4 py-2 text-xs text-gray-600 dark:border-gray-700 dark:bg-gray-800/40 dark:text-gray-300">
                        Menampilkan {{ $pendingChanges->count() }} dari <strong>{{ $activeCatTotal }}</strong> total antrean kategori <strong>{{ $activeCatLabel }}</strong>. Tombol <strong>Setujui</strong> di kanan atas memproses seluruh {{ $activeCatTotal }} data sekaligus.
                    </div>
                @endif
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-xs dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-800/60">
                            <tr>
                                <th class="w-10 px-4 py-3 text-left">
                                    <input
                                        type="checkbox"
                                        wire:click="toggleSelectAllChanges"
                                        @checked(count($selectedChangeIds) > 0 && count($selectedChangeIds) === $pendingChanges->count())
                                        class="rounded border-gray-300 text-amber-600 focus:ring-amber-500"
                                    />
                                </th>
                                <th class="px-4 py-3 text-left font-semibold uppercase text-gray-500">Entitas</th>
                                <th class="px-4 py-3 text-left font-semibold uppercase text-gray-500">Jenis</th>
                                <th class="px-4 py-3 text-left font-semibold uppercase text-gray-500">Detail Perubahan (ERP → Dapodik)</th>
                                <th class="px-4 py-3 text-right font-semibold uppercase text-gray-500">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach ($pendingChanges as $change)
                                @php
                                    $shownChanges = $reviewService->filterChangesForCategory($change, $changeCategoryFilter);
                                    $otherFieldCount = count((array) $change->changes) - count($shownChanges);
                                @endphp
                                <tr>
                                    <td class="px-4 py-3">
                                        <input
                                            type="checkbox"
                                            value="{{ $change->id }}"
                                            wire:model.live="selectedChangeIds"
                                            class="rounded border-gray-300 text-amber-600 focus:ring-amber-500"
                                        />
                                    </td>
                                    <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">
                                        {{ $change->entity_label }}
                                        <div class="text-[11px] uppercase text-gray-400">{{ $change->entity_type }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        @if ($change->change_type === 'reactivate_student')
                                            <span class="inline-flex rounded-full bg-blue-100 px-2.5 py-0.5 font-semibold text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">
                                                Aktifkan Kembali
                                            </span>
                                        @else
                                            <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 font-semibold text-amber-700 dark:bg-amber-900/40 dark:text-amber-300">
                                                Ubah Biodata
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 space-y-1">
                                        @foreach ($shownChanges as $field => $pair)
                                            <div>
                                                <span class="font-mono font-semibold text-gray-700 dark:text-gray-300">{{ $field }}</span>:
                                                <span class="text-gray-500 line-through">{{ $pair['old'] ?? '(kosong)' }}</span>
                                                <span class="mx-1 text-gray-400">→</span>
                                                <span class="font-semibold text-emerald-700 dark:text-emerald-400">{{ $pair['new'] ?? '(kosong)' }}</span>
                                            </div>
                                        @endforeach
                                        @if ($otherFieldCount > 0)
                                            <div class="text-[11px] italic text-gray-400">
                                                + {{ $otherFieldCount }} kolom lain tetap aman di antrean
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <x-filament::button
                                                size="xs"
                                                color="success"
                                                wire:click="approveChange('{{ $change->id }}')"
                                            >
                                                Setujui
                                            </x-filament::button>
                                            <x-filament::button
                                                size="xs"
                                                color="gray"
                                                wire:click="rejectChange('{{ $change->id }}')"
                                            >
                                                Tolak
                                            </x-filament::button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif

    {{-- TAB 3: Siswa Tidak Ada di Dapodik (Saran Lulus vs Mutasi) --}}
    @if ($activeTab === 'missing')
        @php
            $missingCounts = $this->missingFilterCounts;
            $missingFilters = [
                'all'      => 'Semua',
                'graduate' => 'Saran: Luluskan',
                'mutate'   => 'Saran: Mutasi Keluar',
            ];
            $activeMissingLabel = $missingFilters[$missingFilter] ?? 'Semua';
            $activeMissingTotal = $missingCounts[$missingFilter] ?? 0;
        @endphp
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 px-4 py-3 dark:border-gray-700">
                <div>
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Siswa Aktif ERP Tidak Ada di Dapodik</h3>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        Siswa tidak pernah dihapus otomatis. Gunakan filter di bawah untuk <strong>Luluskan Massal</strong>, <strong>Mutasi Massal</strong>, atau centang sebagian siswa.
                    </p>
                </div>
                @if ($activeMissingTotal > 0)
                    <div class="flex flex-wrap items-center gap-2">
                        <x-filament::button
                            size="xs"
                            color="primary"
                            wire:click="graduateFilteredMissing"
                            wire:confirm="Luluskan SEMUA {{ $activeMissingTotal }} siswa pada filter '{{ $activeMissingLabel }}'?"
                        >
                            Luluskan Semua ({{ $activeMissingTotal }})
                        </x-filament::button>
                        <x-filament::button
                            size="xs"
                            color="danger"
                            wire:click="mutateFilteredMissing"
                            wire:confirm="Tandai SEMUA {{ $activeMissingTotal }} siswa pada filter '{{ $activeMissingLabel }}' sebagai MUTASI KELUAR?"
                        >
                            Mutasi Semua ({{ $activeMissingTotal }})
                        </x-filament::button>
                        <x-filament::button
                            size="xs"
                            color="gray"
                            wire:click="ignoreFilteredMissing"
                            wire:confirm="Abaikan SEMUA {{ $activeMissingTotal }} siswa pada filter '{{ $activeMissingLabel }}' (tetap aktif)?"
                        >
                            Abaikan Semua
                        </x-filament::button>
                    </div>
                @endif
            </div>

            {{-- Filter Saran Lulus / Mutasi --}}
            <div class="flex flex-wrap items-center gap-1.5 border-b border-gray-200 bg-gray-50/80 px-4 py-2.5 dark:border-gray-700 dark:bg-gray-800/40">
                @foreach ($missingFilters as $fKey => $fLabel)
                    @php
                        $fCnt = $missingCounts[$fKey] ?? 0;
                        $isAct = $missingFilter === $fKey;
                    @endphp
                    <button
                        type="button"
                        wire:click="setMissingFilter('{{ $fKey }}')"
                        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium transition {{ $isAct ? 'bg-amber-500 text-white shadow-sm' : 'bg-white text-gray-700 ring-1 ring-inset ring-gray-300 hover:bg-gray-100 dark:bg-gray-900 dark:text-gray-300 dark:ring-gray-700 dark:hover:bg-gray-800' }}"
                    >
                        <span>{{ $fLabel }}</span>
                        <span class="rounded-full px-1.5 py-0.2 text-[11px] font-semibold {{ $isAct ? 'bg-amber-600/80 text-white' : ($fCnt > 0 ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-300' : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400') }}">
                            {{ $fCnt }}
                        </span>
                    </button>
                @endforeach
            </div>

            @if (! empty($selectedMissingIds))
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-amber-200 bg-amber-50 px-4 py-2 text-xs dark:border-amber-800 dark:bg-amber-950/40">
                    <span class="font-semibold text-amber-800 dark:text-amber-300">
                        {{ count($selectedMissingIds) }} siswa dipilih
                    </span>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-filament::button
                            size="xs"
                            color="primary"
                            wire:click="graduateSelectedMissing"
                            wire:confirm="Luluskan {{ count($selectedMissingIds) }} siswa terpilih?"
                        >
                            Luluskan Terpilih ({{ count($selectedMissingIds) }})
                        </x-filament::button>
                        <x-filament::button
                            size="xs"
                            color="danger"
                            wire:click="mutateSelectedMissing"
                            wire:confirm="Tandai {{ count($selectedMissingIds) }} siswa terpilih sebagai MUTASI KELUAR?"
                        >
                            Mutasi Terpilih ({{ count($selectedMissingIds) }})
                        </x-filament::button>
                        <x-filament::button
                            size="xs"
                            color="gray"
                            wire:click="ignoreSelectedMissing"
                            wire:confirm="Abaikan {{ count($selectedMissingIds) }} siswa terpilih (tetap aktif)?"
                        >
                            Abaikan Terpilih
                        </x-filament::button>
                    </div>
                </div>
            @endif

            @if ($missingStudents->isEmpty())
                <div class="p-8 text-center text-sm text-gray-500 dark:text-gray-400">
                    Semua siswa aktif di ERP selaras dengan Dapodik.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-xs dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-800/60">
                            <tr>
                                <th class="w-10 px-4 py-3 text-left">
                                    <input
                                        type="checkbox"
                                        wire:click="toggleSelectAllMissing"
                                        @checked(count($selectedMissingIds) > 0 && count($selectedMissingIds) === $missingStudents->count())
                                        class="rounded border-gray-300 text-amber-600 focus:ring-amber-500"
                                    />
                                </th>
                                <th class="px-4 py-3 text-left font-semibold uppercase text-gray-500">Siswa</th>
                                <th class="px-4 py-3 text-left font-semibold uppercase text-gray-500">NISN / NIS</th>
                                <th class="px-4 py-3 text-left font-semibold uppercase text-gray-500">Kelas Terakhir</th>
                                <th class="px-4 py-3 text-left font-semibold uppercase text-gray-500">Saran Sistem</th>
                                <th class="px-4 py-3 text-right font-semibold uppercase text-gray-500">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach ($missingStudents as $item)
                                <tr>
                                    <td class="px-4 py-3">
                                        <input
                                            type="checkbox"
                                            value="{{ $item->id }}"
                                            wire:model.live="selectedMissingIds"
                                            class="rounded border-gray-300 text-amber-600 focus:ring-amber-500"
                                        />
                                    </td>
                                    <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">
                                        {{ $item->student?->name ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 font-mono text-gray-600 dark:text-gray-300">
                                        {{ $item->student?->nisn ?? '-' }}
                                        @if ($item->student?->nis)
                                            <span class="text-gray-400">/ {{ $item->student->nis }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-gray-700 dark:text-gray-300">
                                        {{ $item->last_class_name ?? '-' }}
                                        @if ($item->last_grade_level)
                                            <span class="text-gray-400">(Tingkat {{ $item->last_grade_level }})</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        @if ($item->suggested_action === 'graduate')
                                            <span class="inline-flex rounded-full bg-indigo-100 px-2.5 py-0.5 font-semibold text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300">
                                                Saran: Luluskan
                                            </span>
                                        @else
                                            <span class="inline-flex rounded-full bg-rose-100 px-2.5 py-0.5 font-semibold text-rose-700 dark:bg-rose-900/40 dark:text-rose-300">
                                                Saran: Mutasi Keluar
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            <x-filament::button
                                                size="xs"
                                                color="primary"
                                                wire:click="graduateMissing('{{ $item->id }}')"
                                                wire:confirm="Tandai siswa ini sebagai LULUS?"
                                            >
                                                Luluskan
                                            </x-filament::button>
                                            <x-filament::button
                                                size="xs"
                                                color="danger"
                                                wire:click="mutateMissing('{{ $item->id }}')"
                                                wire:confirm="Tandai siswa ini sebagai MUTASI KELUAR?"
                                            >
                                                Set Mutasi
                                            </x-filament::button>
                                            <x-filament::button
                                                size="xs"
                                                color="gray"
                                                wire:click="ignoreMissing('{{ $item->id }}')"
                                            >
                                                Abaikan
                                            </x-filament::button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif

    {{-- TAB 4: Konflik NISN (VervalPD) --}}
    @if ($activeTab === 'conflicts')
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="border-b border-gray-200 px-4 py-3 dark:border-gray-700">
                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Daftar Konflik NISN (VervalPD)</h3>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                    Siswa lama yang belum memiliki <code>dapodik_id</code> terdeteksi mengalami perubahan NISN di Dapodik. Klik <strong>Gabung & Update NISN</strong> agar tidak terjadi data ganda.
                </p>
            </div>

            @if ($conflicts->isEmpty())
                <div class="p-8 text-center text-sm text-gray-500 dark:text-gray-400">
                    Tidak ada konflik NISN yang menunggu resolusi.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-800/60">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Siswa (ERP / Dapodik)</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">NIS</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">NISN Lama → Baru</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Alasan Deteksi</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach ($conflicts as $conflict)
                                <tr>
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-gray-900 dark:text-white">{{ $conflict->student?->name ?? '-' }}</div>
                                        <div class="text-xs text-gray-500">Dapodik: {{ $conflict->incoming_name }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-gray-700 dark:text-gray-300">
                                        {{ $conflict->incoming_nis ?: ($conflict->student?->nis ?? '-') }}
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs">
                                        <span class="text-gray-500 line-through">{{ $conflict->current_nisn }}</span>
                                        <span class="mx-1 text-gray-400">→</span>
                                        <span class="font-semibold text-amber-600 dark:text-amber-400">{{ $conflict->incoming_nisn }}</span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">
                                            {{ match ($conflict->match_reason) {
                                                'nis_match' => 'NIS Sama',
                                                'name_birth_date_match' => 'Nama + Tgl Lahir Sama',
                                                'nisn_taken' => 'NISN Dipakai Siswa Lain',
                                                default => $conflict->match_reason,
                                            } }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <x-filament::button
                                                size="xs"
                                                color="success"
                                                wire:click="mergeConflict('{{ $conflict->id }}')"
                                                wire:confirm="Gabungkan dan perbarui NISN siswa ini menjadi {{ $conflict->incoming_nisn }}?"
                                            >
                                                Gabung & Update NISN
                                            </x-filament::button>
                                            <x-filament::button
                                                size="xs"
                                                color="gray"
                                                wire:click="ignoreConflict('{{ $conflict->id }}')"
                                                wire:confirm="Abaikan konflik ini?"
                                            >
                                                Abaikan
                                            </x-filament::button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif

    {{-- TAB 5: Riwayat Sinkronisasi --}}
    @if ($activeTab === 'logs')
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="flex items-center justify-between border-b border-gray-200 px-4 py-3 dark:border-gray-700">
                <div>
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Riwayat Sinkronisasi (50 Terakhir)</h3>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Audit seluruh request dari aplikasi Windows Bridge Client.</p>
                </div>
                <x-filament::button size="xs" color="gray" wire:click="$refresh">
                    Segarkan
                </x-filament::button>
            </div>

            @if ($logs->isEmpty())
                <div class="p-8 text-center text-sm text-gray-500 dark:text-gray-400">
                    Belum ada riwayat sinkronisasi.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-xs dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-800/60">
                            <tr>
                                <th class="px-3 py-2.5 text-left font-semibold uppercase text-gray-500">Waktu</th>
                                <th class="px-3 py-2.5 text-left font-semibold uppercase text-gray-500">Endpoint</th>
                                <th class="px-3 py-2.5 text-left font-semibold uppercase text-gray-500">Status</th>
                                <th class="px-3 py-2.5 text-center font-semibold uppercase text-gray-500">Chunk</th>
                                <th class="px-3 py-2.5 text-right font-semibold uppercase text-gray-500">Diterima</th>
                                <th class="px-3 py-2.5 text-right font-semibold uppercase text-gray-500">Baru</th>
                                <th class="px-3 py-2.5 text-right font-semibold uppercase text-gray-500">Update</th>
                                <th class="px-3 py-2.5 text-right font-semibold uppercase text-gray-500">Skip</th>
                                <th class="px-3 py-2.5 text-right font-semibold uppercase text-gray-500">Konflik</th>
                                <th class="px-3 py-2.5 text-right font-semibold uppercase text-gray-500">Durasi</th>
                                <th class="px-3 py-2.5 text-left font-semibold uppercase text-gray-500">IP</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach ($logs as $log)
                                <tr>
                                    <td class="whitespace-nowrap px-3 py-2.5 text-gray-600 dark:text-gray-300">
                                        {{ $log->created_at?->format('d/m/Y H:i:s') }}
                                    </td>
                                    <td class="px-3 py-2.5 font-mono font-medium text-gray-900 dark:text-white">
                                        {{ $log->endpoint }}
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <span class="inline-flex rounded-full px-2 py-0.5 font-semibold {{ match ($log->status) {
                                            'success' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
                                            'partial' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300',
                                            default => 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300',
                                        } }}">
                                            {{ $log->status }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-2.5 text-center text-gray-600 dark:text-gray-300">
                                        {{ $log->chunk_index ? "{$log->chunk_index}/{$log->total_chunks}" : '-' }}
                                    </td>
                                    <td class="px-3 py-2.5 text-right">{{ $log->total_received }}</td>
                                    <td class="px-3 py-2.5 text-right text-emerald-600 dark:text-emerald-400">{{ $log->created_count }}</td>
                                    <td class="px-3 py-2.5 text-right text-blue-600 dark:text-blue-400">{{ $log->updated_count }}</td>
                                    <td class="px-3 py-2.5 text-right text-gray-500">{{ $log->skipped_count }}</td>
                                    <td class="px-3 py-2.5 text-right {{ $log->conflict_count > 0 ? 'font-semibold text-amber-600' : 'text-gray-400' }}">
                                        {{ $log->conflict_count }}
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-2.5 text-right text-gray-600 dark:text-gray-300">
                                        {{ $log->duration_ms !== null ? "{$log->duration_ms} ms" : '-' }}
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-2.5 font-mono text-gray-500">
                                        {{ $log->ip_address ?? '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif
</x-filament-panels::page>
