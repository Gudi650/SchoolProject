<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_assets', function (Blueprint $table) {
            $table->unsignedSmallInteger('useful_life_years')->default(5)->after('cost');
            $table->decimal('salvage', 14, 2)->default(0)->after('useful_life_years');
        });
    }

    public function down(): void
    {
        Schema::table('school_assets', function (Blueprint $table) {
            $table->dropColumn(['useful_life_years', 'salvage']);
        });
    }
};
