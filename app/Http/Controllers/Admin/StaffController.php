<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;

class StaffController extends Controller
{
    public function list(): View
    {
        return view('admin.staff-list', [
            'users' => User::staff()->orderBy('id')->get(),
        ]);
    }
}
