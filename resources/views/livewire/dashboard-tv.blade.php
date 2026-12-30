<div class="flex min-h-screen flex-col gap-3 bg-slate-100 p-3 text-slate-900 transition-colors dark:bg-slate-950 dark:text-slate-100 lg:h-screen lg:overflow-hidden lg:p-4"
    wire:poll.600s="refreshTvData"
    x-data="tvDashboard()"
    @keydown.escape.window="showFeedModal = false"
    @dashboard-charts-updated.window="updateCharts($event.detail.charts)">

    <!-- Data Awal Grafik -->
    <div wire:ignore class="hidden">
        <script type="application/json" x-ref="initialChartsData">@json($charts)</script>
    </div>

    <!-- TOP INDUSTRIAL HEADER BAR -->
    <header class="flex shrink-0 flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-5 py-2.5 shadow-sm dark:border-slate-800 dark:bg-slate-900/90 dark:shadow-lg">
        <div class="flex items-center gap-3.5">
            <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-[#940707] text-base font-black text-white shadow-md">
                BM
            </div>
            <div>
                <div class="flex items-center gap-2.5">
                    <h1 class="text-xl font-extrabold tracking-wide text-slate-900 dark:text-white lg:text-2xl">
                        CUSTOMER COMPLAINT MONITORING
                    </h1>
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-500/30 bg-emerald-500/10 px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">
                        <span class="h-2 w-2 animate-pulse rounded-full bg-emerald-500 dark:bg-emerald-400"></span>
                        LIVE TV
                    </span>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 lg:text-sm">
                    PT Bevananda Mustika &bull; Auto-refresh setiap 10 menit &bull; Update terakhir: <span class="font-mono font-semibold text-slate-700 dark:text-slate-200">{{ $lastUpdated }}</span>
                </p>
            </div>
        </div>

        <!-- Filter Cepat, Live Feed Button, Jam Digital, Light/Dark Toggle & Tombol Fullscreen -->
        <div class="flex flex-wrap items-center gap-2.5">
            <!-- Filter Periode Tahun & Bulan -->
            <div class="flex items-center gap-1.5">
                <select wire:model.live="selectedYear" aria-label="Filter Tahun"
                    class="cursor-pointer rounded-lg border border-slate-200 bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-700 focus:border-[#940707] focus:outline-none dark:border-slate-800 dark:bg-slate-950 dark:text-slate-200 lg:text-sm">
                    <option value="all">Semua Tahun</option>
                    @foreach ($availableYears as $year)
                        <option value="{{ $year }}">{{ $year }}</option>
                    @endforeach
                </select>

                <select wire:model.live="selectedMonth" aria-label="Filter Bulan"
                    class="cursor-pointer rounded-lg border border-slate-200 bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-700 focus:border-[#940707] focus:outline-none dark:border-slate-800 dark:bg-slate-950 dark:text-slate-200 lg:text-sm">
                    <option value="all">Semua Bulan</option>
                    @foreach ([1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'] as $mNum => $mName)
                        <option value="{{ $mNum }}">{{ $mName }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Tipe Keluhan -->
            <div class="flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-100 p-1 dark:border-slate-800 dark:bg-slate-950">
                @foreach (['all' => 'Semua', 'reguler' => 'Reguler', 'project' => 'Project'] as $typeKey => $typeLabel)
                    <button type="button" wire:click="applyComplaintType('{{ $typeKey }}')"
                        class="{{ $complaintType === $typeKey ? 'bg-[#940707] text-white' : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' }} cursor-pointer rounded-md px-2.5 py-1 text-xs font-semibold transition lg:text-sm">
                        {{ $typeLabel }}
                    </button>
                @endforeach
            </div>

            <!-- Tombol Live Feed Modal -->
            <button type="button" @click="showFeedModal = true"
                class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-indigo-300 bg-indigo-50 px-3 py-1.5 text-xs font-bold text-indigo-700 transition hover:bg-indigo-100 dark:border-indigo-500/40 dark:bg-indigo-500/15 dark:text-indigo-300 dark:hover:bg-indigo-500/25 lg:text-sm">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h10" />
                </svg>
                <span>Live Feed</span>
                <span class="rounded-full bg-indigo-600 px-1.5 py-0.5 text-[11px] font-bold text-white">{{ $recentComplaints->count() }}</span>
            </button>

            <!-- Jam & Tanggal Real-Time -->
            <div class="hidden rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-1 text-right dark:border-slate-800 dark:bg-slate-950 sm:block">
                <div class="font-mono text-lg font-bold leading-tight text-slate-900 tabular-nums dark:text-white" x-text="clock"></div>
                <div class="text-[11px] font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400" x-text="todayDate"></div>
            </div>

            <!-- Tombol Light / Dark Mode -->
            <button type="button" @click="toggleTheme()"
                :title="darkMode ? 'Beralih ke Light Mode' : 'Beralih ke Dark Mode'"
                class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-bold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:border-slate-500 dark:hover:bg-slate-700 lg:text-sm">
                <svg x-show="darkMode" class="h-4 w-4 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
                <svg x-show="!darkMode" x-cloak class="h-4 w-4 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                </svg>
                <span x-text="darkMode ? 'Light' : 'Dark'"></span>
            </button>

            <!-- Tombol Fullscreen / Exit Fullscreen -->
            <button type="button" @click="toggleFullscreen()"
                :title="isFullscreen ? 'Keluar dari Fullscreen' : 'Mode Fullscreen'"
                class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-bold text-slate-800 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:hover:border-slate-500 dark:hover:bg-slate-700 lg:text-sm">
                <svg x-show="!isFullscreen" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4" />
                </svg>
                <svg x-show="isFullscreen" x-cloak class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 9V4H4m0 0l5 5M15 9h5V4m0 0l-5 5M9 15H4v5m0 0l5-5m6 0l5 5m0 0v-5h-5" />
                </svg>
                <span x-text="isFullscreen ? 'Exit Fullscreen' : 'Fullscreen'"></span>
            </button>
        </div>
    </header>

    <!-- 5 KARTU KPI MANUFAKTUR (LARGE READABLE FONTS) -->
    <section class="grid shrink-0 grid-cols-2 gap-3 lg:grid-cols-5">
        <div class="rounded-xl border border-slate-200 bg-white px-5 py-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:shadow-md">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-widest text-slate-500 dark:text-slate-400 lg:text-sm">Total Complain</span>
                <span class="rounded bg-slate-100 px-2 py-0.5 text-xs font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">ALL</span>
            </div>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="font-mono text-4xl font-black text-slate-900 tabular-nums dark:text-white xl:text-5xl">{{ number_format($totalComplaints) }}</span>
                <span class="text-sm font-medium text-slate-500 dark:text-slate-400">kasus</span>
            </div>
        </div>

        <div class="rounded-xl border border-amber-200 bg-white px-5 py-3.5 shadow-sm dark:border-amber-500/30 dark:bg-slate-900 dark:shadow-md">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-widest text-amber-600 dark:text-amber-400 lg:text-sm">Proses</span>
                <span class="rounded bg-amber-100 px-2 py-0.5 text-xs font-bold text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">OPEN</span>
            </div>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="font-mono text-4xl font-black text-amber-600 tabular-nums dark:text-amber-400 xl:text-5xl">{{ number_format($openCount) }}</span>
                <span class="font-mono text-base font-bold text-amber-600/80 dark:text-amber-300/80 lg:text-lg">
                    {{ $totalComplaints > 0 ? round(($openCount / $totalComplaints) * 100) : 0 }}%
                </span>
            </div>
        </div>

        <div class="rounded-xl border border-emerald-200 bg-white px-5 py-3.5 shadow-sm dark:border-emerald-500/30 dark:bg-slate-900 dark:shadow-md">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-widest text-emerald-600 dark:text-emerald-400 lg:text-sm">Diterima</span>
                <span class="rounded bg-emerald-100 px-2 py-0.5 text-xs font-bold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">CLOSED</span>
            </div>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="font-mono text-4xl font-black text-emerald-600 tabular-nums dark:text-emerald-400 xl:text-5xl">{{ number_format($closedCount) }}</span>
                <span class="font-mono text-base font-bold text-emerald-600/80 dark:text-emerald-300/80 lg:text-lg">
                    {{ $totalComplaints > 0 ? round(($closedCount / $totalComplaints) * 100) : 0 }}%
                </span>
            </div>
        </div>

        <div class="rounded-xl border border-rose-200 bg-white px-5 py-3.5 shadow-sm dark:border-rose-500/30 dark:bg-slate-900 dark:shadow-md">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-widest text-rose-600 dark:text-rose-400 lg:text-sm">Ditolak</span>
                <span class="rounded bg-rose-100 px-2 py-0.5 text-xs font-bold text-rose-700 dark:bg-rose-500/15 dark:text-rose-300">REJECTED</span>
            </div>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="font-mono text-4xl font-black text-rose-600 tabular-nums dark:text-rose-400 xl:text-5xl">{{ number_format($rejectedCount) }}</span>
                <span class="font-mono text-base font-bold text-rose-600/80 dark:text-rose-300/80 lg:text-lg">
                    {{ $totalComplaints > 0 ? round(($rejectedCount / $totalComplaints) * 100) : 0 }}%
                </span>
            </div>
        </div>

        <div class="col-span-2 rounded-xl border border-indigo-200 bg-white px-5 py-3.5 shadow-sm dark:border-indigo-500/30 dark:bg-slate-900 dark:shadow-md lg:col-span-1">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-widest text-indigo-600 dark:text-indigo-400 lg:text-sm">Biaya Klaim</span>
                <span class="rounded bg-indigo-100 px-2 py-0.5 text-xs font-bold text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300">APPROVED</span>
            </div>
            <div class="mt-2.5">
                <div class="font-mono text-2xl font-black text-slate-900 tabular-nums dark:text-white xl:text-3xl">
                    Rp {{ number_format($filteredCost, 0, ',', '.') }}
                </div>
                <div class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Akumulasi biaya klaim</div>
            </div>
        </div>
    </section>

    <!-- AREA GRAFIK UTAMA (FIT TO SCREEN WITHOUT SCROLL) -->
    <div class="grid min-h-0 flex-1 grid-rows-2 gap-3">
        <!-- BARIS 1: TREN KELUHAN + TOP KATEGORI KELUHAN -->
        <section class="grid min-h-0 grid-cols-1 gap-3 lg:grid-cols-3">
            <div class="flex min-h-0 flex-col rounded-xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:shadow-md lg:col-span-2">
                <div class="mb-2 flex shrink-0 flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2 dark:border-slate-800">
                    <div>
                        <h2 class="text-sm font-bold uppercase tracking-widest text-slate-800 dark:text-slate-200 lg:text-base">Grafik Tren Keluhan</h2>
                        <span class="text-xs text-slate-500 dark:text-slate-400">Total Masuk vs Closed vs Rejected</span>
                    </div>
                    <!-- Toggle Bar / Line Chart -->
                    <div class="flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-100 p-0.5 dark:border-slate-800 dark:bg-slate-950">
                        <button type="button" @click="setTrendChartType('bar')"
                            :class="trendChartType === 'bar' ? 'bg-[#940707] text-white' : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
                            class="cursor-pointer rounded-md px-3 py-1 text-xs font-bold transition">
                            Bar
                        </button>
                        <button type="button" @click="setTrendChartType('line')"
                            :class="trendChartType === 'line' ? 'bg-[#940707] text-white' : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
                            class="cursor-pointer rounded-md px-3 py-1 text-xs font-bold transition">
                            Line
                        </button>
                    </div>
                </div>
                <div wire:ignore class="min-h-0 flex-1">
                    <div x-ref="trendChart" class="h-full min-h-[210px] w-full"></div>
                </div>
            </div>

            <div class="flex min-h-0 flex-col rounded-xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:shadow-md">
                <div class="mb-2 flex shrink-0 items-center justify-between border-b border-slate-200 pb-2 dark:border-slate-800">
                    <h2 class="text-sm font-bold uppercase tracking-widest text-slate-800 dark:text-slate-200 lg:text-base">Top Kategori Keluhan</h2>
                    <span class="text-xs font-semibold text-rose-600 dark:text-rose-400">Kategori</span>
                </div>
                <div wire:ignore class="min-h-0 flex-1">
                    <div x-ref="categoryChart" class="h-full min-h-[210px] w-full"></div>
                </div>
            </div>
        </section>

        <!-- BARIS 2: COMPLAIN PER DEPARTEMEN (PIC) + FAKTOR 4M + KEPUTUSAN PENYELESAIAN -->
        <section class="grid min-h-0 grid-cols-1 gap-3 lg:grid-cols-3">
            <div class="flex min-h-0 flex-col rounded-xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:shadow-md">
                <div class="mb-2 flex shrink-0 items-center justify-between border-b border-slate-200 pb-2 dark:border-slate-800">
                    <h2 class="text-sm font-bold uppercase tracking-widest text-slate-800 dark:text-slate-200 lg:text-base">Complain per Departemen (PIC)</h2>
                    <span class="text-xs font-semibold text-indigo-600 dark:text-indigo-400">Top PIC</span>
                </div>
                <div wire:ignore class="min-h-0 flex-1">
                    <div x-ref="departmentChart" class="h-full min-h-[200px] w-full"></div>
                </div>
            </div>

            <div class="flex min-h-0 flex-col rounded-xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:shadow-md">
                <h2 class="mb-2 shrink-0 border-b border-slate-200 pb-2 text-sm font-bold uppercase tracking-widest text-slate-800 dark:border-slate-800 dark:text-slate-200 lg:text-base">
                    Top Faktor Masalah (4M)
                </h2>
                <div wire:ignore class="min-h-0 flex-1">
                    <div x-ref="factorChart" class="h-full min-h-[200px] w-full"></div>
                </div>
            </div>

            <div class="flex min-h-0 flex-col rounded-xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:shadow-md">
                <h2 class="mb-2 shrink-0 border-b border-slate-200 pb-2 text-sm font-bold uppercase tracking-widest text-slate-800 dark:border-slate-800 dark:text-slate-200 lg:text-base">
                    Keputusan Penyelesaian
                </h2>
                <div wire:ignore class="min-h-0 flex-1">
                    <div x-ref="resolutionChart" class="h-full min-h-[200px] w-full"></div>
                </div>
            </div>
        </section>
    </div>

    <!-- MODAL: LIVE FEED COMPLAIN TERBARU -->
    <div x-show="showFeedModal" x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-xs">
        <div @click.away="showFeedModal = false"
            class="flex max-h-[85vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900">
            <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4 dark:border-slate-800">
                <div>
                    <h2 class="text-base font-extrabold uppercase tracking-wider text-slate-900 dark:text-white lg:text-lg">
                        Live Feed Complain Terbaru
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Menampilkan 8 tiket keluhan terbaru sesuai filter aktif</p>
                </div>
                <button type="button" @click="showFeedModal = false"
                    class="cursor-pointer rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-bold text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                    Tutup &times;
                </button>
            </div>

            <div class="overflow-y-auto">
                <table class="w-full text-left text-sm">
                    <thead class="sticky top-0 border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wider text-slate-500 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-400">
                        <tr>
                            <th class="px-5 py-3">No. Dokumen</th>
                            <th class="px-5 py-3">Tanggal</th>
                            <th class="px-5 py-3">Customer &amp; Project</th>
                            <th class="px-5 py-3">Tipe</th>
                            <th class="px-5 py-3">Produk</th>
                            <th class="px-5 py-3 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse ($recentComplaints as $item)
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50">
                                <td class="px-5 py-3 font-mono font-bold text-slate-900 dark:text-white">{{ $item->complaint_number }}</td>
                                <td class="px-5 py-3 text-slate-500 dark:text-slate-400">{{ $item->created_at?->format('d M Y') }}</td>
                                <td class="px-5 py-3">
                                    <span class="font-semibold text-slate-900 dark:text-slate-100">{{ $item->customer_name }}</span>
                                    @if ($item->project_name)
                                        <span class="ml-1.5 text-slate-500 dark:text-slate-400">&bull; {{ $item->project_name }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <span class="rounded bg-slate-100 px-2.5 py-0.5 text-xs font-bold uppercase text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        {{ $item->complaint_type ?? 'reguler' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-slate-600 dark:text-slate-300">{{ $item->items->count() }} item</td>
                                <td class="px-5 py-3 text-right">
                                    @if ($item->computed_status === 'rejected')
                                        <span class="rounded-full bg-rose-100 px-3 py-0.5 text-xs font-bold text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">Ditolak</span>
                                    @elseif ($item->computed_status === 'closed')
                                        <span class="rounded-full bg-emerald-100 px-3 py-0.5 text-xs font-bold text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">Closed</span>
                                    @else
                                        <span class="rounded-full bg-amber-100 px-3 py-0.5 text-xs font-bold text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">Proses</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-8 text-center text-slate-500">Belum ada data complain.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@script
    <script>
        Alpine.data('tvDashboard', () => ({
            data: null,
            instances: {},
            darkMode: true,
            trendChartType: 'bar',
            isFullscreen: false,
            showFeedModal: false,
            clock: '',
            todayDate: '',
            clockTimer: null,

            init() {
                this.darkMode = localStorage.getItem('tv_theme') !== 'light';
                this.trendChartType = localStorage.getItem('tv_trend_type') === 'line' ? 'line' : 'bar';
                document.documentElement.classList.toggle('dark', this.darkMode);

                this.updateClock();
                this.clockTimer = setInterval(() => this.updateClock(), 1000);

                document.addEventListener('fullscreenchange', () => {
                    this.isFullscreen = Boolean(document.fullscreenElement);
                });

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
            },

            toggleTheme() {
                this.darkMode = !this.darkMode;
                localStorage.setItem('tv_theme', this.darkMode ? 'dark' : 'light');
                document.documentElement.classList.toggle('dark', this.darkMode);
                this.$nextTick(() => this.renderAll());
            },

            setTrendChartType(type) {
                if (this.trendChartType === type) return;
                this.trendChartType = type;
                localStorage.setItem('tv_trend_type', type);
                this.$nextTick(() => this.renderAll());
            },

            updateClock() {
                const now = new Date();
                this.clock = now.toLocaleTimeString('id-ID', {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: false
                });
                this.todayDate = now.toLocaleDateString('id-ID', {
                    weekday: 'long',
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric'
                });
            },

            async toggleFullscreen() {
                try {
                    if (!document.fullscreenElement) {
                        await document.documentElement.requestFullscreen();
                    } else {
                        await document.exitFullscreen();
                    }
                } catch (e) {
                    console.warn('Fullscreen tidak didukung:', e);
                }
            },

            destroyAll() {
                Object.values(this.instances).forEach(chart => {
                    if (chart && typeof chart.destroy === 'function') {
                        try { chart.destroy(); } catch (e) {}
                    }
                });
                this.instances = {};

                ['trendChart', 'departmentChart', 'categoryChart', 'factorChart', 'resolutionChart'].forEach(ref => {
                    if (this.$refs[ref]) this.$refs[ref].innerHTML = '';
                });
            },

            updateCharts(newData) {
                this.data = newData;
                this.renderAll();
            },

            renderAll() {
                if (!this.data) return;
                this.destroyAll();

                const mode = this.darkMode ? 'dark' : 'light';
                const textColor = this.darkMode ? '#cbd5e1' : '#334155';
                const gridColor = this.darkMode ? '#1e293b' : '#e2e8f0';
                const donutStroke = this.darkMode ? '#0f172a' : '#ffffff';

                if (this.$refs.trendChart) {
                    const isLine = this.trendChartType === 'line';
                    this.instances.trend = new ApexCharts(this.$refs.trendChart, {
                        chart: { type: isLine ? 'line' : 'bar', height: '100%', background: 'transparent', fontFamily: 'inherit', toolbar: { show: false } },
                        theme: { mode },
                        colors: ['#64748b', '#10b981', '#f43f5e'],
                        plotOptions: { bar: { horizontal: false, columnWidth: '50%', borderRadius: 4 } },
                        stroke: isLine ? { curve: 'smooth', width: 3.5 } : { show: true, width: 2, colors: ['transparent'] },
                        markers: isLine ? { size: 5, hover: { size: 7 } } : { size: 0 },
                        dataLabels: { enabled: false },
                        series: [
                            { name: 'Total Masuk', data: this.data.trend.total },
                            { name: 'Diterima (Closed)', data: this.data.trend.closed },
                            { name: 'Ditolak (Rejected)', data: this.data.trend.rejected },
                        ],
                        xaxis: { categories: this.data.trend.labels, labels: { style: { colors: textColor, fontSize: '13px', fontWeight: 600 } } },
                        yaxis: { forceNiceScale: true, decimalsInFloat: 0, labels: { style: { colors: textColor, fontSize: '13px', fontWeight: 600 } } },
                        grid: { borderColor: gridColor, strokeDashArray: 4 },
                        legend: { position: 'top', horizontalAlign: 'right', fontSize: '13px', fontWeight: 600 }
                    });
                    this.instances.trend.render();
                }

                const renderHBar = (refName, key, dataset, color) => {
                    if (!this.$refs[refName]) return;
                    const hasData = dataset && dataset.labels.length > 0;
                    this.instances[key] = new ApexCharts(this.$refs[refName], {
                        chart: { type: 'bar', height: '100%', background: 'transparent', fontFamily: 'inherit', toolbar: { show: false } },
                        theme: { mode },
                        colors: [color],
                        plotOptions: { bar: { horizontal: true, barHeight: '58%', borderRadius: 4 } },
                        dataLabels: { enabled: true, style: { fontSize: '13px', fontWeight: 700 } },
                        series: [{ name: 'Jumlah Kasus', data: hasData ? dataset.series : [0] }],
                        xaxis: { categories: hasData ? dataset.labels : ['Belum ada data'], decimalsInFloat: 0, labels: { style: { colors: textColor, fontSize: '13px', fontWeight: 600 } } },
                        yaxis: { labels: { style: { colors: textColor, fontSize: '13px', fontWeight: 600 } } },
                        grid: { borderColor: gridColor, strokeDashArray: 4 }
                    });
                    this.instances[key].render();
                };

                renderHBar('categoryChart', 'category', this.data.categories, '#dc2626');
                renderHBar('departmentChart', 'department', this.data.departments, '#6366f1');
                renderHBar('factorChart', 'factor', this.data.factors, '#f59e0b');

                if (this.$refs.resolutionChart) {
                    this.instances.resolution = new ApexCharts(this.$refs.resolutionChart, {
                        chart: { type: 'donut', height: '100%', background: 'transparent', fontFamily: 'inherit' },
                        theme: { mode },
                        colors: ['#64748b', '#dc2626', '#6366f1'],
                        labels: this.data.resolution.labels,
                        series: this.data.resolution.series,
                        stroke: { width: 2, colors: [donutStroke] },
                        dataLabels: { style: { fontSize: '13px', fontWeight: 700 } },
                        legend: { position: 'bottom', fontSize: '13px', fontWeight: 600 },
                        plotOptions: {
                            pie: {
                                donut: {
                                    size: '62%',
                                    labels: {
                                        show: true,
                                        value: { fontSize: '20px', fontWeight: 800, color: textColor },
                                        total: { show: true, label: 'Total Diterima', fontSize: '13px', fontWeight: 600, color: textColor }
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
