<x-layouts::app :title="__('Input Keluhan Customer - Sales Admin')">
    <div class="mx-auto max-w-4xl px-4 py-6 sm:px-6 lg:px-8" x-data="{
        items: [{ product_type: '', qty: 1, unit: 'panel' }],
        addItem() { this.items.push({ product_type: '', qty: 1, unit: 'panel' }); },
        removeItem(index) { if (this.items.length > 1) this.items.splice(index, 1); }
    }">

        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Form Customer Complain (Bagian A)</h1>
                <p class="text-sm text-gray-500">Estimasi No. Dokumen: <span
                        class="font-mono font-semibold text-indigo-600">{{ $nextNumber }}</span></p>
            </div>
            <a href="{{ route('complaints.index') }}" class="text-sm text-gray-600 hover:underline">&larr; Kembali</a>
        </div>

        @if ($errors->any())
            <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('complaints.store') }}" enctype="multipart/form-data"
            class="space-y-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            @csrf

            <!-- Tipe Keluhan -->
            <div>
                <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">Tipe Keluhan *</label>
                <div class="flex flex-wrap gap-4">
                    <label
                        class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-zinc-700 dark:bg-zinc-800 dark:text-gray-200 dark:hover:bg-zinc-700">
                        <input type="radio" name="complaint_type" value="reguler" required
                            @checked(old('complaint_type', 'reguler') === 'reguler')
                            class="text-indigo-600 focus:ring-indigo-500">
                        <span>Reguler</span>
                    </label>
                    <label
                        class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-zinc-700 dark:bg-zinc-800 dark:text-gray-200 dark:hover:bg-zinc-700">
                        <input type="radio" name="complaint_type" value="project" required
                            @checked(old('complaint_type') === 'project')
                            class="text-indigo-600 focus:ring-indigo-500">
                        <span>Project</span>
                    </label>
                </div>
            </div>

            <!-- Informasi Header Dokumen -->
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Tanggal Keluhan
                        *</label>
                    <input type="date" name="complaint_date" value="{{ old('complaint_date', date('Y-m-d')) }}"
                        required
                        class="w-full rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Nama Customer
                        *</label>
                    <input type="text" name="customer_name" value="{{ old('customer_name') }}"
                        placeholder="Contoh: PT SUMBER BAJA ADIPERKASA" required
                        class="w-full rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Nama Project</label>
                    <input type="text" name="project_name" value="{{ old('project_name') }}"
                        placeholder="Contoh: RETAIL"
                        class="w-full rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">No. PO</label>
                        <input type="text" name="po_number" value="{{ old('po_number') }}" placeholder="26000293"
                            class="w-full rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">No. SO</label>
                        <input type="text" name="so_number" value="{{ old('so_number') }}" placeholder="01SOB2609068"
                            class="w-full rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                    </div>
                </div>
            </div>

            <hr class="border-gray-200 dark:border-zinc-800">

            <!-- Daftar Item Produk Dinamis -->
            <div>
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-base font-semibold text-gray-900 dark:text-white">Daftar Produk yang Dikeluhkan *
                    </h2>
                    <button type="button" @click="addItem()"
                        class="rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1 text-xs font-medium text-indigo-700 hover:bg-indigo-100">
                        + Tambah Produk
                    </button>
                </div>

                <div class="space-y-3">
                    <template x-for="(item, index) in items" :key="index">
                        <div class="grid grid-cols-12 items-center gap-3 rounded-lg bg-gray-50 p-3 dark:bg-zinc-800/50">
                            <div class="col-span-12 sm:col-span-7">
                                <input type="text" :name="`items[${index}][product_type]`"
                                    x-model="item.product_type"
                                    placeholder="Type Product (ex: Beva Mesh M50x50 D3.5 S1200x2400 mm EP)" required
                                    class="w-full rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                            </div>
                            <div class="col-span-5 sm:col-span-2">
                                <input type="number" :name="`items[${index}][qty]`" x-model="item.qty" min="1"
                                    required
                                    class="w-full rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                            </div>
                            <div class="col-span-5 sm:col-span-2">
                                <input type="text" :name="`items[${index}][unit]`" x-model="item.unit"
                                    placeholder="panel / lembar" required
                                    class="w-full rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                            </div>
                            <div class="col-span-2 text-right sm:col-span-1">
                                <button type="button" @click="removeItem(index)" x-show="items.length > 1"
                                    class="px-2 py-1 text-sm font-bold text-rose-600 hover:text-rose-800">&times;</button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <hr class="border-gray-200 dark:border-zinc-800">

            <!-- Bagian A: Keluhan Customer -->
            <div class="space-y-4" x-data="{
                complaints: [{ title: '', description: '' }],
                addComplaint() { this.complaints.push({ title: '', description: '' }); },
                removeComplaint(index) { if (this.complaints.length > 1) this.complaints.splice(index, 1); }
            }">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold text-gray-900 dark:text-white">A. Keluhan Customer *</h2>
                    <button type="button" @click="addComplaint()"
                        class="cursor-pointer rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1 text-xs font-medium text-indigo-700 hover:bg-indigo-100">
                        + Tambah Keluhan
                    </button>
                </div>

                <div class="space-y-3">
                    <template x-for="(entry, index) in complaints" :key="index">
                        <div class="space-y-3 rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold uppercase tracking-wide text-gray-700 dark:text-gray-200"
                                    x-text="`Keluhan #${index + 1}`"></span>
                                <button type="button" @click="removeComplaint(index)" x-show="complaints.length > 1"
                                    class="cursor-pointer text-xs font-semibold text-rose-600 hover:underline">
                                    Hapus Keluhan
                                </button>
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">Judul Keluhan *</label>
                                <input type="text" :name="`customer_complaints[${index}][title]`" x-model="entry.title" required
                                    placeholder="Contoh: Kawat las lepas pada panel mesh"
                                    class="w-full rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">Gambar Keluhan (Opsional - JPG/PNG/WEBP, Maks. 5MB)</label>
                                <input type="file" :name="`customer_complaints[${index}][image]`"
                                    accept="image/jpeg,image/png,image/webp"
                                    class="block w-full text-xs text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100 dark:text-gray-300">
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">Deskripsi Keluhan</label>
                                <textarea :name="`customer_complaints[${index}][description]`" x-model="entry.description" rows="3"
                                    placeholder="Uraikan detail keluhan customer..."
                                    class="w-full rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-800"></textarea>
                            </div>
                        </div>
                    </template>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Hal yang Diminta
                        Customer</label>
                    <textarea name="customer_request" rows="2" placeholder="Contoh: Penggantian dengan produk yang baik"
                        class="w-full rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-800">{{ old('customer_request') }}</textarea>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Foto Bukti Lapangan /
                        Customer (Bisa pilih banyak foto)</label>
                    <input type="file" name="evidences[]" multiple accept="image/*"
                        class="block w-full text-sm text-gray-500 file:mr-4 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-sm file:font-medium file:text-indigo-700 hover:file:bg-indigo-100">
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-4">
                <a href="{{ route('complaints.index') }}"
                    class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700">Batal</a>
                <button type="submit"
                    class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-700">
                    Simpan & Teruskan ke QC / PPIC
                </button>
            </div>
        </form>
    </div>
</x-layouts::app>
