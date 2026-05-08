<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Human-readable activity feed (every controller action). For tamper-evident
 * security/legal records, see audit_logs.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('event', 96)->index();
            $t->string('description', 512);
            $t->nullableMorphs('subject');
            $t->ipAddress('ip_address')->nullable();
            $t->string('user_agent', 512)->nullable();
            $t->json('properties')->nullable();
            $t->timestamp('occurred_at')->useCurrent()->index();
        });
    }
    public function down(): void { Schema::dropIfExists('activity_logs'); }
};
