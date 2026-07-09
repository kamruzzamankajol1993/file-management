@php($setting = \App\Models\GeneralSetting::current())
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ $setting->system_name }}</title>

    <script>
        (function () {
            var saved = localStorage.getItem('pdc_theme');
            var theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js@11.1.0/public/assets/styles/choices.min.css">
    <link href="{{ asset('public/assets/css/style.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
<div class="app-shell">
    @include('master.includes.sidebar', ['setting' => $setting])

    <div class="main-wrap">
        @include('master.includes.header')

        <main class="page-content">
            @include('master.includes.alerts')
            @yield('content')
        </main>
    </div>
</div>

@include('master.includes.scripts')
@stack('scripts')
</body>
</html>
