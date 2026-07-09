<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <img
            src="{{ $setting->icon ? asset('public/' . $setting->icon) : asset('public/assets/images/default-icon.png') }}"
            alt="{{ $setting->short_name ?: 'PDC' }}"
            class="brand-mark"
            style="object-fit:cover;">
        <div class="brand-text">
            {{ $setting->short_name ?: 'PDC' }}
            <small>Academic File Management</small>
        </div>
    </div>

    <nav class="sidebar-nav" id="sidebarNav">
        @can('dashboard_view')
            <div class="nav-section-label">Main</div>
            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="bi bi-grid-1x2-fill"></i><span>Dashboard</span>
            </a>
        @endcan

        @canany(['session_view', 'year_view', 'class_view'])
            <div class="nav-section-label">Academic Structure</div>
            @can('session_view')
                <a href="{{ route('academic.sessions.index') }}" class="nav-link {{ request()->routeIs('academic.sessions.*') ? 'active' : '' }}">
                    <i class="bi bi-calendar-check"></i><span>Sessions</span>
                </a>
            @endcan
            @can('year_view')
                <a href="{{ route('academic.years.index') }}" class="nav-link {{ request()->routeIs('academic.years.*') ? 'active' : '' }}">
                    <i class="bi bi-calendar3"></i><span>College Years</span>
                </a>
            @endcan
            @can('class_view')
                <a href="{{ route('academic.classes.index') }}" class="nav-link {{ request()->routeIs('academic.classes.*') ? 'active' : '' }}">
                    <i class="bi bi-collection"></i><span>Classes</span>
                </a>
            @endcan
        @endcanany

        @canany(['file_view', 'file_add', 'file_update', 'file_delete'])
            <div class="nav-section-label">File Management</div>
            @can('file_view')
                <a href="{{ route('files.categories.index') }}" class="nav-link {{ request()->routeIs('files.categories.*') ? 'active' : '' }}">
                    <i class="bi bi-tags-fill"></i><span>File Categories</span>
                </a>
                <a href="{{ route('files.index') }}" class="nav-link {{ request()->routeIs('files.index') ? 'active' : '' }}">
                    <i class="bi bi-folder2-open"></i><span>Manage Files</span>
                </a>
            @endcan
        @endcanany

        @canany(['teacher_view', 'designation_view'])
            <div class="nav-section-label">User Management</div>
            @can('teacher_view')
                <a href="{{ route('users.teachers.index') }}" class="nav-link {{ request()->routeIs('users.teachers.*') ? 'active' : '' }}">
                    <i class="bi bi-person-badge-fill"></i><span>Teachers</span>
                </a>
            @endcan
            @can('designation_view')
                <a href="{{ route('users.designations.index') }}" class="nav-link {{ request()->routeIs('users.designations.*') ? 'active' : '' }}">
                    <i class="bi bi-person-lines-fill"></i><span>Designations</span>
                </a>
            @endcan
        @endcanany

        @canany(['setting_view', 'setting_update', 'role_view', 'permission_view'])
            <div class="nav-section-label">Settings</div>
            @canany(['setting_view', 'setting_update'])
                <a href="{{ route('settings.general.edit') }}" class="nav-link {{ request()->routeIs('settings.general.*') ? 'active' : '' }}">
                    <i class="bi bi-gear-fill"></i><span>General Settings</span>
                </a>
            @endcanany
            @can('role_view')
                <a href="{{ route('settings.roles.index') }}" class="nav-link {{ request()->routeIs('settings.roles.*') ? 'active' : '' }}">
                    <i class="bi bi-shield-lock-fill"></i><span>Roles</span>
                </a>
            @endcan
            @can('permission_view')
                <a href="{{ route('settings.permissions.index') }}" class="nav-link {{ request()->routeIs('settings.permissions.*') ? 'active' : '' }}">
                    <i class="bi bi-key-fill"></i><span>Permissions</span>
                </a>
            @endcan
        @endcanany
    </nav>

    <div class="sidebar-footer">
        <span>{{ $setting->footer_text ?: '© 2026 Pioneer Dental College & Hospital' }}</span>
    </div>
</aside>
