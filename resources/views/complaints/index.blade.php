<x-layouts::app :title="__('Customer Complaint Handling')">
    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Customer Complaint Handling</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Login sebagai:
                    <span class="font-semibold text-[#940707] dark:text-red-400">{{ auth()->user()->name }}</span>
                    ({{ strtoupper(auth()->user()->department) }})
                </p>
            </div>

            @can('complaints.create')
                <a href="{{ route('complaints.create') }}" wire:navigate
                    class="inline-flex items-center rounded-lg bg-[#940707] px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-[#800000]">
                    + Buat Tiket Keluhan Baru
                </a>
            @endcan
        </div>

        <!-- Flash Message -->
        @if (session('success'))
            <div
                class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-300">
                {{ session('success') }}
            </div>
        @endif

        @php
            $hasActiveFilters =
                request()->filled('search') ||
                request()->filled('status') ||
                request()->filled('decision') ||
                request()->filled('category') ||
                request()->filled('start_date') ||
                request()->filled('end_date');
        @endphp

        <!-- Search & Filter Bar -->
        <form method="GET" action="{{ route('complaints.index') }}"
            class="shadow-xs mb-6 space-y-4 rounded-xl border border-gray-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12">
                <!-- Kolom Pencarian -->
                <div class="lg:col-span-4">
                    <label for="search" class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">
                        Cari Dokumen / Customer / Produk
                    </label>
                    <input id="search" type="text" name="search" value="{{ request('search') }}"
                        placeholder="No. tiket, nama customer, project, PO, produk..."
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-[#940707] focus:outline-none dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
                </div>

                <!-- Status Alur Kerja -->
                <div class="lg:col-span-3">
                    <label for="status" class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">
                        Status Alur Kerja
                    </label>
                    <select id="status" name="status"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-[#940707] focus:outline-none dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
                        <option value="">-- Semua Status --</option>
                        <option value="waiting_qc_ppic" @selected(request('status') === 'waiting_qc_ppic')>Menunggu QC &amp; PPIC</option>
                        <option value="waiting_finance" @selected(request('status') === 'waiting_finance')>Menunggu Finance</option>
                        <option value="waiting_approval" @selected(request('status') === 'waiting_approval')>Menunggu Approval</option>
                        <option value="in_progress_closing" @selected(request('status') === 'in_progress_closing')>Proses Action Plan / Closing
                        </option>
                        <option value="closed" @selected(request('status') === 'closed')>Closed (Selesai)</option>
                        <option value="rejected" @selected(request('status') === 'rejected')>Ditolak</option>
                    </select>
                </div>

                <!-- Keputusan Keluhan -->
                <div class="lg:col-span-2">
                    <label for="decision" class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">
                        Keputusan
                    </label>
                    <select id="decision" name="decision"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-[#940707] focus:outline-none dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
                        <option value="">-- Semua --</option>
                        <option value="pending" @selected(request('decision') === 'pending')>Pending</option>
                        <option value="diterima" @selected(request('decision') === 'diterima')>Diterima</option>
                        <option value="ditolak" @selected(request('decision') === 'ditolak')>Ditolak</option>
                    </select>
                </div>

                <!-- Kategori Keluhan -->
                <div class="lg:col-span-3">
                    <label for="category" class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">
                        Kategori Keluhan
                    </label>
                    <select id="category" name="category"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-[#940707] focus:outline-none dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
                        <option value="">-- Semua Kategori --</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected((string) request('category') === (string) $cat->id)>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Baris Kedua: Rentang Tanggal, Baris Per Halaman & Tombol Aksi -->
            <div
                class="flex flex-col justify-between gap-3 border-t border-gray-100 pt-3 sm:flex-row sm:items-end dark:border-zinc-800">
                <div class="flex flex-wrap items-end gap-3">
                    <div>
                        <label for="start_date" class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">
                            Dari Tanggal
                        </label>
                        <input id="start_date" type="date" name="start_date" value="{{ request('start_date') }}"
                            class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm text-gray-900 focus:border-[#940707] focus:outline-none dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
                    </div>

                    <div>
                        <label for="end_date" class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">
                            Sampai Tanggal
                        </label>
                        <input id="end_date" type="date" name="end_date" value="{{ request('end_date') }}"
                            class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm text-gray-900 focus:border-[#940707] focus:outline-none dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
                    </div>

                    <div>
                        <label for="per_page" class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">
                            Tampilkan
                        </label>
                        <select id="per_page" name="per_page" onchange="this.form.submit()"
                            class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm text-gray-900 focus:border-[#940707] focus:outline-none dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
                            @foreach ([10, 25, 50, 100] as $size)
                                <option value="{{ $size }}" @selected(($perPage ?? 10) == $size)>
                                    {{ $size }} data
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit"
                        class="shadow-xs cursor-pointer rounded-lg bg-[#940707] px-4 py-2 text-sm font-medium text-white transition hover:bg-[#800000]">
                        Terapkan Filter
                    </button>

                    @if ($hasActiveFilters)
                        <a href="{{ route('complaints.index') }}" wire:navigate
                            class="rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-zinc-700 dark:bg-zinc-800 dark:text-gray-300 dark:hover:bg-zinc-700">
                            Reset
                        </a>
                    @endif
                </div>
            </div>
        </form>

        <!-- Tabel Tiket Keluhan -->
        <div
            class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-zinc-800">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-600 dark:bg-zinc-800/50 dark:text-gray-300">
                        <tr>
                            <th class="px-4 py-3 text-left">No. Dokumen &amp; Tgl</th>
                            <th class="px-4 py-3 text-left">Customer &amp; Project</th>
                            <th class="px-4 py-3 text-left">Produk</th>
                            <th class="px-4 py-3 text-left">Kategori &amp; 4M</th>
                            <th class="px-4 py-3 text-center">Keputusan</th>
                            <th class="px-4 py-3 text-center">Status Alur</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-zinc-800">
                        @php
                            $isAdmin = strtolower((string) auth()->user()->department) === 'admin';
                        @endphp

                        @forelse ($complaints as $item)
                            @php
                                $isLocked = in_array(
                                    strtolower((string) $item->workflow_status),
                                    ['closed', 'rejected'],
                                    true,
                                );
                                $canEdit = $isAdmin || !$isLocked;
                            @endphp
                            <tr class="hover:bg-gray-50 dark:hover:bg-zinc-800/40">
                                <td class="whitespace-nowrap px-4 py-3">
                                    <div class="font-semibold text-gray-900 dark:text-white">
                                        {{ $item->complaint_number }}</div>
                                    <div class="text-xs text-gray-500">{{ $item->complaint_date?->format('d M Y') }}
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-900 dark:text-white">{{ $item->customer_name }}
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        Project: {{ $item->project_name ?? '-' }} | PO: {{ $item->po_number ?? '-' }}
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    @foreach ($item->items as $prod)
                                        <div class="text-xs text-gray-700 dark:text-gray-300">
                                            • {{ $prod->product_type }} ({{ $prod->qty }} {{ $prod->unit }})
                                        </div>
                                    @endforeach
                                </td>
                                <td class="px-4 py-3">
                                    <div class="mb-1 flex flex-wrap gap-1">
                                        @foreach ($item->categories as $cat)
                                            <span
                                                class="rounded bg-blue-100 px-2 py-0.5 text-xs text-blue-800 dark:bg-blue-900/40 dark:text-blue-300">
                                                {{ $cat->name }}
                                            </span>
                                        @endforeach
                                    </div>
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($item->problemFactors as $prob)
                                            <span
                                                class="rounded bg-amber-100 px-2 py-0.5 text-xs text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">
                                                {{ $prob->name }}
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-center">
                                    @if ($item->decision_status === 'diterima')
                                        <span
                                            class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300">
                                            Diterima
                                        </span>
                                    @elseif ($item->decision_status === 'ditolak')
                                        <span
                                            class="rounded-full bg-rose-100 px-2.5 py-1 text-xs font-semibold text-rose-800 dark:bg-rose-900/50 dark:text-rose-300">
                                            Ditolak
                                        </span>
                                    @else
                                        <span
                                            class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-600 dark:bg-zinc-800 dark:text-gray-300">
                                            Pending
                                        </span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-center">
                                    <span
                                        class="rounded-full border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700 dark:border-indigo-800/50 dark:bg-indigo-950/50 dark:text-indigo-300">
                                        {{ str_replace('_', ' ', strtoupper($item->workflow_status)) }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a href="{{ route('complaints.show', $item) }}" wire:navigate
                                            class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 transition hover:bg-gray-50 dark:border-zinc-700 dark:bg-zinc-800 dark:text-gray-200 dark:hover:bg-zinc-700">
                                            Buka Detail
                                        </a>

                                        @if ($canEdit)
                                            <a href="{{ route('complaints.edit', $item) }}" wire:navigate
                                                class="inline-flex items-center rounded-lg border border-amber-300 bg-amber-50 px-2.5 py-1.5 text-xs font-semibold text-amber-800 transition hover:bg-amber-100 dark:border-amber-800/60 dark:bg-amber-950/40 dark:text-amber-300 dark:hover:bg-amber-900/50">
                                                Edit
                                            </a>
                                        @endif

                                        @if ($isAdmin)
                                            <form action="{{ route('complaints.destroy', $item) }}" method="POST"
                                                onsubmit="return confirm('Yakin ingin menghapus permanen dokumen {{ $item->complaint_number }} beserta seluruh item dan riwayat approval-nya?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="inline-flex cursor-pointer items-center rounded-lg border border-rose-300 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-100 dark:border-rose-800/60 dark:bg-rose-950/40 dark:text-rose-300 dark:hover:bg-rose-900/50">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-10 text-center text-gray-500 dark:text-gray-400">
                                    @if ($hasActiveFilters)
                                        Tidak ditemukan data keluhan yang sesuai dengan kriteria pencarian atau filter.
                                    @else
                                        Belum ada data keluhan pelanggan.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Footer Pagination & Info Jumlah Data -->
            @if ($complaints->total() > 0)
                <div
                    class="flex flex-col items-center justify-between gap-3 border-t border-gray-200 bg-gray-50/60 px-4 py-3 sm:flex-row dark:border-zinc-800 dark:bg-zinc-900">
                    <p class="text-xs text-gray-600 dark:text-gray-400">
                        Menampilkan <span
                            class="font-semibold text-gray-900 dark:text-white">{{ $complaints->firstItem() }}</span>
                        sampai <span
                            class="font-semibold text-gray-900 dark:text-white">{{ $complaints->lastItem() }}</span>
                        dari total <span
                            class="font-semibold text-gray-900 dark:text-white">{{ $complaints->total() }}</span>
                        tiket keluhan
                    </p>

                    <div class="w-full sm:w-auto">
                        {{ $complaints->onEachSide(1)->links() }}
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-layouts::app>
