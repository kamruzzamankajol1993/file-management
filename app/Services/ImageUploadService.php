<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Throwable;

class ImageUploadService
{
    /**
     * Upload an image to public/uploads/{folder}.
     *
     * Compatible with Intervention Image Laravel package variants where the
     * manager API may expose read(), make(), or neither. If Intervention cannot
     * process the file in the installed version, native GD/final file move is
     * used so upload never crashes because of ImageManager::read().
     */
    public function upload(
        ?UploadedFile $file,
        string $folder,
        ?string $oldPath = null,
        ?int $width = null,
        ?int $height = null,
        int $quality = 85
    ): ?string {
        if (!$file) {
            return $oldPath;
        }

        $directory = public_path('uploads/'.$folder);
        if (!File::isDirectory($directory)) {
            File::makeDirectory($directory, 0755, true, true);
        }

        $extension = strtolower($file->getClientOriginalExtension() ?: 'png');
        if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $extension = 'png';
        }

        $fileName = now()->format('YmdHis').'_'.Str::random(12).'.'.$extension;
        $relativePath = 'uploads/'.$folder.'/'.$fileName;
        $savePath = public_path($relativePath);

        $saved = $this->saveWithIntervention($file, $savePath, $width, $height, $quality)
            || $this->saveWithNativeGd($file, $savePath, $extension, $width, $height, $quality)
            || $file->move($directory, $fileName);

        if ($saved && File::exists($savePath)) {
            $this->delete($oldPath);
            return $relativePath;
        }

        return $oldPath;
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

    private function saveWithIntervention(UploadedFile $file, string $savePath, ?int $width, ?int $height, int $quality): bool
    {
        try {
            $image = null;

            // Laravel facade root: supports both read() based and make() based integrations.
            if (class_exists('Intervention\\Image\\Laravel\\Facades\\Image')) {
                $facade = 'Intervention\\Image\\Laravel\\Facades\\Image';
                $manager = $facade::getFacadeRoot();

                if ($manager && method_exists($manager, 'read')) {
                    $image = $manager->read($file->getRealPath());
                } elseif ($manager && method_exists($manager, 'make')) {
                    $image = $manager->make($file->getRealPath());
                }
            }

            // Direct ImageManager fallback for packages where the facade root is not bound yet.
            if (!$image && class_exists('Intervention\\Image\\ImageManager')) {
                $managerClass = 'Intervention\\Image\\ImageManager';
                $manager = null;

                if (class_exists('Intervention\\Image\\Drivers\\Gd\\Driver')) {
                    $driverClass = 'Intervention\\Image\\Drivers\\Gd\\Driver';
                    $manager = new $managerClass(new $driverClass());
                } else {
                    try {
                        $manager = app($managerClass);
                    } catch (Throwable $e) {
                        $manager = null;
                    }
                }

                if ($manager && method_exists($manager, 'read')) {
                    $image = $manager->read($file->getRealPath());
                } elseif ($manager && method_exists($manager, 'make')) {
                    $image = $manager->make($file->getRealPath());
                }
            }

            if (!$image) {
                return false;
            }

            if ($width || $height) {
                if (method_exists($image, 'scaleDown')) {
                    $image->scaleDown($width, $height);
                } elseif (method_exists($image, 'resize')) {
                    $image->resize($width, $height, function ($constraint) {
                        $constraint->aspectRatio();
                        $constraint->upsize();
                    });
                }
            }

            if (method_exists($image, 'save')) {
                try {
                    $image->save($savePath, $quality);
                } catch (Throwable $e) {
                    $image->save($savePath);
                }

                return File::exists($savePath);
            }
        } catch (Throwable $e) {
            return false;
        }

        return false;
    }

    private function saveWithNativeGd(UploadedFile $file, string $savePath, string $extension, ?int $width, ?int $height, int $quality): bool
    {
        if (!extension_loaded('gd')) {
            return false;
        }

        $sourcePath = $file->getRealPath();
        if (!$sourcePath) {
            return false;
        }

        try {
            $source = match ($extension) {
                'jpg', 'jpeg' => function_exists('imagecreatefromjpeg') ? imagecreatefromjpeg($sourcePath) : false,
                'png' => function_exists('imagecreatefrompng') ? imagecreatefrompng($sourcePath) : false,
                'webp' => function_exists('imagecreatefromwebp') ? imagecreatefromwebp($sourcePath) : false,
                default => false,
            };

            if (!$source) {
                return false;
            }

            $sourceWidth = imagesx($source);
            $sourceHeight = imagesy($source);

            if ($width || $height) {
                $targetWidth = $width ?: (int) round($sourceWidth * ($height / $sourceHeight));
                $targetHeight = $height ?: (int) round($sourceHeight * ($width / $sourceWidth));

                $ratio = min($targetWidth / $sourceWidth, $targetHeight / $sourceHeight, 1);
                $targetWidth = max(1, (int) round($sourceWidth * $ratio));
                $targetHeight = max(1, (int) round($sourceHeight * $ratio));

                $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
                imagealphablending($canvas, false);
                imagesavealpha($canvas, true);

                $transparent = imagecolorallocatealpha($canvas, 255, 255, 255, 127);
                imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $transparent);

                imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $sourceWidth, $sourceHeight);
                imagedestroy($source);
                $source = $canvas;
            }

            $result = match ($extension) {
                'jpg', 'jpeg' => imagejpeg($source, $savePath, $quality),
                'png' => imagepng($source, $savePath, 6),
                'webp' => function_exists('imagewebp') ? imagewebp($source, $savePath, $quality) : false,
                default => false,
            };

            imagedestroy($source);

            return (bool) $result && File::exists($savePath);
        } catch (Throwable $e) {
            return false;
        }
    }
}
