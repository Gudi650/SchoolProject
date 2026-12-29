<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enrollment_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->unique();
            $table->boolean('applications_open')->default(true);
            $table->string('academic_year')->nullable();
            $table->timestamps();
        });

        Schema::table('class_availables', function (Blueprint $table) {
            $table->unsignedInteger('capacity')->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollment_settings');
        Schema::table('class_availables', function (Blueprint $table) {
            $table->dropColumn('capacity');
        });
    }
};
