@php $fmt = fn ($n) => money_format_app($n); @endphp
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #0f172a; }
    h1 { font-size: 18px; margin: 0 0 4px; }
    .muted { color: #64748b; }
    table { width: 100%; border-collapse: collapse; margin-top: 16px; }
    th, td { padding: 6px 8px; border-bottom: 1px solid #e2e8f0; }
    th { text-align: left; font-size: 11px; }
    .r { text-align: right; }
    .b { font-weight: bold; }
  </style>
</head>
<body>
  <h1>{{ $school->name ?? 'School' }}</h1>
  <p class="muted">Payslip · {{ $run->pay_period_label ?: '—' }}</p>
  <p><strong>{{ $staff }}</strong></p>
  <table>
    <tr><th colspan="2">Earnings</th></tr>
    <tr><td>Basic</td><td class="r">{{ $fmt($run->base_salary) }}</td></tr>
    <tr><td>Allowances</td><td class="r">{{ $fmt($run->total_allowances) }}</td></tr>
    <tr class="b"><td>Gross</td><td class="r">{{ $fmt($gross) }}</td></tr>
    <tr><th colspan="2">Deductions</th></tr>
    <tr><td>PAYE</td><td class="r">{{ $fmt($run->paye_amount) }}</td></tr>
    <tr><td>NSSF</td><td class="r">{{ $fmt($run->nssf_amount) }}</td></tr>
    <tr><td>PSSSF</td><td class="r">{{ $fmt($run->psssf_amount) }}</td></tr>
    <tr><td>Loans</td><td class="r">{{ $fmt($run->loan_deductions_total) }}</td></tr>
    <tr><td>Other</td><td class="r">{{ $fmt($run->other_deductions_total) }}</td></tr>
    <tr class="b"><td>Total deductions</td><td class="r">{{ $fmt($run->total_deductions) }}</td></tr>
    <tr><td>Taxable income</td><td class="r">{{ $fmt($run->taxable_income) }}</td></tr>
    <tr class="b"><td>Net pay</td><td class="r">{{ $fmt($run->net_salary) }}</td></tr>
  </table>
  <p class="muted">Processed {{ $run->processed_at?->format('Y-m-d') ?: '—' }}. This is a copy of the payroll run, not a new payment.</p>
</body>
</html>
