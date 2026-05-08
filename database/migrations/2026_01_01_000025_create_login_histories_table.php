<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('login_histories', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('email_attempted', 191)->nullable();
            $t->enum('outcome', ['success', 'failed', 'mfa_required', 'mfa_failed', 'locked'])->index();
            $t->ipAddress('ip_address')->nullable();
            $t->string('user_agent', 512)->nullable();
            $t->string('device_fingerprint', 128)->nullable();
            $t->string('country', 2)->nullable();
            $t->string('city', 96)->nullable();
            $t->timestamp('occurred_at')->useCurrent()->index();
        });
    }
    public function down(): void { Schema::dropIfExists('login_histories'); }
};
