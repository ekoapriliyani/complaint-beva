<x-layouts::app :title="'Edit Complain ' . $complaint->complaint_number">
    <div class="mx-auto max-w-5xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">

        <!-- Header -->
        <div
            class="flex flex-col gap-3 rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between dark:border-zinc-800 dark:bg-zinc-900">
            <div>
                <div class="flex items-center gap-2">
                    <span
                        class="rounded-md bg-[#940707]/10 px-2.5 py-0.5 text-xs font-bold text-[#940707] dark:bg-red-950 dark:text-red-400">
                        {{ $complaint->complaint_number }}
                    </span>
                    <h1 class="text-lg font-bold text-gray-900 dark:text-white">Revisi Data Complain</h1>
                </div>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    Perbarui informasi customer, project, nomor PO, kategori masalah, atau daftar produk.
                </p>
            </div>

            <a href="{{ route('complaints.index') }}" wire:navigate
                class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-zinc-700 dark:bg-zinc-800 dark:text-gray-200 dark:hover:bg-zinc-700">
                &larr; Batal &amp; Kembali
            </a>
        </div>

        @if ($errors->any())
            <div
                class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-800 dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-300">
                <p class="font-bold">Terdapat kesalahan input:</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('complaints.update', $complaint) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- 1. Informasi Customer & Project -->
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <h2
                    class="mb-4 border-b border-gray-100 pb-3 text-sm font-bold text-gray-900 dark:border-zinc-800 dark:text-white">
                    1. Informasi Customer &amp; Project
                </h2>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="customer_name" class="block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            Nama Customer <span class="text-rose-600">*</span>
                        </label>
                        <input id="customer_name" name="customer_name" type="text" required
                            value="{{ old('customer_name', $complaint->customer_name) }}"
                            class="mt-1.5 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs text-gray-900 focus:border-[#940707] focus:outline-none dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
                    </div>

                    <div>
                        <label for="project_name" class="block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            Nama / Kode Project
                        </label>
                        <input id="project_name" name="project_name" type="text"
                            value="{{ old('project_name', $complaint->project_name) }}"
                            class="mt-1.5 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs text-gray-900 focus:border-[#940707] focus:outline-none dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
                    </div>

                    <div>
                        <label for="po_number" class="block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            Nomor PO
                        </label>
                        <input id="po_number" name="po_number" type="text"
                            value="{{ old('po_number', $complaint->po_number) }}"
                            class="mt-1.5 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs text-gray-900 focus:border-[#940707] focus:outline-none dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
                    </div>

                    <div>
                        <label for="complaint_date"
                            class="block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            Tanggal Complain <span class="text-rose-600">*</span>
                        </label>
                        <input id="complaint_date" name="complaint_date" type="date" required
                            value="{{ old('complaint_date', $complaint->complaint_date?->format('Y-m-d')) }}"
                            class="mt-1.5 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs text-gray-900 focus:border-[#940707] focus:outline-none dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
                    </div>

                    @php
                        $descValue =
                            $complaint->description ??
                            ($complaint->complaint_description ??
                                ($complaint->chronology ?? ($complaint->notes ?? '')));
                    @endphp
                    <div class="sm:col-span-2">
                        <label for="description" class="block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            Uraian / Kronologi Keluhan
                        </label>
                        <textarea id="description" name="description" rows="3"
                            class="mt-1.5 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs text-gray-900 focus:border-[#940707] focus:outline-none dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">{{ old('description', $descValue) }}</textarea>
                    </div>
                </div>
            </div>

            <!-- 2. Kategori Keluhan & Faktor Masalah (4M) -->
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div
                    class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                    <h2
                        class="mb-3 border-b border-gray-100 pb-2.5 text-sm font-bold text-gray-900 dark:border-zinc-800 dark:text-white">
                        2. Kategori Keluhan
                    </h2>
                    @php
                        $selectedCategories = old('categories', $complaint->categories->pluck('id')->all());
                    @endphp
                    <div class="grid grid-cols-2 gap-2.5">
                        @foreach ($categories as $category)
                            <label
                                class="flex cursor-pointer items-center gap-2 rounded-lg border border-gray-200 p-2.5 text-xs transition hover:bg-gray-50 dark:border-zinc-800 dark:hover:bg-zinc-800/60">
                                <input type="checkbox" name="categories[]" value="{{ $category->id }}"
                                    @checked(in_array($category->id, $selectedCategories))
                                    class="rounded border-gray-300 text-[#940707] focus:ring-[#940707]">
                                <span class="font-medium text-gray-800 dark:text-gray-200">{{ $category->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div
                    class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                    <h2
                        class="mb-3 border-b border-gray-100 pb-2.5 text-sm font-bold text-gray-900 dark:border-zinc-800 dark:text-white">
                        3. Faktor Masalah (4M)
                    </h2>
                    @php
                        $selectedFactors = old('problem_factors', $complaint->problemFactors->pluck('id')->all());
                    @endphp
                    <div class="grid grid-cols-2 gap-2.5">
                        @foreach ($problemFactors as $factor)
                            <label
                                class="flex cursor-pointer items-center gap-2 rounded-lg border border-gray-200 p-2.5 text-xs transition hover:bg-gray-50 dark:border-zinc-800 dark:hover:bg-zinc-800/60">
                                <input type="checkbox" name="problem_factors[]" value="{{ $factor->id }}"
                                    @checked(in_array($factor->id, $selectedFactors))
                                    class="rounded border-gray-300 text-[#940707] focus:ring-[#940707]">
                                <span class="font-medium text-gray-800 dark:text-gray-200">{{ $factor->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- 3. Rincian Item Produk -->
            @php
                $initialItems = old(
                    'items',
                    $complaint->items
                        ->map(
                            fn($prod) => [
                                'id' => $prod->id,
                                'product_type' => $prod->product_type,
                                'qty' => $prod->qty,
                                'unit' => $prod->unit,
                            ],
                        )
                        ->values()
                        ->all(),
                );
            @endphp

            <div x-data="{
                items: @js($initialItems),
                addItem() {
                    this.items.push({ id: null, product_type: '', qty: 1, unit: 'pcs' });
                },
                removeItem(index) {
                    if (this.items.length > 1) {
                        this.items.splice(index, 1);
                    }
                }
            }"
                class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">

                <div class="mb-4 flex items-center justify-between border-b border-gray-100 pb-3 dark:border-zinc-800">
                    <div>
                        <h2 class="text-sm font-bold text-gray-900 dark:text-white">4. Daftar Produk yang Dikeluhkan
                        </h2>
                        <p class="text-[11px] text-gray-500">Revisi jenis produk, qty, satuan, atau tambah item baru</p>
                    </div>
                    <button type="button" @click="addItem()"
                        class="cursor-pointer rounded-lg bg-gray-900 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-gray-700 dark:bg-zinc-700 dark:hover:bg-zinc-600">
                        + Tambah Produk
                    </button>
                </div>

                <div class="space-y-3">
                    <template x-for="(item, index) in items" :key="index">
                        <div
                            class="grid grid-cols-1 gap-3 rounded-lg border border-gray-200 bg-gray-50/60 p-3.5 sm:grid-cols-12 dark:border-zinc-800 dark:bg-zinc-800/40">
                            <input type="hidden" :name="`items[${index}][id]`" :value="item.id">

                            <div class="sm:col-span-6">
                                <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-400">Jenis /
                                    Nama Produk *</label>
                                <input type="text" :name="`items[${index}][product_type]`"
                                    x-model="item.product_type" required placeholder="Contoh: LINE POST / MESH 20X20"
                                    class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs text-gray-900 focus:border-[#940707] focus:outline-none dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
                            </div>

                            <div class="sm:col-span-3">
                                <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-400">Qty
                                    *</label>
                                <input type="number" step="any" min="0.01" :name="`items[${index}][qty]`"
                                    x-model="item.qty" required
                                    class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs text-gray-900 focus:border-[#940707] focus:outline-none dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
                            </div>

                            <div class="flex items-end gap-2 sm:col-span-3">
                                <div class="flex-1">
                                    <label
                                        class="block text-[11px] font-semibold text-gray-600 dark:text-gray-400">Satuan
                                        *</label>
                                    <input type="text" :name="`items[${index}][unit]`" x-model="item.unit" required
                                        placeholder="pcs / unit / roll"
                                        class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs text-gray-900 focus:border-[#940707] focus:outline-none dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
                                </div>

                                <button type="button" @click="removeItem(index)" x-show="items.length > 1"
                                    title="Hapus baris"
                                    class="cursor-pointer rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-100 dark:border-rose-900/50 dark:bg-rose-950/50 dark:text-rose-400">
                                    &times;
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Submit Bar -->
            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('complaints.index') }}" wire:navigate
                    class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-zinc-700 dark:bg-zinc-800 dark:text-gray-200">
                    Batal
                </a>
                <button type="submit"
                    class="shadow-xs cursor-pointer rounded-lg bg-[#940707] px-5 py-2 text-xs font-semibold text-white transition hover:bg-[#800000]">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</x-layouts::app>
