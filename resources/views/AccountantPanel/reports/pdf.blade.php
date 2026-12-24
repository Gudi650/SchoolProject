@php
  $fmt = fn ($n) => money_format_app($n);
  $titles = ['hub' => 'Reports snapshot', 'pl' => 'Profit & loss', 'cash' => 'Cash flow', 'trial' => 'Trial balance', 'balance' => 'Position'];
  $expenseTotal = ($payroll ?? 0) + ($expensesAll ?? 0);
@endphp
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #0f172a; }
    h1 { font-size: 18px; margin: 0 0 4px; }
    .muted { color: #64748b; margin-bottom: 16px; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
    th, td { padding: 6px 8px; border-bottom: 1px solid #e2e8f0; }
    th { text-align: left; font-size: 11px; }
    .r { text-align: right; }
    .b { font-weight: bold; }
  </style>
</head>
<body>
  <h1>{{ $titles[$type] ?? 'Report' }}</h1>
  <p class="muted">{{ $from->format('M j, Y') }} – {{ $to->format('M j, Y') }}</p>

  @if($type === 'hub')
    <table>
      <tr><td>Income</td><td class="r">{{ $fmt($income) }}</td></tr>
      <tr><td>Fees</td><td class="r">{{ $fmt($fees) }}</td></tr>
      <tr><td>Other invoices</td><td class="r">{{ $fmt($invoiceOther) }}</td></tr>
      <tr><td>Admission money</td><td class="r">{{ $fmt($admissionIncome ?? 0) }}</td></tr>
      <tr><td>Donations / grants / other</td><td class="r">{{ $fmt($otherIncome ?? 0) }}</td></tr>
      <tr><td>Asset disposal gain / (loss)</td><td class="r">{{ $fmt($disposalGain ?? 0) }}</td></tr>
      <tr><td>Cash outflows</td><td class="r">{{ $fmt($out) }}</td></tr>
      <tr><td>Surplus / deficit</td><td class="r b">{{ $fmt($surplus) }}</td></tr>
      <tr><td>Period cash</td><td class="r">{{ $fmt($cash) }}</td></tr>
      <tr><td>Cash on hand</td><td class="r">{{ $fmt($cashOnHand) }}</td></tr>
      <tr><td>Overdue invoices</td><td class="r">{{ $fmt($overdue) }}</td></tr>
      <tr><td>Paid expenses + depreciation</td><td class="r">{{ $fmt($expensesAll) }}</td></tr>
      <tr><td>Unpaid bills (module)</td><td class="r">{{ $fmt($expensesUnpaid ?? 0) }}</td></tr>
    </table>
  @elseif($type === 'pl')
    <table>
      <tr><td class="b" colspan="2">Revenue</td></tr>
      <tr><td>Fee collections</td><td class="r">{{ $fmt($fees) }}</td></tr>
      <tr><td>Other invoices</td><td class="r">{{ $fmt($invoiceOther) }}</td></tr>
      <tr><td>Admission money</td><td class="r">{{ $fmt($admissionIncome ?? 0) }}</td></tr>
      <tr><td>Donations / grants / other</td><td class="r">{{ $fmt($otherIncome ?? 0) }}</td></tr>
      <tr><td>Asset disposal gain / (loss)</td><td class="r">{{ $fmt($disposalGain ?? 0) }}</td></tr>
      <tr><td class="b">Total revenue</td><td class="r b">{{ $fmt($income) }}</td></tr>
      <tr><td class="b" colspan="2">Expenses</td></tr>
      <tr><td>Payroll</td><td class="r">{{ $fmt($payroll) }}</td></tr>
      @foreach($byCategory as $cat => $amt)
        <tr><td>{{ ucfirst($cat ?: 'Uncategorised') }}</td><td class="r">{{ $fmt($amt) }}</td></tr>
      @endforeach
      <tr><td class="b">Total expenses</td><td class="r b">{{ $fmt($expenseTotal) }}</td></tr>
      <tr><td class="b">Net surplus / deficit</td><td class="r b">{{ $fmt($surplus) }}</td></tr>
    </table>
  @elseif($type === 'cash')
    <table>
      <tr><td>Fee collections</td><td class="r">{{ $fmt($fees) }}</td></tr>
      <tr><td>Other invoices</td><td class="r">{{ $fmt($invoiceOther) }}</td></tr>
      <tr><td>Admission money</td><td class="r">{{ $fmt($admissionIncome ?? 0) }}</td></tr>
      <tr><td>Donations / grants / other</td><td class="r">{{ $fmt($otherIncome ?? 0) }}</td></tr>
      <tr><td>Asset disposal gain / (loss)</td><td class="r">{{ $fmt($disposalGain ?? 0) }}</td></tr>
      <tr><td class="b">Cash in (1000+1010)</td><td class="r b">{{ $fmt($cashIn ?? 0) }}</td></tr>
      <tr><td>Payroll</td><td class="r">{{ $fmt($payroll) }}</td></tr>
      <tr><td>Paid expenses</td><td class="r">{{ $fmt($expensesPaid) }}</td></tr>
      <tr><td>Staff loans disbursed</td><td class="r">{{ $fmt($loansOut) }}</td></tr>
      <tr><td class="b">Cash out (1000+1010)</td><td class="r b">{{ $fmt($cashOut ?? 0) }}</td></tr>
      <tr><td class="b">Net cash</td><td class="r b">{{ $fmt($cashNet ?? 0) }}</td></tr>
    </table>
  @elseif($type === 'trial')
    <table>
      <tr><th>Account</th><th class="r">Debit</th><th class="r">Credit</th></tr>
      @foreach($tbRows as $r)
        <tr>
          <td>{{ $r['code'] }} {{ $r['name'] }}</td>
          <td class="r">{{ $r['debit'] > 0.009 ? $fmt($r['debit']) : '—' }}</td>
          <td class="r">{{ $r['credit'] > 0.009 ? $fmt($r['credit']) : '—' }}</td>
        </tr>
      @endforeach
      <tr class="b"><td>Total</td><td class="r">{{ $fmt($debitTotal) }}</td><td class="r">{{ $fmt($creditTotal) }}</td></tr>
    </table>
  @else
    <table>
      <tr><td class="b" colspan="2">Assets</td></tr>
      @foreach($accounts as $a)
        <tr><td>{{ $a['name'] }}</td><td class="r">{{ $fmt($a['balance']) }}</td></tr>
      @endforeach
      <tr><td class="b">Total assets</td><td class="r b">{{ $fmt($assets) }}</td></tr>
      <tr><td class="b" colspan="2">Liabilities &amp; equity</td></tr>
      <tr><td>Liabilities</td><td class="r">{{ $fmt($liabilities) }}</td></tr>
      <tr><td>Equity (incl. current result)</td><td class="r">{{ $fmt($equity) }}</td></tr>
      <tr><td class="b">Net position</td><td class="r b">{{ $fmt($equity) }}</td></tr>
    </table>
  @endif
</body>
</html>
