<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JenisTanaman;

class TanamanController extends Controller
{
    public function index()
    {
        $daftar = JenisTanaman::orderBy('nama')->get(['id', 'nama', 'slug', 'deskripsi']);
        return response()->json($daftar);
    }
}
