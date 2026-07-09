<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;

class YearController extends Controller
{
    public function index()
    {
        return view('academic.years.index', ['title' => 'College Years']);
    }
}
