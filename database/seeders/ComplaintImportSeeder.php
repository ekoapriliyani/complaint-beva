<?php

namespace Database\Seeders;

use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\Department;
use App\Models\ProblemFactor;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ComplaintImportSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Kosongkan seluruh data complaint beserta relasinya
        Schema::disableForeignKeyConstraints();
        DB::table('complaint_approvals')->truncate();
        DB::table('complaint_attachments')->truncate();
        DB::table('complaint_lab_tests')->truncate();
        DB::table('complaint_category_pivot')->truncate();
        DB::table('complaint_problem_pivot')->truncate();
        DB::table('complaint_items')->truncate();
        DB::table('complaints')->truncate();
        Schema::enableForeignKeyConstraints();

        $user = User::where('department', 'admin')->first() ?? User::first();
        $userId = $user?->id ?? User::factory()->create(['department' => 'admin'])->id;

        $monthMap = [
            'Januari' => 1,
            'Februari' => 2,
            'Maret' => 3,
            'April' => 4,
            'Mei' => 5,
            'Juni' => 6,
            'Juli' => 7,
            'Agustus' => 8,
            'September' => 9,
            'Oktober' => 10,
            'November' => 11,
            'Desember' => 12,
        ];

        $romans = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ];

        $rows = [
            [
                'month' => 'Januari', 'year' => 2026, 'department' => 'Sales-MKT',
                'category' => 'Komunikasi & Informasi', 'type' => 'reguler',
                'customer' => 'PT Bahagia Anugerah Prima', 'project' => null,
                'product' => 'Beva Mesh M50x50 D3.5 S1200x2400 mm Galv',
                'desc' => 'Beva Mesh M50x50 D3.5 S1200x2400 mm Galv cutting edge berkarat (PT Bahagia Anugerah Prima)',
                'root_cause' => 'Marketing tidak menginformasikan penyampaian yang jelas karakteristik produk bevananda',
                'status' => 'Tolak', 'factors' => ['MAN'],
            ],
            [
                'month' => 'Januari', 'year' => 2026, 'department' => 'Quality',
                'category' => 'Komunikasi & Informasi', 'type' => 'project',
                'customer' => 'Lapas NK', 'project' => 'Project Lapas NK',
                'product' => 'Frame Lapas NK',
                'desc' => 'Project Lapas NK ,lubang frame tidak sesuai ukuran (lubang lari)',
                'root_cause' => 'Salah kirim harusnya lapas SOLO dikirim lapas MK karena jaraknya berbeda',
                'status' => 'Terima', 'factors' => ['MAN'],
            ],
            [
                'month' => 'Februari', 'year' => 2026, 'department' => 'Quality',
                'category' => 'Kualitas', 'type' => 'project',
                'customer' => 'UCC Tangguh-GSB', 'project' => 'Project UCC Tangguh-GSB',
                'product' => 'Frame BV3',
                'desc' => 'Project UCC Tangguh-GSB, frame BV3 tidak ada lubang baut & lasan tidak rapi, bolong',
                'root_cause' => '1. Orang tidak melubangi (terlewat) 2. pengelasan jelek',
                'status' => 'Terima', 'factors' => ['MAN'],
            ],
            [
                'month' => 'Februari', 'year' => 2026, 'department' => 'Sales-MKT',
                'category' => 'Handling', 'type' => 'reguler',
                'customer' => 'Customer NHM', 'project' => null,
                'product' => 'NHM Hitam',
                'desc' => 'NHM Hitam, lasan lepas',
                'root_cause' => 'Penyimpanan Produk tidak sesuai dengan yang dipersyaratkan, sehingga muncul karat',
                'status' => 'Terima', 'factors' => ['METHODE'],
            ],
            [
                'month' => 'April', 'year' => 2026, 'department' => 'Quality',
                'category' => 'Kualitas', 'type' => 'reguler',
                'customer' => 'Customer OSMO', 'project' => null,
                'product' => 'OSMO 2210NS2 import',
                'desc' => 'OSMO 2210NS2 import, lasan lepas',
                'root_cause' => 'Barang OSMO atau barang non SNI tidak menerima compalint',
                'status' => 'Tolak', 'factors' => ['MATERIAL'],
            ],
            [
                'month' => 'Mei', 'year' => 2026, 'department' => 'Warehouse',
                'category' => 'Handling', 'type' => 'reguler',
                'customer' => 'Customer Bevamesh', 'project' => null,
                'product' => 'Bevamesh 228L2',
                'desc' => 'Bevamesh 228L2, salah rute pengiriman',
                'root_cause' => 'Driver dan krani tidak memperhatikan perintah , sehingga salah kirim',
                'status' => 'Terima', 'factors' => ['MAN'],
            ],
            [
                'month' => 'Juni', 'year' => 2026, 'department' => 'Produksi',
                'category' => 'Kualitas', 'type' => 'reguler',
                'customer' => 'Customer Bronjong HDPE', 'project' => null,
                'product' => 'Bronjong Lapis HDPE',
                'desc' => 'Bronjong Lapis HDPE warna pudar dan retak/patah',
                'root_cause' => 'MESIN : BELUM ADA MIXER, CHILLER, METHODE : SALAH SETTING TEMPERATURE, MAN : PENGETAHUAN PRODUK KNOWLEDGE KURANG',
                'status' => 'Terima', 'factors' => ['MESIN', 'MATERIAL', 'METHODE', 'MAN'],
            ],
            [
                'month' => 'Juni', 'year' => 2026, 'department' => 'Development/ Engineering',
                'category' => 'Kualitas', 'type' => 'project',
                'customer' => 'AHM', 'project' => 'Project AHM',
                'product' => 'Top/Bottom Rail AHM',
                'desc' => 'Project AHM, top/bottom rail kepanjangan & lengkungan tidak pas',
                'root_cause' => 'Antara design dengan aktual kondisi lapangan tidak sesuai',
                'status' => 'Terima', 'factors' => ['METHODE'],
            ],
            [
                'month' => 'Juni', 'year' => 2026, 'department' => 'Quality',
                'category' => 'Handling', 'type' => 'project',
                'customer' => 'Pakubuwono', 'project' => 'Project Pakubuwono',
                'product' => 'Roda Minideploy',
                'desc' => 'Project Pakubuwono, roda minideploy rusak',
                'root_cause' => 'Methode handling tidak sesuai',
                'status' => 'Terima', 'factors' => ['METHODE'],
            ],
            [
                'month' => 'Juli', 'year' => 2026, 'department' => 'Produksi',
                'category' => 'Kualitas', 'type' => 'project',
                'customer' => 'JKT-11', 'project' => 'Project JKT-11',
                'product' => 'Plate Connector PC',
                'desc' => 'Project JKT-11, plate conector salah posisi, permukaan PC kasar',
                'root_cause' => '1, salah gambar 2.Karena di Hot deep sehingga PC kasar',
                'status' => 'Terima', 'factors' => ['MAN', 'METHODE'],
            ],
            [
                'month' => 'Juli', 'year' => 2026, 'department' => 'Quality',
                'category' => 'Kualitas', 'type' => 'project',
                'customer' => 'BSJ', 'project' => 'Project BSJ',
                'product' => 'Pagar PAS PC',
                'desc' => 'Project BSJ, pagar PAS PC berkarat pada welding spot',
                'root_cause' => 'Cara penyemprotan welding point tidak merata',
                'status' => 'Terima', 'factors' => ['METHODE'],
            ],
            [
                'month' => 'Agustus', 'year' => 2026, 'department' => 'Quality',
                'category' => 'Kualitas', 'type' => 'reguler',
                'customer' => 'Customer OSMO', 'project' => null,
                'product' => 'OSMO 1114S3NS2 import',
                'desc' => 'OSMO 1114S3NS2 import, lasan lepas',
                'root_cause' => 'Barang OSMO atau barang non SNI tidak menerima compalint',
                'status' => 'Tolak', 'factors' => ['MATERIAL'],
            ],
            [
                'month' => 'Agustus', 'year' => 2026, 'department' => 'Warehouse',
                'category' => 'Kualitas', 'type' => 'reguler',
                'customer' => 'Customer NHM Black', 'project' => null,
                'product' => 'NHM Black Wiremesh',
                'desc' => 'NHM Black, terdapat 3 lbr wiremesh yang melengkung',
                'root_cause' => 'Handling Product tidak sesuai/ mthode handlingnya',
                'status' => 'Terima', 'factors' => ['METHODE'],
            ],
            [
                'month' => 'Agustus', 'year' => 2026, 'department' => 'Warehouse',
                'category' => 'Komunikasi & Informasi', 'type' => 'reguler',
                'customer' => 'CGI', 'project' => null,
                'product' => 'Bronjong CGI',
                'desc' => 'Bronjong CGI, Barang tidak dimuat ke armada yang sudah di pesan',
                'root_cause' => 'Opr gudang tidak memperhatikan DO dari sales',
                'status' => 'Terima', 'factors' => ['MAN'],
            ],
            [
                'month' => 'Agustus', 'year' => 2026, 'department' => 'Sales-MKT',
                'category' => 'Kualitas', 'type' => 'project',
                'customer' => 'BSJ', 'project' => 'Project BSJ',
                'product' => 'Tiang Y Base Plate',
                'desc' => 'Project BSJ, Tiang Y berkarat pada base plate',
                'root_cause' => 'Perubahan design permintaan customer, perubahan sudah melalui approval customer. touch up tiang Y',
                'status' => 'Tolak', 'factors' => ['METHODE'],
            ],
            [
                'month' => 'Agustus', 'year' => 2026, 'department' => 'Quality',
                'category' => 'Komunikasi & Informasi', 'type' => 'project',
                'customer' => 'AHM', 'project' => 'Project AHM',
                'product' => 'Wiremesh Project AHM',
                'desc' => 'Project AHM, Hasil Pengelasan tidak bagus & Wiremesh melengkung',
                'root_cause' => 'Methode : Proses pengelasan sebelum hot dip jelek hasil repairan, setelah proses hot dip pengelasan bagus karena lebih presisi Man : Kemampuan skill welder kurang',
                'status' => 'Terima', 'factors' => ['MAN', 'METHODE'],
            ],
            [
                'month' => 'Agustus', 'year' => 2026, 'department' => 'Warehouse',
                'category' => 'Handling', 'type' => 'reguler',
                'customer' => 'Customer Superbarb', 'project' => null,
                'product' => 'Superbarb import',
                'desc' => 'Superbarb import Packing Pallet yang meletot/ tidak kuat',
                'root_cause' => 'Barang Import packing nya tidak sesuai dengan Packing Bevananda',
                'status' => 'Terima', 'factors' => ['METHODE'],
            ],
            [
                'month' => 'Agustus', 'year' => 2026, 'department' => 'Quality',
                'category' => 'Komunikasi & Informasi', 'type' => 'project',
                'customer' => 'BSJ', 'project' => 'Project BSJ',
                'product' => 'Middle Bolt Frame BSJ',
                'desc' => 'Project BSJ, posisi lubang bolt di bagian middle tidak sesuai dengan drawing',
                'root_cause' => 'perubahan Drawing tidak disosialisasikan ke fabrikasi',
                'status' => 'Terima', 'factors' => ['MAN'],
            ],
            [
                'month' => 'Oktober', 'year' => 2026, 'department' => 'Sales-MKT',
                'category' => 'Kualitas', 'type' => 'reguler',
                'customer' => 'CGI', 'project' => null,
                'product' => 'BEVA Gabion Dia.2.7mm M80x100 Uk. 2x1x0.5 Galv NS1',
                'desc' => 'CGI, BEVA Gabion Dia.2.7mm M80x100 Uk. 2x1x0.5 Galv NS1 dimensi out',
                'root_cause' => 'Dimensi Tinngi kuarang dari spec yang diminta, karena ukuran mesh out spec',
                'status' => 'Tolak', 'factors' => ['MESIN'],
            ],
            [
                'month' => 'Oktober', 'year' => 2026, 'department' => 'Development/ Engineering',
                'category' => 'Instalasi', 'type' => 'project',
                'customer' => 'BSJ', 'project' => 'Project BSJ',
                'product' => 'Chainlink Pintu BSJ',
                'desc' => 'BSJ, chainlink pintu lepas, gap antara top rail dan tiang',
                'root_cause' => '1. design Plate tidak sesuai dengan mesh 2. jarak line post berbeda berbeda dengan aktual opening dilapangan',
                'status' => 'Terima', 'factors' => ['MAN', 'METHODE'],
            ],
            [
                'month' => 'Oktober', 'year' => 2026, 'department' => 'Produksi',
                'category' => 'Kualitas', 'type' => 'reguler',
                'customer' => 'Intimesh', 'project' => null,
                'product' => 'Kawat Mesh Intimesh',
                'desc' => 'Intimesh, kawat mesh putus/patah',
                'root_cause' => 'weldingan sambungan jelek',
                'status' => 'Terima', 'factors' => ['MAN'],
            ],
            [
                'month' => 'Oktober', 'year' => 2026, 'department' => 'Quality',
                'category' => 'Komunikasi & Informasi', 'type' => 'project',
                'customer' => 'GSB', 'project' => 'UCC Tangguh',
                'product' => 'Frame UCC Tangguh',
                'desc' => 'GSB, UCC Tangguh frame salah',
                'root_cause' => 'Proses pembuatan frame lebih salah satu sisi',
                'status' => 'Terima', 'factors' => ['MAN'],
            ],
            [
                'month' => 'Oktober', 'year' => 2026, 'department' => 'Sales-MKT',
                'category' => 'Kualitas', 'type' => 'reguler',
                'customer' => 'Kawat Gunung', 'project' => null,
                'product' => 'Duri Superbarb',
                'desc' => 'Kawat Gunung, duri superbarb lembek / kekerasan kurang',
                'root_cause' => 'metode pengujian yang dilakukan customer tidak ada referensinya',
                'status' => 'Tolak', 'factors' => ['METHODE'],
            ],
            [
                'month' => 'Oktober', 'year' => 2026, 'department' => 'Produksi',
                'category' => 'Komunikasi & Informasi', 'type' => 'reguler',
                'customer' => 'Tesla', 'project' => null,
                'product' => 'CL600 Pre Galvanized',
                'desc' => 'Tesla, jelaga&hitam welding spot CL600',
                'root_cause' => 'sales tidak menjelaskan terkait produk CT/Cl pre galvanized',
                'status' => 'Terima', 'factors' => ['MAN'],
            ],
            [
                'month' => 'November', 'year' => 2026, 'department' => 'Warehouse',
                'category' => 'Handling', 'type' => 'reguler',
                'customer' => 'Sumber Baja', 'project' => null,
                'product' => 'Beva Mesh M50x50 D3.5 S1200x2400 mm EP',
                'desc' => 'Sumber Baja, Beva Mesh M50x50 D3.5 S1200x2400 mm EP kawat bengkok & lasan lepas',
                'root_cause' => 'Handling Product tidak sesuai/ mthode handlingnya',
                'status' => 'Terima', 'factors' => ['METHODE'],
            ],
        ];

        $monthCounters = [];

        foreach ($rows as $row) {
            $monthNum = $monthMap[$row['month']];
            $year = $row['year'];
            $monthKey = "{$year}-{$monthNum}";
            $monthCounters[$monthKey] = ($monthCounters[$monthKey] ?? 0) + 1;
            $seq = $monthCounters[$monthKey];

            $date = Carbon::create($year, $monthNum, min(5 + ($seq * 2), 28), 9, 0, 0);
            $complaintNumber = sprintf('%03d/BM/CC/%s/%d', $seq, $romans[$monthNum], $year);

            $deptCode = Str::slug($row['department'], '_');
            $department = Department::where('name', $row['department'])
                ->orWhere('code', $deptCode)
                ->first();

            if (! $department) {
                $department = Department::create([
                    'code' => $deptCode,
                    'name' => $row['department'],
                    'is_active' => true,
                ]);
            }

            $category = ComplaintCategory::firstOrCreate(
                ['name' => $row['category']],
                ['is_active' => true],
            );

            $isRejected = strtolower(trim($row['status'])) === 'tolak';

            $complaint = Complaint::create([
                'complaint_number' => $complaintNumber,
                'complaint_type' => $row['type'],
                'complaint_date' => $date->toDateString(),
                'customer_name' => $row['customer'],
                'project_name' => $row['project'],
                'customer_complaint_desc' => $row['desc'],
                'pic_department_id' => $department->id,
                'decision_status' => $isRejected ? 'ditolak' : 'diterima',
                'rejection_reason' => $isRejected ? $row['root_cause'] : null,
                'root_cause_fact' => $isRejected ? null : $row['root_cause'],
                'workflow_status' => $isRejected ? 'rejected' : 'closed',
                'resolution_type' => $isRejected ? 'tidak_ada' : 'repair',
                'resolution_cost' => 0,
                'closing_date' => $isRejected ? null : $date->copy()->addDays(3)->toDateString(),
                'created_by' => $userId,
                'investigated_by' => $userId,
                'created_at' => $date,
                'updated_at' => $date,
            ]);

            $complaint->items()->create([
                'product_type' => $row['product'],
                'qty' => 1,
                'unit' => 'lot',
            ]);

            $complaint->categories()->attach($category->id, ['assigned_by' => $userId]);

            foreach ($row['factors'] as $factorName) {
                $factor = ProblemFactor::firstOrCreate(
                    ['name' => trim($factorName)],
                    ['is_active' => true],
                );
                $complaint->problemFactors()->syncWithoutDetaching([
                    $factor->id => ['assigned_by' => $userId],
                ]);
            }
        }
    }
}
