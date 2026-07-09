<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
}
