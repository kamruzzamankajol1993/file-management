@php($setting = \App\Models\GeneralSetting::current())
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Login') · {{ $setting->system_name }}</title>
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
    <link href="{{ asset('public/assets/css/style.css') }}" rel="stylesheet">
</head>
<body>
<div class="auth-page">
    <div class="auth-card">
        <div class="auth-side">
            <div>
                <img src="{{ $setting->icon ? asset('public/' . $setting->icon) : asset('public/assets/images/default-icon.png') }}" alt="{{ $setting->short_name ?: 'PDC' }}" class="brand-mark" style="object-fit:cover;">
                <h2>{{ $setting->system_name }}</h2>
                <p>Academic File Management System — organize study materials by year, class, session, teacher and category in one place.</p>
            </div>
            <ul>
                <li><i class="bi bi-check-circle-fill"></i> Year & class wise content structure</li>
                <li><i class="bi bi-check-circle-fill"></i> Teacher and designation management</li>
                <li><i class="bi bi-check-circle-fill"></i> Configurable file upload capacity</li>
            </ul>
        </div>
        <div class="auth-form-wrap position-relative">
            <button class="topbar-icon-btn theme-toggle-btn position-absolute" id="themeToggle" type="button" title="Toggle dark mode" style="top:0; right:0;">
                <i class="bi bi-sun"></i>
                <i class="bi bi-moon-stars"></i>
            </button>
            @include('master.includes.alerts')
            @yield('content')
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('public/assets/js/script.js') }}"></script>
</body>
</html>
