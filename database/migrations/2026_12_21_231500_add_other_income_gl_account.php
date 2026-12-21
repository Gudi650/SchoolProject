<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('gl_accounts')->where('code', '4020')->exists()) {
            DB::table('gl_accounts')->insert(['code' => '4020', 'name' => 'Other income', 'type' => 'income']);
        }
    }

    public function down(): void
    {
        DB::table('gl_accounts')->where('code', '4020')->delete();
    }
};
