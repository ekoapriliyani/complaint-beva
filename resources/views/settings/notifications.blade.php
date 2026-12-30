<x-layouts::app :title="__('Pengaturan Notifikasi WA & Email')">
    <div class="mx-auto max-w-5xl space-y-6 px-4 py-6 sm:px-6 lg:px-8"
        x-data="{
            waProvider: '{{ old('wa_provider', $setting->wa_provider) }}',
            waApiUrl: '{{ old('wa_api_url', $setting->wa_api_url) }}',
            emailProvider: '{{ old('email_provider', $setting->email_provider) }}',
            mailHost: '{{ old('mail_host', $setting->mail_host) }}',
            mailPort: '{{ old('mail_port', $setting->mail_port ?? 587) }}',
            mailEncryption: '{{ old('mail_encryption', $setting->mail_encryption ?? 'tls') }}',
            selectWaPreset(provider) {
                this.waProvider = provider;
                if (provider === 'fonnte') this.waApiUrl = 'https://api.fonnte.com/send';
                if (provider === 'wablas') this.waApiUrl = 'https://pati.wablas.com/api/send-message';
                if (provider === 'ultramsg') this.waApiUrl = 'https://api.ultramsg.com/instanceXXXXX/messages/chat';
            },
            selectEmailPreset(provider) {
                this.emailProvider = provider;
                if (provider === 'gmail') {
                    this.mailHost = 'smtp.gmail.com';
                    this.mailPort = '587';
                    this.mailEncryption = 'tls';
                } else if (provider === 'office365') {
                    this.mailHost = 'smtp.office365.com';
                    this.mailPort = '587';
                    this.mailEncryption = 'tls';
                }
            }
        }">

        <!-- Header -->
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Pengaturan Notifikasi (WhatsApp API &amp; Email API)</h1>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                Konfigurasi gateway WhatsApp dan SMTP Email (Gmail / Office 365) untuk notifikasi otomatis saat input keluhan, permintaan approval, dan closing keluhan.
            </p>
        </div>

        @if (session('success'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-800 dark:bg-rose-950/50 dark:text-rose-300">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 dark:border-rose-800 dark:bg-rose-950/50 dark:text-rose-300">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('notifications.settings.update') }}" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- 1. Pemicu Notifikasi (Event Triggers) -->
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <h2 class="mb-3 border-b border-gray-100 pb-2 text-sm font-bold text-gray-900 dark:border-zinc-800 dark:text-white">
                    1. Pemicu Notifikasi (Event Triggers)
                </h2>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                    <label class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-gray-200 p-3 hover:bg-gray-50 dark:border-zinc-700 dark:hover:bg-zinc-800/60">
                        <input type="checkbox" name="notify_on_created" value="1"
                            @checked(old('notify_on_created', $setting->notify_on_created))
                            class="mt-0.5 rounded text-[#940707] focus:ring-[#940707]">
                        <div>
                            <div class="text-xs font-semibold text-gray-900 dark:text-white">Input Complain Baru</div>
                            <div class="text-[11px] text-gray-500">Kirim notif saat Sales Admin membuat tiket keluhan baru.</div>
                        </div>
                    </label>

                    <label class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-gray-200 p-3 hover:bg-gray-50 dark:border-zinc-700 dark:hover:bg-zinc-800/60">
                        <input type="checkbox" name="notify_on_approval_request" value="1"
                            @checked(old('notify_on_approval_request', $setting->notify_on_approval_request))
                            class="mt-0.5 rounded text-[#940707] focus:ring-[#940707]">
                        <div>
                            <div class="text-xs font-semibold text-gray-900 dark:text-white">Permintaan Approval</div>
                            <div class="text-[11px] text-gray-500">Kirim notif saat Form Complain atau Form Closing butuh persetujuan.</div>
                        </div>
                    </label>

                    <label class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-gray-200 p-3 hover:bg-gray-50 dark:border-zinc-700 dark:hover:bg-zinc-800/60">
                        <input type="checkbox" name="notify_on_closed" value="1"
                            @checked(old('notify_on_closed', $setting->notify_on_closed))
                            class="mt-0.5 rounded text-[#940707] focus:ring-[#940707]">
                        <div>
                            <div class="text-xs font-semibold text-gray-900 dark:text-white">Complain Selesai (Closed)</div>
                            <div class="text-[11px] text-gray-500">Kirim notif saat keluhan selesai &amp; seluruh approval closing terpenuhi.</div>
                        </div>
                    </label>
                </div>
            </div>

            <!-- 2. Pengaturan WhatsApp API -->
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <div class="mb-4 flex items-center justify-between border-b border-gray-100 pb-3 dark:border-zinc-800">
                    <div>
                        <h2 class="text-sm font-bold text-gray-900 dark:text-white">2. WhatsApp API Gateway</h2>
                        <p class="text-[11px] text-gray-500">Mendukung Fonnte, Wablas, UltraMSG, atau Custom Webhook REST API.</p>
                    </div>
                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-gray-700 dark:text-gray-200">
                        <input type="checkbox" name="wa_enabled" value="1"
                            @checked(old('wa_enabled', $setting->wa_enabled))
                            class="rounded text-emerald-600 focus:ring-emerald-600">
                        Aktifkan WhatsApp API
                    </label>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Provider WhatsApp</label>
                        <select name="wa_provider" x-model="waProvider" @change="selectWaPreset($event.target.value)"
                            class="w-full rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                            <option value="fonnte">Fonnte</option>
                            <option value="wablas">Wablas</option>
                            <option value="ultramsg">UltraMSG</option>
                            <option value="custom">Custom HTTP POST API</option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Endpoint API URL</label>
                        <input type="url" name="wa_api_url" x-model="waApiUrl"
                            placeholder="https://api.fonnte.com/send"
                            class="w-full rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            API Token / Secret Key
                            @if (filled($setting->wa_api_token))
                                <span class="font-normal text-emerald-600">(Tersimpan - kosongkan jika tidak diubah)</span>
                            @endif
                        </label>
                        <input type="password" name="wa_api_token" autocomplete="new-password"
                            placeholder="Masukkan token API WhatsApp..."
                            class="w-full rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Nomor Pengirim (Opsional)</label>
                        <input type="text" name="wa_sender_number" value="{{ old('wa_sender_number', $setting->wa_sender_number) }}"
                            placeholder="6281234567890"
                            class="w-full rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                    </div>

                    <div class="md:col-span-2">
                        <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            Nomor / ID Grup WhatsApp Tambahan (Opsional)
                        </label>
                        <textarea name="wa_default_recipients" rows="2"
                            placeholder="Penerima utama otomatis diambil dari Master User yang mengaktifkan notifikasi. Isi kolom ini jika ingin menambah grup/nomor lain (pisahkan koma)."
                            class="w-full rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-800">{{ old('wa_default_recipients', $setting->wa_default_recipients) }}</textarea>
                    </div>
                </div>
            </div>

            <!-- 3. Pengaturan Email API / SMTP (Gmail & Office 365) -->
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <div class="mb-4 flex items-center justify-between border-b border-gray-100 pb-3 dark:border-zinc-800">
                    <div>
                        <h2 class="text-sm font-bold text-gray-900 dark:text-white">3. Email API / SMTP (Gmail &amp; Office 365)</h2>
                        <p class="text-[11px] text-gray-500">Pilih preset Gmail atau Office 365 untuk mengisi Host, Port, dan Enkripsi otomatis.</p>
                    </div>
                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-gray-700 dark:text-gray-200">
                        <input type="checkbox" name="email_enabled" value="1"
                            @checked(old('email_enabled', $setting->email_enabled))
                            class="rounded text-indigo-600 focus:ring-indigo-600">
                        Aktifkan Email Notifikasi
                    </label>
                </div>

                <!-- Preset Buttons -->
                <div class="mb-4 flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold text-gray-500">Preset Cepat:</span>
                    <input type="hidden" name="email_provider" x-model="emailProvider">
                    <button type="button" @click="selectEmailPreset('gmail')"
                        :class="emailProvider === 'gmail' ? 'bg-[#940707] text-white' : 'bg-gray-100 text-gray-700 dark:bg-zinc-800 dark:text-gray-300'"
                        class="cursor-pointer rounded-lg px-3 py-1.5 text-xs font-semibold transition">
                        Gmail (smtp.gmail.com)
                    </button>
                    <button type="button" @click="selectEmailPreset('office365')"
                        :class="emailProvider === 'office365' ? 'bg-[#940707] text-white' : 'bg-gray-100 text-gray-700 dark:bg-zinc-800 dark:text-gray-300'"
                        class="cursor-pointer rounded-lg px-3 py-1.5 text-xs font-semibold transition">
                        Office 365 (smtp.office365.com)
                    </button>
                    <button type="button" @click="selectEmailPreset('custom')"
                        :class="emailProvider === 'custom' ? 'bg-[#940707] text-white' : 'bg-gray-100 text-gray-700 dark:bg-zinc-800 dark:text-gray-300'"
                        class="cursor-pointer rounded-lg px-3 py-1.5 text-xs font-semibold transition">
                        Custom SMTP
                    </button>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">SMTP Host</label>
                        <input type="text" name="mail_host" x-model="mailHost"
                            placeholder="smtp.gmail.com"
                            class="w-full rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">SMTP Port</label>
                        <input type="number" name="mail_port" x-model="mailPort"
                            placeholder="587"
                            class="w-full rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Enkripsi</label>
                        <select name="mail_encryption" x-model="mailEncryption"
                            class="w-full rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                            <option value="tls">TLS (Port 587 - Gmail / Office 365)</option>
                            <option value="ssl">SSL (Port 465)</option>
                            <option value="none">None</option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Username / Email Akun</label>
                        <input type="text" name="mail_username" value="{{ old('mail_username', $setting->mail_username) }}"
                            placeholder="notifikasi@perusahaan.com"
                            class="w-full rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            Password / App Password
                            @if (filled($setting->mail_password))
                                <span class="font-normal text-emerald-600">(Tersimpan)</span>
                            @endif
                        </label>
                        <input type="password" name="mail_password" autocomplete="new-password"
                            placeholder="App Password Gmail / Password Office 365"
                            class="w-full rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Nama Pengirim (From Name)</label>
                        <input type="text" name="mail_from_name" value="{{ old('mail_from_name', $setting->mail_from_name) }}"
                            placeholder="Customer Complaint Bevananda"
                            class="w-full rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Email Pengirim (From Address)</label>
                        <input type="email" name="mail_from_address" value="{{ old('mail_from_address', $setting->mail_from_address) }}"
                            placeholder="notifikasi@perusahaan.com"
                            class="w-full rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                    </div>

                    <div class="md:col-span-2">
                        <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            Email Penerima Tambahan / CC (Opsional)
                        </label>
                        <input type="text" name="email_default_recipients"
                            value="{{ old('email_default_recipients', $setting->email_default_recipients) }}"
                            placeholder="Penerima utama otomatis diambil dari Master User yang mengaktifkan notifikasi."
                            class="w-full rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit"
                    class="cursor-pointer rounded-lg bg-[#940707] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#800000]">
                    Simpan Pengaturan Notifikasi
                </button>
            </div>
        </form>

        <!-- 4. Panel Uji Koneksi (Test WA & Test Email) -->
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <form method="POST" action="{{ route('notifications.settings.test-wa') }}"
                class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                @csrf
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Uji Kirim WhatsApp</h3>
                <p class="mt-0.5 text-[11px] text-gray-500">Simpan pengaturan terlebih dahulu, lalu kirim pesan tes ke nomor tujuan.</p>
                <div class="mt-3 flex gap-2">
                    <input type="text" name="test_wa_target" required placeholder="6281234567890"
                        class="flex-1 rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                    <button type="submit"
                        class="cursor-pointer rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700">
                        Kirim Tes WA
                    </button>
                </div>
            </form>

            <form method="POST" action="{{ route('notifications.settings.test-email') }}"
                class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                @csrf
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Uji Kirim Email</h3>
                <p class="mt-0.5 text-[11px] text-gray-500">Simpan pengaturan terlebih dahulu, lalu kirim email tes ke alamat tujuan.</p>
                <div class="mt-3 flex gap-2">
                    <input type="email" name="test_email_target" required placeholder="tujuan@perusahaan.com"
                        class="flex-1 rounded-lg border-gray-300 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                    <button type="submit"
                        class="cursor-pointer rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700">
                        Kirim Tes Email
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-layouts::app>
