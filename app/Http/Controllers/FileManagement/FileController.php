<?php

namespace App\Http\Controllers\FileManagement;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\AcademicFile;
use App\Models\CollegeYear;
use App\Models\FileCategory;
use App\Models\GeneralSetting;
use App\Models\User;
use App\Services\FileUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File as FileFacade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;
use ZipArchive;

class FileController extends Controller
{
    private const MAX_SINGLE_FILE_KB = 512000; // 500 MB

    public function index(Request $request)
    {
        abort_unless($request->user()?->can('file_view'), 403);

        $files = $this->baseFileQuery($request)
            ->with(['year', 'academicClass', 'category', 'uploader'])
            ->when($request->filled('college_year_id'), fn ($query) => $query->where('college_year_id', $request->input('college_year_id')))
            ->when($request->filled('academic_class_id'), fn ($query) => $query->where('academic_class_id', $request->input('academic_class_id')))
            ->when($request->filled('file_category_id'), fn ($query) => $query->where('file_category_id', $request->input('file_category_id')))
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('file_name', 'like', "%{$search}%")
                        ->orWhere('file_type', 'like', "%{$search}%")
                        ->orWhereHas('category', fn ($cat) => $cat->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('year', fn ($year) => $year->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('academicClass', fn ($class) => $class->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $stats = $this->stats($request);
        $stats['filtered_files'] = $files->total();

        if ($request->ajax()) {
            return response()->json([
                'table' => view('files.partials.table', compact('files'))->render(),
                'grid' => view('files.partials.grid', compact('files'))->render(),
                'pagination' => view('components.ajax-pagination', ['paginator' => $files])->render(),
                'stats' => $stats,
            ]);
        }

        $yearCounts = $this->yearCounts($request);

        $years = CollegeYear::query()
            ->where('status', 'active')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(function ($year) use ($yearCounts) {
                $year->files_count = (int) ($yearCounts[(string) $year->id] ?? 0);

                return $year;
            });

        $classes = AcademicClass::query()
            ->where('status', 'active')
            ->with('year')
            ->orderBy('college_year_id')
            ->orderBy('name')
            ->get();

        $categories = FileCategory::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('files.index', [
            'title' => 'Manage Files',
            'files' => $files,
            'years' => $years,
            'classes' => $classes,
            'categories' => $categories,
            'stats' => $stats,
            'classMap' => $classes->groupBy('college_year_id')->map(fn ($items) => $items->map(fn ($class) => [
                'id' => (string) $class->id,
                'name' => $class->name,
            ])->values())->toArray(),
        ]);
    }

    public function classesByYear(Request $request, int $year)
    {
        abort_unless($request->user()?->can('file_view'), 403);

        return response()->json([
            'classes' => AcademicClass::query()
                ->where('status', 'active')
                ->where('college_year_id', $year)
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn ($class) => ['id' => (string) $class->id, 'name' => $class->name])
                ->values(),
        ]);
    }

    public function store(Request $request, FileUploadService $fileUploadService)
    {
        abort_unless($request->user()?->can('file_add'), 403);
        $this->extendRuntimeForLargeUpload();

        $data = $request->validate($this->rules(true));
        $this->validateClassBelongsToYear($data);

        try {
            $this->ensureUploadCapacity($request, (int) $request->file('file')->getSize());

            $uploaded = $fileUploadService->upload($request->file('file'));

            $file = AcademicFile::query()->create([
                'title' => $data['title'],
                'college_year_id' => $data['college_year_id'],
                'academic_class_id' => $data['academic_class_id'],
                'file_category_id' => $data['file_category_id'],
                'file_path' => $uploaded['path'],
                'file_name' => $uploaded['name'],
                'file_type' => $uploaded['type'],
                'file_size_kb' => $uploaded['size_kb'],
                'uploaded_by' => $request->user()->id,
                'status' => $data['status'] ?? 'active',
            ]);

            $this->syncUserUploadUsage((int) $file->uploaded_by);

            return $this->successResponse($request, 'File uploaded successfully.');
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            return $this->errorResponse($request, $exception, 'File upload failed.');
        }
    }

    public function update(Request $request, AcademicFile $file, FileUploadService $fileUploadService)
    {
        abort_unless($request->user()?->can('file_update'), 403);
        abort_unless($this->canAccessFile($request, $file), 403);
        $this->extendRuntimeForLargeUpload();

        $data = $request->validate($this->rules(false));
        $this->validateClassBelongsToYear($data);

        try {
            $ownerIdBeforeUpdate = (int) $file->uploaded_by;

            $payload = [
                'title' => $data['title'],
                'college_year_id' => $data['college_year_id'],
                'academic_class_id' => $data['academic_class_id'],
                'file_category_id' => $data['file_category_id'],
                'status' => $data['status'] ?? 'active',
            ];

            if ($request->hasFile('file')) {
                $this->ensureUploadCapacity($request, (int) $request->file('file')->getSize(), $file);
                $uploaded = $fileUploadService->upload($request->file('file'), 'academic-files', $file->file_path);
                $payload = array_merge($payload, [
                    'file_path' => $uploaded['path'],
                    'file_name' => $uploaded['name'],
                    'file_type' => $uploaded['type'],
                    'file_size_kb' => $uploaded['size_kb'],
                ]);
            }

            $file->update($payload);
            $this->syncUserUploadUsage($ownerIdBeforeUpdate);

            return $this->successResponse($request, 'File updated successfully.');
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            return $this->errorResponse($request, $exception, 'File update failed.');
        }
    }

    public function destroy(Request $request, AcademicFile $file, FileUploadService $fileUploadService)
    {
        abort_unless($request->user()?->can('file_delete'), 403);
        abort_unless($this->canAccessFile($request, $file), 403);

        try {
            $ownerId = (int) $file->uploaded_by;
            $fileUploadService->delete($file->file_path);
            $file->delete();
            $this->syncUserUploadUsage($ownerId);

            return $this->successResponse($request, 'File deleted successfully.');
        } catch (Throwable $exception) {
            return $this->errorResponse($request, $exception, 'File delete failed.');
        }
    }

    public function preview(Request $request, AcademicFile $file)
    {
        abort_unless($request->user()?->can('file_view'), 403);
        abort_unless($this->canAccessFile($request, $file), 403);

        if (!$file->existsOnDisk()) {
            abort(404, 'File not found on server.');
        }

        if (!$file->is_previewable) {
            return redirect()->route('files.download', $file);
        }

        $name = $file->file_name ?: basename((string) $file->file_path);

        return response()->file($file->absolutePath(), [
            'Content-Disposition' => 'inline; filename="'.addslashes($name).'"',
        ]);
    }

    public function download(Request $request, AcademicFile $file)
    {
        abort_unless($request->user()?->can('file_view'), 403);
        abort_unless($this->canAccessFile($request, $file), 403);

        if (!$file->existsOnDisk()) {
            abort(404, 'File not found on server.');
        }

        return Response::download($file->absolutePath(), $file->file_name ?: basename($file->file_path));
    }

    public function downloadAll(Request $request)
    {
        abort_unless($request->user()?->can('file_view'), 403);
        $this->extendRuntimeForLargeUpload();

        if (!class_exists(ZipArchive::class)) {
            abort(500, 'PHP ZipArchive extension is not enabled. Enable zip extension to use Download All.');
        }

        $files = $this->baseFileQuery($request)
            ->with(['year', 'academicClass', 'category'])
            ->when($request->filled('college_year_id'), fn ($query) => $query->where('college_year_id', $request->input('college_year_id')))
            ->when($request->filled('academic_class_id'), fn ($query) => $query->where('academic_class_id', $request->input('academic_class_id')))
            ->when($request->filled('file_category_id'), fn ($query) => $query->where('file_category_id', $request->input('file_category_id')))
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('file_name', 'like', "%{$search}%")
                        ->orWhere('file_type', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->get();

        if ($files->isEmpty()) {
            abort(404, 'No files found for download.');
        }

        $tempDir = storage_path('app/temp');
        if (!FileFacade::isDirectory($tempDir)) {
            FileFacade::makeDirectory($tempDir, 0755, true, true);
        }

        $zipPath = $tempDir.'/academic-files-'.now()->format('Ymd-His').'-'.uniqid().'.zip';
        $zip = new ZipArchive();

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            abort(500, 'Could not create ZIP file.');
        }

        $added = 0;
        foreach ($files as $file) {
            if (!$file->existsOnDisk()) {
                continue;
            }

            $safeFolder = $this->safeZipName(($file->year?->name ?: 'All Years').'/'.($file->academicClass?->name ?: 'No Class'));
            $safeName = $this->safeZipName(($file->title ?: pathinfo($file->file_name, PATHINFO_FILENAME)).'.'.$file->extension);
            $zip->addFile($file->absolutePath(), $safeFolder.'/'.$safeName);
            $added++;
        }

        $zip->close();

        if ($added === 0) {
            FileFacade::delete($zipPath);
            abort(404, 'No available files found on server.');
        }

        return response()->download($zipPath, 'academic-files-'.now()->format('Y-m-d-His').'.zip')->deleteFileAfterSend(true);
    }

    private function rules(bool $isStore): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'college_year_id' => ['required', 'exists:college_years,id'],
            'academic_class_id' => ['required', 'exists:academic_classes,id'],
            'file_category_id' => ['required', 'exists:file_categories,id'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'file' => [$isStore ? 'required' : 'nullable', 'file', 'max:'.self::MAX_SINGLE_FILE_KB],
        ];
    }

    private function validateClassBelongsToYear(array $data): void
    {
        $exists = AcademicClass::query()
            ->whereKey($data['academic_class_id'] ?? 0)
            ->where('college_year_id', $data['college_year_id'] ?? 0)
            ->exists();

        if (!$exists) {
            throw ValidationException::withMessages([
                'academic_class_id' => 'Selected class does not belong to the selected college year.',
            ]);
        }
    }

    private function baseFileQuery(Request $request)
    {
        $query = AcademicFile::query();
        return $this->scopeVisibleFiles($query, $request);
    }

    private function scopeVisibleFiles($query, Request $request)
    {
        if ($this->canManageAllFiles($request->user())) {
            return $query;
        }

        return $query->where('uploaded_by', $request->user()?->id);
    }

    private function canAccessFile(Request $request, AcademicFile $file): bool
    {
        return $this->canManageAllFiles($request->user()) || (int) $file->uploaded_by === (int) $request->user()?->id;
    }

    private function canManageAllFiles($user): bool
    {
        if (!$user) {
            return false;
        }

        return $user->user_type === 'admin'
            || $user->hasAnyRole(['Super Admin', 'Admin', 'super admin', 'admin', 'super-admin']);
    }

    private function ensureUploadCapacity(Request $request, int $incomingBytes, ?AcademicFile $currentFile = null): void
    {
        $owner = $currentFile?->uploader ?: $request->user();
        if (!$owner) {
            return;
        }

        [$limitMb, $capacitySource] = $this->effectiveUploadCapacityMb($owner);

        if ($limitMb <= 0) {
            return;
        }

        $usedKbQuery = AcademicFile::query()->where('uploaded_by', $owner->id);
        if ($currentFile) {
            $usedKbQuery->whereKeyNot($currentFile->id);
        }

        $usedBytes = (int) $usedKbQuery->sum('file_size_kb') * 1024;
        $limitBytes = $limitMb * 1024 * 1024;

        if (($usedBytes + $incomingBytes) > $limitBytes) {
            $remainingBytes = max(0, $limitBytes - $usedBytes);
            throw ValidationException::withMessages([
                'file' => 'Upload capacity exceeded. Limit: '.number_format($limitMb).' MB from '.$capacitySource.'. Used: '.$this->formatBytes($usedBytes).'. Remaining: '.$this->formatBytes($remainingBytes).'. Selected file: '.$this->formatBytes($incomingBytes).'.',
            ]);
        }
    }

    private function stats(Request $request): array
    {
        $visibleQuery = $this->baseFileQuery($request);
        $totalVisibleFiles = (clone $visibleQuery)->count();
        $visibleStorageBytes = (int) (clone $visibleQuery)->sum('file_size_kb') * 1024;

        $user = $request->user();
        $userUsedKb = $user ? (int) AcademicFile::query()->where('uploaded_by', $user->id)->sum('file_size_kb') : 0;
        $userUsedBytes = $userUsedKb * 1024;
        [$limitMb, $capacitySource] = $this->effectiveUploadCapacityMb($user);
        $limitBytes = $limitMb > 0 ? $limitMb * 1024 * 1024 : 0;
        $percent = $limitBytes > 0 ? min(100, round(($userUsedBytes / $limitBytes) * 100)) : 0;
        $yearCounts = $this->yearCounts($request);
        $formattedYearCounts = ['all' => number_format($totalVisibleFiles)];

        foreach ($yearCounts as $yearId => $count) {
            $formattedYearCounts[(string) $yearId] = number_format((int) $count);
        }

        if ($user) {
            $this->syncUserUploadUsage((int) $user->id, $userUsedKb);
        }

        return [
            'total_files' => number_format($totalVisibleFiles),
            'storage_used_label' => $this->formatBytes($userUsedBytes),
            'storage_limit_label' => ($limitMb > 0 ? number_format($limitMb).' MB' : 'Unlimited'),
            'storage_capacity_source' => $capacitySource,
            'storage_percent' => $percent,
            'visible_storage_label' => $this->formatBytes($visibleStorageBytes),
            'year_counts' => $formattedYearCounts,
        ];
    }

    private function effectiveUploadCapacityMb($user): array
    {
        $setting = GeneralSetting::current();
        $settingCapacity = max(0, (int) ($setting->max_file_upload_capacity_mb ?? 0));
        $userCapacity = $user?->max_file_upload_capacity_mb;

        if (is_numeric($userCapacity) && (int) $userCapacity > 0) {
            // Early seed data created the default Super Admin with 100 MB. That was a seed default,
            // not a manually configured user-wise limit. Keep manual user limits, but let that seeded
            // default fall back to General Settings so the Settings value shows correctly.
            if (
                (int) $userCapacity === 100
                && $settingCapacity > 0
                && $settingCapacity !== 100
                && ($user?->email === 'admin@pioneerdental.edu' || $user?->hasAnyRole(['Super Admin', 'super admin', 'Admin', 'admin']))
            ) {
                return [$settingCapacity, 'General Settings'];
            }

            return [max(0, (int) $userCapacity), 'User Setting'];
        }

        return [$settingCapacity, 'General Settings'];
    }

    private function yearCounts(Request $request): array
    {
        $query = AcademicFile::query();
        $this->scopeVisibleFiles($query, $request);

        return $query
            ->select('college_year_id', DB::raw('COUNT(*) as total'))
            ->groupBy('college_year_id')
            ->pluck('total', 'college_year_id')
            ->mapWithKeys(fn ($count, $yearId) => [(string) $yearId => (int) $count])
            ->toArray();
    }

    private function syncUserUploadUsage(?int $userId, ?int $knownKb = null): void
    {
        if (!$userId || !Schema::hasColumn('users', 'total_uploaded_file_size_kb')) {
            return;
        }

        $totalKb = $knownKb ?? (int) AcademicFile::query()->where('uploaded_by', $userId)->sum('file_size_kb');
        User::query()->whereKey($userId)->update(['total_uploaded_file_size_kb' => $totalKb]);
    }

    private function extendRuntimeForLargeUpload(): void
    {
        @set_time_limit(0);
        @ini_set('max_execution_time', '0');
        @ini_set('max_input_time', '0');
        @ini_set('memory_limit', '1024M');
        @ini_set('post_max_size', '520M');
        @ini_set('upload_max_filesize', '500M');
        @ignore_user_abort(true);
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2).' GB';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2).' MB';
        }
        return number_format(max($bytes, 0) / 1024, 0).' KB';
    }

    private function safeZipName(string $name): string
    {
        $name = trim(preg_replace('/[\\\\:\\*\\?"<>\\|]+/', '-', $name));
        return $name !== '' ? $name : 'file';
    }

    private function successResponse(Request $request, string $message)
    {
        if ($request->ajax()) {
            return response()->json([
                'message' => $message,
                'stats' => $this->stats($request),
            ]);
        }

        return back()->with('success', $message);
    }

    private function errorResponse(Request $request, Throwable $exception, string $message)
    {
        $errorId = 'PDC-FILE-'.now()->format('YmdHis').'-'.strtoupper(substr(md5($exception->getMessage().microtime(true)), 0, 8));

        Log::error($message, [
            'error_id' => $errorId,
            'exception' => get_class($exception),
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString(),
        ]);

        $payload = [
            'message' => $message.' '.$exception->getMessage(),
            'error_id' => $errorId,
            'exception' => get_class($exception),
            'exception_file' => $exception->getFile(),
            'exception_line' => $exception->getLine(),
            'log_file' => storage_path('logs/laravel.log'),
        ];

        if ($request->ajax()) {
            return response()->json($payload, 500);
        }

        return back()->withInput()->withErrors(['file' => $payload['message'].' Error ID: '.$errorId]);
    }
}
