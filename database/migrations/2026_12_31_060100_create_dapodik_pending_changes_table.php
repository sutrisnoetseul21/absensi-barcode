<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dapodik_pending_changes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('entity_type', 30)->index();
            $table->uuid('entity_id')->index();
            $table->string('entity_label', 255);
            $table->string('change_type', 40)->index();
            $table->uuid('dapodik_id')->nullable();
            $table->json('changes');
            $table->json('raw_payload')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->foreignUuid('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(
                ['entity_type', 'entity_id', 'change_type', 'status'],
                'idx_dapodik_pending_changes_lookup'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dapodik_pending_changes');
    }
};
