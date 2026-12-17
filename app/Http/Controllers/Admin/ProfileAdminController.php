<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileAdminController extends Controller
{
    /**
     * Display the User Profile Overview with live preview.
     */
    public function index(Request $request)
    {
        $userId = $request->query('user_id');
        $user = $userId ? User::find($userId) : auth()->user();

        if (!$user) {
            $user = User::first();
        }

        $allUsers = User::latest()->take(20)->get();

        return view('admin.profile', compact('user', 'allUsers'));
    }

    /**
     * Show Admin Own Account Profile Edit Page (Name, Email, Avatar Picture, Password).
     */
    public function editAdminProfile()
    {
        $admin = Auth::user();
        return view('admin.account_profile', compact('admin'));
    }

    /**
     * Update Admin Own Account Profile (Name, Email, Phone, Avatar Picture, Optional Password).
     */
    public function updateAdminProfile(Request $request)
    {
        $admin = Auth::user();
        if (!$admin) {
            return redirect()->route('admin.login');
        }

        $request->validate([
            'name'         => ['required', 'string', 'max:120'],
            'email'        => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($admin->id)],
            'phone'        => ['nullable', 'string', 'max:30'],
            'avatar'       => ['nullable', 'file', 'mimes:jpeg,png,jpg,webp,gif,avif', 'max:10240'],
            'new_password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ]);

        $admin->name = trim($request->input('name'));
        $admin->nickname = trim($request->input('name'));
        $admin->email = strtolower(trim($request->input('email')));
        if ($request->filled('phone')) {
            $admin->phone = trim($request->input('phone'));
        }

        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $uploadDir = public_path('uploads/avatars');
            if (!File::isDirectory($uploadDir)) {
                File::makeDirectory($uploadDir, 0777, true, true);
            }
            $filename = 'admin_' . $admin->id . '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move($uploadDir, $filename);
            $admin->avatar = 'uploads/avatars/' . $filename;
        }

        if ($request->filled('new_password')) {
            $admin->password = Hash::make($request->input('new_password'));
        }

        $admin->save();

        return back()->with('success', 'Admin profile updated successfully!');
    }
}
