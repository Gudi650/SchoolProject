@php
  $fmt = fn ($n) => money_format_app($n);
  $q = ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')];
@endphp

<x-Account-sidebar>
  <x-slot name="title">Reports</x-slot>
  <main class="p-4 sm:p-6 bg-slate-50 min-h-screen space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
      <div>
        <h1 class="text-xl font-bold text-slate-900">Reports</h1>
        <p class="text-sm text-slate-600">{{ $from->format('M j, Y') }} – {{ $to->format('M j, Y') }} · general ledger</p>
      </div>
      <form method="GET" class="flex flex-wrap gap-2 items-end">
        <input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="border rounded-lg px-3 py-2 text-sm">
        <input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="border rounded-lg px-3 py-2 text-sm">
        <button class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm">Apply</button>
        <a href="{{ route('accounting.reports.pdf', array_merge($q, ['type' => 'hub'])) }}" class="px-4 py-2 border rounded-lg text-sm">PDF</a>
      </form>
    </div>
    @if(session('success'))<div class="rounded-lg bg-green-50 text-green-800 text-sm p-3">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="rounded-lg bg-red-50 text-red-800 text-sm p-3">{{ $errors->first() }}</div>@endif
    @php $p = $glPeriod ?? null; @endphp
    <div class="bg-white border rounded-xl p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
      <p class="text-sm text-slate-700">{{ now()->format('F Y') }} is {{ $p?->closed_at ? 'closed' : 'open' }}. Reports use the general ledger. Closed months reject new posts.</p>
      @if(!($p?->closed_at))
        <form method="POST" action="{{ route('accounting.reports.closePeriod') }}" onsubmit="return confirm('Close {{ now()->format('F Y') }}? You cannot post into it after this.')">
          @csrf
          <input type="hidden" name="year" value="{{ now()->year }}">
          <input type="hidden" name="month" value="{{ now()->month }}">
          <button class="px-4 py-2 border border-red-300 text-red-700 rounded-lg text-sm">Close this month</button>
        </form>
      @endif
    </div>

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
      <div class="bg-white border rounded-xl p-4"><p class="text-xs text-slate-500">Income</p><p class="text-xl font-bold">{{ $fmt($income) }}</p><p class="text-xs text-slate-500 mt-1">Fees {{ $fmt($fees) }} · Other invoices {{ $fmt($invoiceOther) }} · Admission {{ $fmt($admissionIncome ?? 0) }} · Other {{ $fmt($otherIncome ?? 0) }} · Disposal {{ $fmt($disposalGain ?? 0) }}</p></div>
      <div class="bg-white border rounded-xl p-4"><p class="text-xs text-slate-500">Outflows (cash)</p><p class="text-xl font-bold">{{ $fmt($out) }}</p><p class="text-xs text-slate-500 mt-1">Payroll {{ $fmt($payroll) }} · Paid expenses {{ $fmt($expensesPaid) }}</p></div>
      <div class="bg-white border rounded-xl p-4"><p class="text-xs text-slate-500">Surplus / deficit</p><p class="text-xl font-bold {{ $surplus >= 0 ? 'text-green-700' : 'text-red-700' }}">{{ $fmt($surplus) }}</p><p class="text-xs text-slate-500 mt-1">Period cash {{ $fmt($cash) }}</p></div>
      <div class="bg-white border rounded-xl p-4"><p class="text-xs text-slate-500">Cash on hand</p><p class="text-xl font-bold">{{ $fmt($cashOnHand) }}</p></div>
      <div class="bg-white border rounded-xl p-4"><p class="text-xs text-slate-500">Overdue invoices</p><p class="text-xl font-bold text-red-700">{{ $fmt($overdue) }}</p></div>
      <div class="bg-white border rounded-xl p-4"><p class="text-xs text-slate-500">Paid expenses + depreciation</p><p class="text-xl font-bold">{{ $fmt($expensesAll) }}</p><p class="text-xs text-slate-500 mt-1">Unpaid bills (module) {{ $fmt($expensesUnpaid ?? 0) }} · not in this total</p></div>
    </div>

    <div class="grid sm:grid-cols-2 gap-4">
      <a href="{{ route('accounting.reports.profitLoss', $q) }}" class="bg-white border rounded-xl p-4 hover:border-indigo-300">
        <h2 class="font-semibold">Profit &amp; loss</h2>
        <p class="text-sm text-slate-600 mt-1">Income vs recorded expenses and payroll</p>
      </a>
      <a href="{{ route('accounting.reports.cashFlow', $q) }}" class="bg-white border rounded-xl p-4 hover:border-indigo-300">
        <h2 class="font-semibold">Cash flow</h2>
        <p class="text-sm text-slate-600 mt-1">Cash in vs paid expenses and payroll</p>
      </a>
      <a href="{{ route('accounting.reports.trialBalance', $q) }}" class="bg-white border rounded-xl p-4 hover:border-indigo-300">
        <h2 class="font-semibold">Trial balance</h2>
        <p class="text-sm text-slate-600 mt-1">Totals by source for the period</p>
      </a>
      <a href="{{ route('accounting.reports.balanceSheet', $q) }}" class="bg-white border rounded-xl p-4 hover:border-indigo-300">
        <h2 class="font-semibold">Position</h2>
        <p class="text-sm text-slate-600 mt-1">Cash, invoices, and fixed assets vs unpaid items</p>
      </a>
    </div>
  </main>
</x-Account-sidebar>
