<?php

namespace App\Http\Controllers\FileManagement;

use App\Http\Controllers\Controller;

class FileController extends Controller
{
    public function index()
    {
        return view('files.index', ['title' => 'Manage Files']);
    }
}
