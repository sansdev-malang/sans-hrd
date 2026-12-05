<?php

namespace App\Http\Controllers;

use App\Models\CentralEmployee;
use App\Models\SchoolUnit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with(['centralEmployee', 'linkedSchoolUnit']);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }

        $perPage = $request->input('per_page', 10);
        $perPageNum = $perPage === 'all' ? 1000000 : (int)$perPage;
        $users = $query->latest()->paginate($perPageNum)->appends($request->query());

        $centralEmployees = CentralEmployee::with('linkedSchoolUnit')->orderBy('name')->get();
        $schoolUnits = SchoolUnit::where('is_active', true)->external()->orderBy('name')->get();

        return mobile_view('admin.users.index', compact('users', 'centralEmployees', 'schoolUnits'));
    }

    public function store(Request $request)
    {
        $allowedRoles = ['super_admin', 'hrd', 'pimpinan', 'kepala_sekolah', 'waka', 'manajemen'];
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'string', Rule::in($allowedRoles)],
            'central_employee_id' => ['nullable', 'exists:central_employees,id'],
            'linked_school_unit_id' => ['nullable', 'exists:school_units,id'],
            'linked_employee_id' => ['nullable', 'integer'],
        ]);

        $linkFields = $this->resolveLinkFields($request);

        User::create(array_merge([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
        ], $linkFields));

        return redirect()->route('users.index')->with('success', 'User berhasil ditambahkan.');
    }

    public function update(Request $request, User $user)
    {
        $allowedRoles = ['super_admin', 'hrd', 'pimpinan', 'kepala_sekolah', 'waka', 'manajemen'];
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['required', 'string', Rule::in($allowedRoles)],
            'central_employee_id' => ['nullable', 'exists:central_employees,id'],
            'linked_school_unit_id' => ['nullable', 'exists:school_units,id'],
            'linked_employee_id' => ['nullable', 'integer'],
        ]);

        $data = array_merge([
            'name' => $request->name,
            'email' => $request->email,
            'role' => $request->role,
        ], $this->resolveLinkFields($request));

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        return redirect()->back()->with('success', 'User berhasil diperbarui.');
    }

    protected function resolveLinkFields(Request $request): array
    {
        $centralId = $request->input('central_employee_id') ?: null;
        $linkedUnitId = $request->input('linked_school_unit_id') ?: null;
        $linkedEmpId = $request->input('linked_employee_id') ?: null;

        if ($centralId) {
            $central = CentralEmployee::find($centralId);
            if ($central && $central->isLinkedUnitEmployee()) {
                $linkedUnitId = $central->linked_school_unit_id;
                $linkedEmpId = $central->linked_employee_id;
            }
        }

        return [
            'central_employee_id' => $centralId,
            'linked_school_unit_id' => $linkedUnitId,
            'linked_employee_id' => $linkedEmpId,
        ];
    }

    public function destroy(User $user)
    {
        if (auth()->id() === $user->id) {
            return redirect()->back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $user->delete();

        return redirect()->back()->with('success', 'User berhasil dihapus.');
    }
}
