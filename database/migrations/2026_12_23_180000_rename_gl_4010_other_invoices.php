<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('gl_accounts')->where('code', '4010')->update(['name' => 'Other invoices']);
    }

    public function down(): void
    {
        DB::table('gl_accounts')->where('code', '4010')->update(['name' => 'Other income']);
    }
};
