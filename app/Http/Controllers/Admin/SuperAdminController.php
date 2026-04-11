<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Graduate;
use App\Models\HigherEducationInstitution;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class SuperAdminController extends Controller
{
    public function index()
    {
        $stats = [
            'total_users'        => User::count(),
            'total_institutions' => HigherEducationInstitution::count(),
            'total_graduates'    => Graduate::count(),
            'approved_graduates' => Graduate::moeApproved()->count(),
            'pending_graduates'  => Graduate::pending()->count(),
            'flagged_graduates'  => Graduate::flagged()->count(),
        ];
        $recentUsers = User::with('roles')->latest()->take(10)->get();
        $roles = Role::all();
        return view('admin.dashboard', compact('stats', 'recentUsers', 'roles'));
    }

    public function users()
    {
        $users = User::with('roles', 'institutions')->latest()->paginate(20);
        $roles = Role::all();
        return view('admin.users', compact('users', 'roles'));
    }

    public function assignRole(Request $request, User $user)
    {
        $request->validate(['role' => 'required|exists:roles,name']);
        $user->syncRoles([$request->role]);
        $user->update(['is_active' => true]);
        return back()->with('success', "Role '{$request->role}' assigned to {$user->name}.");
    }

    public function toggleActive(User $user)
    {
        $user->update(['is_active' => !$user->is_active]);
        return back()->with('success', "User " . ($user->is_active ? 'activated' : 'deactivated') . ".");
    }

    public function institutions()
    {
        $institutions = HigherEducationInstitution::withCount('graduates')->latest()->paginate(20);
        return view('admin.institutions', compact('institutions'));
    }

    public function storeInstitution(Request $request)
    {
        $validated = $request->validate([
            'name'                   => 'required|string|max:255',
            'short_name'             => 'required|string|max:20|unique:higher_education_institutions',
            'region'                 => 'required|string|max:100',
            'city'                   => 'required|string|max:100',
            'moe_registration_number' => 'required|string|unique:higher_education_institutions',
            'phone'                  => 'nullable|string|max:20',
            'email'                  => 'nullable|email',
            'website'                => 'nullable|url',
        ]);
        $validated['created_by'] = auth()->id();
        HigherEducationInstitution::create($validated);
        return back()->with('success', 'Institution registered successfully.');
    }

    public function settings()
    {
        $settings = SystemSetting::all()->groupBy('group');
        return view('admin.settings', compact('settings'));
    }

    public function updateSettings(Request $request)
    {
        foreach ($request->settings ?? [] as $key => $value) {
            SystemSetting::setValue($key, $value);
        }
        return back()->with('success', 'Settings updated successfully.');
    }
}
