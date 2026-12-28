<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;

class StaffController extends Controller
{
    /**
     * 全ユーザーのスタッフ一覧（PG10）を出す
     *
     * @return View  スタッフ一覧画面
     */
    public function list(): View
    {
        return view('admin.staff-list', [
            'users' => User::orderBy('id')->get(),
        ]);
    }
}
