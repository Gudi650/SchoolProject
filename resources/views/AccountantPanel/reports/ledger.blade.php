@php $fmt = fn ($n) => money_format_app($n); @endphp
<x-Account-sidebar>
  <x-slot name="title">{{ $account->code }} {{ $account->name }}</x-slot>
  <main class="p-4 sm:p-6 bg-slate-50 min-h-screen space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
      <div>
        <a href="{{ route('accounting.ledger.chart') }}" class="text-sm text-indigo-600">← Chart</a>
        <h1 class="text-xl font-bold mt-1">{{ $account->code }} {{ $account->name }}</h1>
        <p class="text-sm text-slate-600 capitalize">{{ $account->type }} · {{ $from->format('M j, Y') }} – {{ $to->format('M j, Y') }}</p>
      </div>
      <form method="GET" class="flex flex-wrap gap-2 items-end">
        <input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="border rounded-lg px-3 py-2 text-sm">
        <input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="border rounded-lg px-3 py-2 text-sm">
        <button class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm">Apply</button>
      </form>
    </div>
    <div class="bg-white border rounded-xl overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="bg-indigo-50"><tr><th class="px-4 py-3 text-left">Date</th><th class="px-4 py-3 text-left">Description</th><th class="px-4 py-3 text-right">Debit</th><th class="px-4 py-3 text-right">Credit</th><th class="px-4 py-3 text-right">Balance</th></tr></thead>
        <tbody class="divide-y">
          <tr class="bg-slate-50"><td class="px-4 py-2" colspan="4">Opening</td><td class="px-4 py-2 text-right font-medium">{{ $fmt($opening) }}</td></tr>
          @forelse($lines as $line)
            <tr>
              <td class="px-4 py-2">{{ $line->journal->posted_on?->format('Y-m-d') }}</td>
              <td class="px-4 py-2">{{ $line->journal->description ?: $line->journal->source }}</td>
              <td class="px-4 py-2 text-right">{{ (float)$line->debit > 0 ? $fmt($line->debit) : '—' }}</td>
              <td class="px-4 py-2 text-right">{{ (float)$line->credit > 0 ? $fmt($line->credit) : '—' }}</td>
              <td class="px-4 py-2 text-right">{{ $fmt($line->running) }}</td>
            </tr>
          @empty
            <tr><td colspan="5" class="px-4 py-4 text-slate-500">No lines in this range.</td></tr>
          @endforelse
          <tr class="font-semibold bg-slate-50"><td class="px-4 py-2" colspan="4">Closing</td><td class="px-4 py-2 text-right">{{ $fmt($run) }}</td></tr>
        </tbody>
      </table>
    </div>
  </main>
</x-Account-sidebar>
