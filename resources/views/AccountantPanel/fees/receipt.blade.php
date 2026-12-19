@php $fmt = fn ($n) => money_format_app($n); @endphp
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #0f172a; }
    h1 { font-size: 20px; margin: 0 0 4px; }
    .muted { color: #64748b; }
    table { width: 100%; border-collapse: collapse; margin: 16px 0; }
    th, td { padding: 8px 6px; border-bottom: 1px solid #e2e8f0; text-align: left; }
    .right { text-align: right; }
  </style>
</head>
<body>
  <h1>Fee receipt</h1>
  <p class="muted">{{ $school->name ?? 'School' }} · #{{ $payment->id }}</p>
  <table>
    <tr><td>Student</td><td class="right">{{ trim(($payment->student->fname ?? '').' '.($payment->student->lname ?? '')) ?: '—' }}</td></tr>
    <tr><td>Date</td><td class="right">{{ $payment->paid_at?->format('Y-m-d H:i') }}</td></tr>
    <tr><td>Method</td><td class="right">{{ ucfirst($payment->payment_method) }}</td></tr>
    <tr><td>Reference</td><td class="right">{{ $payment->reference ?: '—' }}</td></tr>
    <tr><td>Amount paid</td><td class="right"><strong>{{ $fmt($payment->amount) }}</strong></td></tr>
    <tr><td>Billed</td><td class="right">{{ $fmt($snap['billed']) }}</td></tr>
    <tr><td>Total paid</td><td class="right">{{ $fmt($snap['paid']) }}</td></tr>
    <tr><td>Balance after this</td><td class="right">{{ $fmt($snap['balance']) }}</td></tr>
  </table>
  @if($payment->notes)<p class="muted">{{ $payment->notes }}</p>@endif
</body>
</html>
