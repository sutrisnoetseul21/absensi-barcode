<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dapodik_missing_students', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignUuid('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->string('batch_id', 64)->nullable();
            $table->string('last_class_name', 80)->nullable();
            $table->unsignedTinyInteger('last_grade_level')->nullable();
            $table->string('suggested_action', 20)->default('mutate');
            $table->string('status', 20)->default('pending')->index();
            $table->foreignUuid('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'status'], 'idx_dapodik_missing_students_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dapodik_missing_students');
    }
};
