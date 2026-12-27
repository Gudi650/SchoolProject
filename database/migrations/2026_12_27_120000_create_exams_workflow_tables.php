<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('name');
            $table->string('term');
            $table->date('exam_date');
            $table->string('status')->default('draft');
            $table->timestamps();

            $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('teachers')->nullOnDelete();
        });

        Schema::create('exam_class', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('exam_id');
            $table->unsignedBigInteger('class_id');
            $table->timestamps();

            $table->unique(['exam_id', 'class_id']);
            $table->foreign('exam_id')->references('id')->on('exams')->onDelete('cascade');
            $table->foreign('class_id')->references('id')->on('class_availables')->onDelete('cascade');
        });

        Schema::table('exam_results', function (Blueprint $table) {
            if (!Schema::hasColumn('exam_results', 'exam_id')) {
                $table->unsignedBigInteger('exam_id')->nullable()->after('id');
                $table->foreign('exam_id')->references('id')->on('exams')->nullOnDelete();
            }
            if (!Schema::hasColumn('exam_results', 'class_id')) {
                $table->unsignedBigInteger('class_id')->nullable()->after('school_id');
                $table->foreign('class_id')->references('id')->on('class_availables')->nullOnDelete();
            }
            if (!Schema::hasColumn('exam_results', 'exam_date')) {
                $table->date('exam_date')->nullable()->after('TermName');
            }
        });

        Schema::table('generated_results', function (Blueprint $table) {
            if (!Schema::hasColumn('generated_results', 'exam_id')) {
                $table->unsignedBigInteger('exam_id')->nullable()->after('id');
                $table->foreign('exam_id')->references('id')->on('exams')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('generated_results', function (Blueprint $table) {
            if (Schema::hasColumn('generated_results', 'exam_id')) {
                $table->dropForeign(['exam_id']);
                $table->dropColumn('exam_id');
            }
        });

        Schema::table('exam_results', function (Blueprint $table) {
            if (Schema::hasColumn('exam_results', 'exam_id')) {
                $table->dropForeign(['exam_id']);
                $table->dropColumn('exam_id');
            }
            if (Schema::hasColumn('exam_results', 'class_id')) {
                $table->dropForeign(['class_id']);
                $table->dropColumn('class_id');
            }
            if (Schema::hasColumn('exam_results', 'exam_date')) {
                $table->dropColumn('exam_date');
            }
        });

        Schema::dropIfExists('exam_class');
        Schema::dropIfExists('exams');
    }
};
