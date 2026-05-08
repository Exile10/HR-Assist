<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('api_logs', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('method', 8);
            $t->string('path', 512)->index();
            $t->string('route_name', 128)->nullable()->index();
            $t->unsignedSmallInteger('status_code');
            $t->unsignedInteger('duration_ms')->nullable();
            $t->ipAddress('ip_address')->nullable();
            $t->string('user_agent', 512)->nullable();
            $t->json('request_headers')->nullable();
            $t->json('request_body')->nullable();
            $t->json('response_summary')->nullable();
            $t->timestamp('occurred_at')->useCurrent()->index();
        });
    }
    public function down(): void { Schema::dropIfExists('api_logs'); }
};
