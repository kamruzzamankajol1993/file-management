<?php

namespace App\Http\Controllers;

use App\Models\AcademicClass;
use App\Models\AcademicFile;
use App\Models\CollegeYear;
use App\Models\FileCategory;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $canSeeAllFiles = $this->canSeeAllFiles($user);

        $visibleFilesQuery = $this->visibleFilesQuery($user);

        $stats = [
            'college_years' => CollegeYear::query()->count(),
            'classes' => AcademicClass::query()->count(),
            'file_categories' => FileCategory::query()->count(),
            'files' => (clone $visibleFilesQuery)->count(),
        ];

        $categoryChart = $this->filesByCategory($user);
        $uploadsTrend = $this->uploadsTrend($user);

        $recentUploads = (clone $visibleFilesQuery)
            ->with(['year', 'academicClass', 'category', 'uploader'])
            ->latest()
            ->limit(5)
            ->get();

        return view('dashboard.index', [
            'stats' => $stats,
            'categoryChart' => $categoryChart,
            'uploadsTrend' => $uploadsTrend,
            'recentUploads' => $recentUploads,
            'canSeeAllFiles' => $canSeeAllFiles,
        ]);
    }

    private function visibleFilesQuery($user): Builder
    {
        $query = AcademicFile::query();

        if (!$this->canSeeAllFiles($user)) {
            $query->where('uploaded_by', $user?->id);
        }

        return $query;
    }

    private function canSeeAllFiles($user): bool
    {
        if (!$user) {
            return false;
        }

        $roleNames = ['Super Admin', 'Admin', 'super admin', 'admin', 'super-admin'];

        return ($user->user_type ?? null) === 'admin'
            || (method_exists($user, 'hasAnyRole') && $user->hasAnyRole($roleNames));
    }

    private function filesByCategory($user): array
    {
        $counts = $this->visibleFilesQuery($user)
            ->select('file_category_id', DB::raw('COUNT(*) as total'))
            ->groupBy('file_category_id')
            ->pluck('total', 'file_category_id');

        $categoryIds = $counts->keys()->filter()->values();
        $categories = FileCategory::query()
            ->whereIn('id', $categoryIds)
            ->orderBy('name')
            ->get()
            ->map(function (FileCategory $category) use ($counts) {
                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'total' => (int) ($counts[$category->id] ?? 0),
                ];
            })
            ->filter(fn (array $item) => $item['total'] > 0)
            ->values();

        $uncategorized = (int) ($counts[null] ?? 0);
        if ($uncategorized > 0) {
            $categories->push([
                'id' => null,
                'name' => 'Uncategorized',
                'total' => $uncategorized,
            ]);
        }

        return [
            'labels' => $categories->pluck('name')->values()->all(),
            'data' => $categories->pluck('total')->values()->all(),
            'rows' => $categories->all(),
        ];
    }

    private function uploadsTrend($user): array
    {
        $months = collect(range(5, 0))->map(function (int $back) {
            $date = now()->copy()->subMonths($back)->startOfMonth();

            return [
                'key' => $date->format('Y-m'),
                'label' => $date->format('M'),
                'total' => 0,
            ];
        });

        $start = now()->copy()->subMonths(5)->startOfMonth();
        $end = now()->copy()->endOfMonth();

        $uploadedAt = $this->visibleFilesQuery($user)
            ->whereBetween('created_at', [$start, $end])
            ->get(['created_at'])
            ->groupBy(fn (AcademicFile $file) => optional($file->created_at)->format('Y-m'))
            ->map(fn ($items) => $items->count());

        $rows = $months->map(function (array $month) use ($uploadedAt) {
            $month['total'] = (int) ($uploadedAt[$month['key']] ?? 0);

            return $month;
        })->values();

        return [
            'labels' => $rows->pluck('label')->all(),
            'data' => $rows->pluck('total')->all(),
            'rows' => $rows->all(),
        ];
    }
}
