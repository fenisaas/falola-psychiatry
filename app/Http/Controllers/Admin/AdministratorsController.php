<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Administrator;
use App\Support\AdministratorAccounts;
use App\Support\AdminPassword;
use App\Support\AdminRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdministratorsController extends Controller
{
    public function index(): View
    {
        return view('admin.administrators.index', [
            'administrators' => Administrator::query()->orderBy('name')->orderBy('id')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.administrators.create');
    }

    public function store(Request $request, AdministratorAccounts $accounts): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:254'],
            'role' => ['required', Rule::enum(AdminRole::class)],
            'password' => [...AdminPassword::rules(), 'confirmed'],
        ]);

        $accounts->add(
            $request->user('admin'),
            $data['name'],
            Str::lower($data['email']),
            $data['password'],
            AdminRole::from($data['role']),
        );

        return redirect()->route('admin.administrators.index')->with('status', 'Administrator created.');
    }

    public function edit(Administrator $administrator): View
    {
        return view('admin.administrators.edit', ['administrator' => $administrator]);
    }

    public function update(Request $request, Administrator $administrator, AdministratorAccounts $accounts): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::enum(AdminRole::class)],
            'active' => ['required', 'boolean'],
        ]);

        $accounts->updateAccess(
            $request->user('admin'),
            $administrator,
            AdminRole::from($data['role']),
            (bool) $data['active'],
        );

        return redirect()->route('admin.administrators.index')->with('status', 'Administrator access saved.');
    }
}
