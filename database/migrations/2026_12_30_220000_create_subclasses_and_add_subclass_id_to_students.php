<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subclasses', function (Blueprint $table) {
            $table->id();
            $table->string('subclass_name');
            $table->unsignedBigInteger('school_id');
            $table->timestamps();
            $table->foreign('school_id')->references('id')->on('schools')->cascadeOnDelete();
            $table->unique(['school_id', 'subclass_name']);
        });

        Schema::table('students', function (Blueprint $table) {
            $table->foreignId('subclass_id')->nullable()->after('class_id')
                ->constrained('subclasses')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropForeign(['subclass_id']);
            $table->dropColumn('subclass_id');
        });

        Schema::dropIfExists('subclasses');
    }
};
