<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tabel Master Departemen
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique(); // contoh: sales_admin, qc, ppic, admin
            $table->string('name', 100);          // contoh: Sales Admin, Quality Control
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. Tabel Master Modul / Hak Akses
        Schema::create('modules', function (Blueprint $table) {
            $table->id();
            $table->string('group', 60);          // contoh: Keluhan, Investigasi & Revisi, Approval, Administrasi
            $table->string('slug', 80)->unique(); // contoh: complaints.create, complaints.revise_qc
            $table->string('name', 120);          // contoh: Input Keluhan Baru
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // 3. Tabel Pivot Hak Akses Departemen <-> Modul
        Schema::create('department_module', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->foreignId('module_id')->constrained('modules')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['department_id', 'module_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('department_module');
        Schema::dropIfExists('modules');
        Schema::dropIfExists('departments');
    }
};
