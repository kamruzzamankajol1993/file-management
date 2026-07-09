<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'photo',
        'designation_id',
        'user_type',
        'status',
        'max_file_upload_capacity_mb',
        'total_uploaded_file_size_kb',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'max_file_upload_capacity_mb' => 'integer',
            'total_uploaded_file_size_kb' => 'integer',
        ];
    }

    public function designation()
    {
        return $this->belongsTo(Designation::class);
    }

    public function uploadedFiles()
    {
        return $this->hasMany(AcademicFile::class, 'uploaded_by');
    }


    public function getTotalUploadedSizeLabelAttribute(): string
    {
        $bytes = (int) $this->total_uploaded_file_size_kb * 1024;

        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2).' GB';
        }

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2).' MB';
        }

        return number_format(max($bytes, 0) / 1024, 0).' KB';
    }

    public function getPhotoUrlAttribute(): string
    {
        return $this->photo ? asset('public/'.$this->photo) : asset('public/assets/images/default-avatar.png');
    }

    public function getInitialsAttribute(): string
    {
        $words = preg_split('/\s+/', trim($this->name));
        $first = isset($words[0]) ? mb_substr($words[0], 0, 1) : 'U';
        $last = count($words) > 1 ? mb_substr(end($words), 0, 1) : '';

        return mb_strtoupper($first.$last);
    }
}
