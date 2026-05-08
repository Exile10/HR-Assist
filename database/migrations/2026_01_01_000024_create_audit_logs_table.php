<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tamper-evident audit log. Each row stores a sha256(prev_hash | row_payload)
 * so any modification of an earlier row invalidates the chain. Writes are
 * append-only; the application enforces this and the DB user used at runtime
 * has no UPDATE/DELETE on this table in production.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('actor_role', 64)->nullable();
            $t->string('action', 96)->index();        // e.g. experience.finalize
            $t->nullableMorphs('subject');
            $t->json('before')->nullable();
            $t->json('after')->nullable();
            $t->ipAddress('ip_address')->nullable();
            $t->string('user_agent', 512)->nullable();
            $t->string('device_fingerprint', 128)->nullable();
            $t->char('previous_hash', 64)->nullable();
            $t->char('current_hash', 64)->index();
            $t->timestamp('occurred_at')->useCurrent()->index();
        });
    }
    public function down(): void { Schema::dropIfExists('audit_logs'); }
};
