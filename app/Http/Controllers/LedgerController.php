<?php

namespace App\Http\Controllers;

use App\Models\GlAccount;
use App\Models\GlJournal;
use App\Models\GlJournalLine;
use App\Services\AccountantContextService;
use App\Services\GlService;
use Illuminate\Http\Request;

class LedgerController extends Controller
{
    public function __construct(
        private AccountantContextService $accountantContext,
        private GlService $gl,
    ) {
    }

    public function chart()
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $this->gl->backfill($schoolId);
        $rows = GlAccount::orderBy('code')->get()->map(function ($a) use ($schoolId) {
            $t = GlJournalLine::where('gl_account_id', $a->id)
                ->whereHas('journal', fn ($j) => $j->where('school_id', $schoolId))
                ->selectRaw('COALESCE(SUM(debit),0) d, COALESCE(SUM(credit),0) c')
                ->first();
            $raw = (float) $t->d - (float) $t->c;
            $a->balance = in_array($a->type, ['liability', 'equity', 'income'], true) ? -$raw : $raw;

            return $a;
        });

        return view('AccountantPanel.reports.chart', compact('rows'));
    }

    public function journals(Request $request)
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $this->gl->backfill($schoolId);
        $from = $request->date('from')?->startOfDay() ?? now()->startOfMonth();
        $to = $request->date('to')?->endOfDay() ?? now()->endOfMonth();
        $journals = GlJournal::with(['lines.account'])
            ->where('school_id', $schoolId)
            ->whereBetween('posted_on', [$from->toDateString(), $to->toDateString()])
            ->latest('posted_on')
            ->latest('id')
            ->limit(200)
            ->get();

        return view('AccountantPanel.reports.journals', compact('journals', 'from', 'to'));
    }

    public function account(Request $request, string $code)
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $this->gl->backfill($schoolId);
        $account = GlAccount::where('code', $code)->firstOrFail();
        $from = $request->date('from')?->startOfDay() ?? now()->startOfMonth();
        $to = $request->date('to')?->endOfDay() ?? now()->endOfMonth();
        $creditNormal = in_array($account->type, ['liability', 'equity', 'income'], true);

        $open = GlJournalLine::where('gl_account_id', $account->id)
            ->whereHas('journal', fn ($j) => $j->where('school_id', $schoolId)->whereDate('posted_on', '<', $from->toDateString()))
            ->selectRaw('COALESCE(SUM(debit),0) d, COALESCE(SUM(credit),0) c')
            ->first();
        $openingRaw = (float) $open->d - (float) $open->c;
        $run = $creditNormal ? -$openingRaw : $openingRaw;

        $lines = GlJournalLine::with('journal')
            ->where('gl_account_id', $account->id)
            ->whereHas('journal', fn ($j) => $j->where('school_id', $schoolId)->whereBetween('posted_on', [$from->toDateString(), $to->toDateString()]))
            ->orderBy(
                GlJournal::select('posted_on')->whereColumn('gl_journals.id', 'gl_journal_lines.journal_id')
            )
            ->orderBy('id')
            ->get();

        foreach ($lines as $line) {
            $delta = $creditNormal
                ? (float) $line->credit - (float) $line->debit
                : (float) $line->debit - (float) $line->credit;
            $run += $delta;
            $line->running = $run;
        }

        $opening = $creditNormal ? -$openingRaw : $openingRaw;

        return view('AccountantPanel.reports.ledger', compact('account', 'lines', 'from', 'to', 'opening', 'run'));
    }
}
