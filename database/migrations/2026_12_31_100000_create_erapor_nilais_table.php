<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('erapor_nilais', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajarans')->cascadeOnDelete();
            $table->foreignUuid('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->foreignUuid('class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->string('semester_id', 10)->index(); // e.g. "20251", "20252", "20261"
            $table->string('semester', 10)->index();    // "ganjil" | "genap"
            $table->string('nama_rombel', 80)->nullable();
            $table->decimal('nilai_akhir', 5, 2)->nullable();
            $table->string('predikat', 20)->nullable();
            $table->text('deskripsi_tertinggi')->nullable();
            $table->text('deskripsi_bimbingan')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'mata_pelajaran_id', 'semester_id'], 'uniq_erapor_student_mapel_smt');
            $table->index(['semester_id', 'class_id'], 'idx_erapor_smt_class');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('erapor_nilais');
    }
};
