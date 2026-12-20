<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE bank_accounts MODIFY opening_balance DECIMAL(18,2) NOT NULL DEFAULT 0');
        DB::statement('ALTER TABLE bank_transactions MODIFY amount DECIMAL(18,2) NOT NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE bank_accounts MODIFY opening_balance DECIMAL(12,2) NOT NULL DEFAULT 0');
        DB::statement('ALTER TABLE bank_transactions MODIFY amount DECIMAL(12,2) NOT NULL');
    }
};
