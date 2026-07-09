<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;

class AcademicClassController extends Controller
{
    public function index()
    {
        return view('academic.classes.index', ['title' => 'Classes']);
    }
}
