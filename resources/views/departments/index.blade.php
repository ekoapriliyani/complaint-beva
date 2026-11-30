<x-layouts::app title="Departemen & Hak Akses Modul">
    <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8" x-data="{
        openCreate: false,
        editModal: false,
        editDept: { id: '', code: '', name: '', description: '', is_active: true },
        openEdit(dept) {
            this.editDept = { ...dept };
            this.editModal = true;
        }
    }">

        <!-- Header Halaman -->
        <div
            class="flex flex-col gap-4 rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between dark:border-zinc-800 dark:bg-zinc-900">
            <div>
                <h1 class="text-xl font-bold text-gray-900 dark:text-white">Manajemen Departemen &amp; Hak Akses Modul
                </h1>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    Kelola master departemen dan atur izin akses setiap modul aplikasi dalam tabel matriks.
                </p>
            </div>

            <button type="button" @click="openCreate = !openCreate"
                class="shadow-xs inline-flex items-center justify-center gap-2 rounded-lg bg-red-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-red-700">
                <span x-text="openCreate ? 'Tutup Form' : '+ Tambah Departemen'"></span>
            </button>
        </div>

        <!-- Notifikasi -->
        @if (session('success'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Form Tambah Departemen (Collapsible) -->
        <div x-show="openCreate" x-cloak
            class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <h2 class="mb-4 border-b pb-2 text-sm font-bold uppercase tracking-wide text-gray-800 dark:text-white">
                Tambah Departemen Baru
            </h2>

            <form method="POST" action="{{ route('departments.store') }}"
                class="grid grid-cols-1 gap-4 md:grid-cols-3">
                @csrf

                <div>
                    <label class="mb-1 block text-xs font-semibold">Kode Departemen (Slug) *</label>
                    <input type="text" name="code" value="{{ old('code') }}" required
                        placeholder="contoh: engineering" class="w-full text-sm">
                    <p class="mt-1 text-[11px] text-gray-400">Huruf kecil tanpa spasi (gunakan underscore `_`).</p>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold">Nama Departemen *</label>
                    <input type="text" name="name" value="{{ old('name') }}" required
                        placeholder="contoh: Engineering & Maintenance" class="w-full text-sm">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold">Keterangan</label>
                    <input type="text" name="description" value="{{ old('description') }}"
                        placeholder="Deskripsi singkat fungsi departemen" class="w-full text-sm">
                </div>

                <div class="flex items-center justify-between pt-2 md:col-span-3">
                    <label
                        class="inline-flex cursor-pointer items-center gap-2 text-xs text-gray-700 dark:text-gray-300">
                        <input type="checkbox" name="is_active" value="1" checked
                            class="rounded border-gray-300 text-red-600 focus:ring-red-600">
                        <span>Departemen Aktif</span>
                    </label>

                    <div class="flex gap-2">
                        <button type="button" @click="openCreate = false"
                            class="rounded-lg border border-gray-300 px-4 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-zinc-700 dark:text-gray-300">
                            Batal
                        </button>
                        <button type="submit"
                            class="rounded-lg bg-indigo-600 px-5 py-2 text-xs font-semibold text-white hover:bg-indigo-700">
                            Simpan Departemen
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- BAGIAN 1: DAFTAR MASTER DEPARTEMEN -->
        <div
            class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <div class="border-b border-gray-200 px-5 py-3.5 dark:border-zinc-800">
                <h2 class="text-sm font-bold text-gray-900 dark:text-white">1. Daftar Master Departemen</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead
                        class="border-b border-gray-200 bg-gray-50 text-xs font-semibold uppercase text-gray-600 dark:border-zinc-800 dark:bg-zinc-800/60 dark:text-gray-300">
                        <tr>
                            <th class="px-4 py-3">Kode</th>
                            <th class="px-4 py-3">Nama Departemen</th>
                            <th class="px-4 py-3">Keterangan</th>
                            <th class="px-4 py-3 text-center">Jumlah User</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-zinc-800">
                        @foreach ($departments as $dept)
                            <tr class="hover:bg-gray-50/70 dark:hover:bg-zinc-800/40">
                                <td
                                    class="px-4 py-2.5 font-mono text-xs font-semibold text-indigo-600 dark:text-indigo-400">
                                    {{ $dept->code }}
                                </td>
                                <td class="px-4 py-2.5 font-medium text-gray-900 dark:text-white">
                                    {{ $dept->name }}
                                </td>
                                <td class="px-4 py-2.5 text-xs text-gray-500 dark:text-gray-400">
                                    {{ $dept->description ?? '-' }}
                                </td>
                                <td class="px-4 py-2.5 text-center text-xs font-semibold">
                                    {{ $dept->users_count }}
                                </td>
                                <td class="px-4 py-2.5 text-center">
                                    @if ($dept->is_active)
                                        <span
                                            class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-800">
                                            Aktif
                                        </span>
                                    @else
                                        <span
                                            class="rounded-full bg-gray-200 px-2.5 py-0.5 text-[11px] font-semibold text-gray-700">
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button"
                                            @click="openEdit({ id: {{ $dept->id }}, code: @js($dept->code), name: @js($dept->name), description: @js($dept->description ?? ''), is_active: {{ $dept->is_active ? 'true' : 'false' }} })"
                                            class="rounded-md border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700 hover:bg-indigo-100 dark:border-indigo-800 dark:bg-indigo-950 dark:text-indigo-300">
                                            Edit
                                        </button>

                                        @if ($dept->code !== 'admin')
                                            <form method="POST" action="{{ route('departments.destroy', $dept) }}"
                                                onsubmit="return confirm('Hapus departemen {{ $dept->name }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="rounded-md border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-medium text-rose-700 hover:bg-rose-100 dark:border-rose-800 dark:bg-rose-950 dark:text-rose-300">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- BAGIAN 2: MATRIX HAK AKSES MODUL PER DEPARTEMEN -->
        <form method="POST" action="{{ route('departments.permissions.sync') }}"
            class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            @csrf

            <div
                class="flex flex-col gap-3 border-b border-gray-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-zinc-800">
                <div>
                    <h2 class="text-sm font-bold text-gray-900 dark:text-white">2. Matrix Role Akses Modul</h2>
                    <p class="text-xs text-gray-500">Centang modul yang diizinkan untuk diakses oleh masing-masing
                        departemen.</p>
                </div>

                <button type="submit"
                    class="shadow-xs rounded-lg bg-emerald-600 px-5 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700">
                    Simpan Hak Akses
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-xs">
                    <thead>
                        <tr
                            class="border-b border-gray-200 bg-gray-100 text-gray-700 dark:border-zinc-700 dark:bg-zinc-800 dark:text-gray-200">
                            <th
                                class="sticky left-0 z-10 min-w-[230px] bg-gray-100 px-4 py-3 font-bold uppercase dark:bg-zinc-800">
                                Modul / Fitur Sistem
                            </th>
                            @foreach ($departments as $dept)
                                <th
                                    class="min-w-[115px] border-l border-gray-200 px-3 py-3 text-center font-bold dark:border-zinc-700">
                                    <div>{{ $dept->name }}</div>
                                    <div class="mt-0.5 font-mono text-[10px] font-normal text-gray-500">
                                        ({{ $dept->code }})</div>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-zinc-800">
                        @foreach ($groupedModules as $groupName => $modules)
                            <!-- Header Grup Modul -->
                            <tr class="bg-slate-50/90 dark:bg-zinc-800/40">
                                <td colspan="{{ $departments->count() + 1 }}"
                                    class="px-4 py-2 text-[11px] font-bold uppercase tracking-wider text-indigo-700 dark:text-indigo-400">
                                    {{ $groupName }}
                                </td>
                            </tr>

                            @foreach ($modules as $module)
                                <tr class="hover:bg-gray-50/80 dark:hover:bg-zinc-800/30">
                                    <td class="sticky left-0 z-10 bg-white px-4 py-2.5 dark:bg-zinc-900">
                                        <div class="font-medium text-gray-900 dark:text-white">{{ $module->name }}
                                        </div>
                                        <div class="font-mono text-[10px] text-gray-400">{{ $module->slug }}</div>
                                    </td>

                                    @foreach ($departments as $dept)
                                        @php
                                            $isChecked =
                                                $dept->code === 'admin' || $dept->modules->contains('id', $module->id);
                                        @endphp
                                        <td
                                            class="border-l border-gray-200 px-3 py-2.5 text-center dark:border-zinc-800">
                                            <input type="checkbox" name="permissions[{{ $dept->id }}][]"
                                                value="{{ $module->id }}" @checked($isChecked)
                                                @disabled($dept->code === 'admin')
                                                class="h-4 w-4 cursor-pointer rounded border-gray-300 text-red-600 focus:ring-red-600 disabled:cursor-not-allowed disabled:opacity-60">
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div
                class="flex justify-end border-t border-gray-200 bg-gray-50 px-5 py-3 dark:border-zinc-800 dark:bg-zinc-800/40">
                <button type="submit"
                    class="shadow-xs rounded-lg bg-emerald-600 px-5 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700">
                    Simpan Perubahan Hak Akses
                </button>
            </div>
        </form>

        <!-- Modal Edit Departemen -->
        <div x-show="editModal" x-cloak
            class="backdrop-blur-xs fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div @click.away="editModal = false"
                class="w-full max-w-md rounded-xl border border-gray-200 bg-white p-6 shadow-xl dark:border-zinc-800 dark:bg-zinc-900">
                <div class="mb-4 flex items-center justify-between border-b pb-2">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Edit Departemen</h3>
                    <button type="button" @click="editModal = false"
                        class="text-gray-400 hover:text-gray-600">&times;</button>
                </div>

                <form method="POST" :action="`{{ url('/departments') }}/${editDept.id}`" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="mb-1 block text-xs font-semibold">Kode Departemen *</label>
                        <input type="text" name="code" x-model="editDept.code" required
                            :readonly="editDept.code === 'admin'" class="w-full text-sm read-only:bg-gray-100">
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold">Nama Departemen *</label>
                        <input type="text" name="name" x-model="editDept.name" required
                            class="w-full text-sm">
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold">Keterangan</label>
                        <input type="text" name="description" x-model="editDept.description"
                            class="w-full text-sm">
                    </div>

                    <div x-show="editDept.code !== 'admin'">
                        <label
                            class="inline-flex cursor-pointer items-center gap-2 text-xs text-gray-700 dark:text-gray-300">
                            <input type="checkbox" name="is_active" value="1" x-model="editDept.is_active"
                                class="rounded border-gray-300 text-red-600 focus:ring-red-600">
                            <span>Departemen Aktif</span>
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="editModal = false"
                            class="rounded-lg border border-gray-300 px-4 py-2 text-xs font-medium text-gray-700 dark:border-zinc-700 dark:text-gray-300">
                            Batal
                        </button>
                        <button type="submit"
                            class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</x-layouts::app>
