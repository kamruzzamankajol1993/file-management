@extends('master.master')
@section('title', 'Dashboard')
@section('page_title', 'Dashboard')

@section('content')
@php
    $canViewFiles = auth()->user()?->can('file_view') ?? false;
    $filesIndexUrl = \Illuminate\Support\Facades\Route::has('files.index') ? route('files.index') : '#';
    $categoryLabels = $categoryChart['labels'] ?? [];
    $categoryData = $categoryChart['data'] ?? [];
    $trendLabels = $uploadsTrend['labels'] ?? [];
    $trendData = $uploadsTrend['data'] ?? [];
@endphp

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card h-100">
            <div class="stat-tile">
                <div class="stat-icon icon-tint-1"><i class="bi bi-calendar3"></i></div>
                <div class="flex-grow-1">
                    <div class="stat-top">
                        <div class="stat-value">{{ number_format((int) ($stats['college_years'] ?? 0)) }}</div>
                        <span class="stat-trend up"><i class="bi bi-database-check"></i> Live</span>
                    </div>
                    <div class="stat-label">College Years</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card h-100">
            <div class="stat-tile">
                <div class="stat-icon icon-tint-2"><i class="bi bi-collection"></i></div>
                <div class="flex-grow-1">
                    <div class="stat-top">
                        <div class="stat-value">{{ number_format((int) ($stats['classes'] ?? 0)) }}</div>
                        <span class="stat-trend up"><i class="bi bi-database-check"></i> Live</span>
                    </div>
                    <div class="stat-label">Total Classes</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card h-100">
            <div class="stat-tile">
                <div class="stat-icon icon-tint-3"><i class="bi bi-tags-fill"></i></div>
                <div class="flex-grow-1">
                    <div class="stat-top">
                        <div class="stat-value">{{ number_format((int) ($stats['file_categories'] ?? 0)) }}</div>
                        <span class="stat-trend up"><i class="bi bi-database-check"></i> Live</span>
                    </div>
                    <div class="stat-label">File Categories</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card h-100">
            <div class="stat-tile">
                <div class="stat-icon icon-tint-5"><i class="bi bi-folder2-open"></i></div>
                <div class="flex-grow-1">
                    <div class="stat-top">
                        <div class="stat-value">{{ number_format((int) ($stats['files'] ?? 0)) }}</div>
                        <span class="stat-trend up">
                            <i class="bi {{ $canSeeAllFiles ? 'bi-shield-check' : 'bi-person-check' }}"></i>
                            {{ $canSeeAllFiles ? 'All' : 'Mine' }}
                        </span>
                    </div>
                    <div class="stat-label">Total Files Uploaded</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span>Files by Category</span>
                <button class="btn btn-sm btn-icon" type="button" data-bs-toggle="collapse" data-bs-target="#tblFilesByCategory" title="View as table">
                    <i class="bi bi-table"></i>
                </button>
            </div>
            <div class="card-body">
                @if(!empty($categoryLabels))
                    <canvas id="chartFilesByCategory" height="200" role="img" aria-label="Bar chart showing number of files per category"></canvas>
                @else
                    <div class="empty-state py-4">
                        <i class="bi bi-folder-x"></i>
                        <h6>No category data yet</h6>
                        <p class="mb-0">Upload files with categories to see this chart.</p>
                    </div>
                @endif

                <div class="collapse mt-3" id="tblFilesByCategory">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th class="text-end">Files</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(($categoryChart['rows'] ?? []) as $row)
                                <tr>
                                    <td>{{ $row['name'] }}</td>
                                    <td class="text-end">{{ number_format((int) $row['total']) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="text-center text-muted py-3">No category file found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span>Uploads Trend (Last 6 Months)</span>
                <button class="btn btn-sm btn-icon" type="button" data-bs-toggle="collapse" data-bs-target="#tblUploadsTrend" title="View as table">
                    <i class="bi bi-table"></i>
                </button>
            </div>
            <div class="card-body">
                <canvas id="chartUploadsTrend" height="200" role="img" aria-label="Line chart showing file uploads over the last six months"></canvas>

                <div class="collapse mt-3" id="tblUploadsTrend">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Month</th>
                                <th class="text-end">Uploads</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach(($uploadsTrend['rows'] ?? []) as $row)
                                <tr>
                                    <td>{{ $row['label'] }}</td>
                                    <td class="text-end">{{ number_format((int) $row['total']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card table-card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <span>Recent Uploads</span>
        @if($canViewFiles)
            <a href="{{ $filesIndexUrl }}" class="btn btn-sm btn-outline-brand">View All Files</a>
        @endif
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>File</th>
                    <th>Year</th>
                    <th>Class</th>
                    <th>Category</th>
                    <th>Uploaded By</th>
                    <th>Date</th>
                    <th>Size</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentUploads as $file)
                    @php($chipClass = 'chip-'.(($loop->index % 6) + 1))
                    <tr>
                        <td class="d-flex align-items-center gap-2">
                            <div class="file-icon-tile {{ $file->icon_class }}"><i class="bi {{ $file->icon_name }}"></i></div>
                            <span>{{ $file->title ?: $file->file_name }}</span>
                        </td>
                        <td>{{ $file->year?->name ?? '—' }}</td>
                        <td>{{ $file->academicClass?->name ?? '—' }}</td>
                        <td>
                            <span class="chip {{ $chipClass }}"><span class="chip-dot"></span>{{ $file->category?->name ?? 'Uncategorized' }}</span>
                        </td>
                        <td>{{ $file->uploader?->name ?? 'Unknown' }}</td>
                        <td>{{ optional($file->created_at)->format('M d, Y') }}</td>
                        <td>{{ $file->size_label }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            <i class="bi bi-folder-x d-block fs-3 mb-2"></i>
                            No recent file upload found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
(function () {
    if (!window.Chart) return;

    var seriesColors = {
        blue: '#2a78d6',
        aqua: '#1baf7a',
        yellow: '#eda100',
        green: '#008300',
        violet: '#4a3aa7',
        red: '#e34948'
    };

    var categoryLabels = @json($categoryLabels);
    var categoryData = @json($categoryData);
    var trendLabels = @json($trendLabels);
    var trendData = @json($trendData);

    Chart.defaults.font.family = "'Plus Jakarta Sans', system-ui, sans-serif";

    function chartThemeColors() {
        var dark = document.documentElement.getAttribute('data-theme') === 'dark';
        return {
            tick: dark ? '#9aa6bd' : '#55617a',
            axisTick: dark ? '#64708a' : '#94a3b8',
            grid: dark ? '#212c40' : '#e7ebf1'
        };
    }

    var t = chartThemeColors();
    var chartColors = [seriesColors.blue, seriesColors.aqua, seriesColors.yellow, seriesColors.green, seriesColors.violet, seriesColors.red];
    var charts = [];

    var categoryCanvas = document.getElementById('chartFilesByCategory');
    if (categoryCanvas && categoryLabels.length) {
        charts.push(new Chart(categoryCanvas, {
            type: 'bar',
            data: {
                labels: categoryLabels,
                datasets: [{
                    data: categoryData,
                    backgroundColor: categoryLabels.map(function (_, index) { return chartColors[index % chartColors.length]; }),
                    borderRadius: 6,
                    maxBarThickness: 42
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false }, tooltip: { padding: 10, cornerRadius: 8 } },
                scales: {
                    x: { grid: { display: false }, ticks: { color: t.tick, font: { size: 11 } } },
                    y: { beginAtZero: true, precision: 0, grid: { color: t.grid }, ticks: { color: t.axisTick } }
                }
            }
        }));
    }

    var trendCanvas = document.getElementById('chartUploadsTrend');
    if (trendCanvas) {
        charts.push(new Chart(trendCanvas, {
            type: 'line',
            data: {
                labels: trendLabels,
                datasets: [{
                    label: 'Uploads',
                    data: trendData,
                    borderColor: seriesColors.blue,
                    backgroundColor: 'rgba(42, 120, 214, 0.12)',
                    fill: true,
                    tension: 0.35,
                    borderWidth: 2,
                    pointRadius: 4,
                    pointBackgroundColor: seriesColors.blue
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false }, tooltip: { padding: 10, cornerRadius: 8 } },
                scales: {
                    x: { grid: { display: false }, ticks: { color: t.tick, font: { size: 11 } } },
                    y: { beginAtZero: true, precision: 0, grid: { color: t.grid }, ticks: { color: t.axisTick } }
                }
            }
        }));
    }

    document.addEventListener('pdc:themechange', function () {
        var c = chartThemeColors();
        charts.forEach(function (chart) {
            if (chart.options.scales && chart.options.scales.x) {
                chart.options.scales.x.ticks.color = c.tick;
            }
            if (chart.options.scales && chart.options.scales.y) {
                chart.options.scales.y.ticks.color = c.axisTick;
                chart.options.scales.y.grid.color = c.grid;
            }
            chart.update();
        });
    });
})();
</script>
@endpush
