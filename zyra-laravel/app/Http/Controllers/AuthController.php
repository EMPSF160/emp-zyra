<?php

namespace App\Http\Controllers;

use App\Models\PortalUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showEmployeeLogin(): View
    {
        return view('auth.login-employee');
    }

    public function loginEmployee(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string'],
        ]);

        $user = PortalUser::where('employee_id', trim($data['employee_id']))
            ->where('role', 'EMPLOYEE')
            ->first();

        if (!$user || $data['password'] !== (string) $user->password_plain) {
            return back()->withInput(['employee_id' => $data['employee_id']])
                ->with('error', 'Invalid Employee ID or password.');
        }

        $request->session()->put('portal_user_id', $user->id);

        return redirect()->route('employee.dashboard');
    }

    public function showHrLogin(): View
    {
        return view('auth.login-hr');
    }

    public function loginHr(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string'],
        ]);

        $user = PortalUser::where('username', trim($data['username']))
            ->whereIn('role', ['HR', 'MD'])
            ->first();

        if (!$user || $data['password'] !== (string) $user->password_plain) {
            return back()->withInput(['username' => $data['username']])
                ->with('error', 'Invalid username or password.');
        }

        $request->session()->put('portal_user_id', $user->id);

        return redirect()->route('admin.employees.index');
    }

    public function showMdLogin(): View
    {
        return view('auth.login-md');
    }

    public function loginMd(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string'],
        ]);

        $user = PortalUser::where('username', trim($data['username']))
            ->where('role', 'MD')
            ->first();

        if (!$user || $data['password'] !== (string) $user->password_plain) {
            return back()->withInput(['username' => $data['username']])
                ->with('error', 'Invalid MD username or password.');
        }

        $request->session()->put('portal_user_id', $user->id);

        return redirect()->route('admin.employees.index');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function showRegisterHr(): View
    {
        $hrList = PortalUser::where('role', 'HR')->orderByDesc('created_at')->get();

        return view('auth.register-hr', compact('hrList'));
    }

    public function storeHr(Request $request): RedirectResponse
    {
        $portalUser = $request->attributes->get('portal_user');

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:200'],
            'username' => ['required', 'string', 'max:100', 'unique:zyra_users,username'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        PortalUser::create([
            'role' => 'HR',
            'full_name' => trim($data['full_name']),
            'username' => trim($data['username']),
            'password_plain' => $data['password'],
            'created_by' => $portalUser->id,
        ]);

        return redirect()->route('admin.hr.create')
            ->with('success', 'HR account created successfully! Username: ' . trim($data['username']));
    }
}
