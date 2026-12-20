<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loan_applications', function (Blueprint $table) {
            $table->string('disbursement_method', 16)->nullable()->after('disbursed_by');
            $table->foreignId('disbursement_account_id')->nullable()->after('disbursement_method')
                ->constrained('bank_accounts')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('loan_applications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('disbursement_account_id');
            $table->dropColumn('disbursement_method');
        });
    }
};
