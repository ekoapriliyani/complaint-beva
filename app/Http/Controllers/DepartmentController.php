<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Module;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DepartmentController extends Controller
{
    private function authorizeAdmin(): void
    {
        abort_unless(
            auth()->user()->hasDepartment('admin') || auth()->user()->canAccess('departments.manage'),
            403,
            'Akses khusus Administrator / pengelola hak akses.'
        );
    }

    public function index()
    {
        $this->authorizeAdmin();

        $departments = Department::with('modules')
            ->withCount('users')
            ->orderBy('id')
            ->get();

        // Kelompokkan modul berdasarkan kolom 'group' agar tampilan matrix rapi
        $groupedModules = Module::orderBy('id')->get()->groupBy('group');

        return view('departments.index', [
            'departments'    => $departments,
            'groupedModules' => $groupedModules,
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'code'        => 'required|string|max:50|alpha_dash|unique:departments,code',
            'name'        => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'is_active'   => 'nullable|boolean',
        ]);

        Department::create([
            'code'        => Str::snake(strtolower($validated['code'])),
            'name'        => $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_active'   => $request->boolean('is_active', true),
        ]);

        return back()->with('success', "Departemen {$validated['name']} berhasil ditambahkan.");
    }

    public function update(Request $request, Department $department)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'code'        => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('departments', 'code')->ignore($department->id)],
            'name'        => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'is_active'   => 'nullable|boolean',
        ]);

        // Hindari mengubah kode 'admin' atau menonaktifkannya agar tidak terkunci dari sistem
        if ($department->code === 'admin') {
            $validated['code'] = 'admin';
            $isActive = true;
        } else {
            $isActive = $request->boolean('is_active');
        }

        $oldCode = $department->code;
        $newCode = Str::snake(strtolower($validated['code']));

        $department->update([
            'code'        => $newCode,
            'name'        => $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_active'   => $isActive,
        ]);

        // Sinkronkan kode departemen pada tabel users jika kode departemen diubah
        if ($oldCode !== $newCode) {
            \App\Models\User::where('department', $oldCode)->update(['department' => $newCode]);
        }

        return back()->with('success', "Data departemen {$department->name} berhasil diperbarui.");
    }

    public function destroy(Department $department)
    {
        $this->authorizeAdmin();

        if ($department->code === 'admin') {
            return back()->withErrors(['department' => 'Departemen Administrator bawaan sistem tidak boleh dihapus.']);
        }

        if ($department->users()->exists()) {
            return back()->withErrors(['department' => "Departemen {$department->name} masih digunakan oleh {$department->users()->count()} user. Pindahkan user terlebih dahulu sebelum menghapus."]);
        }

        $name = $department->name;
        $department->delete();

        return back()->with('success', "Departemen {$name} berhasil dihapus.");
    }

    /**
     * Simpan perubahan Matrix Hak Akses Modul per Departemen.
     */
    public function syncPermissions(Request $request)
    {
        $this->authorizeAdmin();

        $permissions = $request->input('permissions', []);
        $departments = Department::all();

        foreach ($departments as $department) {
            // Admin selalu memiliki seluruh modul
            if ($department->code === 'admin') {
                $department->modules()->sync(Module::pluck('id'));
                continue;
            }

            $moduleIds = $permissions[$department->id] ?? [];
            $department->modules()->sync($moduleIds);
        }

        return back()->with('success', 'Konfigurasi Matrix Hak Akses Modul berhasil disimpan.');
    }
}
