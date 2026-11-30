<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Module;
use Illuminate\Database\Seeder;

class AccessControlSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Master Departemen
        $departments = [
            ['code' => 'admin',              'name' => 'Administrator (IT / System)', 'description' => 'Akses penuh pengaturan sistem & user'],
            ['code' => 'mr',                 'name' => 'Management Representative (MR)', 'description' => 'Monitoring ISO & kepatuhan proses'],
            ['code' => 'sales_admin',        'name' => 'Sales Admin', 'description' => 'Registrasi & tindak lanjut keluhan dari sisi Sales'],
            ['code' => 'qc',                 'name' => 'Quality Control (QC)', 'description' => 'Investigasi 4M, uji lab, & closing'],
            ['code' => 'ppic',               'name' => 'PPIC', 'description' => 'Verifikasi jadwal produksi & stok pengganti'],
            ['code' => 'finance',            'name' => 'Finance', 'description' => 'Verifikasi invoice, pembayaran & estimasi biaya'],
            ['code' => 'director_sales',     'name' => 'Direktur Sales', 'description' => 'Otorisasi persetujuan aspek komersial/sales'],
            ['code' => 'director_operation', 'name' => 'Direktur Operation', 'description' => 'Otorisasi persetujuan aspek operasional & pabrik'],
            ['code' => 'director_finance',   'name' => 'Direktur Keuangan', 'description' => 'Otorisasi persetujuan aspek finansial'],
        ];

        foreach ($departments as $dept) {
            Department::updateOrCreate(['code' => $dept['code']], $dept);
        }

        // 2. Seed Master Modul / Hak Akses
        $modules = [
            // Grup: Keluhan
            ['group' => 'Keluhan', 'slug' => 'complaints.view',   'name' => 'Lihat Daftar & Detail Keluhan'],
            ['group' => 'Keluhan', 'slug' => 'complaints.create', 'name' => 'Input Keluhan Baru'],

            // Grup: Investigasi & Revisi
            ['group' => 'Investigasi & Revisi', 'slug' => 'complaints.revise_sales', 'name' => 'Revisi Data & Lampiran Sales'],
            ['group' => 'Investigasi & Revisi', 'slug' => 'complaints.revise_qc',    'name' => 'Input / Revisi Investigasi QC & Closing'],
            ['group' => 'Investigasi & Revisi', 'slug' => 'complaints.finance',      'name' => 'Input / Verifikasi Financial Check'],

            // Grup: Approval & Laporan
            ['group' => 'Approval & Laporan', 'slug' => 'complaints.approve',   'name' => 'Melakukan Approval Dokumen'],
            ['group' => 'Approval & Laporan', 'slug' => 'complaints.print_pdf', 'name' => 'Cetak PDF Form Complain & Closing'],

            // Grup: Administrasi
            ['group' => 'Administrasi', 'slug' => 'users.manage',       'name' => 'Manajemen User'],
            ['group' => 'Administrasi', 'slug' => 'departments.manage', 'name' => 'Manajemen Departemen & Hak Akses'],
        ];

        foreach ($modules as $mod) {
            Module::updateOrCreate(['slug' => $mod['slug']], $mod);
        }

        // 3. Mapping Default Hak Akses per Departemen
        $defaultPermissions = [
            'admin'              => Module::pluck('slug')->toArray(),
            'mr'                 => ['complaints.view', 'complaints.print_pdf'],
            'sales_admin'        => ['complaints.view', 'complaints.create', 'complaints.revise_sales', 'complaints.approve', 'complaints.print_pdf'],
            'qc'                 => ['complaints.view', 'complaints.revise_qc', 'complaints.approve', 'complaints.print_pdf'],
            'ppic'               => ['complaints.view', 'complaints.approve', 'complaints.print_pdf'],
            'finance'            => ['complaints.view', 'complaints.finance', 'complaints.print_pdf'],
            'director_sales'     => ['complaints.view', 'complaints.approve', 'complaints.print_pdf'],
            'director_operation' => ['complaints.view', 'complaints.approve', 'complaints.print_pdf'],
            'director_finance'   => ['complaints.view', 'complaints.approve', 'complaints.print_pdf'],
        ];

        foreach ($defaultPermissions as $deptCode => $slugs) {
            $department = Department::where('code', $deptCode)->first();
            if ($department) {
                $moduleIds = Module::whereIn('slug', $slugs)->pluck('id');
                $department->modules()->sync($moduleIds);
            }
        }
    }
}
