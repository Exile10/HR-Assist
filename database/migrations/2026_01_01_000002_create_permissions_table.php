<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $t) {
            $t->id();
            $t->string('slug', 128)->unique();
            $t->string('name', 191);
            $t->string('group', 64)->index();
            $t->string('description')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('permissions'); }
};
