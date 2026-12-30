<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dapodik_nisn_conflicts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('student_id')->constrained('students')->cascadeOnDelete();
            $table->uuid('dapodik_id')->nullable()->index();
            $table->string('current_nisn', 30);
            $table->string('incoming_nisn', 30)->index();
            $table->string('incoming_nis', 30)->nullable();
            $table->string('incoming_name', 255);
            $table->string('match_reason', 50);
            $table->json('payload');
            $table->string('status', 20)->default('pending')->index();
            $table->foreignUuid('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'incoming_nisn', 'status'], 'idx_dapodik_nisn_conflict_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dapodik_nisn_conflicts');
    }
};
