<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            ['code' => '2100', 'name' => 'PAYE payable', 'type' => 'liability'],
            ['code' => '2110', 'name' => 'NSSF payable', 'type' => 'liability'],
            ['code' => '2120', 'name' => 'PSSSF payable', 'type' => 'liability'],
        ] as $row) {
            if (! DB::table('gl_accounts')->where('code', $row['code'])->exists()) {
                DB::table('gl_accounts')->insert($row);
            }
        }
    }

    public function down(): void
    {
        DB::table('gl_accounts')->whereIn('code', ['2100', '2110', '2120'])->delete();
    }
};
