<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    /**
     * Daftar departemen/role yang tersedia di PT Bevananda Mustika.
     */
    private function availableDepartments(): array
    {
        return [
            'admin'              => 'Administrator (IT / System)',
            'mr'                 => 'Management Representative (MR)',
            'sales_admin'        => 'Sales Admin',
            'qc'                 => 'Quality Control (QC)',
            'ppic'               => 'PPIC',
            'finance'            => 'Finance',
            'director_sales'     => 'Direktur Sales',
            'director_operation' => 'Direktur Operation',
            'director_finance'   => 'Direktur Keuangan',
        ];
    }

    public function index(Request $request)
    {
        abort_unless(auth()->user()->hasDepartment('admin'), 403, 'Akses khusus Administrator.');

        $search = $request->input('search');

        $users = User::query()
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('department', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', [
            'users'       => $users,
            'departments' => $this->availableDepartments(),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->hasDepartment('admin'), 403, 'Akses khusus Administrator.');

        $validated = $request->validate([
            'name'       => 'required|string|max:255',
            'email'      => 'required|email|max:255|unique:users,email',
            'department' => ['required', 'string', Rule::in(array_keys($this->availableDepartments()))],
            'position'   => 'nullable|string|max:100',
            'password'   => 'required|string|min:6|confirmed',
        ]);

        User::create([
            'name'       => $validated['name'],
            'email'      => $validated['email'],
            'department' => $validated['department'],
            'position'   => $validated['position'] ?? null,
            'password'   => Hash::make($validated['password']),
        ]);

        return back()->with('success', "Akun pengguna {$validated['name']} berhasil ditambahkan.");
    }

    public function update(Request $request, User $user)
    {
        abort_unless(auth()->user()->hasDepartment('admin'), 403, 'Akses khusus Administrator.');

        $validated = $request->validate([
            'name'       => 'required|string|max:255',
            'email'      => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'department' => ['required', 'string', Rule::in(array_keys($this->availableDepartments()))],
            'position'   => 'nullable|string|max:100',
            'password'   => 'nullable|string|min:6|confirmed',
        ]);

        $data = [
            'name'       => $validated['name'],
            'email'      => $validated['email'],
            'department' => $validated['department'],
            'position'   => $validated['position'] ?? null,
        ];

        if (!empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return back()->with('success', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    public function destroy(User $user)
    {
        abort_unless(auth()->user()->hasDepartment('admin'), 403, 'Akses khusus Administrator.');

        if ($user->id === auth()->id()) {
            return back()->withErrors(['user' => 'Anda tidak dapat menghapus akun Anda sendiri yang sedang login.']);
        }

        $name = $user->name;
        $user->delete();

        return back()->with('success', "Akun pengguna {$name} berhasil dihapus.");
    }
}
