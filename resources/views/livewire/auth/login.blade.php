<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Customer Complaint Handling | PT Bevananda Mustika</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="h-full font-sans text-slate-800 antialiased">
    <div class="flex min-h-screen">

        <!-- PANEL KIRI: IDENTITAS PERUSAHAAN & ALUR SISTEM (Tampil di Desktop) -->
        <div class="relative hidden w-1/2 flex-col justify-between overflow-hidden bg-slate-900 p-12 text-white lg:flex">
            <!-- Pola Grid Halus & Aksen Cahaya Merah Bevananda -->
            <div class="pointer-events-none absolute inset-0 opacity-15"
                style="background-image: radial-gradient(#94a3b8 1px, transparent 1px); background-size: 24px 24px;">
            </div>
            <div class="pointer-events-none absolute -bottom-28 -left-28 h-96 w-96 rounded-full bg-red-600/20 blur-3xl">
            </div>
            <div class="pointer-events-none absolute -top-24 right-0 h-80 w-80 rounded-full bg-slate-700/30 blur-3xl">
            </div>

            <!-- Header Branding Kiri -->
            <div class="relative z-10 flex items-center gap-4">
                <div class="rounded-xl bg-white p-2.5 shadow-md">
                    <img src="{{ asset('images/logo-beva.png') }}" alt="Logo PT Bevananda Mustika"
                        class="h-10 w-auto object-contain">
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-red-400">PT Bevananda Mustika</p>
                    <h2 class="text-base font-bold text-white">Quality &amp; Customer Care Portal</h2>
                </div>
            </div>

            <!-- Konten Utama Panel Kiri -->
            <div class="relative z-10 my-auto max-w-lg space-y-6">
                <div
                    class="inline-flex items-center gap-2 rounded-full border border-red-500/30 bg-red-500/10 px-3.5 py-1 text-xs font-medium text-red-300">
                    <span class="h-2 w-2 rounded-full bg-red-500"></span>
                    Sistem Penanganan Keluhan Pelanggan Terintegrasi
                </div>

                <h1 class="text-3xl font-bold leading-tight tracking-tight text-white xl:text-4xl">
                    Kendali Mutu &amp; Tindak Lanjut Keluhan dalam Satu Alur Kerja.
                </h1>

                <p class="text-sm leading-relaxed text-slate-300">
                    Platform internal untuk pencatatan keluhan pelanggan, investigasi akar masalah (4M), verifikasi
                    finansial, hingga penerbitan dokumen <em>Form Complain</em> dan <em>Form Closing</em> secara
                    terstandar.
                </p>

                <!-- Ringkasan Alur Departemen -->
                <div class="grid grid-cols-2 gap-3 pt-2 text-xs">
                    <div class="rounded-xl border border-slate-800 bg-slate-800/60 p-3.5">
                        <div class="font-semibold text-white">1. Sales Admin</div>
                        <p class="mt-1 text-slate-400">Registrasi keluhan, PO/SO, produk terdampak &amp; bukti awal.</p>
                    </div>
                    <div class="rounded-xl border border-slate-800 bg-slate-800/60 p-3.5">
                        <div class="font-semibold text-white">2. QC &amp; PPIC</div>
                        <p class="mt-1 text-slate-400">Analisis 4M, uji lab, root cause, action plan &amp; closing.</p>
                    </div>
                    <div class="rounded-xl border border-slate-800 bg-slate-800/60 p-3.5">
                        <div class="font-semibold text-white">3. Finance</div>
                        <p class="mt-1 text-slate-400">Validasi invoice, pembayaran &amp; estimasi biaya penyelesaian.
                        </p>
                    </div>
                    <div class="rounded-xl border border-slate-800 bg-slate-800/60 p-3.5">
                        <div class="font-semibold text-white">4. Management Approval</div>
                        <p class="mt-1 text-slate-400">Otorisasi berjenjang &amp; cetak PDF dokumen resmi ISO/SNI.</p>
                    </div>
                </div>
            </div>

            <!-- Footer Panel Kiri -->
            <div
                class="relative z-10 flex items-center justify-between border-t border-slate-800 pt-5 text-xs text-slate-400">
                {{-- <span>Head Office - Sunter &bull; Factory - Cikarang</span> --}}
                <span>&copy; {{ date('Y') }} PT Bevananda Mustika</span>
            </div>
        </div>

        <!-- PANEL KANAN: FORM LOGIN -->
        <div class="flex w-full flex-col justify-center px-6 py-12 sm:px-12 lg:w-1/2 lg:px-16 xl:px-24">
            <div class="mx-auto w-full max-w-md">

                <!-- Logo Utama di Atas Form -->
                <div class="mb-8 flex flex-col items-center text-center lg:items-start lg:text-left">
                    <img src="{{ asset('images/logo-beva.png') }}" alt="Logo Bevananda"
                        class="mb-5 h-20 w-auto object-contain">
                    <h2 class="text-2xl font-bold tracking-tight text-slate-900">
                        Masuk ke Sistem Complain
                    </h2>
                    <p class="mt-1.5 text-sm text-slate-500">
                        Gunakan akun email perusahaan dan kata sandi Anda untuk mengakses portal.
                    </p>
                </div>

                <!-- Notifikasi Status Session (misal reset password / logout) -->
                @if (session('status'))
                    <div
                        class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800">
                        {{ session('status') }}
                    </div>
                @endif

                <!-- Notifikasi Error Login -->
                @if ($errors->any())
                    <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700">
                        <ul class="list-inside list-disc space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- Form Login -->
                <form method="POST" action="{{ route('login') }}" class="space-y-5">
                    @csrf

                    <!-- Email -->
                    <div>
                        <label for="email"
                            class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-700">
                            Email Perusahaan
                        </label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required
                            autofocus autocomplete="username" placeholder="nama@bevananda.com"
                            class="shadow-xs block w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 transition placeholder:text-slate-400 focus:border-red-600 focus:outline-none focus:ring-2 focus:ring-red-600/20">
                    </div>

                    <!-- Password dengan Toggle Show/Hide -->
                    <div>
                        <div class="mb-1.5 flex items-center justify-between">
                            <label for="password"
                                class="block text-xs font-semibold uppercase tracking-wide text-slate-700">
                                Kata Sandi
                            </label>
                            {{-- @if (Route::has('password.request'))
                                <a href="{{ route('password.request') }}"
                                    class="text-xs font-medium text-red-600 hover:text-red-700 hover:underline">
                                    Lupa kata sandi?
                                </a>
                            @endif --}}
                        </div>

                        <div class="relative">
                            <input id="password" type="password" name="password" required
                                autocomplete="current-password" placeholder="••••••••"
                                class="shadow-xs block w-full rounded-xl border border-slate-300 bg-white px-4 py-3 pr-11 text-sm text-slate-900 transition placeholder:text-slate-400 focus:border-red-600 focus:outline-none focus:ring-2 focus:ring-red-600/20">

                            <button type="button" onclick="togglePasswordVisibility()"
                                class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-slate-600 focus:outline-none"
                                title="Tampilkan / Sembunyikan Password">
                                <!-- Ikon Mata Terbuka (Default Tampil) -->
                                <svg id="icon-eye-open" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                                    stroke-width="1.8" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <!-- Ikon Mata Tertutup (Default Tersembunyi) -->
                                <svg id="icon-eye-closed" class="hidden h-5 w-5" fill="none" viewBox="0 0 24 24"
                                    stroke-width="1.8" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Remember Me -->
                    <div class="flex items-center justify-between">
                        <label for="remember_me"
                            class="inline-flex cursor-pointer items-center gap-2 text-xs text-slate-600">
                            <input id="remember_me" type="checkbox" name="remember"
                                class="h-4 w-4 rounded border-slate-300 text-red-600 focus:ring-red-600">
                            <span>Ingat sesi login saya</span>
                        </label>
                    </div>

                    <!-- Tombol Submit -->
                    <button type="submit"
                        class="flex w-full items-center justify-center gap-2 rounded-xl bg-red-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-600 focus:ring-offset-2">
                        <span>Masuk ke Dashboard</span>
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                        </svg>
                    </button>
                </form>

                <script>
                    function togglePasswordVisibility() {
                        const input = document.getElementById('password');
                        const eyeOpen = document.getElementById('icon-eye-open');
                        const eyeClosed = document.getElementById('icon-eye-closed');

                        if (input.type === 'password') {
                            input.type = 'text';
                            eyeOpen.classList.add('hidden');
                            eyeClosed.classList.remove('hidden');
                        } else {
                            input.type = 'password';
                            eyeOpen.classList.remove('hidden');
                            eyeClosed.classList.add('hidden');
                        }
                    }
                </script>

                <!-- Catatan Bantuan IT Internal -->
                <div class="mt-8 rounded-xl border border-slate-200 bg-white p-4 text-center text-xs text-slate-500">
                    Kendala akses akun atau lupa kredensial? Hubungi tim <strong>Operational Improvement & Systems
                        Integration</strong> PT Bevananda Mustika.
                </div>

                <p class="mt-6 text-center text-[11px] text-slate-400 lg:hidden">
                    &copy; {{ date('Y') }} PT Bevananda Mustika. All rights reserved.
                </p>
            </div>
        </div>

    </div>
</body>

<script>
    function togglePasswordVisibility() {
        const input = document.getElementById('password');
        const eyeOpen = document.getElementById('icon-eye-open');
        const eyeClosed = document.getElementById('icon-eye-closed');

        if (input.type === 'password') {
            input.type = 'text';
            eyeOpen.classList.add('hidden');
            eyeClosed.classList.remove('hidden');
        } else {
            input.type = 'password';
            eyeOpen.classList.remove('hidden');
            eyeClosed.classList.add('hidden');
        }
    }
</script>

</html>
