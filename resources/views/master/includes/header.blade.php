<header class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="sidebar-toggle" id="sidebarToggle" type="button" aria-label="Toggle sidebar">
            <i class="bi bi-list"></i>
        </button>
        <div>
            <div class="page-heading">@yield('page_title', 'Dashboard')</div>
            <p class="breadcrumb-mini mb-0">
                <a href="{{ route('dashboard') }}" class="text-muted text-decoration-none">Home</a>
                @hasSection('page_title')
                    <i class="bi bi-chevron-right mx-1" style="font-size:.6rem;"></i>
                    <span>@yield('page_title')</span>
                @endif
            </p>
        </div>
    </div>

    <div class="d-flex align-items-center gap-2">
        <div class="topbar-search d-none d-md-block">
            <i class="bi bi-search"></i>
            <input type="text" class="form-control" placeholder="Search files, categories...">
            <span class="search-kbd">Ctrl K</span>
        </div>

        <button class="topbar-icon-btn theme-toggle-btn" id="themeToggle" type="button" title="Toggle dark mode">
            <i class="bi bi-sun"></i>
            <i class="bi bi-moon-stars"></i>
        </button>

        <div class="dropdown">
            <div class="topbar-user" data-bs-toggle="dropdown" aria-expanded="false">
                @if(auth()->user()?->photo)
                    <img src="{{ asset(auth()->user()->photo) }}" class="avatar" alt="{{ auth()->user()->name }}" style="object-fit:cover;">
                @else
                    <div class="avatar">{{ auth()->user()?->initials ?? 'SA' }}</div>
                @endif
                <div class="d-none d-sm-block">
                    <div class="name">{{ auth()->user()?->name ?? 'Super Admin' }}</div>
                    <div class="role">{{ auth()->user()?->roles?->pluck('name')->first() ?? 'Administrator' }}</div>
                </div>
                <i class="bi bi-chevron-down text-muted small ms-1"></i>
            </div>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                <li><a class="dropdown-item" href="{{ route('settings.profile.edit') }}"><i class="bi bi-person me-2"></i>My Profile</a></li>
                <li><a class="dropdown-item" href="{{ route('settings.general.edit') }}"><i class="bi bi-gear me-2"></i>Settings</a></li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button class="dropdown-item text-danger" type="submit"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
