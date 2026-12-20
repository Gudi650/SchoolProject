@php $fmt = fn ($n) => money_format_app($n); @endphp
<x-Account-sidebar>
  <x-slot name="title">Journals</x-slot>
  <main class="p-4 sm:p-6 bg-slate-50 min-h-screen space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
      <div>
        <h1 class="text-xl font-bold">Journals</h1>
        <p class="text-sm text-slate-600">Each bank/cash post as debit + credit. Latest 200 in range.</p>
      </div>
      <form method="GET" class="flex flex-wrap gap-2 items-end">
        <input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="border rounded-lg px-3 py-2 text-sm">
        <input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="border rounded-lg px-3 py-2 text-sm">
        <button class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm">Apply</button>
        <a href="{{ route('accounting.ledger.chart') }}" class="px-4 py-2 border rounded-lg text-sm">Chart</a>
      </form>
    </div>
    @forelse($journals as $j)
      <div class="bg-white border rounded-xl overflow-hidden">
        <div class="px-4 py-2 border-b bg-slate-50 text-sm flex flex-wrap gap-3">
          <span class="font-medium">{{ $j->posted_on?->format('Y-m-d') }}</span>
          <span>{{ $j->description ?: '—' }}</span>
          <span class="text-slate-500">{{ $j->source }}{{ $j->source_id ? ' #'.$j->source_id : '' }}</span>
        </div>
        <table class="w-full text-sm">
          <thead><tr><th class="px-4 py-2 text-left">Account</th><th class="px-4 py-2 text-right">Debit</th><th class="px-4 py-2 text-right">Credit</th></tr></thead>
          <tbody class="divide-y">
            @foreach($j->lines as $line)
              <tr>
                <td class="px-4 py-2"><a class="text-indigo-600" href="{{ route('accounting.ledger.account', $line->account->code ?? '') }}">{{ $line->account->code ?? '' }} {{ $line->account->name ?? '' }}</a></td>
                <td class="px-4 py-2 text-right">{{ (float)$line->debit > 0 ? $fmt($line->debit) : '—' }}</td>
                <td class="px-4 py-2 text-right">{{ (float)$line->credit > 0 ? $fmt($line->credit) : '—' }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @empty
      <p class="text-slate-500 text-sm">No journals in this range.</p>
    @endforelse
  </main>
</x-Account-sidebar>
