<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;

class ActivityLogController extends Controller
{
    public function index()
    {
        return view('admin.activity', ['logs' => AdminActivityLog::with('admin')->latest('id')->paginate(25)]);
    }
}
