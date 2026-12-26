<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hostel_visitors', function (Blueprint $table) {
            $table->dateTime('checked_in_at')->change();
            $table->dateTime('checked_out_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('hostel_visitors', function (Blueprint $table) {
            $table->timestamp('checked_in_at')->change();
            $table->timestamp('checked_out_at')->nullable()->change();
        });
    }
};
