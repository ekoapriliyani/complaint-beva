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
        Schema::create('complaint_lab_tests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('complaint_id')->constrained('complaints')->cascadeOnDelete();
            $table->string('test_parameter'); // ex: Shear Strength (SNI 07-1590-1989)
            $table->decimal('standard_min_value', 10, 2)->nullable();
            $table->string('unit')->default('MPa');
            $table->integer('spot_number');
            $table->decimal('measured_value', 10, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('complaint_lab_tests');
    }
};
