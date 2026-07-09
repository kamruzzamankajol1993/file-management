@extends('master.master')
@section('title', $title)
@section('page_title', $title)

@section('content')
<script>
    window.PDC_CLASS_MAP = @json($classMap);
</script>

<div class="row g-3" data-ajax-table data-url="{{ route('files.index') }}" data-search-input="#fileSearchInput" data-filter-inputs="#fileYearFilter,#fileClassFilter,#fileCategoryFilter">
    <input type="hidden" id="fileYearFilter" name="college_year_id" value="{{ request('college_year_id') }}">

    <div class="col-lg-3">
        <div class="card mb-3">
            <div class="card-header years-panel-header">
                <span>Browse by Year</span>
                <span class="panel-eyebrow">{{ number_format($years->count()) }} years</span>
            </div>
            <div class="years-list" id="yearsList">
                <button type="button" class="year-item {{ request('college_year_id') ? '' : 'active' }}" data-year="">
                    <span class="yi-left"><span class="yi-icon"><i class="bi bi-grid-fill"></i></span><span>All Years</span></span>
                    <span class="yi-count" data-stat-key="total_files" data-year-count="all">{{ $stats['total_files'] }}</span>
                </button>
                @foreach($years as $year)
                    <button type="button" class="year-item {{ (string) request('college_year_id') === (string) $year->id ? 'active' : '' }}" data-year="{{ $year->id }}">
                        <span class="yi-left"><span class="yi-icon"><i class="bi bi-{{ min($loop->iteration, 9) }}-circle-fill"></i></span><span>{{ $year->name }}</span></span>
                        <span class="yi-count" data-year-count="{{ $year->id }}">{{ number_format($year->files_count ?? 0) }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <div class="card">
            <div class="storage-mini">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="fw-semibold small">My Storage Used</span>
                    <span class="text-muted small"><span data-stat-key="storage_used_label">{{ $stats['storage_used_label'] }}</span> / <span data-stat-key="storage_limit_label">{{ $stats['storage_limit_label'] }}</span></span>
                </div>
                <div class="bar-track"><div class="bar-fill" data-storage-bar style="width:{{ $stats['storage_percent'] }}%"></div></div>
                <div class="text-muted small mt-2">Capacity source: <span data-stat-key="storage_capacity_source">{{ $stats['storage_capacity_source'] }}</span></div>
                <div class="text-muted small mt-1">Visible storage: <span data-stat-key="visible_storage_label">{{ $stats['visible_storage_label'] }}</span></div>
                @can('file_add')
                    <button type="button" class="btn btn-outline-brand btn-sm w-100 mt-3" onclick="prepareAddModal('uploadModal', '{{ route('files.store') }}')">
                        <i class="bi bi-cloud-upload me-1"></i> Upload File
                    </button>
                @endcan
            </div>
        </div>
    </div>

    <div class="col-lg-9">
        <div class="card files-toolbar mb-3">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="search-lg">
                    <i class="bi bi-search"></i>
                    <input type="text" id="fileSearchInput" placeholder="Search files by name, category or year..." value="{{ request('search') }}">
                </div>

                <select class="form-select form-select-sm pill-select" id="fileClassFilter" name="academic_class_id" data-choices data-placeholder="All Classes" style="width:auto;">
                    <option value="">All Classes</option>
                    @foreach($classes as $class)
                        <option value="{{ $class->id }}" data-year="{{ $class->college_year_id }}" @selected((string) request('academic_class_id') === (string) $class->id)>{{ $class->name }}</option>
                    @endforeach
                </select>

                <select class="form-select form-select-sm pill-select" id="fileCategoryFilter" name="file_category_id" data-choices data-placeholder="All Categories" style="width:auto;">
                    <option value="">All Categories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) request('file_category_id') === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>

                <div class="ms-auto d-flex align-items-center gap-2">
                    <div class="view-toggle">
                        <button type="button" data-view-btn="list" class="active"><i class="bi bi-list-ul"></i> List</button>
                        <button type="button" data-view-btn="grid"><i class="bi bi-grid-3x3-gap-fill"></i> Grid</button>
                    </div>
                    @can('file_view')
                        <a href="{{ route('files.download-all') }}" class="btn btn-outline-brand btn-sm" data-download-all-url="{{ route('files.download-all') }}">
                            <i class="bi bi-download me-1"></i> Download All
                        </a>
                    @endcan
                    @can('file_add')
                        <button type="button" class="btn btn-brand btn-sm" onclick="prepareAddModal('uploadModal', '{{ route('files.store') }}')">
                            <i class="bi bi-cloud-upload me-1"></i> Upload File
                        </button>
                    @endcan
                </div>
            </div>
        </div>

        <div class="files-summary mb-2" id="filesSummary">
            Showing <strong data-stat-key="filtered_files">{{ number_format($stats['filtered_files']) }}</strong> files &middot; <span id="filesScopeLabel">{{ request('college_year_id') ? optional($years->firstWhere('id', request('college_year_id')))->name : 'All Years' }}</span>
        </div>

        <div data-view-panel="list" class="card table-card">
            <div class="table-responsive">
                <table class="table align-middle" id="filesTable">
                    <thead>
                        <tr>
                            <th>File</th>
                            <th>Year</th>
                            <th>Class</th>
                            <th>Category</th>
                            <th>Uploaded</th>
                            <th>Size</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody data-table-target>
                        @include('files.partials.table', ['files' => $files])
                    </tbody>
                </table>
            </div>
        </div>

        <div data-view-panel="grid" class="d-none">
            <div class="file-grid mb-3" data-grid-target>
                @include('files.partials.grid', ['files' => $files])
            </div>
        </div>

        <div class="card table-card mt-3">
            <div class="card-body py-3" data-pagination-target>
                @include('components.ajax-pagination', ['paginator' => $files])
            </div>
        </div>
    </div>
