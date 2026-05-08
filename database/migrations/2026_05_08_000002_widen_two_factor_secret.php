<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Widen `users.two_factor_secret` — Laravel encrypts the TOTP secret with
 * AES-256-CBC + HMAC, which produces a ~260-byte payload that didn't fit
 * in the default varchar(255).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('two_factor_secret', 1024)->nullable()->change();
        });
    }
    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('two_factor_secret', 255)->nullable()->change();
        });
    }
};
