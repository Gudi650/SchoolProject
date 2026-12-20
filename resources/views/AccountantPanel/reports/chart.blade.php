@php $fmt = fn ($n) => money_format_app($n); @endphp
<x-Account-sidebar>
  <x-slot name="title">Chart of accounts</x-slot>
  <main class="p-4 sm:p-6 bg-slate-50 min-h-screen space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h1 class="text-xl font-bold">Chart of accounts</h1>
        <p class="text-sm text-slate-600">Balances as of today. Click a row for that account’s ledger.</p>
      </div>
      <a href="{{ route('accounting.ledger.journals') }}" class="px-4 py-2 border rounded-lg text-sm">Journals</a>
    </div>
    <div class="bg-white border rounded-xl overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="bg-indigo-50"><tr><th class="px-4 py-3 text-left">Code</th><th class="px-4 py-3 text-left">Account</th><th class="px-4 py-3 text-left">Type</th><th class="px-4 py-3 text-right">Balance</th></tr></thead>
        <tbody class="divide-y">
          @foreach($rows as $a)
            <tr class="hover:bg-indigo-50">
              <td class="px-4 py-2"><a class="text-indigo-600" href="{{ route('accounting.ledger.account', $a->code) }}">{{ $a->code }}</a></td>
              <td class="px-4 py-2"><a class="hover:underline" href="{{ route('accounting.ledger.account', $a->code) }}">{{ $a->name }}</a></td>
              <td class="px-4 py-2 capitalize">{{ $a->type }}</td>
              <td class="px-4 py-2 text-right font-medium">{{ $fmt($a->balance) }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </main>
</x-Account-sidebar>
