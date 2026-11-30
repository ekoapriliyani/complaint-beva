<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Complaint Handling - PT Bevananda Mustika' }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>

<body class="flex min-h-screen flex-col bg-gray-50 text-gray-900 antialiased dark:bg-zinc-950 dark:text-gray-100">

    <!-- Top Navbar -->
    <nav class="border-b border-gray-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <div class="flex items-center gap-6">
                <a href="{{ route('complaints.index') }}"
                    class="flex items-center gap-2 text-base font-bold text-indigo-600">
                    <span>PT BEVANANDA MUSTIKA</span>
                    <span class="hidden text-xs font-normal text-gray-400 sm:inline">| Complaint Handling</span>
                </a>
                <div class="hidden items-center gap-4 text-sm md:flex">
                    <a href="{{ route('complaints.index') }}"
                        class="font-medium text-gray-700 hover:text-indigo-600 dark:text-gray-200">
                        Daftar Keluhan
                    </a>
                    @if (auth()->user()->hasDepartment('sales_admin'))
                        <a href="{{ route('complaints.create') }}"
                            class="font-medium text-gray-700 hover:text-indigo-600 dark:text-gray-200">
                            + Input Keluhan
                        </a>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-4 text-sm">
                <div class="hidden text-right sm:block">
                    <div class="font-medium text-gray-800 dark:text-gray-200">{{ auth()->user()->name }}</div>
                    <div class="text-xs uppercase text-gray-500">{{ auth()->user()->department }}</div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-600 hover:bg-rose-50">
                        Logout
                    </button>
                </form>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="flex-1">
        {{ $slot }}
    </main>

</body>

</html>
