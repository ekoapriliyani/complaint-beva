@assets
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
@endassets

<div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8" x-data="dashboardCharts()"
    @dashboard-charts-updated.window="updateCharts($event.detail.charts)">

    <!-- Data Awal Grafik (Statis di dalam wire:ignore agar x-data tidak re-init saat filter berubah) -->
    <div wire:ignore class="hidden">
        <script type="application/json" x-ref="initialChartsData">@json($charts)</script>
    </div>

    <!-- Header & Primary Action -->
    <div
        class="flex flex-col gap-4 rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between dark:border-zinc-800 dark:bg-zinc-900">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">
                Selamat Datang, {{ auth()->user()->name }}
            </h1>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                Dashboard Analitik Customer Complaint &amp; Monitoring Otorisasi PT Bevananda Mustika.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('dashboard.tv') }}" target="_blank" rel="noopener noreferrer"
                class="shadow-xs inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-zinc-700 dark:bg-zinc-800 dark:text-gray-200 dark:hover:bg-zinc-700">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
                Mode TV
            </a>

            @if (auth()->user()->canAccess('complaints.create'))
                <a href="{{ route('complaints.create') }}" wire:navigate
                    class="shadow-xs inline-flex items-center rounded-lg bg-[#940707] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#800000]">
                    + Input Complain Baru
                </a>
            @endif
        </div>
    </div>

    <!-- Filter Bar Rentang Tanggal & Preset -->
    <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <!-- Preset Cepat -->
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="mr-1 text-xs font-semibold text-gray-500 dark:text-gray-400">Periode:</span>

                @php
                    $presets = [
                        'all' => 'Semua Data',
                        'this_month' => 'Bulan Ini',
                        'last_30_days' => '30 Hari Terakhir',
                        'this_quarter' => 'Kuarter Ini',
                        'this_year' => 'Tahun Ini',
                    ];
                @endphp

                @foreach ($presets as $key => $label)
                    <button type="button" wire:click="applyPreset('{{ $key }}')"
                        class="{{ $preset === $key
                            ? 'bg-[#940707] text-white shadow-xs'
                            : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-zinc-800 dark:text-gray-300 dark:hover:bg-zinc-700' }} cursor-pointer rounded-lg px-3 py-1.5 text-xs font-semibold transition">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <!-- Custom Date Range Input -->
            <div class="flex flex-wrap items-center gap-2">
                <div class="flex items-center gap-1.5">
                    <label for="startDate" class="text-xs font-medium text-gray-500 dark:text-gray-400">Dari:</label>
                    <input id="startDate" type="date" wire:model.live="startDate"
                        class="rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs text-gray-800 focus:border-[#940707] focus:outline-none dark:border-zinc-700 dark:bg-zinc-800 dark:text-gray-200">
                </div>

                <div class="flex items-center gap-1.5">
                    <label for="endDate" class="text-xs font-medium text-gray-500 dark:text-gray-400">Sampai:</label>
                    <input id="endDate" type="date" wire:model.live="endDate"
                        class="rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs text-gray-800 focus:border-[#940707] focus:outline-none dark:border-zinc-700 dark:bg-zinc-800 dark:text-gray-200">
                </div>

                @if ($startDate || $endDate || $complaintType !== 'all')
                    <button type="button" wire:click="resetFilters"
                        class="cursor-pointer rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs font-medium text-gray-600 transition hover:bg-gray-100 dark:border-zinc-700 dark:text-gray-300 dark:hover:bg-zinc-800">
                        Reset
                    </button>
                @endif

                <span wire:loading class="text-xs font-medium text-[#940707] dark:text-red-400">
                    Memuat...
                </span>
            </div>
        </div>

        <!-- Filter Tipe Keluhan -->
        <div class="mt-3 flex flex-wrap items-center gap-1.5 border-t border-gray-100 pt-3 dark:border-zinc-800">
            <span class="mr-1 text-xs font-semibold text-gray-500 dark:text-gray-400">Tipe Keluhan:</span>

            @php
                $complaintTypes = [
                    'all' => 'Semua Tipe',
                    'reguler' => 'Reguler',
                    'project' => 'Project',
                ];
            @endphp

            @foreach ($complaintTypes as $typeKey => $typeLabel)
                <button type="button" wire:click="applyComplaintType('{{ $typeKey }}')"
                    class="{{ $complaintType === $typeKey
                        ? 'bg-[#940707] text-white shadow-xs'
                        : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-zinc-800 dark:text-gray-300 dark:hover:bg-zinc-700' }} cursor-pointer rounded-lg px-3 py-1.5 text-xs font-semibold transition">
                    {{ $typeLabel }}
                </button>
            @endforeach
        </div>
    </div>

    <!-- 5 Kartu KPI Utama -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <!-- 1. Total Complain -->
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    Total Complain
                </span>
                <span
                    class="rounded-lg bg-gray-100 px-2 py-0.5 text-[11px] font-bold text-gray-700 dark:bg-zinc-800 dark:text-gray-300">
                    Periode
                </span>
            </div>
            <div class="mt-3 flex items-baseline justify-between">
                <p class="text-3xl font-extrabold text-gray-900 dark:text-white">
                    {{ number_format($totalComplaints) }}
                </p>
                <span class="text-xs text-gray-500">kasus</span>
            </div>
        </div>

        <!-- 2. Proses Penanganan (Open) -->
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    Proses
                </span>
                <span
                    class="rounded-lg bg-amber-50 px-2 py-0.5 text-[11px] font-bold text-amber-700 dark:bg-amber-950/50 dark:text-amber-400">
                    Open
                </span>
            </div>
            <div class="mt-3 flex items-baseline justify-between">
                <p class="text-3xl font-extrabold text-amber-600 dark:text-amber-400">
                    {{ number_format($openCount) }}
                </p>
                <span class="text-xs text-gray-500">
                    {{ $totalComplaints > 0 ? round(($openCount / $totalComplaints) * 100) : 0 }}%
                </span>
            </div>
        </div>

        <!-- 3. Diterima (Closed) -->
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    Diterima
                </span>
                <span
                    class="rounded-lg bg-emerald-50 px-2 py-0.5 text-[11px] font-bold text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400">
                    Closed
                </span>
            </div>
            <div class="mt-3 flex items-baseline justify-between">
                <p class="text-3xl font-extrabold text-emerald-600 dark:text-emerald-400">
                    {{ number_format($closedCount) }}
                </p>
                <span class="text-xs text-gray-500">
                    {{ $totalComplaints > 0 ? round(($closedCount / $totalComplaints) * 100) : 0 }}%
                </span>
            </div>
        </div>

        <!-- 4. Ditolak (Rejected) -->
        <div
            class="rounded-xl border border-rose-200/80 bg-white p-5 shadow-sm dark:border-rose-900/50 dark:bg-zinc-900">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-rose-700 dark:text-rose-400">
                    Ditolak
                </span>
                <span
                    class="rounded-lg bg-rose-50 px-2 py-0.5 text-[11px] font-bold text-rose-700 dark:bg-rose-950/60 dark:text-rose-400">
                    Rejected
                </span>
            </div>
            <div class="mt-3 flex items-baseline justify-between">
                <p class="text-3xl font-extrabold text-rose-600 dark:text-rose-400">
                    {{ number_format($rejectedCount) }}
                </p>
                <span class="text-xs text-gray-500">
                    {{ $totalComplaints > 0 ? round(($rejectedCount / $totalComplaints) * 100) : 0 }}%
                </span>
            </div>
        </div>

        <!-- 5. Total Biaya Klaim -->
        <div
            class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:col-span-2 lg:col-span-1 dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    Biaya Klaim
                </span>
                <span
                    class="rounded-lg bg-indigo-50 px-2 py-0.5 text-[11px] font-bold text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-400">
                    Approved
                </span>
            </div>
            <div class="mt-3">
                <p class="text-lg font-extrabold text-gray-900 dark:text-white">
                    Rp {{ number_format($filteredCost, 0, ',', '.') }}
                </p>
                <p class="mt-1 truncate text-[11px] text-gray-500"
                    title="Total keseluruhan: Rp {{ number_format($allTimeCost, 0, ',', '.') }}">
                    @if ($startDate || $endDate)
                        All-time: Rp {{ number_format($allTimeCost, 0, ',', '.') }}
                    @else
                        Akumulasi keseluruhan
                    @endif
                </p>
            </div>
        </div>
    </div>

    <!-- Baris 2: Grafik Tren Interaktif & Antrean Approval -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Grafik Tren Complain (2 Kolom) -->
        <div
            class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm lg:col-span-2 dark:border-zinc-800 dark:bg-zinc-900">
            <div class="mb-2 border-b border-gray-100 pb-3 dark:border-zinc-800">
                <h2 class="text-sm font-bold text-gray-900 dark:text-white">Grafik Tren Keluhan</h2>
                <p class="text-xs text-gray-500">Arahkan kursor pada grafik untuk melihat rincian jumlah per periode</p>
            </div>
            <div wire:ignore>
                <div x-ref="trendChart" class="min-h-[280px] w-full"></div>
            </div>
        </div>

        <!-- Antrean Approval Aktif -->
        <div
            class="flex flex-col rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <div class="mb-3 flex items-center justify-between border-b border-gray-100 pb-3 dark:border-zinc-800">
                <div>
                    <h2 class="text-sm font-bold text-gray-900 dark:text-white">Menunggu Approval</h2>
                    <p class="text-xs text-gray-500">Antrean aktif yang perlu ditinjau</p>
                </div>
                <span
                    class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800 dark:bg-amber-900/60 dark:text-amber-300">
                    {{ $myPendingApprovals->count() }}
                </span>
            </div>

            <div class="flex-1 space-y-2.5 overflow-y-auto">
                @forelse ($myPendingApprovals as $pending)
                    <a href="{{ route('complaints.show', $pending->id) }}" wire:navigate
                        class="block rounded-lg border border-gray-100 bg-gray-50/70 p-3 transition hover:border-[#940707]/40 hover:bg-red-50/30 dark:border-zinc-800 dark:bg-zinc-800/60 dark:hover:border-red-800">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-[#940707] dark:text-red-400">
                                {{ $pending->complaint_number }}
                            </span>
                            <span
                                class="shadow-2xs rounded bg-white px-1.5 py-0.5 text-[10px] font-semibold text-gray-600 dark:bg-zinc-700 dark:text-gray-200">
                                {{ $pending->document_type === 'form_closing' ? 'Form Closing' : 'Form Complain' }}
                            </span>
                        </div>
                        <p class="mt-1 truncate text-xs font-medium text-gray-800 dark:text-gray-200">
                            {{ $pending->customer_name }}
                        </p>
                        <p class="mt-0.5 text-[11px] text-gray-500">
                            Slot: <span class="font-semibold">{{ $pending->role_label }}</span>
                        </p>
                    </a>
                @empty
                    <div class="flex h-52 flex-col items-center justify-center text-center">
                        <p class="text-xs font-medium text-emerald-600 dark:text-emerald-400">
                            Semua antrean persetujuan sudah selesai!
                        </p>
                        <p class="mt-1 text-[11px] text-gray-400">
                            Tidak ada dokumen tertunda untuk departemen Anda.
                        </p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Baris 3: 4 Grafik Distribusi (Departemen PIC, Kategori, Faktor 4M, Keputusan Penyelesaian) -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <!-- Complain Berdasarkan Departemen (PIC) -->
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <h2
                class="mb-2 border-b border-gray-100 pb-2.5 text-sm font-bold text-gray-900 dark:border-zinc-800 dark:text-white">
                Complain Berdasarkan Departemen (PIC)
            </h2>
            <div wire:ignore>
                <div x-ref="departmentChart" class="min-h-[240px] w-full"></div>
            </div>
        </div>

        <!-- Top Kategori Keluhan -->
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <h2
                class="mb-2 border-b border-gray-100 pb-2.5 text-sm font-bold text-gray-900 dark:border-zinc-800 dark:text-white">
                Top Kategori Keluhan
            </h2>
            <div wire:ignore>
                <div x-ref="categoryChart" class="min-h-[240px] w-full"></div>
            </div>
        </div>

        <!-- Top Faktor Masalah (4M) -->
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <h2
                class="mb-2 border-b border-gray-100 pb-2.5 text-sm font-bold text-gray-900 dark:border-zinc-800 dark:text-white">
                Top Faktor Masalah (4M)
            </h2>
            <div wire:ignore>
                <div x-ref="factorChart" class="min-h-[240px] w-full"></div>
            </div>
        </div>

        <!-- Donut Chart Keputusan Penyelesaian -->
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <h2
                class="mb-2 border-b border-gray-100 pb-2.5 text-sm font-bold text-gray-900 dark:border-zinc-800 dark:text-white">
                Keputusan Penyelesaian
            </h2>
            <div wire:ignore>
                <div x-ref="resolutionChart" class="min-h-[240px] w-full"></div>
            </div>
        </div>
    </div>

    <!-- Baris 4: Tabel Data Complain pada Periode Terpilih -->
    <div
        class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4 dark:border-zinc-800">
            <div>
                <h2 class="text-sm font-bold text-gray-900 dark:text-white">Data Complain Terbaru</h2>
                <p class="text-[11px] text-gray-500">
                    Menampilkan maksimal 8 data terbaru sesuai rentang tanggal yang dipilih
                </p>
            </div>
            <a href="{{ route('complaints.index') }}" wire:navigate
                class="text-xs font-semibold text-[#940707] hover:underline dark:text-red-400">
                Lihat Semua &rarr;
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead
                    class="border-b border-gray-200 bg-gray-50 font-semibold uppercase text-gray-600 dark:border-zinc-800 dark:bg-zinc-800/60 dark:text-gray-300">
                    <tr>
                        <th class="px-4 py-3">No. Dokumen &amp; Tgl</th>
                        <th class="px-4 py-3">Customer &amp; Project</th>
                        <th class="px-4 py-3">Produk</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-zinc-800">
                    @forelse ($recentComplaints as $item)
                        <tr class="hover:bg-gray-50/70 dark:hover:bg-zinc-800/40">
                            <td class="px-4 py-3">
                                <div class="font-bold text-gray-900 dark:text-white">{{ $item->complaint_number }}
                                </div>
                                <div class="text-[11px] text-gray-500">{{ $item->created_at?->format('d M Y') }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-gray-900 dark:text-white">{{ $item->customer_name }}
                                </div>
                                @if ($item->project_name)
                                    <div class="text-[11px] text-gray-500">{{ $item->project_name }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-300">
                                {{ $item->items->count() }} item produk
                            </td>
                            <td class="px-4 py-3">
                                @if ($item->computed_status === 'rejected')
                                    <span
                                        class="rounded-full bg-rose-100 px-2.5 py-0.5 text-[11px] font-semibold text-rose-800 dark:bg-rose-900/50 dark:text-rose-300">
                                        Ditolak
                                    </span>
                                @elseif ($item->computed_status === 'closed')
                                    <span
                                        class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300">
                                        Closed
                                    </span>
                                @else
                                    <span
                                        class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800 dark:bg-amber-900/50 dark:text-amber-300">
                                        Proses
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('complaints.show', $item->id) }}" wire:navigate
                                    class="rounded-md border border-gray-300 px-2.5 py-1 font-medium text-gray-700 hover:bg-gray-100 dark:border-zinc-700 dark:text-gray-200 dark:hover:bg-zinc-800">
                                    Buka Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-gray-500">
                                Tidak ada data complain pada rentang tanggal yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@script
    <script>
        Alpine.data('dashboardCharts', () => ({
            data: null,
            instances: {},

            init() {
                if (this.$refs.initialChartsData) {
                    try {
                        this.data = JSON.parse(this.$refs.initialChartsData.textContent);
                    } catch (e) {
                        this.data = null;
                    }
                }

                this.$nextTick(() => {
                    if (typeof ApexCharts === 'undefined' || !this.data) return;
                    this.renderAll();
                });

                this.$watch('$flux.dark', () => {
                    if (!this.data) return;
                    this.$nextTick(() => this.renderAll());
                });

                document.addEventListener('livewire:navigating', () => {
                    this.destroyAll();
                }, {
                    once: true
                });
            },

            isDark() {
                return Boolean(window.Flux?.dark) || document.documentElement.classList.contains('dark');
            },

            baseTheme() {
                const dark = this.isDark();
                return {
                    mode: dark ? 'dark' : 'light',
                    textColor: dark ? '#a1a1aa' : '#52525b',
                    gridColor: dark ? '#27272a' : '#f4f4f5',
                };
            },

            destroyAll() {
                Object.values(this.instances).forEach(chart => {
                    if (chart && typeof chart.destroy === 'function') {
                        try {
                            chart.destroy();
                        } catch (e) {}
                    }
                });
                this.instances = {};

                ['trendChart', 'departmentChart', 'categoryChart', 'factorChart', 'resolutionChart'].forEach(ref => {
                    if (this.$refs[ref]) {
                        this.$refs[ref].innerHTML = '';
                    }
                });
            },

            updateCharts(newData) {
                this.data = newData;
                this.renderAll();
            },

            renderAll() {
                if (!this.data) return;
                this.destroyAll();

                const theme = this.baseTheme();

                // 1. Trend Bar Chart
                if (this.$refs.trendChart) {
                    this.instances.trend = new ApexCharts(this.$refs.trendChart, {
                        chart: {
                            type: 'bar',
                            height: 280,
                            background: 'transparent',
                            fontFamily: 'inherit',
                            animations: {
                                enabled: true,
                                speed: 300
                            },
                            toolbar: {
                                show: true,
                                tools: {
                                    download: true,
                                    selection: false,
                                    zoom: false,
                                    zoomin: false,
                                    zoomout: false,
                                    pan: false,
                                    reset: false
                                }
                            }
                        },
                        theme: {
                            mode: theme.mode
                        },
                        colors: ['#3f3f46', '#10b981', '#f43f5e'],
                        plotOptions: {
                            bar: {
                                horizontal: false,
                                columnWidth: '52%',
                                borderRadius: 4
                            }
                        },
                        dataLabels: {
                            enabled: false
                        },
                        stroke: {
                            show: true,
                            width: 2,
                            colors: ['transparent']
                        },
                        series: [{
                                name: 'Total Masuk',
                                data: this.data.trend.total
                            },
                            {
                                name: 'Diterima (Closed)',
                                data: this.data.trend.closed
                            },
                            {
                                name: 'Ditolak (Rejected)',
                                data: this.data.trend.rejected
                            },
                        ],
                        xaxis: {
                            categories: this.data.trend.labels,
                            labels: {
                                style: {
                                    colors: theme.textColor,
                                    fontSize: '11px'
                                }
                            }
                        },
                        yaxis: {
                            forceNiceScale: true,
                            decimalsInFloat: 0,
                            labels: {
                                style: {
                                    colors: theme.textColor,
                                    fontSize: '11px'
                                }
                            }
                        },
                        grid: {
                            borderColor: theme.gridColor,
                            strokeDashArray: 4
                        },
                        legend: {
                            position: 'top',
                            horizontalAlign: 'right',
                            fontSize: '12px'
                        },
                        tooltip: {
                            shared: true,
                            intersect: false
                        }
                    });
                    this.instances.trend.render();
                }

                // 2. Complain Berdasarkan Departemen (PIC) Horizontal Bar
                if (this.$refs.departmentChart) {
                    const hasDept = this.data.departments && this.data.departments.labels.length > 0;
                    this.instances.department = new ApexCharts(this.$refs.departmentChart, {
                        chart: {
                            type: 'bar',
                            height: 240,
                            background: 'transparent',
                            fontFamily: 'inherit',
                            animations: {
                                enabled: true,
                                speed: 300
                            },
                            toolbar: {
                                show: false
                            }
                        },
                        theme: {
                            mode: theme.mode
                        },
                        colors: ['#4f46e5'],
                        plotOptions: {
                            bar: {
                                horizontal: true,
                                barHeight: '55%',
                                borderRadius: 4
                            }
                        },
                        dataLabels: {
                            enabled: true,
                            style: {
                                fontSize: '11px'
                            }
                        },
                        series: [{
                            name: 'Jumlah Kasus',
                            data: hasDept ? this.data.departments.series : [0]
                        }],
                        xaxis: {
                            categories: hasDept ? this.data.departments.labels : ['Belum ada data'],
                            decimalsInFloat: 0,
                            labels: {
                                style: {
                                    colors: theme.textColor,
                                    fontSize: '11px'
                                }
                            }
                        },
                        yaxis: {
                            labels: {
                                style: {
                                    colors: theme.textColor,
                                    fontSize: '11px'
                                }
                            }
                        },
                        grid: {
                            borderColor: theme.gridColor,
                            strokeDashArray: 4
                        }
                    });
                    this.instances.department.render();
                }

                // 3. Top Kategori Horizontal Bar
                if (this.$refs.categoryChart) {
                    const hasCat = this.data.categories.labels.length > 0;
                    this.instances.category = new ApexCharts(this.$refs.categoryChart, {
                        chart: {
                            type: 'bar',
                            height: 240,
                            background: 'transparent',
                            fontFamily: 'inherit',
                            animations: {
                                enabled: true,
                                speed: 300
                            },
                            toolbar: {
                                show: false
                            }
                        },
                        theme: {
                            mode: theme.mode
                        },
                        colors: ['#940707'],
                        plotOptions: {
                            bar: {
                                horizontal: true,
                                barHeight: '55%',
                                borderRadius: 4
                            }
                        },
                        dataLabels: {
                            enabled: true,
                            style: {
                                fontSize: '11px'
                            }
                        },
                        series: [{
                            name: 'Jumlah Kasus',
                            data: hasCat ? this.data.categories.series : [0]
                        }],
                        xaxis: {
                            categories: hasCat ? this.data.categories.labels : ['Belum ada data'],
                            decimalsInFloat: 0,
                            labels: {
                                style: {
                                    colors: theme.textColor,
                                    fontSize: '11px'
                                }
                            }
                        },
                        yaxis: {
                            labels: {
                                style: {
                                    colors: theme.textColor,
                                    fontSize: '11px'
                                }
                            }
                        },
                        grid: {
                            borderColor: theme.gridColor,
                            strokeDashArray: 4
                        }
                    });
                    this.instances.category.render();
                }

                // 3. Top Faktor Masalah (4M) Horizontal Bar
                if (this.$refs.factorChart) {
                    const hasFac = this.data.factors.labels.length > 0;
                    this.instances.factor = new ApexCharts(this.$refs.factorChart, {
                        chart: {
                            type: 'bar',
                            height: 240,
                            background: 'transparent',
                            fontFamily: 'inherit',
                            animations: {
                                enabled: true,
                                speed: 300
                            },
                            toolbar: {
                                show: false
                            }
                        },
                        theme: {
                            mode: theme.mode
                        },
                        colors: ['#d97706'],
                        plotOptions: {
                            bar: {
                                horizontal: true,
                                barHeight: '55%',
                                borderRadius: 4
                            }
                        },
                        dataLabels: {
                            enabled: true,
                            style: {
                                fontSize: '11px'
                            }
                        },
                        series: [{
                            name: 'Jumlah Kasus',
                            data: hasFac ? this.data.factors.series : [0]
                        }],
                        xaxis: {
                            categories: hasFac ? this.data.factors.labels : ['Belum ada data'],
                            decimalsInFloat: 0,
                            labels: {
                                style: {
                                    colors: theme.textColor,
                                    fontSize: '11px'
                                }
                            }
                        },
                        yaxis: {
                            labels: {
                                style: {
                                    colors: theme.textColor,
                                    fontSize: '11px'
                                }
                            }
                        },
                        grid: {
                            borderColor: theme.gridColor,
                            strokeDashArray: 4
                        }
                    });
                    this.instances.factor.render();
                }

                // 4. Donut Chart Keputusan Penyelesaian
                if (this.$refs.resolutionChart) {
                    this.instances.resolution = new ApexCharts(this.$refs.resolutionChart, {
                        chart: {
                            type: 'donut',
                            height: 250,
                            background: 'transparent',
                            fontFamily: 'inherit',
                            animations: {
                                enabled: true,
                                speed: 300
                            }
                        },
                        theme: {
                            mode: theme.mode
                        },
                        colors: ['#71717a', '#940707', '#4f46e5'],
                        labels: this.data.resolution.labels,
                        series: this.data.resolution.series,
                        stroke: {
                            width: 2,
                            colors: [this.isDark() ? '#18181b' : '#ffffff']
                        },
                        legend: {
                            position: 'bottom',
                            fontSize: '11px'
                        },
                        plotOptions: {
                            pie: {
                                donut: {
                                    size: '65%',
                                    labels: {
                                        show: true,
                                        total: {
                                            show: true,
                                            label: 'Total Diterima',
                                            fontSize: '11px',
                                            color: theme.textColor
                                        }
                                    }
                                }
                            }
                        }
                    });
                    this.instances.resolution.render();
                }
            }
        }));
    </script>
@endscript
