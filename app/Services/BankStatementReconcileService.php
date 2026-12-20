<?php

namespace App\Services;

use App\Models\BankAccount;
use App\Models\BankAudit;
use App\Models\BankStatementImport;
use App\Models\BankStatementLine;
use App\Models\BankTransaction;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BankStatementReconcileService
{
    public function import(int $schoolId, BankAccount $account, UploadedFile $file): BankStatementImport
    {
        $rows = $this->parseCsv($file);
        if ($rows === []) {
            throw ValidationException::withMessages(['file' => 'No usable rows. Use date,amount (or credit/debit).']);
        }

        return DB::transaction(function () use ($schoolId, $account, $file, $rows) {
            $import = BankStatementImport::create([
                'school_id' => $schoolId,
                'bank_account_id' => $account->id,
                'filename' => $file->getClientOriginalName(),
                'created_by' => Auth::id(),
            ]);

            $used = [];
            $matched = 0;
            foreach ($rows as $row) {
                $txn = $this->matchBook($schoolId, $account->id, $row, $used);
                BankStatementLine::create([
                    'import_id' => $import->id,
                    'school_id' => $schoolId,
                    'bank_account_id' => $account->id,
                    'occurred_on' => $row['date'],
                    'type' => $row['type'],
                    'amount' => $row['amount'],
                    'description' => $row['description'],
                    'reference' => $row['reference'],
                    'bank_transaction_id' => $txn?->id,
                ]);
                if ($txn) {
                    $used[$txn->id] = true;
                    $matched++;
                    $txn->update(['reconciled_at' => $txn->reconciled_at ?: now()]);
                }
            }

            $import->update(['line_count' => count($rows), 'matched_count' => $matched]);
            BankAudit::create([
                'school_id' => $schoolId,
                'subject' => 'statement',
                'subject_id' => $import->id,
                'user_id' => Auth::id(),
                'action' => 'imported',
                'changes' => ['lines' => count($rows), 'matched' => $matched],
            ]);

            return $import;
        });
    }

    private function matchBook(int $schoolId, int $accountId, array $row, array $used): ?BankTransaction
    {
        $cands = BankTransaction::where('school_id', $schoolId)
            ->where('bank_account_id', $accountId)
            ->where('type', $row['type'])
            ->whereDate('occurred_at', $row['date'])
            ->whereRaw('ABS(amount - ?) < 0.01', [$row['amount']])
            ->whereDoesntHave('statementLine')
            ->orderBy('id')
            ->get();

        foreach ($cands as $txn) {
            if (empty($used[$txn->id])) {
                return $txn;
            }
        }

        return null;
    }

    private function parseCsv(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        if (! $handle) {
            throw ValidationException::withMessages(['file' => 'Could not read the file.']);
        }
        $header = fgetcsv($handle);
        if (! $header) {
            fclose($handle);
            return [];
        }
        $map = [];
        foreach ($header as $i => $col) {
            $map[strtolower(trim((string) $col))] = $i;
        }
        $rows = [];
        while (($cols = fgetcsv($handle)) !== false) {
            $parsed = $this->row($cols, $map);
            if ($parsed) {
                $rows[] = $parsed;
            }
        }
        fclose($handle);

        return $rows;
    }

    private function row(array $cols, array $map): ?array
    {
        $get = function (array $keys) use ($cols, $map) {
            foreach ($keys as $k) {
                if (isset($map[$k]) && isset($cols[$map[$k]]) && trim((string) $cols[$map[$k]]) !== '') {
                    return trim((string) $cols[$map[$k]]);
                }
            }
            return null;
        };

        $dateRaw = $get(['date', 'transaction date', 'value date', 'posted']);
        if (! $dateRaw) {
            return null;
        }
        $date = $this->parseDate($dateRaw);
        if (! $date) {
            return null;
        }

        $credit = $this->num($get(['credit', 'deposit', 'in']));
        $debit = $this->num($get(['debit', 'withdrawal', 'out']));
        $amount = $this->num($get(['amount', 'value']));

        $type = strtolower((string) ($get(['type']) ?? ''));
        if (in_array($type, ['credit', 'cr', 'deposit'], true)) {
            $amt = $credit ?? $amount;
            $type = 'credit';
        } elseif (in_array($type, ['debit', 'dr', 'withdrawal'], true)) {
            $amt = $debit ?? ($amount !== null ? abs($amount) : null);
            $type = 'debit';
        } elseif ($credit !== null && $credit > 0) {
            $amt = $credit;
            $type = 'credit';
        } elseif ($debit !== null && $debit > 0) {
            $amt = $debit;
            $type = 'debit';
        } elseif ($amount !== null && $amount > 0) {
            $amt = $amount;
            $type = 'credit';
        } elseif ($amount !== null && $amount < 0) {
            $amt = abs($amount);
            $type = 'debit';
        } else {
            return null;
        }

        if ($amt === null || $amt < 0.01) {
            return null;
        }

        return [
            'date' => $date->toDateString(),
            'type' => $type,
            'amount' => round($amt, 2),
            'description' => $get(['description', 'narration', 'details', 'particulars']),
            'reference' => $get(['reference', 'ref', 'cheque']),
        ];
    }

    private function parseDate(string $v): ?Carbon
    {
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd/m/y', 'Y/m/d'] as $fmt) {
            try {
                $d = Carbon::createFromFormat($fmt, $v);
                if ($d !== false) {
                    return $d->startOfDay();
                }
            } catch (\Throwable) {
            }
        }
        try {
            return Carbon::parse($v)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    private function num(?string $v): ?float
    {
        if ($v === null) {
            return null;
        }
        $v = str_replace([',', ' '], '', $v);
        if (! is_numeric($v)) {
            return null;
        }

        return (float) $v;
    }
}
