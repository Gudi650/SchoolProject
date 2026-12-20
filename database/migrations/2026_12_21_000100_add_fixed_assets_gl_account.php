<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('gl_accounts')->where('code', '1500')->exists()) {
            DB::table('gl_accounts')->insert(['code' => '1500', 'name' => 'Fixed assets', 'type' => 'asset']);
        }
    }

    public function down(): void
    {
        DB::table('gl_accounts')->where('code', '1500')->delete();
    }
};
