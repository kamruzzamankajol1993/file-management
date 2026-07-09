<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CollegeYear extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'session_id', 'sort_order', 'status'];

    public function session()
    {
        return $this->belongsTo(CollegeSession::class, 'session_id');
    }
}
