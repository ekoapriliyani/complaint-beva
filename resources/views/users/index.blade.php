<x-layouts::app title="Manajemen User">
    <div class="mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-6 lg:px-8" x-data="{
        openCreate: false,
        editModal: false,
        editUser: { id: '', name: '', email: '', whatsapp_number: '', receive_notifications: true, department: '', signature_url: null, remove_signature: false },
        openEdit(user) {
            this.editUser = { ...user, remove_signature: false };
            this.editModal = true;
        }
    }">

        <!-- Header Halaman -->
        <div
            class="flex flex-col gap-4 rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between dark:border-zinc-800 dark:bg-zinc-900">
            <div>
                <h1 class="text-xl font-bold text-gray-900 dark:text-white">Manajemen Pengguna &amp; Hak Akses</h1>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    Kelola akun karyawan, departemen, tanda tangan digital (PNG), dan wewenang persetujuan.
                </p>
            </div>

            <button type="button" @click="openCreate = !openCreate"
                class="shadow-xs inline-flex items-center justify-center gap-2 rounded-lg bg-red-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-red-700">
                <span x-text="openCreate ? 'Tutup Form' : '+ Tambah User Baru'"></span>
            </button>
        </div>

        <!-- Notifikasi Sukses / Error -->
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

        <!-- Form Tambah User Baru (Collapsible) -->
        <div x-show="openCreate" x-cloak
            class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <h2 class="mb-4 border-b pb-2 text-sm font-bold uppercase tracking-wide text-gray-800 dark:text-white">
                Registrasi Akun Pengguna Baru
            </h2>

            <form method="POST" action="{{ route('users.store') }}" enctype="multipart/form-data"
                class="grid grid-cols-1 gap-4 md:grid-cols-2">
                @csrf

                <div>
                    <label class="mb-1 block text-xs font-semibold">Nama Lengkap *</label>
                    <input type="text" name="name" value="{{ old('name') }}" required
                        placeholder="Contoh: Budi Santoso" class="w-full text-sm">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold">Email Perusahaan *</label>
                    <input type="email" name="email" value="{{ old('email') }}" required
                        placeholder="nama@bevananda.com" class="w-full text-sm">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold">Nomor WhatsApp</label>
                    <input type="text" name="whatsapp_number" value="{{ old('whatsapp_number') }}"
                        placeholder="Contoh: 6281234567890" class="w-full text-sm">
                </div>

                <div class="flex items-end pb-1">
                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-gray-700 dark:text-gray-200">
                        <input type="checkbox" name="receive_notifications" value="1"
                            @checked(old('receive_notifications', true))
                            class="rounded text-emerald-600 focus:ring-emerald-600">
                        Aktifkan Notifikasi (WA &amp; Email)
                    </label>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold">Departemen / Role *</label>
                    <select name="department" required class="w-full text-sm">
                        <option value="">-- Pilih Departemen --</option>
                        @foreach ($departments as $key => $label)
                            <option value="{{ $key }}" @selected(old('department') === $key)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold">File Tanda Tangan (PNG Transparan, Maks.
                        2MB)</label>
                    <input type="file" name="signature" accept="image/png"
                        class="block w-full text-xs text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100 dark:text-gray-300">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold">Password (Min. 6 karakter) *</label>
                    <input type="password" name="password" required class="w-full text-sm">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold">Konfirmasi Password *</label>
                    <input type="password" name="password_confirmation" required class="w-full text-sm">
                </div>

                <div class="flex justify-end gap-2 pt-2 md:col-span-2">
                    <button type="button" @click="openCreate = false"
                        class="rounded-lg border border-gray-300 px-4 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-zinc-700 dark:text-gray-300">
                        Batal
                    </button>
                    <button type="submit"
                        class="rounded-lg bg-indigo-600 px-5 py-2 text-xs font-semibold text-white hover:bg-indigo-700">
                        Simpan User
                    </button>
                </div>
            </form>
        </div>

        <!-- Bar Pencarian & Tabel User -->
        <div
            class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <div
                class="flex flex-col gap-3 border-b border-gray-200 p-4 sm:flex-row sm:items-center sm:justify-between dark:border-zinc-800">
                <form method="GET" action="{{ route('users.index') }}" class="flex w-full max-w-sm gap-2">
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Cari nama, email, atau departemen..." class="w-full text-xs">
                    <button type="submit"
                        class="rounded-lg bg-gray-800 px-3.5 py-2 text-xs font-medium text-white hover:bg-gray-700">
                        Cari
                    </button>
                    @if (request('search'))
                        <a href="{{ route('users.index') }}"
                            class="rounded-lg border border-gray-300 px-3 py-2 text-xs text-gray-600 hover:bg-gray-50">
                            Reset
                        </a>
                    @endif
                </form>

                <span class="text-xs text-gray-500">
                    Total: <strong>{{ $users->total() }}</strong> pengguna terdaftar
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead
                        class="border-b border-gray-200 bg-gray-50 text-xs font-semibold uppercase text-gray-600 dark:border-zinc-800 dark:bg-zinc-800/60 dark:text-gray-300">
                        <tr>
                            <th class="px-4 py-3">No</th>
                            <th class="px-4 py-3">Nama Pengguna</th>
                            <th class="px-4 py-3">Email &amp; WA</th>
                            <th class="px-4 py-3">Notifikasi</th>
                            <th class="px-4 py-3">Departemen / Role</th>
                            <th class="px-4 py-3">TTD Digital</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-zinc-800">
                        @forelse ($users as $index => $user)
                            <tr class="hover:bg-gray-50/70 dark:hover:bg-zinc-800/40">
                                <td class="px-4 py-3 text-xs text-gray-500">{{ $users->firstItem() + $index }}</td>
                                <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">
                                    {{ $user->name }}
                                    @if ($user->id === auth()->id())
                                        <span
                                            class="ml-1.5 rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-800">
                                            Anda
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-300">
                                    <div>{{ $user->email }}</div>
                                    @if ($user->whatsapp_number)
                                        <div class="mt-0.5 text-[11px] text-emerald-700 dark:text-emerald-400">WA: {{ $user->whatsapp_number }}</div>
                                    @else
                                        <div class="mt-0.5 text-[11px] italic text-gray-400">WA: Belum diisi</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($user->receive_notifications)
                                        <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-semibold text-gray-600 dark:bg-zinc-800 dark:text-gray-400">
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @php
                                        $badgeColor = match ($user->department) {
                                            'admin' => 'bg-red-100 text-red-800',
                                            'mr' => 'bg-purple-100 text-purple-800',
                                            'sales', 'director_sales' => 'bg-indigo-100 text-indigo-800',
                                            'qc', 'ppic', 'director_operation' => 'bg-amber-100 text-amber-800',
                                            'finance', 'director_finance' => 'bg-emerald-100 text-emerald-800',
                                            default => 'bg-gray-100 text-gray-800',
                                        };
                                    @endphp
                                    <span class="{{ $badgeColor }} rounded-full px-2.5 py-0.5 text-xs font-semibold">
                                        {{ $departments[$user->department] ?? strtoupper($user->department ?? '-') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    @if ($user->signature_path)
                                        <div
                                            class="inline-flex items-center rounded border border-gray-200 bg-white px-2 py-1 dark:border-zinc-700">
                                            <img src="{{ asset('storage/' . $user->signature_path) }}"
                                                alt="TTD {{ $user->name }}" class="h-7 w-auto object-contain">
                                        </div>
                                    @else
                                        <span class="text-[11px] italic text-gray-400">Belum ada</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button"
                                            @click="openEdit({
                                                id: {{ $user->id }},
                                                name: @js($user->name),
                                                email: @js($user->email),
                                                whatsapp_number: @js($user->whatsapp_number ?? ''),
                                                receive_notifications: @js((bool) $user->receive_notifications),
                                                department: @js($user->department),
                                                signature_url: @js($user->signature_path ? asset('storage/' . $user->signature_path) : null)
                                            })"
                                            class="rounded-md border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700 hover:bg-indigo-100 dark:border-indigo-800 dark:bg-indigo-950 dark:text-indigo-300">
                                            Edit
                                        </button>

                                        @if ($user->id !== auth()->id())
                                            <form method="POST" action="{{ route('users.destroy', $user) }}"
                                                onsubmit="return confirm('Yakin ingin menghapus akun {{ $user->name }}?')">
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
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-xs text-gray-500">
                                    Tidak ada data pengguna ditemukan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="border-t border-gray-200 px-4 py-3 dark:border-zinc-800">
                    {{ $users->links() }}
                </div>
            @endif
        </div>

        <!-- Modal Edit User, TTD & Reset Password -->
        <div x-show="editModal" x-cloak
            class="backdrop-blur-xs fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div @click.away="editModal = false"
                class="w-full max-w-lg rounded-xl border border-gray-200 bg-white p-6 shadow-xl dark:border-zinc-800 dark:bg-zinc-900">
                <div class="mb-4 flex items-center justify-between border-b pb-2">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Edit Data Pengguna</h3>
                    <button type="button" @click="editModal = false"
                        class="text-gray-400 hover:text-gray-600">&times;</button>
                </div>

                <form method="POST" :action="`{{ url('/users') }}/${editUser.id}`" enctype="multipart/form-data"
                    class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="mb-1 block text-xs font-semibold">Nama Lengkap *</label>
                        <input type="text" name="name" x-model="editUser.name" required
                            class="w-full text-sm">
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold">Email Perusahaan *</label>
                        <input type="email" name="email" x-model="editUser.email" required
                            class="w-full text-sm">
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold">Nomor WhatsApp</label>
                            <input type="text" name="whatsapp_number" x-model="editUser.whatsapp_number"
                                placeholder="6281234567890" class="w-full text-sm">
                        </div>
                        <div class="flex items-end pb-1">
                            <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-gray-700 dark:text-gray-200">
                                <input type="checkbox" name="receive_notifications" value="1"
                                    x-model="editUser.receive_notifications"
                                    class="rounded text-emerald-600 focus:ring-emerald-600">
                                Aktifkan Notifikasi
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold">Departemen / Role *</label>
                        <select name="department" x-model="editUser.department" required class="w-full text-sm">
                            @foreach ($departments as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Kelola TTD Digital PNG -->
                    <div class="space-y-2 rounded-lg border border-gray-200 p-3 dark:border-zinc-700">
                        <label class="block text-xs font-semibold">Tanda Tangan Digital (PNG)</label>

                        <template x-if="editUser.signature_url">
                            <div
                                class="flex items-center justify-between gap-3 rounded bg-gray-50 p-2 dark:bg-zinc-800">
                                <div class="rounded border border-gray-200 bg-white px-2 py-1">
                                    <img :src="editUser.signature_url" alt="Preview TTD"
                                        class="h-10 w-auto object-contain">
                                </div>
                                <label class="inline-flex items-center gap-1.5 text-xs font-medium text-rose-600">
                                    <input type="checkbox" name="remove_signature" value="1"
                                        x-model="editUser.remove_signature" class="rounded text-rose-600">
                                    Hapus TTD saat ini
                                </label>
                            </div>
                        </template>

                        <div>
                            <input type="file" name="signature" accept="image/png"
                                class="block w-full text-xs text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100 dark:text-gray-300">
                            <p class="mt-1 text-[11px] text-gray-500">
                                Unggah file .png baru untuk mengganti tanda tangan (Maks. 2MB).
                            </p>
                        </div>
                    </div>

                    <div
                        class="rounded-lg border border-amber-200 bg-amber-50/50 p-3 dark:border-amber-900/50 dark:bg-zinc-800/50">
                        <p class="mb-2 text-[11px] font-medium text-amber-800 dark:text-amber-300">
                            Kosongkan kolom password di bawah ini jika tidak ingin mengubah kata sandi pengguna.
                        </p>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-xs font-semibold">Password Baru</label>
                                <input type="password" name="password" class="w-full text-xs">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold">Konfirmasi Password</label>
                                <input type="password" name="password_confirmation" class="w-full text-xs">
                            </div>
                        </div>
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
