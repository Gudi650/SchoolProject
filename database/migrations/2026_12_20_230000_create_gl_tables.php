<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gl_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();
            $table->string('name');
            $table->string('type', 16);
        });

        DB::table('gl_accounts')->insert([
            ['code' => '1000', 'name' => 'Cash', 'type' => 'asset'],
            ['code' => '1010', 'name' => 'Bank', 'type' => 'asset'],
            ['code' => '1200', 'name' => 'Staff loans', 'type' => 'asset'],
            ['code' => '1999', 'name' => 'Transfers clearing', 'type' => 'asset'],
            ['code' => '3000', 'name' => 'Opening equity', 'type' => 'equity'],
            ['code' => '4000', 'name' => 'Fee income', 'type' => 'income'],
            ['code' => '4010', 'name' => 'Other invoices', 'type' => 'income'],
            ['code' => '5000', 'name' => 'Operating expenses', 'type' => 'expense'],
            ['code' => '5100', 'name' => 'Payroll', 'type' => 'expense'],
            ['code' => '9999', 'name' => 'Suspense', 'type' => 'equity'],
        ]);

        Schema::create('gl_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unique(['school_id', 'year', 'month']);
        });

        Schema::create('gl_journals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->date('posted_on');
            $table->string('description')->nullable();
            $table->string('source', 32);
            $table->unsignedBigInteger('source_id')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['school_id', 'source', 'source_id']);
            $table->index(['school_id', 'posted_on']);
        });

        Schema::create('gl_journal_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_id')->constrained('gl_journals')->cascadeOnDelete();
            $table->foreignId('gl_account_id')->constrained('gl_accounts')->cascadeOnDelete();
            $table->decimal('debit', 18, 2)->default(0);
            $table->decimal('credit', 18, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gl_journal_lines');
        Schema::dropIfExists('gl_journals');
        Schema::dropIfExists('gl_periods');
        Schema::dropIfExists('gl_accounts');
    }
};
