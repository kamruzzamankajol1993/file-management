<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

class ImageUploadService
{
    public function upload(?UploadedFile $file, string $folder, ?string $oldPath = null, ?int $width = null, ?int $height = null, int $quality = 80): ?string
    {
        if (!$file) {
            return $oldPath;
        }

        $this->delete($oldPath);

        $directory = public_path('uploads/'.$folder);
        if (!File::isDirectory($directory)) {
            File::makeDirectory($directory, 0755, true, true);
        }

        $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'], true)) {
            $extension = 'jpg';
        }

        $fileName = now()->format('YmdHis').'_'.Str::random(12).'.'.$extension;
        $relativePath = 'uploads/'.$folder.'/'.$fileName;
        $savePath = public_path($relativePath);

        if ($extension === 'svg') {
            $file->move($directory, $fileName);
            return $relativePath;
        }

        $image = Image::read($file->getRealPath());

        if ($width || $height) {
            $image->scaleDown(width: $width, height: $height);
        }

        $image->save($savePath, quality: $quality);

        return $relativePath;
    }

    public function delete(?string $path): void
    {
        if (!$path) {
            return;
        }

        $fullPath = public_path($path);
        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }
    }
}
