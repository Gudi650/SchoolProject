<?php

namespace App\Services;

use App\Models\BankAccount;
use App\Models\BankAudit;
use App\Models\BankTransaction;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BankingLedgerService
{
    public function __construct(private GlService $gl)
    {
    }

    public function kindForMethod(string $method): string
    {
        return $method === 'cash' ? 'cash' : 'bank';
    }

    public function accountForMethod(int $schoolId, string $method): ?BankAccount
    {
        return BankAccount::where('school_id', $schoolId)->where('kind', $this->kindForMethod($method))->orderBy('id')->first();
    }

    public function post(int $schoolId, BankAccount $account, string $type, float $amount, array $meta = []): BankTransaction
    {
        return DB::transaction(function () use ($schoolId, $account, $type, $amount, $meta) {
            $occurred = $meta['occurred_at'] ?? now();
            $this->gl->assertOpen($schoolId, $occurred);
            $txn = BankTransaction::create([
                'school_id' => $schoolId,
                'bank_account_id' => $account->id,
                'type' => $type,
                'amount' => $amount,
                'description' => $meta['description'] ?? null,
                'reference' => $meta['reference'] ?? null,
                'source' => $meta['source'] ?? 'manual',
                'source_id' => $meta['source_id'] ?? null,
                'occurred_at' => $occurred,
                'reconciled_at' => $meta['reconciled_at'] ?? null,
                'created_by' => Auth::id(),
            ]);

            BankAudit::create([
                'school_id' => $schoolId,
                'subject' => 'transaction',
                'subject_id' => $txn->id,
                'user_id' => Auth::id(),
                'action' => 'created',
                'changes' => ['after' => $txn->only(['type', 'amount', 'source'])],
            ]);
            $this->gl->fromBankTxn($txn, $account);

            return $txn;
        });
    }

    public function postFromFee(int $schoolId, $payment, ?BankAccount $account = null): void
    {
        $account ??= $this->accountForMethod($schoolId, $payment->payment_method);
        if (! $account) {
            return;
        }
        if (BankTransaction::where('source', 'fee_payment')->where('source_id', $payment->id)->exists()) {
            return;
        }
        $this->post($schoolId, $account, 'credit', (float) $payment->amount, [
            'description' => 'Fee collection',
            'reference' => $payment->reference,
            'source' => 'fee_payment',
            'source_id' => $payment->id,
            'occurred_at' => $payment->paid_at,
        ]);
    }

    public function postFromAdmission(int $schoolId, $payment, ?BankAccount $account = null): void
    {
        $account ??= $this->accountForMethod($schoolId, $payment->payment_method);
        if (! $account) {
            return;
        }
        if (BankTransaction::where('source', 'admission_payment')->where('source_id', $payment->id)->exists()) {
            return;
        }
        $this->post($schoolId, $account, 'credit', (float) $payment->amount, [
            'description' => 'Admission money',
            'reference' => $payment->reference,
            'source' => 'admission_payment',
            'source_id' => $payment->id,
            'occurred_at' => $payment->paid_at,
        ]);
    }

    public function postFromExpense(int $schoolId, $expense, ?BankAccount $account = null): void
    {
        if (($expense->status ?? '') !== 'paid' || empty($expense->payment_method)) {
            return;
        }
        $account ??= $this->accountForMethod($schoolId, $expense->payment_method);
        if (! $account) {
            return;
        }
        if (BankTransaction::where('source', 'expense')->where('source_id', $expense->id)->exists()) {
            return;
        }
        $this->post($schoolId, $account, 'debit', (float) $expense->amount, [
            'description' => $expense->title ?: 'Expense',
            'reference' => $expense->reference,
            'source' => 'expense',
            'source_id' => $expense->id,
            'occurred_at' => $expense->expense_date,
        ]);
    }

    public function postPayroll(int $schoolId, BankAccount $account, float $amount, string $label, $occurredAt): void
    {
        if ($amount <= 0) {
            return;
        }
        $exists = BankTransaction::where('school_id', $schoolId)
            ->where('source', 'payroll')
            ->where('bank_account_id', $account->id)
            ->where('description', 'Payroll '.$label)
            ->exists();
        if ($exists) {
            return;
        }
        $this->post($schoolId, $account, 'debit', $amount, [
            'description' => 'Payroll '.$label,
            'source' => 'payroll',
            'occurred_at' => $occurredAt,
        ]);
    }

    public function transfer(int $schoolId, BankAccount $from, BankAccount $to, float $amount, array $meta = []): void
    {
        if ($from->id === $to->id) {
            throw ValidationException::withMessages(['to_account_id' => 'Choose a different destination account.']);
        }
        if ($from->balance() + 0.009 < $amount) {
            throw ValidationException::withMessages(['amount' => 'Insufficient balance on '.$from->name.'.']);
        }

        $occurredAt = $meta['occurred_at'] ?? now();
        $ref = $meta['reference'] ?? ('TRF-'.now()->format('YmdHis'));

        DB::transaction(function () use ($schoolId, $from, $to, $amount, $occurredAt, $ref, $meta) {
            $out = $this->post($schoolId, $from, 'debit', $amount, [
                'description' => $meta['description'] ?? ('Transfer to '.$to->name),
                'reference' => $ref,
                'source' => 'transfer',
                'occurred_at' => $occurredAt,
                'reconciled_at' => null,
            ]);
            $in = $this->post($schoolId, $to, 'credit', $amount, [
                'description' => $meta['description'] ?? ('Transfer from '.$from->name),
                'reference' => $ref,
                'source' => 'transfer',
                'source_id' => $out->id,
                'occurred_at' => $occurredAt,
                'reconciled_at' => null,
            ]);
            $out->update(['source_id' => $in->id]);
        });
    }
}
