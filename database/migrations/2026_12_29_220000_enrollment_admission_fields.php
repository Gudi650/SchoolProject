<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_enrollments', function (Blueprint $table) {
            $table->string('email')->nullable()->after('gender');
            $table->string('phone')->nullable()->after('email');
            $table->string('street')->nullable()->after('phone');
            $table->string('ward')->nullable()->after('street');
            $table->string('city')->nullable()->after('ward');
            $table->string('district')->nullable()->after('city');
        });

        Schema::table('student_enroll_details', function (Blueprint $table) {
            $table->unsignedBigInteger('class_id')->nullable()->after('grade_applied_for');
            $table->unsignedBigInteger('student_id')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('student_enrollments', function (Blueprint $table) {
            $table->dropColumn(['email', 'phone', 'street', 'ward', 'city', 'district']);
        });
        Schema::table('student_enroll_details', function (Blueprint $table) {
            $table->dropColumn(['class_id', 'student_id']);
        });
    }
};
