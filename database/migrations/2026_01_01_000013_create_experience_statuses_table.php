<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Append-only state log for work experiences. The current state lives on
 * work_experiences.status; this table is the immutable history.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('experience_statuses', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('work_experience_id')->index();
            $t->enum('status', ['draft', 'finalized', 'terminated', 'disputed', 'flagged'])->index();
            $t->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('reason', 255)->nullable();
            $t->ipAddress('ip_address')->nullable();
            $t->timestamp('occurred_at')->useCurrent();
        });
    }
    public function down(): void { Schema::dropIfExists('experience_statuses'); }
};
