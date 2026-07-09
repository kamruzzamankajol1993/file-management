<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CollegeYear extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'session_id', 'description', 'sort_order', 'status'];

    public function session()
    {
        return $this->belongsTo(CollegeSession::class, 'session_id');
    }

    public function classes()
    {
        return $this->hasMany(AcademicClass::class, 'college_year_id');
    }

    public function files()
    {
        return $this->hasMany(AcademicFile::class, 'college_year_id');
    }
}
