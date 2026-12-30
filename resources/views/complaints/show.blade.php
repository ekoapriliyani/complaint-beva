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
                @can('complaints.print_pdf')
                    <a href="{{ route('complaints.pdf.complain', $complaint) }}" target="_blank"
                        class="rounded-lg bg-gray-800 px-3 py-2 text-xs font-medium text-white hover:bg-gray-700">
                        Cetak PDF Form Complain
                    </a>
                    @if (in_array($complaint->workflow_status, ['in_progress_closing', 'closed', 'rejected']))
                        <a href="{{ route('complaints.pdf.closing', $complaint) }}" target="_blank"
                            class="rounded-lg bg-emerald-700 px-3 py-2 text-xs font-medium text-white hover:bg-emerald-800">
                            Cetak PDF Form Closing
                        </a>
                    @endif
                @endcan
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

        <!-- RINGKASAN DATA DOKUMEN (READ-ONLY & MODE REVISI) -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Kolom Kiri (2/3): Bagian A s/d F -->
            <div class="space-y-6 lg:col-span-2">

                <!-- 1. KARTU BAGIAN A: KELUHAN CUSTOMER & DAFTAR PRODUK (SALES ADMIN) -->
                <div class="space-y-4 rounded-xl border border-gray-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900"
                    x-data="{
                        editSales: false,
                        items: {{ Js::from($complaint->items->map(fn($i) => ['product_type' => $i->product_type, 'qty' => $i->qty, 'unit' => $i->unit])) }}
                    }">

                    <div class="flex items-center justify-between border-b pb-2">
                        <h2 class="font-bold text-gray-900 dark:text-white">A. Keluhan Customer &amp; Daftar Produk</h2>
                        @if ($complaint->workflow_status !== 'closed' && auth()->user()->canAccess('complaints.revise_sales'))
                            <button type="button" @click="editSales = !editSales"
                                class="rounded-md border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700 hover:bg-indigo-100 dark:border-indigo-800 dark:bg-indigo-950 dark:text-indigo-300">
                                <span x-text="editSales ? 'Batal Revisi' : 'Revisi Data Sales'"></span>
                            </button>
                        @endif
                    </div>

                    <!-- Mode Baca Sales -->
                    <div x-show="!editSales" class="space-y-4">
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
                                @if ($complaint->customerComplaints->isNotEmpty())
                                    <ol class="mt-2 space-y-3">
                                        @foreach ($complaint->customerComplaints as $idx => $entry)
                                            <li class="rounded-lg border border-gray-200 bg-white p-3 dark:border-zinc-700 dark:bg-zinc-900">
                                                <div class="font-semibold text-gray-900 dark:text-white">
                                                    {{ $idx + 1 }}. {{ $entry->title }}
                                                </div>
                                                @if ($entry->image_path)
                                                    <div class="my-2">
                                                        <a href="{{ asset('storage/' . $entry->image_path) }}" target="_blank">
                                                            <img src="{{ asset('storage/' . $entry->image_path) }}"
                                                                alt="{{ $entry->title }}"
                                                                class="max-h-64 rounded-lg border border-gray-200 bg-white object-contain dark:border-zinc-700">
                                                        </a>
                                                    </div>
                                                @endif
                                                @if ($entry->description)
                                                    <p class="mt-1 whitespace-pre-line text-gray-700 dark:text-gray-300">{{ $entry->description }}</p>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ol>
                                @else
                                    <p class="mt-1 whitespace-pre-line text-gray-900 dark:text-white">
                                        {{ $complaint->customer_complaint_desc }}</p>
                                @endif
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
                                <span class="text-xs font-semibold uppercase text-gray-500">Lampiran Bukti &amp; Hasil
                                    Uji Lab:</span>
                                <div class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-4">
                                    @foreach ($complaint->attachments as $att)
                                        @php
                                            $isPdf = \Illuminate\Support\Str::endsWith(
                                                strtolower($att->file_path),
                                                '.pdf',
                                            );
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
                                                    alt="Lampiran {{ $att->stage }}"
                                                    class="h-24 w-full object-cover">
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

                    <!-- Mode Revisi Sales -->
                    @if ($complaint->workflow_status !== 'closed' && auth()->user()->canAccess('complaints.revise_sales'))
                        <form x-show="editSales" x-cloak method="POST"
                            action="{{ route('complaints.revise.sales', $complaint) }}" enctype="multipart/form-data"
                            class="space-y-4 rounded-lg border border-indigo-200 bg-indigo-50/40 p-4 dark:border-indigo-900 dark:bg-zinc-800/60">
                            @csrf
                            @method('PUT')

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-xs font-semibold">Nama Customer *</label>
                                    <input type="text" name="customer_name" value="{{ $complaint->customer_name }}"
                                        required class="w-full text-sm">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold">Nama Project</label>
                                    <input type="text" name="project_name" value="{{ $complaint->project_name }}"
                                        class="w-full text-sm">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold">No. PO</label>
                                    <input type="text" name="po_number" value="{{ $complaint->po_number }}"
                                        class="w-full text-sm">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold">No. SO</label>
                                    <input type="text" name="so_number" value="{{ $complaint->so_number }}"
                                        class="w-full text-sm">
                                </div>
                            </div>

                            <!-- Edit Baris Produk -->
                            <div class="space-y-2">
                                <div class="flex items-center justify-between">
                                    <label class="text-xs font-semibold">Daftar Produk Terdampak *</label>
                                    <button type="button"
                                        @click="items.push({ product_type: '', qty: 1, unit: 'PANEL' })"
                                        class="text-xs font-medium text-indigo-600 hover:underline">+ Tambah
                                        Baris</button>
                                </div>
                                <template x-for="(item, index) in items" :key="index">
                                    <div class="grid grid-cols-12 gap-2">
                                        <input type="text" :name="`items[${index}][product_type]`"
                                            x-model="item.product_type" required placeholder="Type Product"
                                            class="col-span-6 text-xs">
                                        <input type="number" step="0.01" :name="`items[${index}][qty]`"
                                            x-model="item.qty" required placeholder="Qty" class="col-span-3 text-xs">
                                        <div class="col-span-3 flex gap-1">
                                            <input type="text" :name="`items[${index}][unit]`" x-model="item.unit"
                                                required placeholder="Satuan" class="w-full text-xs">
                                            <button type="button" x-show="items.length > 1"
                                                @click="items.splice(index, 1)"
                                                class="rounded bg-rose-100 px-2 text-xs text-rose-700 hover:bg-rose-200">&times;</button>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <div class="space-y-3" x-data="{
                                reviseComplaints: @js(
                                    $complaint->customerComplaints->isNotEmpty()
                                        ? $complaint->customerComplaints->map(fn ($c) => [
                                            'title' => $c->title,
                                            'description' => $c->description ?? '',
                                            'existing_image' => $c->image_path ?? '',
                                            'image_url' => $c->image_path ? asset('storage/' . $c->image_path) : '',
                                            'remove_image' => false,
                                        ])->values()->all()
                                        : [[
                                            'title' => $complaint->customer_complaint_desc ? 'Keluhan Customer' : '',
                                            'description' => $complaint->customer_complaint_desc ?? '',
                                            'existing_image' => '',
                                            'image_url' => '',
                                            'remove_image' => false,
                                        ]]
                                ),
                                addReviseComplaint() {
                                    this.reviseComplaints.push({ title: '', description: '', existing_image: '', image_url: '', remove_image: false });
                                },
                                removeReviseComplaint(index) {
                                    if (this.reviseComplaints.length > 1) this.reviseComplaints.splice(index, 1);
                                }
                            }">
                                <div class="flex items-center justify-between">
                                    <label class="block text-xs font-semibold">Uraian Keluhan Customer *</label>
                                    <button type="button" @click="addReviseComplaint()"
                                        class="cursor-pointer rounded-md border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                                        + Tambah Keluhan
                                    </button>
                                </div>

                                <template x-for="(entry, index) in reviseComplaints" :key="index">
                                    <div class="space-y-2.5 rounded-lg border border-indigo-200 bg-white p-3 dark:border-zinc-700 dark:bg-zinc-900">
                                        <div class="flex items-center justify-between">
                                            <span class="text-xs font-bold text-gray-700 dark:text-gray-200" x-text="`Keluhan #${index + 1}`"></span>
                                            <button type="button" @click="removeReviseComplaint(index)" x-show="reviseComplaints.length > 1"
                                                class="cursor-pointer text-xs font-semibold text-rose-600 hover:underline">
                                                Hapus Keluhan
                                            </button>
                                        </div>

                                        <div>
                                            <label class="mb-1 block text-[11px] font-semibold">Judul Keluhan *</label>
                                            <input type="text" :name="`customer_complaints[${index}][title]`" x-model="entry.title" required
                                                placeholder="Contoh: Kawat las lepas pada panel mesh"
                                                class="w-full rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                                        </div>

                                        <div>
                                            <label class="mb-1 block text-[11px] font-semibold">Gambar Keluhan (Opsional - JPG/PNG/WEBP, Maks. 5MB)</label>
                                            <input type="hidden" :name="`customer_complaints[${index}][existing_image]`" :value="entry.existing_image">
                                            <template x-if="entry.image_url">
                                                <div class="mb-2 flex items-center justify-between gap-2 rounded border border-gray-200 bg-gray-50 p-2 dark:border-zinc-700 dark:bg-zinc-800">
                                                    <img :src="entry.image_url" class="h-14 w-auto rounded object-contain">
                                                    <label class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-medium text-rose-600">
                                                        <input type="checkbox" :name="`customer_complaints[${index}][remove_image]`" value="1" x-model="entry.remove_image" class="rounded text-rose-600">
                                                        Hapus gambar
                                                    </label>
                                                </div>
                                            </template>
                                            <input type="file" :name="`customer_complaints[${index}][image]`" accept="image/jpeg,image/png,image/webp"
                                                class="block w-full text-xs text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100 dark:text-gray-300">
                                        </div>

                                        <div>
                                            <label class="mb-1 block text-[11px] font-semibold">Deskripsi Keluhan</label>
                                            <textarea :name="`customer_complaints[${index}][description]`" x-model="entry.description" rows="2"
                                                placeholder="Uraikan detail keluhan customer..."
                                                class="w-full rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-800"></textarea>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-semibold">Hal yang Diminta Customer</label>
                                <textarea name="customer_request" rows="2" class="w-full text-sm">{{ $complaint->customer_request }}</textarea>
                            </div>

                            <!-- Kelola Lampiran Sales Eksisting -->
                            @php
                                $salesAttachments = $complaint->attachments->where('stage', 'customer_evidence');
                            @endphp
                            @if ($salesAttachments->count())
                                <div class="space-y-2">
                                    <label class="block text-xs font-semibold">Lampiran Sales Saat Ini (Centang untuk
                                        menghapus):</label>
                                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                                        @foreach ($salesAttachments as $att)
                                            <label
                                                class="flex cursor-pointer items-center justify-between gap-2 rounded-lg border border-gray-200 bg-white p-2 text-xs hover:border-rose-300 dark:border-zinc-700 dark:bg-zinc-900">
                                                <a href="{{ asset('storage/' . $att->file_path) }}" target="_blank"
                                                    @click.stop
                                                    class="truncate text-indigo-600 hover:underline dark:text-indigo-400">
                                                    {{ basename($att->file_path) }}
                                                </a>
                                                <span
                                                    class="inline-flex shrink-0 items-center gap-1 font-medium text-rose-600">
                                                    <input type="checkbox" name="delete_attachments[]"
                                                        value="{{ $att->id }}" class="rounded text-rose-600">
                                                    Hapus
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            <div>
                                <label class="mb-1 block text-xs font-semibold">Tambah Lampiran Susulan (Opsional -
                                    Foto/PDF)</label>
                                <input type="file" name="evidences[]" multiple
                                    accept="image/jpeg,image/png,image/webp,application/pdf" class="text-xs">
                            </div>

                            <div class="flex justify-end gap-2">
                                <button type="button" @click="editSales = false"
                                    class="rounded-lg border px-3 py-1.5 text-xs">Batal</button>
                                <button type="submit"
                                    class="rounded-lg bg-indigo-600 px-4 py-1.5 text-xs font-medium text-white hover:bg-indigo-700">
                                    Simpan Revisi Sales
                                </button>
                            </div>
                        </form>
                    @endif
                </div>

                <!-- 2. KARTU HASIL INVESTIGASI QC & PPIC (BAGIAN B - E) -->
                @if ($complaint->decision_status !== 'pending')
                    <div class="space-y-4 rounded-xl border border-gray-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900"
                        x-data="{ editQc: false, decision: '{{ $complaint->decision_status }}' }">

                        <div class="flex items-center justify-between border-b pb-2">
                            <h2 class="font-bold text-gray-900 dark:text-white">Hasil Investigasi QC &amp; PPIC</h2>
                            @if ($complaint->workflow_status !== 'closed' && auth()->user()->canAccess('complaints.revise_qc'))
                                <button type="button" @click="editQc = !editQc"
                                    class="rounded-md border border-amber-300 bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-800 hover:bg-amber-100 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-300">
                                    <span x-text="editQc ? 'Batal Revisi' : 'Revisi Hasil QC/PPIC'"></span>
                                </button>
                            @endif
                        </div>

                        <!-- Mode Baca QC/PPIC -->
                        <div x-show="!editQc" class="space-y-4">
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
                                @if ($complaint->picDepartment)
                                    <span class="ml-2 text-xs font-semibold text-gray-500">Departemen PIC:</span>
                                    <span
                                        class="rounded bg-indigo-100 px-2 py-0.5 text-xs font-medium text-indigo-800">{{ $complaint->picDepartment->name }}</span>
                                @endif
                            </div>

                            @if ($complaint->decision_status === 'ditolak')
                                <div class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800">
                                    <strong>Alasan Penolakan Keluhan:</strong> {{ $complaint->rejection_reason }}
                                </div>
                            @else
                                <div class="space-y-3 text-sm">
                                    <div>
                                        <strong class="text-gray-700 dark:text-gray-300">B. Fakta (Root Cause):</strong>
                                        @if ($complaint->rootCauseFacts->isNotEmpty())
                                            <ol class="mt-2 space-y-4">
                                                @foreach ($complaint->rootCauseFacts as $idx => $fact)
                                                    <li class="rounded-lg border border-gray-200 bg-gray-50/60 p-3 dark:border-zinc-700 dark:bg-zinc-800/40">
                                                        <div class="font-semibold text-gray-900 dark:text-white">
                                                            {{ $idx + 1 }}. {{ $fact->title }}
                                                        </div>
                                                        @if ($fact->image_path)
                                                            <div class="my-2">
                                                                <a href="{{ asset('storage/' . $fact->image_path) }}" target="_blank">
                                                                    <img src="{{ asset('storage/' . $fact->image_path) }}"
                                                                        alt="{{ $fact->title }}"
                                                                        class="max-h-64 rounded-lg border border-gray-200 bg-white object-contain dark:border-zinc-700">
                                                                </a>
                                                            </div>
                                                        @endif
                                                        @if ($fact->description)
                                                            <p class="mt-1 whitespace-pre-line text-gray-700 dark:text-gray-300">{{ $fact->description }}</p>
                                                        @endif
                                                    </li>
                                                @endforeach
                                            </ol>
                                        @else
                                            <p class="mt-1 whitespace-pre-line">{{ $complaint->root_cause_fact }}</p>
                                        @endif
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

                        <!-- Mode Revisi QC/PPIC -->
                        @if ($complaint->workflow_status !== 'closed' && auth()->user()->canAccess('complaints.revise_qc'))
                            <form x-show="editQc" x-cloak method="POST"
                                action="{{ route('complaints.revise.qc', $complaint) }}"
                                enctype="multipart/form-data"
                                class="space-y-4 rounded-lg border border-amber-200 bg-amber-50/40 p-4 dark:border-amber-900 dark:bg-zinc-800/60">
                                @csrf
                                @method('PUT')

                                @php
                                    $selectedCats = $complaint->categories->pluck('id')->toArray();
                                    $selectedProbs = $complaint->problemFactors->pluck('id')->toArray();
                                @endphp

                                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                    <div>
                                        <label class="mb-1.5 block text-xs font-semibold">Kategori Keluhan *</label>
                                        <div class="flex flex-wrap gap-2">
                                            @foreach ($categories as $cat)
                                                <label
                                                    class="inline-flex items-center gap-1.5 rounded border bg-white px-2.5 py-1 text-xs dark:bg-zinc-900">
                                                    <input type="checkbox" name="category_ids[]"
                                                        value="{{ $cat->id }}" @checked(in_array($cat->id, $selectedCats))>
                                                    <span>{{ $cat->name }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-xs font-semibold">Faktor Problem (4M) *</label>
                                        <div class="flex flex-wrap gap-2">
                                            @foreach ($problemFactors as $prob)
                                                <label
                                                    class="inline-flex items-center gap-1.5 rounded border bg-white px-2.5 py-1 text-xs dark:bg-zinc-900">
                                                    <input type="checkbox" name="problem_ids[]"
                                                        value="{{ $prob->id }}" @checked(in_array($prob->id, $selectedProbs))>
                                                    <span>{{ $prob->name }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>

                                <div>
                                    <label for="revise_pic_department_id" class="mb-1.5 block text-xs font-semibold">Departemen PIC Keluhan *</label>
                                    <select id="revise_pic_department_id" name="pic_department_id" required
                                        class="w-full rounded-lg border-gray-300 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-900">
                                        <option value="">-- Pilih Departemen PIC --</option>
                                        @foreach ($departments as $dept)
                                            <option value="{{ $dept->id }}" @selected(old('pic_department_id', $complaint->pic_department_id) == $dept->id)>
                                                {{ $dept->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('pic_department_id')
                                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="flex gap-4 text-xs font-medium">
                                    <label class="inline-flex items-center gap-1.5 text-emerald-700">
                                        <input type="radio" name="decision_status" value="diterima"
                                            x-model="decision">
                                        Diterima
                                    </label>
                                    <label class="inline-flex items-center gap-1.5 text-rose-700">
                                        <input type="radio" name="decision_status" value="ditolak"
                                            x-model="decision">
                                        Ditolak
                                    </label>
                                </div>

                                <div x-show="decision === 'ditolak'">
                                    <label class="mb-1 block text-xs font-semibold text-rose-700">Alasan Penolakan
                                        *</label>
                                    <textarea name="rejection_reason" rows="2" class="w-full text-sm">{{ $complaint->rejection_reason }}</textarea>
                                </div>

                                <div x-show="decision === 'diterima'" class="space-y-3"
                                    x-data="{
                                        reviseFacts: @js(
                                            $complaint->rootCauseFacts->isNotEmpty()
                                                ? $complaint->rootCauseFacts->map(fn ($f) => [
                                                    'title' => $f->title,
                                                    'description' => $f->description ?? '',
                                                    'existing_image' => $f->image_path ?? '',
                                                    'image_url' => $f->image_path ? asset('storage/' . $f->image_path) : '',
                                                    'remove_image' => false,
                                                ])->values()->all()
                                                : [[
                                                    'title' => $complaint->root_cause_fact ? 'Temuan Root Cause' : '',
                                                    'description' => $complaint->root_cause_fact ?? '',
                                                    'existing_image' => '',
                                                    'image_url' => '',
                                                    'remove_image' => false,
                                                ]]
                                        ),
                                        addReviseFact() {
                                            this.reviseFacts.push({ title: '', description: '', existing_image: '', image_url: '', remove_image: false });
                                        },
                                        removeReviseFact(index) {
                                            if (this.reviseFacts.length > 1) this.reviseFacts.splice(index, 1);
                                        }
                                    }">
                                    <div class="space-y-3">
                                        <div class="flex items-center justify-between">
                                            <label class="block text-xs font-semibold">B. Fakta (Root Cause) *</label>
                                            <button type="button" @click="addReviseFact()"
                                                class="cursor-pointer rounded-md border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                                                + Tambah Fakta
                                            </button>
                                        </div>

                                        <template x-for="(fact, index) in reviseFacts" :key="index">
                                            <div class="space-y-2.5 rounded-lg border border-amber-200 bg-white p-3 dark:border-zinc-700 dark:bg-zinc-900">
                                                <div class="flex items-center justify-between">
                                                    <span class="text-xs font-bold text-gray-700 dark:text-gray-200" x-text="`Fakta #${index + 1}`"></span>
                                                    <button type="button" @click="removeReviseFact(index)" x-show="reviseFacts.length > 1"
                                                        class="cursor-pointer text-xs font-semibold text-rose-600 hover:underline">
                                                        Hapus Fakta
                                                    </button>
                                                </div>

                                                <div>
                                                    <label class="mb-1 block text-[11px] font-semibold">Judul Fakta *</label>
                                                    <input type="text" :name="`root_cause_facts[${index}][title]`" x-model="fact.title"
                                                        placeholder="Contoh: Jarak lubang yang tidak seragam"
                                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                                                </div>

                                                <div>
                                                    <label class="mb-1 block text-[11px] font-semibold">Gambar Fakta (Opsional - JPG/PNG/WEBP, Maks. 5MB)</label>
                                                    <input type="hidden" :name="`root_cause_facts[${index}][existing_image]`" :value="fact.existing_image">
                                                    <template x-if="fact.image_url">
                                                        <div class="mb-2 flex items-center justify-between gap-2 rounded border border-gray-200 bg-gray-50 p-2 dark:border-zinc-700 dark:bg-zinc-800">
                                                            <img :src="fact.image_url" class="h-14 w-auto rounded object-contain">
                                                            <label class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-medium text-rose-600">
                                                                <input type="checkbox" :name="`root_cause_facts[${index}][remove_image]`" value="1" x-model="fact.remove_image" class="rounded text-rose-600">
                                                                Hapus gambar
                                                            </label>
                                                        </div>
                                                    </template>
                                                    <input type="file" :name="`root_cause_facts[${index}][image]`" accept="image/jpeg,image/png,image/webp"
                                                        class="block w-full text-xs text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100 dark:text-gray-300">
                                                </div>

                                                <div>
                                                    <label class="mb-1 block text-[11px] font-semibold">Deskripsi Fakta</label>
                                                    <textarea :name="`root_cause_facts[${index}][description]`" x-model="fact.description" rows="2"
                                                        placeholder="Uraikan temuan fakta lapangan & akar masalah..."
                                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-800"></textarea>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-semibold">C. Kesimpulan *</label>
                                        <textarea name="conclusion" rows="2" class="w-full text-sm">{{ $complaint->conclusion }}</textarea>
                                    </div>
                                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                                        <div>
                                            <label class="mb-1 block text-xs font-semibold">D. Action Plan *</label>
                                            <textarea name="action_plan" rows="2" class="w-full text-sm">{{ $complaint->action_plan }}</textarea>
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-xs font-semibold">E. Improvement *</label>
                                            <textarea name="improvement_plan" rows="2" class="w-full text-sm">{{ $complaint->improvement_plan }}</textarea>
                                        </div>
                                    </div>
                                    <!-- Kelola Lampiran QC Eksisting -->
                                    @php
                                        $qcAttachments = $complaint->attachments->where('stage', 'qc_investigation');
                                    @endphp
                                    @if ($qcAttachments->count())
                                        <div class="space-y-2">
                                            <label class="block text-xs font-semibold">Lampiran QC / Hasil Uji Lab Saat
                                                Ini
                                                (Centang untuk menghapus):</label>
                                            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                                                @foreach ($qcAttachments as $att)
                                                    <label
                                                        class="flex cursor-pointer items-center justify-between gap-2 rounded-lg border border-gray-200 bg-white p-2 text-xs hover:border-rose-300 dark:border-zinc-700 dark:bg-zinc-900">
                                                        <a href="{{ asset('storage/' . $att->file_path) }}"
                                                            target="_blank" @click.stop
                                                            class="truncate text-indigo-600 hover:underline dark:text-indigo-400">
                                                            {{ basename($att->file_path) }}
                                                        </a>
                                                        <span
                                                            class="inline-flex shrink-0 items-center gap-1 font-medium text-rose-600">
                                                            <input type="checkbox" name="delete_attachments[]"
                                                                value="{{ $att->id }}"
                                                                class="rounded text-rose-600">
                                                            Hapus
                                                        </span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    <div>
                                        <label class="mb-1 block text-xs font-semibold">Tambah Lampiran / Hasil Uji Lab
                                            Susulan (Foto/PDF)</label>
                                        <input type="file" name="qc_evidences[]" multiple
                                            accept="image/jpeg,image/png,image/webp,application/pdf" class="text-xs">
                                    </div>
                                </div>

                                <div class="flex justify-end gap-2">
                                    <button type="button" @click="editQc = false"
                                        class="rounded-lg border px-3 py-1.5 text-xs">Batal</button>
                                    <button type="submit"
                                        class="rounded-lg bg-amber-600 px-4 py-1.5 text-xs font-medium text-white hover:bg-amber-700">
                                        Simpan Revisi QC/PPIC
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>
                @endif

                <!-- 3. KARTU BAGIAN F: FINANCIAL CHECK (FINANCE) -->
                @if ($complaint->invoice_number)
                    <div class="space-y-2 rounded-xl border border-gray-200 bg-white p-5 text-sm dark:border-zinc-800 dark:bg-zinc-900"
                        x-data="{ editFinance: false }">

                        <div class="flex items-center justify-between border-b pb-2">
                            <h2 class="font-bold text-gray-900 dark:text-white">F. Financial Check</h2>
                            @if ($complaint->workflow_status !== 'closed' && auth()->user()->canAccess('complaints.finance'))
                                <button type="button" @click="editFinance = !editFinance"
                                    class="rounded-md border border-emerald-300 bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-800 hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                                    <span x-text="editFinance ? 'Batal Revisi' : 'Revisi Data Finance'"></span>
                                </button>
                            @endif
                        </div>

                        <!-- Mode Baca Finance -->
                        <div x-show="!editFinance">
                            <div class="grid grid-cols-2 gap-3 pt-2 sm:grid-cols-3">
                                <div><span class="block text-xs text-gray-500">No.
                                        Invoice</span><strong>{{ $complaint->invoice_number }}</strong></div>
                                <div><span class="block text-xs text-gray-500">Nilai Pembayaran</span><strong>Rp
                                        {{ number_format($complaint->payment_amount, 0, ',', '.') }}</strong></div>
                                <div><span class="block text-xs text-gray-500">Tanggal
                                        Bayar</span><strong>{{ $complaint->payment_date?->format('d M Y') ?? '-' }}</strong>
                                </div>
                            </div>
                            <p class="pt-2 text-xs text-gray-600">Catatan Finance:
                                {{ $complaint->finance_notes ?? '-' }}</p>
                        </div>

                        <!-- Mode Revisi Finance -->
                        @if ($complaint->workflow_status !== 'closed' && auth()->user()->canAccess('complaints.finance'))
                            <form x-show="editFinance" x-cloak method="POST"
                                action="{{ route('complaints.revise.finance', $complaint) }}"
                                class="mt-3 grid grid-cols-1 gap-3 rounded-lg border border-emerald-200 bg-emerald-50/40 p-4 md:grid-cols-2 dark:border-emerald-900 dark:bg-zinc-800/60">
                                @csrf
                                @method('PUT')
                                <div>
                                    <label class="mb-1 block text-xs font-semibold">No. Invoice *</label>
                                    <input type="text" name="invoice_number"
                                        value="{{ $complaint->invoice_number }}" required class="w-full text-sm">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold">Nilai Pembayaran Customer (Rp)
                                        *</label>
                                    <input type="number" name="payment_amount"
                                        value="{{ $complaint->payment_amount }}" required class="w-full text-sm">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold">Tanggal Pembayaran</label>
                                    <input type="date" name="payment_date"
                                        value="{{ optional($complaint->payment_date)->format('Y-m-d') }}"
                                        class="w-full text-sm">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold">Estimasi Biaya Penyelesaian
                                        (Rp)</label>
                                    <input type="number" name="resolution_cost"
                                        value="{{ $complaint->resolution_cost ?? 0 }}" class="w-full text-sm">
                                </div>
                                <div class="md:col-span-2">
                                    <label class="mb-1 block text-xs font-semibold">Catatan Finance</label>
                                    <textarea name="finance_notes" rows="2" class="w-full text-sm">{{ $complaint->finance_notes }}</textarea>
                                </div>
                                <div class="flex justify-end gap-2 md:col-span-2">
                                    <button type="button" @click="editFinance = false"
                                        class="rounded-lg border px-3 py-1.5 text-xs">Batal</button>
                                    <button type="submit"
                                        class="rounded-lg bg-emerald-600 px-4 py-1.5 text-xs font-medium text-white hover:bg-emerald-700">
                                        Simpan Revisi Finance
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>
                @endif
            </div>

            <!-- Kolom Kanan (1/3): Status Approval Berjenjang (Timeline) -->
            <div class="space-y-6">
                <div
                    class="shadow-xs space-y-5 rounded-xl border border-gray-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                    <div class="flex items-center justify-between border-b border-gray-200 pb-3 dark:border-zinc-800">
                        <h2 class="font-bold text-gray-900 dark:text-white">Otorisasi &amp; Approval</h2>
                        @if ($complaint->approvals->count())
                            @php
                                $approvedCount = $complaint->approvals->where('status', 'approved')->count();
                                $totalApprovals = $complaint->approvals->count();
                            @endphp
                            <span
                                class="rounded-full bg-gray-100 px-2.5 py-0.5 text-[11px] font-semibold text-gray-700 dark:bg-zinc-800 dark:text-gray-300">
                                {{ $approvedCount }}/{{ $totalApprovals }} Selesai
                            </span>
                        @endif
                    </div>

                    @forelse($complaint->approvals->groupBy('document_type') as $docType => $list)
                        <div class="space-y-3">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-[#800000] dark:text-rose-400">
                                {{ $docType === 'form_complain' ? '1. Form Customer Complain' : '2. Form Closing Complain' }}
                            </h3>

                            <!-- Vertical Timeline -->
                            <ol class="relative ms-3 border-s-2 border-gray-200 dark:border-zinc-700">
                                @foreach ($list as $app)
                                    @php
                                        $isApproved = $app->status === 'approved';
                                    @endphp

                                    <li class="mb-6 ms-6 last:mb-1">
                                        <!-- Bulatan Indikator Timeline -->
                                        @if ($isApproved)
                                            <span
                                                class="absolute -start-[13px] flex h-6 w-6 items-center justify-center rounded-full bg-emerald-600 text-white ring-4 ring-white dark:ring-zinc-900">
                                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24"
                                                    stroke-width="2.5" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="m4.5 12.75 6 6 9-13.5" />
                                                </svg>
                                            </span>
                                        @else
                                            <span
                                                class="absolute -start-[13px] flex h-6 w-6 items-center justify-center rounded-full border-2 border-amber-500 bg-amber-50 ring-4 ring-white dark:bg-zinc-900 dark:ring-zinc-900">
                                                <span class="h-2 w-2 animate-pulse rounded-full bg-amber-500"></span>
                                            </span>
                                        @endif

                                        <!-- Konten Step -->
                                        <div
                                            class="{{ $isApproved ? 'border-emerald-200/80 bg-emerald-50/40 dark:border-emerald-900/50 dark:bg-emerald-950/20' : 'border-gray-200 bg-gray-50/70 dark:border-zinc-800 dark:bg-zinc-800/40' }} rounded-lg border p-3">
                                            <div class="flex items-start justify-between gap-2">
                                                <div>
                                                    <div class="text-xs font-bold text-gray-900 dark:text-white">
                                                        {{ $app->role_label }}
                                                    </div>

                                                    @if ($isApproved)
                                                        <div
                                                            class="mt-1 flex items-center gap-1 text-[11px] font-medium text-emerald-700 dark:text-emerald-400">
                                                            <svg class="h-3 w-3 shrink-0" fill="none"
                                                                viewBox="0 0 24 24" stroke-width="2"
                                                                stroke="currentColor">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                                                            </svg>
                                                            <span>{{ $app->approved_at?->format('d M Y, H:i') ?? '-' }}</span>
                                                        </div>
                                                        <div
                                                            class="mt-0.5 text-[11px] text-gray-600 dark:text-gray-400">
                                                            Oleh: <strong
                                                                class="font-semibold text-gray-800 dark:text-gray-200">{{ $app->user?->name ?? '-' }}</strong>
                                                        </div>
                                                        @if ($app->notes)
                                                            <p
                                                                class="mt-1.5 rounded border border-emerald-200/60 bg-white/80 px-2 py-1 text-[11px] italic text-gray-600 dark:border-zinc-700 dark:bg-zinc-900 dark:text-gray-300">
                                                                "{{ $app->notes }}"
                                                            </p>
                                                        @endif
                                                    @else
                                                        <div
                                                            class="mt-1 text-[11px] font-medium text-amber-600 dark:text-amber-400">
                                                            Menunggu Tanda Tangan
                                                        </div>
                                                    @endif
                                                </div>

                                                @if (!$isApproved && auth()->user()->canAccess('complaints.approve'))
                                                    <form method="POST"
                                                        action="{{ route('complaints.approve', [$complaint, $app]) }}"
                                                        onsubmit="return confirm('Setujui dokumen sebagai {{ $app->role_label }}?')">
                                                        @csrf
                                                        <button type="submit"
                                                            class="shadow-2xs shrink-0 rounded-md bg-emerald-600 px-2.5 py-1 text-[11px] font-semibold text-white transition hover:bg-emerald-700">
                                                            Approve
                                                        </button>
                                                    </form>
                                                @elseif ($isApproved && auth()->user()->canAccess('complaints.approve'))
                                                    <form method="POST"
                                                        action="{{ route('complaints.unapprove', [$complaint, $app]) }}"
                                                        onsubmit="return confirm('Batalkan approval ({{ $app->role_label }})? Status dokumen akan dibuka kembali agar dapat direvisi/diedit.')">
                                                        @csrf
                                                        <button type="submit"
                                                            class="shrink-0 cursor-pointer rounded-md border border-rose-300 bg-rose-50 px-2.5 py-1 text-[11px] font-semibold text-rose-700 transition hover:bg-rose-100 dark:border-rose-800 dark:bg-rose-950/60 dark:text-rose-300 dark:hover:bg-rose-900/60">
                                                            Unapprove
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </div>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    @empty
                        <div
                            class="rounded-lg border border-dashed border-gray-300 p-4 text-center text-xs text-gray-500 dark:border-zinc-700">
                            Slot approval akan muncul otomatis setelah verifikasi Finance selesai.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- =================================================================== -->
        <!-- PANEL KERJA INTERAKTIF SESUAI HAK AKSES MODUL & STATUS WORKFLOW     -->
        <!-- =================================================================== -->

        <!-- 1. PANEL QC & PPIC (Status: waiting_qc_ppic) -->
        @if ($complaint->workflow_status === 'waiting_qc_ppic' && auth()->user()->canAccess('complaints.revise_qc'))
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

                    <!-- Departemen PIC Keluhan -->
                    <div>
                        <label for="pic_department_id" class="mb-2 block text-sm font-semibold">Departemen PIC Keluhan *</label>
                        <select id="pic_department_id" name="pic_department_id" required
                            class="w-full rounded-lg border-gray-300 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-800">
                            <option value="">-- Pilih Departemen PIC --</option>
                            @foreach ($departments as $dept)
                                <option value="{{ $dept->id }}" @selected(old('pic_department_id', $complaint->pic_department_id) == $dept->id)>
                                    {{ $dept->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('pic_department_id')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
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
                    <div x-show="decision === 'diterima'" class="space-y-4"
                        x-data="{
                            facts: [{ title: '', description: '' }],
                            addFact() { this.facts.push({ title: '', description: '' }); },
                            removeFact(index) { if (this.facts.length > 1) this.facts.splice(index, 1); }
                        }">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <label class="block text-sm font-semibold">B. Fakta (Root Cause) *</label>
                                <button type="button" @click="addFact()"
                                    class="cursor-pointer rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                                    + Tambah Fakta
                                </button>
                            </div>

                            <template x-for="(fact, index) in facts" :key="index">
                                <div class="space-y-3 rounded-lg border border-amber-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-800">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-bold uppercase tracking-wide text-gray-700 dark:text-gray-200"
                                            x-text="`Fakta #${index + 1}`"></span>
                                        <button type="button" @click="removeFact(index)" x-show="facts.length > 1"
                                            class="cursor-pointer text-xs font-semibold text-rose-600 hover:underline">
                                            Hapus Fakta
                                        </button>
                                    </div>

                                    <div>
                                        <label class="mb-1 block text-xs font-medium">Judul Fakta *</label>
                                        <input type="text" :name="`root_cause_facts[${index}][title]`" x-model="fact.title"
                                            placeholder="Contoh: Jarak lubang yang tidak seragam"
                                            class="w-full rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-900">
                                    </div>

                                    <div>
                                        <label class="mb-1 block text-xs font-medium">Gambar Fakta (Opsional - JPG/PNG/WEBP, Maks. 5MB)</label>
                                        <input type="file" :name="`root_cause_facts[${index}][image]`"
                                            accept="image/jpeg,image/png,image/webp"
                                            class="block w-full text-xs text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100 dark:text-gray-300">
                                    </div>

                                    <div>
                                        <label class="mb-1 block text-xs font-medium">Deskripsi Fakta</label>
                                        <textarea :name="`root_cause_facts[${index}][description]`" x-model="fact.description" rows="3"
                                            placeholder="Uraikan temuan fakta lapangan & akar masalah..."
                                            class="w-full rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-900"></textarea>
                                    </div>
                                </div>
                            </template>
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
        @if ($complaint->workflow_status === 'waiting_finance' && auth()->user()->canAccess('complaints.finance'))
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

        <!-- 3. PANEL CLOSING COMPLAIN (Status: in_progress_closing / rejected) -->
        @if (in_array($complaint->workflow_status, ['in_progress_closing', 'rejected']) && auth()->user()->canAccess('complaints.revise_qc'))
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
