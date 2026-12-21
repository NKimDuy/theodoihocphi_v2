<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Người dùng tự đổi mật khẩu. */
class MatKhauController extends Controller
{
    public function form(): View
    {
        return view('auth.doi-mat-khau');
    }

    public function doi(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->validate([
            'mat_khau_hien_tai' => [$user->password ? 'required' : 'nullable', 'string'],
            'mat_khau_moi' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [], ['mat_khau_hien_tai' => 'mật khẩu hiện tại', 'mat_khau_moi' => 'mật khẩu mới']);

        if ($user->password && ! Hash::check((string) $request->input('mat_khau_hien_tai'), $user->password)) {
            return back()->withErrors(['mat_khau_hien_tai' => 'Mật khẩu hiện tại không đúng.']);
        }

        $user->forceFill(['password' => $request->input('mat_khau_moi'), 'mat_khau_cu' => null, 'mat_khau_cu_2' => null])->save();

        return back()->with('success', 'Đã đổi mật khẩu.');
    }
}
