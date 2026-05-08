<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('attachments', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->morphs('attachable'); // attachable_type/_id
            $t->string('disk', 32)->default('local');
            $t->string('path', 512);
            $t->string('original_name', 255);
            $t->string('mime_type', 128)->nullable();
            $t->unsignedBigInteger('size_bytes')->default(0);
            $t->char('sha256', 64)->nullable()->index();
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->json('metadata')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });
    }
    public function down(): void { Schema::dropIfExists('attachments'); }
};
