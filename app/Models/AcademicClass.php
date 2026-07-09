<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AcademicClass extends Model
{
    use HasFactory;

    protected $fillable = ['college_year_id', 'name', 'code', 'status'];

    public function year()
    {
        return $this->belongsTo(CollegeYear::class, 'college_year_id');
    }
}
