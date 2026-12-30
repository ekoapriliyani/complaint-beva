<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    /**
     * Daftar departemen/role yang tersedia di PT Bevananda Mustika.
     */
    private function availableDepartments(): array
    {
        return Department::where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'code')
            ->toArray();
    }

    public function index(Request $request)
    {
        abort_unless(auth()->user()->canAccess('users.manage'), 403, 'Anda tidak memiliki hak akses Manajemen User.');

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
            'users' => $users,
            'departments' => $this->availableDepartments(),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->canAccess('users.manage'), 403, 'Anda tidak memiliki hak akses Manajemen User.');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'whatsapp_number' => 'nullable|string|max:30',
            'receive_notifications' => 'nullable|boolean',
            'department' => ['required', 'string', Rule::in(array_keys($this->availableDepartments()))],
            'position' => 'nullable|string|max:100',
            'password' => 'required|string|min:6|confirmed',
            'signature' => 'nullable|file|mimes:png|max:2048',
        ]);

        $signaturePath = null;
        if ($request->hasFile('signature')) {
            $signaturePath = $request->file('signature')->store('signatures', 'public');
        }

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'whatsapp_number' => $validated['whatsapp_number'] ?? null,
            'receive_notifications' => $request->boolean('receive_notifications'),
            'department' => $validated['department'],
            'position' => $validated['position'] ?? null,
            'password' => Hash::make($validated['password']),
            'signature_path' => $signaturePath,
        ]);

        return back()->with('success', "Akun pengguna {$validated['name']} berhasil ditambahkan.");
    }

    public function update(Request $request, User $user)
    {
        abort_unless(auth()->user()->canAccess('users.manage'), 403, 'Anda tidak memiliki hak akses Manajemen User.');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'whatsapp_number' => 'nullable|string|max:30',
            'receive_notifications' => 'nullable|boolean',
            'department' => ['required', 'string', Rule::in(array_keys($this->availableDepartments()))],
            'position' => 'nullable|string|max:100',
            'password' => 'nullable|string|min:6|confirmed',
            'signature' => 'nullable|file|mimes:png|max:2048',
            'remove_signature' => 'nullable|boolean',
        ]);

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'whatsapp_number' => $validated['whatsapp_number'] ?? null,
            'receive_notifications' => $request->boolean('receive_notifications'),
            'department' => $validated['department'],
            'position' => $validated['position'] ?? null,
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        // Hapus tanda tangan jika dicentang
        if ($request->boolean('remove_signature') && $user->signature_path) {
            Storage::disk('public')->delete($user->signature_path);
            $data['signature_path'] = null;
        }

        // Ganti dengan file tanda tangan PNG baru jika diunggah
        if ($request->hasFile('signature')) {
            if ($user->signature_path) {
                Storage::disk('public')->delete($user->signature_path);
            }
            $data['signature_path'] = $request->file('signature')->store('signatures', 'public');
        }

        $user->update($data);

        return back()->with('success', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    public function destroy(User $user)
    {
        abort_unless(auth()->user()->canAccess('users.manage'), 403, 'Anda tidak memiliki hak akses Manajemen User.');

        if ($user->id === auth()->id()) {
            return back()->withErrors(['user' => 'Anda tidak dapat menghapus akun Anda sendiri yang sedang login.']);
        }

        if ($user->signature_path) {
            Storage::disk('public')->delete($user->signature_path);
        }

        $name = $user->name;
        $user->delete();

        return back()->with('success', "Akun pengguna {$name} berhasil dihapus.");
    }
}
