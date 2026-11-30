<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class MasterComplaintSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Kategori Keluhan
        $categories = [
            ['name' => 'Kualitas', 'description' => 'Ketidaksesuaian spesifikasi produk, lasan lepas, dimensi, atau SNI'],
            ['name' => 'Handling', 'description' => 'Kerusakan akibat proses bongkar muat, forklift, atau pengiriman'],
            ['name' => 'Komunikasi', 'description' => 'Kesalahan informasi order, spesifikasi, atau jadwal pengiriman'],
            ['name' => 'Instalasi', 'description' => 'Kendala saat pemasangan produk di proyek customer'],
            ['name' => 'Kuantitas', 'description' => 'Selisih jumlah barang yang diterima customer'],
        ];
        DB::table('complaint_categories')->insert($categories);

        // 2. Faktor Problem (4M)
        $factors = [
            ['name' => 'Man', 'description' => 'Faktor kelalaian atau keterampilan operator/personel'],
            ['name' => 'Method', 'description' => 'Faktor SOP, metode kerja, atau cara loading/packing'],
            ['name' => 'Material', 'description' => 'Faktor bahan baku kawat, coating, atau komponen'],
            ['name' => 'Machine', 'description' => 'Faktor mesin produksi, mesin las wiremesh, atau alat bantu'],
        ];
        DB::table('problem_factors')->insert($factors);

        // 3. Akun User per Departemen untuk Testing
        $users = [
            [
                'name' => 'Admin Sales Beva',
                'email' => 'sales@bevananda.com',
                'password' => Hash::make('password'),
                'department' => 'sales_admin',
                'position' => 'Sales Admin',
            ],
            [
                'name' => 'Staff QC Beva',
                'email' => 'qc@bevananda.com',
                'password' => Hash::make('password'),
                'department' => 'qc',
                'position' => 'Quality Control',
            ],
            [
                'name' => 'Staff PPIC & Gudang',
                'email' => 'ppic@bevananda.com',
                'password' => Hash::make('password'),
                'department' => 'ppic',
                'position' => 'PPIC / Gudang',
            ],
            [
                'name' => 'Staff Finance Beva',
                'email' => 'finance@bevananda.com',
                'password' => Hash::make('password'),
                'department' => 'finance',
                'position' => 'Finance Staff',
            ],
            [
                'name' => 'Operation Plant Head',
                'email' => 'planthead@bevananda.com',
                'password' => Hash::make('password'),
                'department' => 'management',
                'position' => 'Operation Plant Head',
            ],
        ];

        foreach ($users as $user) {
            User::create($user);
        }
    }
}
