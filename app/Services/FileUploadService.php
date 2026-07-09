<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class FileUploadService
{
    public function upload(UploadedFile $file, string $directory = 'academic-files', ?string $oldPath = null): array
    {
        if ($oldPath) {
            $this->delete($oldPath);
        }

        $folder = trim($directory, '/').'/'.now()->format('Y/m');
        $absoluteDirectory = public_path('uploads/'.$folder);

        if (!File::isDirectory($absoluteDirectory)) {
            File::makeDirectory($absoluteDirectory, 0755, true, true);
        }

        $originalName = $file->getClientOriginalName();
        $extension = $file->getClientOriginalExtension();
        $baseName = pathinfo($originalName, PATHINFO_FILENAME);
        $safeBaseName = Str::slug(Str::limit($baseName, 80, '')) ?: 'file';
        $fileName = $safeBaseName.'-'.now()->format('YmdHis').'-'.Str::lower(Str::random(8));
        if ($extension) {
            $fileName .= '.'.Str::lower($extension);
        }

        $file->move($absoluteDirectory, $fileName);

        $relativePath = 'public/uploads/'.$folder.'/'.$fileName;

        return [
            'path' => $relativePath,
            'name' => $originalName,
            'type' => $file->getClientMimeType() ?: $file->getMimeType(),
            'extension' => Str::lower($extension ?: pathinfo($fileName, PATHINFO_EXTENSION)),
            'size_kb' => (int) ceil(File::size(base_path($relativePath)) / 1024),
        ];
    }

    public function delete(?string $path): void
    {
        if (!$path) {
            return;
        }

        $absolutePath = base_path($path);
        if (File::exists($absolutePath) && File::isFile($absolutePath)) {
            File::delete($absolutePath);
        }
    }
}
