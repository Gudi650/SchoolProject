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
        <p class="text-sm text-slate-600">As of {{ $to->format('M j, Y') }} · general ledger (debits = credits)</p>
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
          @forelse($tbRows as $r)
            <tr>
              <td class="px-4 py-2">{{ $r['code'] }} {{ $r['name'] }}</td>
              <td class="px-4 py-2 text-right">{{ $dash($r['debit']) }}</td>
              <td class="px-4 py-2 text-right">{{ $dash($r['credit']) }}</td>
            </tr>
          @empty
            <tr><td colspan="3" class="px-4 py-4 text-slate-500">No ledger activity yet.</td></tr>
          @endforelse
          <tr class="bg-slate-50 font-semibold"><td class="px-4 py-2">Total</td><td class="px-4 py-2 text-right">{{ $fmt($debitTotal) }}</td><td class="px-4 py-2 text-right">{{ $fmt($creditTotal) }}</td></tr>
        </tbody>
      </table>
      <p class="px-4 py-3 text-xs text-slate-500">Posted journals only. Closed months are included if they already have entries.</p>
    </div>
  </main>
</x-Account-sidebar>
