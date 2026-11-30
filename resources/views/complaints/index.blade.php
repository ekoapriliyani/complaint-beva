<x-layouts::app :title="__('Customer Complaint Handling')">
    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Customer Complaint Handling</h1>
                <p class="text-sm text-gray-500">Login sebagai: <span
                        class="font-semibold text-indigo-600">{{ auth()->user()->name }}</span>
                    ({{ strtoupper(auth()->user()->department) }})</p>
            </div>

            @if (auth()->user()->hasDepartment('sales_admin'))
                <a href="{{ route('complaints.create') }}"
                    class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-indigo-700">
                    + Buat Tiket Keluhan Baru
                </a>
            @endif
        </div>

        <!-- Flash Message -->
        @if (session('success'))
            <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <!-- Filter Bar -->
        <form method="GET" action="{{ route('complaints.index') }}"
            class="mb-6 flex flex-wrap items-end gap-3 rounded-xl border border-gray-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Status Alur Kerja</label>
                <select name="status" class="rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                    <option value="">-- Semua Status --</option>
                    <option value="waiting_qc_ppic" @selected(request('status') === 'waiting_qc_ppic')>Menunggu QC & PPIC</option>
                    <option value="waiting_finance" @selected(request('status') === 'waiting_finance')>Menunggu Finance</option>
                    <option value="waiting_approval" @selected(request('status') === 'waiting_approval')>Menunggu Approval</option>
                    <option value="in_progress_closing" @selected(request('status') === 'in_progress_closing')>Proses Action Plan / Closing
                    </option>
                    <option value="closed" @selected(request('status') === 'closed')>Closed (Selesai)</option>
                    <option value="rejected" @selected(request('status') === 'rejected')>Ditolak</option>
                </select>
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Keputusan Keluhan</label>
                <select name="decision"
                    class="rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                    <option value="">-- Semua Keputusan --</option>
                    <option value="pending" @selected(request('decision') === 'pending')>Pending</option>
                    <option value="diterima" @selected(request('decision') === 'diterima')>Diterima</option>
                    <option value="ditolak" @selected(request('decision') === 'ditolak')>Ditolak</option>
                </select>
            </div>

            <button type="submit"
                class="rounded-lg bg-gray-800 px-4 py-2 text-sm text-white hover:bg-gray-700">Filter</button>
            <a href="{{ route('complaints.index') }}"
                class="px-3 py-2 text-sm text-gray-500 hover:text-gray-700">Reset</a>
        </form>

        <!-- Tabel Tiket Keluhan -->
        <div
            class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-zinc-800">
                <thead class="bg-gray-50 text-xs uppercase text-gray-600 dark:bg-zinc-800/50 dark:text-gray-300">
                    <tr>
                        <th class="px-4 py-3 text-left">No. Dokumen & Tgl</th>
                        <th class="px-4 py-3 text-left">Customer & Project</th>
                        <th class="px-4 py-3 text-left">Produk</th>
                        <th class="px-4 py-3 text-left">Kategori & 4M</th>
                        <th class="px-4 py-3 text-center">Keputusan</th>
                        <th class="px-4 py-3 text-center">Status Alur</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-zinc-800">
                    @forelse($complaints as $item)
                        <tr class="hover:bg-gray-50 dark:hover:bg-zinc-800/40">
                            <td class="whitespace-nowrap px-4 py-3">
                                <div class="font-semibold text-gray-900 dark:text-white">{{ $item->complaint_number }}
                                </div>
                                <div class="text-xs text-gray-500">{{ $item->complaint_date->format('d M Y') }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-gray-900 dark:text-white">{{ $item->customer_name }}</div>
                                <div class="text-xs text-gray-500">Project: {{ $item->project_name ?? '-' }} | PO:
                                    {{ $item->po_number ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                @foreach ($item->items as $prod)
                                    <div class="text-xs text-gray-700 dark:text-gray-300">• {{ $prod->product_type }}
                                        ({{ $prod->qty }} {{ $prod->unit }})
                                    </div>
                                @endforeach
                            </td>
                            <td class="px-4 py-3">
                                <div class="mb-1 flex flex-wrap gap-1">
                                    @foreach ($item->categories as $cat)
                                        <span
                                            class="rounded bg-blue-100 px-2 py-0.5 text-xs text-blue-800">{{ $cat->name }}</span>
                                    @endforeach
                                </div>
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($item->problemFactors as $prob)
                                        <span
                                            class="rounded bg-amber-100 px-2 py-0.5 text-xs text-amber-800">{{ $prob->name }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-center">
                                @if ($item->decision_status === 'diterima')
                                    <span
                                        class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">Diterima</span>
                                @elseif($item->decision_status === 'ditolak')
                                    <span
                                        class="rounded-full bg-rose-100 px-2.5 py-1 text-xs font-semibold text-rose-800">Ditolak</span>
                                @else
                                    <span
                                        class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-600">Pending</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-center">
                                <span
                                    class="rounded-full border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700">
                                    {{ str_replace('_', ' ', strtoupper($item->workflow_status)) }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <a href="{{ route('complaints.show', $item) }}"
                                    class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-zinc-700 dark:bg-zinc-800 dark:text-gray-200">
                                    Buka Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-gray-500">Belum ada data keluhan
                                pelanggan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $complaints->links() }}
        </div>
    </div>
</x-layouts::app>