</div>

@include('files.partials.modal')

@push('scripts')
<script>
(function () {
    function refreshClassFilter(yearId) {
        var select = document.getElementById('fileClassFilter');
        if (!select) return;
        var current = select.value;
        Array.prototype.forEach.call(select.options, function (option) {
            if (!option.value) {
                option.hidden = false;
                return;
            }
            option.hidden = !!yearId && option.getAttribute('data-year') !== String(yearId);
            if (option.hidden && option.value === current) {
                current = '';
            }
        });
        select.value = current;
        if (select._pdcChoices) {
            select._pdcChoices.destroy();
            select.dataset.choicesReady = '';
            select.dataset.choicesInitialized = '';
            select._pdcChoices = new Choices(select, {
                allowHTML: false,
                removeItemButton: false,
                shouldSort: false,
                searchEnabled: true,
                itemSelectText: '',
                placeholder: true,
                placeholderValue: select.getAttribute('data-placeholder') || 'All Classes',
                searchPlaceholderValue: 'Search...',
            });
            select.dataset.choicesReady = '1';
            select.dataset.choicesInitialized = '1';
        }
    }

    document.addEventListener('click', function (event) {
        var button = event.target.closest('.year-item[data-year]');
        if (!button) return;
        var hidden = document.getElementById('fileYearFilter');
        var label = document.getElementById('filesScopeLabel');
        document.querySelectorAll('.year-item').forEach(function (item) { item.classList.remove('active'); });
        button.classList.add('active');
        if (hidden) {
            hidden.value = button.dataset.year || '';
        }
        refreshClassFilter(button.dataset.year || '');
        if (hidden) {
            hidden.dispatchEvent(new Event('change', { bubbles: true }));
        }
        if (label) {
            var text = button.querySelector('.yi-left span:last-child');
            label.textContent = text ? text.textContent : 'All Years';
        }
    });

    document.addEventListener('click', function (event) {
        var link = event.target.closest('[data-download-all-url]');
        if (!link) return;
        var url = new URL(link.dataset.downloadAllUrl || link.href, window.location.origin);
        ['fileSearchInput','fileYearFilter','fileClassFilter','fileCategoryFilter'].forEach(function (id) {
            var input = document.getElementById(id);
            if (!input) return;
            var key = input.name || (id === 'fileSearchInput' ? 'search' : id);
            if (input.value) {
                url.searchParams.set(key, input.value);
            } else {
                url.searchParams.delete(key);
            }
        });
        link.href = url.toString();
    });

    document.addEventListener('click', function (event) {
        var trigger = event.target.closest('[data-file-view]');
        if (!trigger) return;
        var modal = document.getElementById('viewFileModal');
        if (!modal) return;
        ['title','meta','year','class','category','categoryClass','iconClass','iconName','preview','download'].forEach(function (key) {
            modal.dataset[key] = trigger.dataset[key] || '';
        });
        modal.querySelector('[data-view-title]').textContent = trigger.dataset.title || 'File Details';
        modal.querySelector('[data-view-meta]').textContent = trigger.dataset.meta || '';
        modal.querySelector('[data-view-year]').textContent = trigger.dataset.year || '—';
        modal.querySelector('[data-view-class]').textContent = trigger.dataset.class || '—';
        modal.querySelector('[data-view-category]').innerHTML = '<span class="chip '+(trigger.dataset.categoryClass || 'chip-1')+'"><span class="chip-dot"></span>'+(trigger.dataset.category || '—')+'</span>';
        var icon = modal.querySelector('[data-view-icon]');
        if (icon) {
            icon.className = 'file-icon-tile '+(trigger.dataset.iconClass || 'ft-doc');
            icon.innerHTML = '<i class="bi '+(trigger.dataset.iconName || 'bi-file-earmark')+'"></i>';
        }
        var download = modal.querySelector('[data-view-download]');
        if (download) download.href = trigger.dataset.download || '#';
        var preview = modal.querySelector('[data-view-preview]');
        if (preview) {
            if (trigger.dataset.preview) {
                preview.href = trigger.dataset.preview;
                preview.classList.remove('d-none');
            } else {
                preview.href = '#';
                preview.classList.add('d-none');
            }
        }
        bootstrap.Modal.getOrCreateInstance(modal).show();
    });
})();
</script>
@endpush
@endsection
