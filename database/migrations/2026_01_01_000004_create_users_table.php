<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->string('first_name', 96);
            $t->string('last_name', 96);
            $t->string('email', 191)->unique();
            $t->timestamp('email_verified_at')->nullable();
            $t->string('phone', 32)->nullable();
            $t->string('national_id', 32)->nullable()->index();
            $t->string('password');
            $t->string('two_factor_secret')->nullable();
            $t->string('two_factor_recovery_codes', 1024)->nullable();
            $t->timestamp('two_factor_confirmed_at')->nullable();
            $t->enum('status', ['active', 'pending', 'suspended', 'locked'])->default('pending')->index();
            $t->timestamp('locked_until')->nullable();
            $t->unsignedSmallInteger('failed_login_attempts')->default(0);
            $t->ipAddress('last_login_ip')->nullable();
            $t->timestamp('last_login_at')->nullable();
            $t->string('timezone', 64)->default('UTC');
            $t->string('locale', 8)->default('en');
            $t->json('preferences')->nullable();
            $t->rememberToken();
            $t->timestamps();
            $t->softDeletes();

            $t->index(['status', 'created_at']);
        });

        Schema::create('password_reset_tokens', function (Blueprint $t) {
            $t->string('email')->primary();
            $t->string('token');
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->foreignId('user_id')->nullable()->index();
            $t->ipAddress('ip_address')->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
