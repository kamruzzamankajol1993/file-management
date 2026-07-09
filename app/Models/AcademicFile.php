<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class AcademicFile extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'college_year_id',
        'academic_class_id',
        'file_category_id',
        'file_path',
        'file_name',
        'file_type',
        'file_size_kb',
        'uploaded_by',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'file_size_kb' => 'integer',
        ];
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function category()
    {
        return $this->belongsTo(FileCategory::class, 'file_category_id');
    }

    public function year()
    {
        return $this->belongsTo(CollegeYear::class, 'college_year_id');
    }

    public function academicClass()
    {
        return $this->belongsTo(AcademicClass::class, 'academic_class_id');
    }

    public function getSizeLabelAttribute(): string
    {
        $bytes = (int) $this->file_size_kb * 1024;

        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2).' GB';
        }

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2).' MB';
        }

        return number_format(max($bytes, 0) / 1024, 0).' KB';
    }

    public function getDownloadUrlAttribute(): string
    {
        return route('files.download', $this);
    }

    public function getExtensionAttribute(): string
    {
        return Str::lower(pathinfo((string) $this->file_name, PATHINFO_EXTENSION) ?: pathinfo((string) $this->file_path, PATHINFO_EXTENSION));
    }

    public function getIconClassAttribute(): string
    {
        return match (true) {
            in_array($this->extension, ['pdf'], true) => 'ft-pdf',
            in_array($this->extension, ['doc', 'docx', 'txt', 'rtf'], true) => 'ft-doc',
            in_array($this->extension, ['ppt', 'pptx'], true) => 'ft-ppt',
            in_array($this->extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'], true) => 'ft-img',
            in_array($this->extension, ['mp4', 'mkv', 'mov', 'avi', 'webm'], true) => 'ft-vid',
            in_array($this->extension, ['zip', 'rar', '7z', 'tar', 'gz'], true) => 'ft-zip',
            default => 'ft-doc',
        };
    }

    public function getIconNameAttribute(): string
    {
        return match (true) {
            in_array($this->extension, ['pdf'], true) => 'bi-filetype-pdf',
            in_array($this->extension, ['doc', 'docx'], true) => 'bi-filetype-doc',
            in_array($this->extension, ['ppt', 'pptx'], true) => 'bi-filetype-ppt',
            in_array($this->extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'], true) => 'bi-file-earmark-image',
            in_array($this->extension, ['mp4', 'mkv', 'mov', 'avi', 'webm'], true) => 'bi-camera-reels',
            in_array($this->extension, ['mp3', 'wav', 'aac', 'ogg'], true) => 'bi-file-earmark-music',
            in_array($this->extension, ['zip', 'rar', '7z', 'tar', 'gz'], true) => 'bi-file-earmark-zip',
            default => 'bi-file-earmark',
        };
    }

    public function getIsPreviewableAttribute(): bool
    {
        return in_array($this->extension, [
            'pdf',
            'jpg', 'jpeg', 'png', 'gif', 'webp', 'svg',
            'mp4', 'webm', 'mov',
            'mp3', 'wav', 'ogg', 'aac',
            'txt', 'csv', 'json', 'xml', 'html', 'htm', 'md',
        ], true);
    }

    public function getPreviewUrlAttribute(): string
    {
        return route('files.preview', $this);
    }

    public function absolutePath(): string
    {
        return base_path((string) $this->file_path);
    }

    public function existsOnDisk(): bool
    {
        return $this->file_path && File::exists($this->absolutePath());
    }
}
