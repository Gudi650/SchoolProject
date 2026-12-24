<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ebooks', function (Blueprint $table) {
            $table->id();
            $table->string('source', 32);
            $table->string('source_id', 120);
            $table->string('title');
            $table->string('author')->nullable();
            $table->string('subject', 80);
            $table->string('level', 20)->default('all');
            $table->string('cover_url', 2048)->nullable();
            $table->string('read_url', 2048);
            $table->string('embed_url', 2048)->nullable();
            $table->timestamps();
            $table->unique(['source', 'source_id']);
            $table->index(['subject', 'level']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ebooks');
    }
};
