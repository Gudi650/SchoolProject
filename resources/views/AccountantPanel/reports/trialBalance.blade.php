@php
  $fmt = fn ($n) => money_format_app($n);
  $dash = fn ($n) => $n > 0.009 ? $fmt($n) : '—';
@endphp
<x-Account-sidebar>
  <x-slot name="title">Trial Balance</x-slot>
  <main class="p-4 sm:p-6 bg-slate-50 min-h-screen space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
      <div>
        <h1 class="text-xl font-bold text-slate-900">Trial balance</h1>
        <p class="text-sm text-slate-600">As of {{ $to->format('M j, Y') }} · accounts balance (debits = credits)</p>
      </div>
      <form method="GET" class="flex flex-wrap gap-2 items-end">
        <input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="border rounded-lg px-3 py-2 text-sm">
        <input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="border rounded-lg px-3 py-2 text-sm">
        <button class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm">Apply</button>
        <a href="{{ route('accounting.reportsManagement', ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]) }}" class="px-4 py-2 border rounded-lg text-sm">Hub</a>
        <a href="{{ route('accounting.reports.pdf', ['type' => 'trial', 'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]) }}" class="px-4 py-2 border rounded-lg text-sm">PDF</a>
      </form>
    </div>
    <div class="bg-white border rounded-xl overflow-hidden">
      <table class="w-full text-sm">
        <thead class="bg-indigo-50 border-b"><tr><th class="px-4 py-3 text-left">Account</th><th class="px-4 py-3 text-right">Debit</th><th class="px-4 py-3 text-right">Credit</th></tr></thead>
        <tbody class="divide-y">
          @foreach($accounts as $a)
            @php $b = (float) $a['balance']; @endphp
            <tr>
              <td class="px-4 py-2">{{ $a['name'] }} ({{ ucfirst($a['kind']) }})</td>
              <td class="px-4 py-2 text-right">{{ $dash($b > 0 ? $b : 0) }}</td>
              <td class="px-4 py-2 text-right">{{ $dash($b < 0 ? abs($b) : 0) }}</td>
            </tr>
          @endforeach
          <tr><td class="px-4 py-2">Open invoices (receivable)</td><td class="px-4 py-2 text-right">{{ $dash($invoicesOpen) }}</td><td class="px-4 py-2 text-right">—</td></tr>
          <tr><td class="px-4 py-2">Fixed assets (net)</td><td class="px-4 py-2 text-right">{{ $dash($fixedAssets) }}</td><td class="px-4 py-2 text-right">—</td></tr>
          <tr><td class="px-4 py-2">Unpaid expenses (payable)</td><td class="px-4 py-2 text-right">—</td><td class="px-4 py-2 text-right">{{ $dash($expensesUnpaid) }}</td></tr>
          <tr><td class="px-4 py-2">Staff loans outstanding</td><td class="px-4 py-2 text-right">—</td><td class="px-4 py-2 text-right">{{ $dash($loansOutstanding) }}</td></tr>
          <tr><td class="px-4 py-2">Net position</td><td class="px-4 py-2 text-right">{{ $dash($tbEquityDr) }}</td><td class="px-4 py-2 text-right">{{ $dash($tbEquityCr) }}</td></tr>
          <tr class="bg-slate-50 font-semibold"><td class="px-4 py-2">Total</td><td class="px-4 py-2 text-right">{{ $fmt($debitTotal) }}</td><td class="px-4 py-2 text-right">{{ $fmt($creditTotal) }}</td></tr>
        </tbody>
      </table>
      <p class="px-4 py-3 text-xs text-slate-500">Debits equal credits. Same accounts as Position. Bank lines use live account balances.</p>
    </div>
  </main>
</x-Account-sidebar>
