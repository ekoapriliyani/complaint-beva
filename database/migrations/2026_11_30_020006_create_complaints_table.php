<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->string('complaint_number')->unique(); // ex: 025/BM/CC/XI/2026
            $table->date('complaint_date');

            // Data Customer & Order (Sales Admin)
            $table->string('customer_name');
            $table->string('project_name')->nullable();
            $table->string('po_number')->nullable();
            $table->string('so_number')->nullable();

            // Bagian A: Keluhan Customer (Sales Admin)
            $table->text('customer_complaint_desc');
            $table->text('customer_request')->nullable();

            // Status Keputusan Keluhan (QC / PPIC)
            $table->enum('decision_status', ['pending', 'diterima', 'ditolak'])->default('pending');
            $table->text('rejection_reason')->nullable();

            // Bagian B - E: Investigasi & Tindak Lanjut (QC / PPIC)
            $table->text('root_cause_fact')->nullable();
            $table->text('conclusion')->nullable();
            $table->text('action_plan')->nullable();
            $table->text('improvement_plan')->nullable();

            // Bagian F: Financial Check (Finance)
            $table->string('invoice_number')->nullable();
            $table->decimal('payment_amount', 15, 2)->nullable();
            $table->date('payment_date')->nullable();
            $table->text('finance_notes')->nullable();

            // Workflow & Form Closing Complain
            $table->enum('workflow_status', [
                'draft',
                'waiting_qc_ppic',
                'waiting_finance',
                'waiting_approval',
                'in_progress_closing',
                'closed',
                'rejected'
            ])->default('draft');

            $table->enum('resolution_type', ['tidak_ada', 'ganti_produk', 'repair'])->nullable();
            $table->decimal('resolution_cost', 15, 2)->default(0);
            $table->date('closing_date')->nullable();
            $table->string('closing_city')->default('Jakarta');

            // Audit Trail
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('investigated_by')->nullable()->constrained('users');
            $table->foreignId('finance_checked_by')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('complaints');
    }
};
