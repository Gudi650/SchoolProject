<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('gl_accounts')->where('code', '6100')->exists()) {
            DB::table('gl_accounts')->insert(['code' => '6100', 'name' => 'Gain/loss on disposal', 'type' => 'income']);
        }
    }

    public function down(): void
    {
        DB::table('gl_accounts')->where('code', '6100')->delete();
    }
};
