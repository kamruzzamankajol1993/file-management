<?php

namespace App\Http\Controllers\FileManagement;

use App\Http\Controllers\Controller;

class FileCategoryController extends Controller
{
    public function index()
    {
        return view('files.categories.index', ['title' => 'File Categories']);
    }
}
