<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FileCategory extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'color', 'description', 'status'];

    public function files()
    {
        return $this->hasMany(AcademicFile::class, 'file_category_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
