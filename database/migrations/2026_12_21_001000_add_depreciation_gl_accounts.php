<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            ['code' => '1510', 'name' => 'Accumulated depreciation', 'type' => 'asset'],
            ['code' => '5200', 'name' => 'Depreciation', 'type' => 'expense'],
        ] as $row) {
            if (! DB::table('gl_accounts')->where('code', $row['code'])->exists()) {
                DB::table('gl_accounts')->insert($row);
            }
        }
    }

    public function down(): void
    {
        DB::table('gl_accounts')->whereIn('code', ['1510', '5200'])->delete();
    }
};
