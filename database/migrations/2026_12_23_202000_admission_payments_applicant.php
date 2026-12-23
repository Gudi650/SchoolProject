<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admission_payments', function (Blueprint $table) {
            $table->foreignId('student_enroll_detail_id')->nullable()->after('student_id')->constrained('student_enroll_details')->nullOnDelete();
            $table->unsignedBigInteger('student_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('admission_payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('student_enroll_detail_id');
        });
    }
};
