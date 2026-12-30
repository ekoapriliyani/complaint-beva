<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
    <script>
        if (localStorage.getItem('tv_theme') !== 'light') {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
</head>

<body class="min-h-screen bg-slate-100 text-slate-900 antialiased selection:bg-[#940707] selection:text-white dark:bg-slate-950 dark:text-slate-100">
    {{ $slot }}
    @fluxScripts
</body>

</html>
