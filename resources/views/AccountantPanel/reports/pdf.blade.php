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
      <tr><td>Invoiced other</td><td class="r">{{ $fmt($invoiceOther) }}</td></tr>
      <tr><td>Cash outflows</td><td class="r">{{ $fmt($out) }}</td></tr>
      <tr><td>Surplus / deficit</td><td class="r b">{{ $fmt($surplus) }}</td></tr>
      <tr><td>Period cash</td><td class="r">{{ $fmt($cash) }}</td></tr>
      <tr><td>Cash on hand</td><td class="r">{{ $fmt($cashOnHand) }}</td></tr>
      <tr><td>Overdue invoices</td><td class="r">{{ $fmt($overdue) }}</td></tr>
      <tr><td>Recorded expenses</td><td class="r">{{ $fmt($expensesAll) }}</td></tr>
    </table>
  @elseif($type === 'pl')
    <table>
      <tr><td class="b" colspan="2">Revenue</td></tr>
      <tr><td>Fee collections</td><td class="r">{{ $fmt($fees) }}</td></tr>
      <tr><td>Invoiced other</td><td class="r">{{ $fmt($invoiceOther) }}</td></tr>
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
      <tr><td>Invoiced other</td><td class="r">{{ $fmt($invoiceOther) }}</td></tr>
      <tr><td class="b">Cash in</td><td class="r b">{{ $fmt($income) }}</td></tr>
      <tr><td>Payroll</td><td class="r">{{ $fmt($payroll) }}</td></tr>
      <tr><td>Paid expenses</td><td class="r">{{ $fmt($expensesPaid) }}</td></tr>
      <tr><td>Staff loans disbursed</td><td class="r">{{ $fmt($loansOut) }}</td></tr>
      <tr><td class="b">Net cash</td><td class="r b">{{ $fmt($cashNet) }}</td></tr>
    </table>
  @elseif($type === 'trial')
    <table>
      <tr><th>Account</th><th class="r">Debit</th><th class="r">Credit</th></tr>
      @foreach($accounts as $a)
        @php $b = (float) $a['balance']; @endphp
        <tr>
          <td>{{ $a['name'] }} ({{ ucfirst($a['kind']) }})</td>
          <td class="r">{{ $b > 0 ? $fmt($b) : '—' }}</td>
          <td class="r">{{ $b < 0 ? $fmt(abs($b)) : '—' }}</td>
        </tr>
      @endforeach
      <tr><td>Open invoices</td><td class="r">{{ $fmt($invoicesOpen) }}</td><td class="r">—</td></tr>
      <tr><td>Fixed assets (net)</td><td class="r">{{ $fmt($fixedAssets) }}</td><td class="r">—</td></tr>
      <tr><td>Unpaid expenses</td><td class="r">—</td><td class="r">{{ $fmt($expensesUnpaid) }}</td></tr>
      <tr><td>Staff loans outstanding</td><td class="r">—</td><td class="r">{{ $fmt($loansOutstanding) }}</td></tr>
      <tr><td>Net position</td><td class="r">{{ $tbEquityDr > 0 ? $fmt($tbEquityDr) : '—' }}</td><td class="r">{{ $tbEquityCr > 0 ? $fmt($tbEquityCr) : '—' }}</td></tr>
      <tr class="b"><td>Total</td><td class="r">{{ $fmt($debitTotal) }}</td><td class="r">{{ $fmt($creditTotal) }}</td></tr>
    </table>
  @else
    <table>
      <tr><td class="b" colspan="2">Assets</td></tr>
      @foreach($accounts as $a)
        <tr><td>{{ $a['name'] }} ({{ ucfirst($a['kind']) }})</td><td class="r">{{ $fmt($a['balance']) }}</td></tr>
      @endforeach
      <tr><td>Open invoices</td><td class="r">{{ $fmt($invoicesOpen) }}</td></tr>
      <tr><td>Fixed assets (net)</td><td class="r">{{ $fmt($fixedAssets) }}</td></tr>
      <tr><td class="b">Total assets</td><td class="r b">{{ $fmt($assets) }}</td></tr>
      <tr><td class="b" colspan="2">Liabilities</td></tr>
      <tr><td>Unpaid expenses</td><td class="r">{{ $fmt($expensesUnpaid) }}</td></tr>
      <tr><td>Staff loans outstanding</td><td class="r">{{ $fmt($loansOutstanding) }}</td></tr>
      <tr><td class="b">Total liabilities</td><td class="r b">{{ $fmt($liabilities) }}</td></tr>
      <tr><td class="b">Net position</td><td class="r b">{{ $fmt($equity) }}</td></tr>
    </table>
  @endif
</body>
</html>
