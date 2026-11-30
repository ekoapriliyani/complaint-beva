<x-layouts::app :title="'Detail Keluhan ' . $complaint->complaint_number">
    <div class="mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">

        <!-- Top Bar & Tombol Cetak PDF -->
        <div
            class="flex flex-col gap-4 rounded-xl border border-gray-200 bg-white p-5 shadow-sm md:flex-row md:items-center md:justify-between dark:border-zinc-800 dark:bg-zinc-900">
            <div>
                <div class="flex items-center gap-3">
                    <h1 class="text-xl font-bold text-gray-900 dark:text-white">{{ $complaint->complaint_number }}</h1>
                    <span class="rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-semibold text-indigo-800">
                        {{ str_replace('_', ' ', strtoupper($complaint->workflow_status)) }}
                    </span>
                    @if ($complaint->decision_status !== 'pending')
                        <span
                            class="{{ $complaint->decision_status === 'diterima' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }} rounded-full px-2.5 py-0.5 text-xs font-semibold">
                            Keputusan: {{ strtoupper($complaint->decision_status) }}
                        </span>
                    @endif
                </div>
                <p class="mt-1 text-sm text-gray-500">
                    Customer: <strong>{{ $complaint->customer_name }}</strong> | Project:
                    {{ $complaint->project_name ?? '-' }} | PO: {{ $complaint->po_number ?? '-' }} | SO:
                    {{ $complaint->so_number ?? '-' }}
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('complaints.pdf.complain', $complaint) }}" target="_blank"
                    class="rounded-lg bg-gray-800 px-3 py-2 text-xs font-medium text-white hover:bg-gray-700">
                    Cetak PDF Form Complain
                </a>
                @if (in_array($complaint->workflow_status, ['in_progress_closing', 'closed']))
                    <a href="{{ route('complaints.pdf.closing', $complaint) }}" target="_blank"
                        class="rounded-lg bg-emerald-700 px-3 py-2 text-xs font-medium text-white hover:bg-emerald-800">
                        Cetak PDF Form Closing
                    </a>
                @endif
                <a href="{{ route('complaints.index') }}"
                    class="rounded-lg border border-gray-300 px-3 py-2 text-xs font-medium text-gray-700 dark:text-gray-200">
                    Kembali
                </a>
            </div>
        </div>

        @if (session('success'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                {{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- RINGKASAN DATA DOKUMEN (READ-ONLY VIEW) -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Kolom Kiri (2/3): Bagian A s/d F -->
            <div class="space-y-6 lg:col-span-2">
                <!-- Daftar Produk & Bagian A -->
                <div
                    class="space-y-4 rounded-xl border border-gray-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                    <h2 class="border-b pb-2 font-bold text-gray-900 dark:text-white">A. Keluhan Customer & Daftar
                        Produk</h2>
                    <table class="w-full border border-gray-200 text-sm dark:border-zinc-700">
                        <thead class="bg-gray-50 text-xs uppercase dark:bg-zinc-800">
                            <tr>
                                <th class="border-b p-2 text-left">No</th>
                                <th class="border-b p-2 text-left">Type Product</th>
                                <th class="border-b p-2 text-right">Qty</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($complaint->items as $idx => $prod)
                                <tr class="border-b dark:border-zinc-800">
                                    <td class="p-2">{{ $idx + 1 }}</td>
                                    <td class="p-2 font-medium">{{ $prod->product_type }}</td>
                                    <td class="p-2 text-right">{{ $prod->qty }} {{ $prod->unit }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <div class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                        <div class="rounded-lg bg-gray-50 p-3 dark:bg-zinc-800/50">
                            <span class="block text-xs text-gray-500">Keluhan Customer:</span>
                            <p class="mt-1 whitespace-pre-line text-gray-900 dark:text-white">
                                {{ $complaint->customer_complaint_desc }}</p>
                        </div>
                        <div class="rounded-lg bg-gray-50 p-3 dark:bg-zinc-800/50">
                            <span class="block text-xs text-gray-500">Hal yang Diminta:</span>
                            <p class="mt-1 whitespace-pre-line text-gray-900 dark:text-white">
                                {{ $complaint->customer_request ?? '-' }}</p>
                        </div>
                    </div>

                    <!-- Galeri Lampiran Bukti & Hasil Uji Lab -->
                    @if ($complaint->attachments->count())
                        <div>
                            <span class="text-xs font-semibold uppercase text-gray-500">Lampiran Bukti &amp; Hasil Uji
                                Lab:</span>
                            <div class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-4">
                                @foreach ($complaint->attachments as $att)
                                    @php
                                        $isPdf = \Illuminate\Support\Str::endsWith(strtolower($att->file_path), '.pdf');
                                    @endphp

                                    <a href="{{ asset('storage/' . $att->file_path) }}" target="_blank"
                                        class="block overflow-hidden rounded-lg border border-gray-200 transition hover:border-indigo-400 dark:border-zinc-700">
                                        @if ($isPdf)
                                            <div
                                                class="flex h-24 w-full flex-col items-center justify-center bg-rose-50/70 px-2 text-center dark:bg-rose-950/30">
                                                <span
                                                    class="rounded border border-rose-300 bg-white px-2 py-0.5 text-[10px] font-bold text-rose-600 dark:border-rose-800 dark:bg-zinc-900 dark:text-rose-400">
                                                    FILE PDF
                                                </span>
                                                <span
                                                    class="mt-1 line-clamp-1 text-[10px] text-gray-500 dark:text-gray-400">
                                                    {{ basename($att->file_path) }}
                                                </span>
                                            </div>
                                        @else
                                            <img src="{{ asset('storage/' . $att->file_path) }}"
                                                alt="Lampiran {{ $att->stage }}" class="h-24 w-full object-cover">
                                        @endif

                                        <span
                                            class="block bg-gray-100 py-1 text-center text-[10px] font-medium uppercase text-gray-700 dark:bg-zinc-800 dark:text-gray-300">
                                            {{ str_replace('_', ' ', $att->stage) }}
                                        </span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Hasil Investigasi QC & PPIC (Bagian B - E) -->
                @if ($complaint->decision_status !== 'pending')
                    <div
                        class="space-y-4 rounded-xl border border-gray-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                        <h2 class="border-b pb-2 font-bold text-gray-900 dark:text-white">Hasil Investigasi QC & PPIC
                        </h2>

                        <div class="flex flex-wrap gap-2">
                            <span class="text-xs font-semibold text-gray-500">Kategori:</span>
                            @foreach ($complaint->categories as $cat)
                                <span
                                    class="rounded bg-blue-100 px-2 py-0.5 text-xs text-blue-800">{{ $cat->name }}</span>
                            @endforeach
                            <span class="ml-2 text-xs font-semibold text-gray-500">Problem (4M):</span>
                            @foreach ($complaint->problemFactors as $prob)
                                <span
                                    class="rounded bg-amber-100 px-2 py-0.5 text-xs text-amber-800">{{ $prob->name }}</span>
                            @endforeach
                        </div>

                        @if ($complaint->decision_status === 'ditolak')
                            <div class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800">
                                <strong>Alasan Penolakan Keluhan:</strong> {{ $complaint->rejection_reason }}
                            </div>
                        @else
                            <div class="space-y-3 text-sm">
                                <div><strong class="text-gray-700 dark:text-gray-300">B. Fakta (Root Cause):</strong>
                                    <p class="mt-1 whitespace-pre-line">{{ $complaint->root_cause_fact }}</p>
                                </div>
                                <div><strong class="text-gray-700 dark:text-gray-300">C. Kesimpulan:</strong>
                                    <p class="mt-1 whitespace-pre-line">{{ $complaint->conclusion }}</p>
                                </div>
                                <div><strong class="text-gray-700 dark:text-gray-300">D. Action Plan:</strong>
                                    <p class="mt-1 whitespace-pre-line">{{ $complaint->action_plan }}</p>
                                </div>
                                <div><strong class="text-gray-700 dark:text-gray-300">E. Improvement:</strong>
                                    <p class="mt-1 whitespace-pre-line">{{ $complaint->improvement_plan }}</p>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif

                <!-- Bagian F: Financial Check -->
                @if ($complaint->invoice_number)
                    <div
                        class="space-y-2 rounded-xl border border-gray-200 bg-white p-5 text-sm dark:border-zinc-800 dark:bg-zinc-900">
                        <h2 class="border-b pb-2 font-bold text-gray-900 dark:text-white">F. Financial Check</h2>
                        <div class="grid grid-cols-2 gap-3 pt-2 sm:grid-cols-3">
                            <div><span class="block text-xs text-gray-500">No.
                                    Invoice</span><strong>{{ $complaint->invoice_number }}</strong></div>
                            <div><span class="block text-xs text-gray-500">Nilai Pembayaran</span><strong>Rp
                                    {{ number_format($complaint->payment_amount, 0, ',', '.') }}</strong></div>
                            <div><span class="block text-xs text-gray-500">Tanggal
                                    Bayar</span><strong>{{ $complaint->payment_date?->format('d M Y') ?? '-' }}</strong>
                            </div>
                        </div>
                        <p class="pt-1 text-xs text-gray-600">Catatan Finance: {{ $complaint->finance_notes ?? '-' }}
                        </p>
                    </div>
                @endif
            </div>

            <!-- Kolom Kanan (1/3): Status Approval Berjenjang -->
            <div class="space-y-6">
                <div
                    class="space-y-4 rounded-xl border border-gray-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                    <h2 class="border-b pb-2 font-bold text-gray-900 dark:text-white">Otorisasi & Approval</h2>

                    @forelse($complaint->approvals->groupBy('document_type') as $docType => $list)
                        <div class="space-y-2">
                            <h3 class="text-xs font-bold uppercase text-indigo-600">
                                {{ $docType === 'form_complain' ? '1. Form Customer Complain' : '2. Form Closing Complain' }}
                            </h3>
                            @foreach ($list as $app)
                                <div
                                    class="flex items-center justify-between rounded-lg border border-gray-200 p-3 text-xs dark:border-zinc-700">
                                    <div>
                                        <div class="font-semibold">{{ $app->role_label }}</div>
                                        @if ($app->status === 'approved')
                                            <span class="text-emerald-600">Disetujui oleh {{ $app->user?->name }}
                                                ({{ $app->approved_at?->format('d/m/Y') }})
                                            </span>
                                        @else
                                            <span class="text-amber-600">Menunggu Tanda Tangan</span>
                                        @endif
                                    </div>
                                    @if ($app->status === 'pending')
                                        <form method="POST"
                                            action="{{ route('complaints.approve', [$complaint, $app]) }}">
                                            @csrf
                                            <button type="submit"
                                                class="rounded bg-emerald-600 px-2.5 py-1 font-medium text-white hover:bg-emerald-700">
                                                Approve
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @empty
                        <p class="text-xs text-gray-500">Slot approval akan muncul otomatis setelah verifikasi Finance
                            selesai.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- =================================================================== -->
        <!-- PANEL KERJA INTERAKTIF SESUAI DEPARTEMEN & STATUS WORKFLOW         -->
        <!-- =================================================================== -->

        <!-- 1. PANEL QC & PPIC (Status: waiting_qc_ppic) -->
        @if (
            $complaint->workflow_status === 'waiting_qc_ppic' &&
                auth()->user()->hasDepartment(['qc', 'ppic']))
            <div class="space-y-6 rounded-xl border-2 border-amber-300 bg-amber-50/60 p-6 dark:bg-zinc-900"
                x-data="{ decision: 'diterima' }">

                <div
                    class="flex flex-col gap-2 border-b border-amber-200 pb-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900 dark:text-white">Panel Investigasi QC & PPIC</h2>
                        <p class="text-xs text-gray-600">Tentukan Kategori, Faktor 4M, Keputusan Terima/Tolak, serta
                            Root Cause & Action Plan.</p>
                    </div>
                </div>

                <!-- Form Tambah Master Kategori & Problem 4M -->
                <div
                    class="grid grid-cols-1 gap-4 rounded-lg border border-amber-200 bg-white p-4 md:grid-cols-2 dark:bg-zinc-800">
                    <form method="POST" action="{{ route('master.categories.store') }}" class="flex gap-2">
                        @csrf
                        <input type="text" name="name" placeholder="Tambah Kategori Keluhan baru..." required
                            class="flex-1 rounded-lg border-gray-300 text-xs dark:border-zinc-700 dark:bg-zinc-900">
                        <button type="submit"
                            class="rounded-lg bg-blue-600 px-3 py-1.5 text-xs text-white hover:bg-blue-700">+
                            Kategori</button>
                    </form>
                    <form method="POST" action="{{ route('master.problems.store') }}" class="flex gap-2">
                        @csrf
                        <input type="text" name="name" placeholder="Tambah Faktor Problem (4M) baru..."
                            required
                            class="flex-1 rounded-lg border-gray-300 text-xs dark:border-zinc-700 dark:bg-zinc-900">
                        <button type="submit"
                            class="rounded-lg bg-amber-600 px-3 py-1.5 text-xs text-white hover:bg-amber-700">+
                            Problem</button>
                    </form>
                </div>

                <!-- Form Utama Investigasi -->
                <form method="POST" action="{{ route('complaints.investigate', $complaint) }}"
                    enctype="multipart/form-data" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <!-- Checklist Kategori & 4M -->
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-sm font-semibold">Kategori Keluhan (Bisa pilih lebih dari 1)
                                *</label>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($categories as $cat)
                                    <label
                                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border bg-white px-3 py-1.5 text-xs dark:bg-zinc-800">
                                        <input type="checkbox" name="category_ids[]" value="{{ $cat->id }}"
                                            class="rounded text-indigo-600">
                                        <span>{{ $cat->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold">Faktor Problem / 4M (Bisa pilih lebih dari
                                1) *</label>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($problemFactors as $prob)
                                    <label
                                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border bg-white px-3 py-1.5 text-xs dark:bg-zinc-800">
                                        <input type="checkbox" name="problem_ids[]" value="{{ $prob->id }}"
                                            class="rounded text-amber-600">
                                        <span>{{ $prob->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- Keputusan Keluhan -->
                    <div>
                        <label class="mb-2 block text-sm font-semibold">Keputusan Status Keluhan *</label>
                        <div class="flex gap-4">
                            <label class="inline-flex items-center gap-2 text-sm font-medium text-emerald-700">
                                <input type="radio" name="decision_status" value="diterima" x-model="decision">
                                Diterima (Lanjut Investigasi & Solusi)
                            </label>
                            <label class="inline-flex items-center gap-2 text-sm font-medium text-rose-700">
                                <input type="radio" name="decision_status" value="ditolak" x-model="decision">
                                Ditolak (Bukan Kesalahan Internal / Tidak Valid)
                            </label>
                        </div>
                    </div>

                    <!-- Jika Ditolak -->
                    <div x-show="decision === 'ditolak'" x-cloak>
                        <label class="mb-1 block text-sm font-medium text-rose-700">Alasan Penolakan Keluhan *</label>
                        <textarea name="rejection_reason" rows="3" class="w-full rounded-lg border-rose-300 text-sm"
                            placeholder="Jelaskan alasan teknis mengapa keluhan pelanggan ditolak..."></textarea>
                    </div>

                    <!-- Jika Diterima: Bagian B - E -->
                    <div x-show="decision === 'diterima'" class="space-y-4">
                        <div>
                            <label class="mb-1 block text-sm font-medium">B. Fakta (Root Cause) *</label>
                            <textarea name="root_cause_fact" rows="3" class="w-full rounded-lg border-gray-300 text-sm dark:bg-zinc-800"
                                placeholder="Uraikan temuan fakta lapangan & akar masalah..."></textarea>
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium">C. Kesimpulan *</label>
                            <textarea name="conclusion" rows="2" class="w-full rounded-lg border-gray-300 text-sm dark:bg-zinc-800"></textarea>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-sm font-medium">D. Action Plan *</label>
                                <textarea name="action_plan" rows="3" class="w-full rounded-lg border-gray-300 text-sm dark:bg-zinc-800"></textarea>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium">E. Improvement (Tindakan Pencegahan)
                                    *</label>
                                <textarea name="improvement_plan" rows="3" class="w-full rounded-lg border-gray-300 text-sm dark:bg-zinc-800"></textarea>
                            </div>
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium">Lampiran Bukti Investigasi &amp; Hasil Uji
                                Lab (Foto / PDF, Maks. 5MB)</label>
                            <input type="file" name="qc_evidences[]" multiple
                                accept="image/jpeg,image/png,image/webp,application/pdf"
                                class="block w-full text-xs text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100 dark:text-gray-300">
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit"
                            class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                            Simpan Hasil Investigasi
                        </button>
                    </div>
                </form>
            </div>
        @endif

        <!-- 2. PANEL FINANCE (Status: waiting_finance) -->
        @if ($complaint->workflow_status === 'waiting_finance' && auth()->user()->hasDepartment('finance'))
            <div class="space-y-4 rounded-xl border-2 border-emerald-300 bg-emerald-50/60 p-6 dark:bg-zinc-900">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">Panel F. Financial Check (Finance)</h2>
                <form method="POST" action="{{ route('complaints.finance', $complaint) }}"
                    class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="mb-1 block text-sm font-medium">No. Invoice *</label>
                        <input type="text" name="invoice_number" required
                            class="w-full rounded-lg border-gray-300 text-sm dark:bg-zinc-800">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Nilai Pembayaran Customer (Rp) *</label>
                        <input type="number" name="payment_amount" required
                            class="w-full rounded-lg border-gray-300 text-sm dark:bg-zinc-800">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Tanggal Pembayaran</label>
                        <input type="date" name="payment_date"
                            class="w-full rounded-lg border-gray-300 text-sm dark:bg-zinc-800">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Estimasi Biaya Penyelesaian / Penggantian
                            (Rp)</label>
                        <input type="number" name="resolution_cost" value="0"
                            class="w-full rounded-lg border-gray-300 text-sm dark:bg-zinc-800">
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-sm font-medium">Keterangan Lainnya</label>
                        <textarea name="finance_notes" rows="2" class="w-full rounded-lg border-gray-300 text-sm dark:bg-zinc-800"></textarea>
                    </div>
                    <div class="flex justify-end md:col-span-2">
                        <button type="submit"
                            class="rounded-lg bg-emerald-600 px-5 py-2 text-sm font-medium text-white hover:bg-emerald-700">
                            Simpan Verifikasi Finance & Lanjut Approval
                        </button>
                    </div>
                </form>
            </div>
        @endif

        <!-- 3. PANEL CLOSING COMPLAIN (Status: in_progress_closing) -->
        @if (
            $complaint->workflow_status === 'in_progress_closing' &&
                auth()->user()->hasDepartment(['qc', 'ppic']))
            <div class="space-y-4 rounded-xl border-2 border-purple-300 bg-purple-50/60 p-6 dark:bg-zinc-900">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">Panel Pengajuan Form Closing Complain</h2>
                <form method="POST" action="{{ route('complaints.close', $complaint) }}"
                    class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="mb-1 block text-sm font-medium">A. Jenis Penyelesaian *</label>
                        <select name="resolution_type" required
                            class="w-full rounded-lg border-gray-300 text-sm dark:bg-zinc-800">
                            <option value="ganti_produk">Ganti Produk / Tukar</option>
                            <option value="repair">Repair</option>
                            <option value="tidak_ada">Tidak Ada</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Total Biaya Akhir (Rp) *</label>
                        <input type="number" name="resolution_cost" value="{{ $complaint->resolution_cost }}"
                            required class="w-full rounded-lg border-gray-300 text-sm dark:bg-zinc-800">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Kota Penerbitan *</label>
                        <input type="text" name="closing_city" value="Jakarta" required
                            class="w-full rounded-lg border-gray-300 text-sm dark:bg-zinc-800">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Tanggal Closing *</label>
                        <input type="date" name="closing_date" value="{{ date('Y-m-d') }}" required
                            class="w-full rounded-lg border-gray-300 text-sm dark:bg-zinc-800">
                    </div>
                    <div class="flex justify-end md:col-span-2">
                        <button type="submit"
                            class="rounded-lg bg-purple-600 px-5 py-2 text-sm font-medium text-white hover:bg-purple-700">
                            Ajukan Approval Form Closing
                        </button>
                    </div>
                </form>
            </div>
        @endif

    </div>
</x-layouts::app>
