@php $fmt = fn ($n) => money_format_app($n); @endphp
<x-Account-sidebar>
  <x-slot name="title">Student fees</x-slot>
  <main class="p-4 sm:p-6 bg-slate-50 min-h-screen">
    <div class="mb-6">
      <a href="{{ route('accounting.feeBalances') }}" class="text-sm text-indigo-600">← Balances</a>
      <h1 class="text-xl font-bold text-slate-900 mt-2">{{ trim($student->fname.' '.$student->lname) }}</h1>
      <p class="text-sm text-slate-600">{{ $student->classAvailables->name ?? 'No class' }}</p>
    </div>
    @if(session('success'))
      <div class="mb-4 p-3 rounded-lg bg-green-50 text-green-800 text-sm flex flex-wrap gap-3 items-center">
        <span>{{ session('success') }}</span>
        @if(session('receipt_id'))
          <a class="underline" href="{{ route('accounting.feeReceipt', session('receipt_id')) }}">Download receipt</a>
        @endif
      </div>
    @endif
    <div class="grid sm:grid-cols-3 gap-4 mb-6">
      <div class="bg-white border rounded-xl p-4"><p class="text-xs text-slate-500">Billed</p><p class="text-xl font-bold">{{ $fmt($snap['billed']) }}</p></div>
      <div class="bg-white border rounded-xl p-4"><p class="text-xs text-slate-500">Paid</p><p class="text-xl font-bold">{{ $fmt($snap['paid']) }}</p></div>
      <div class="bg-white border rounded-xl p-4"><p class="text-xs text-slate-500">Balance</p><p class="text-xl font-bold">{{ $fmt($snap['balance']) }}</p></div>
    </div>
    <div class="bg-white border rounded-xl overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="bg-indigo-50"><tr><th class="px-4 py-3 text-left">Date</th><th class="px-4 py-3 text-left">Method</th><th class="px-4 py-3 text-left">Ref</th><th class="px-4 py-3 text-right">Amount</th><th class="px-4 py-3"></th></tr></thead>
        <tbody class="divide-y">
          @forelse($payments as $p)
            <tr>
              <td class="px-4 py-3">{{ $p->paid_at?->format('Y-m-d H:i') }}</td>
              <td class="px-4 py-3">{{ ucfirst($p->payment_method) }}</td>
              <td class="px-4 py-3">{{ $p->reference ?: '—' }}</td>
              <td class="px-4 py-3 text-right">{{ $fmt($p->amount) }}</td>
              <td class="px-4 py-3 text-right"><a class="text-indigo-700 text-xs" href="{{ route('accounting.feeReceipt', $p->id) }}">Receipt</a></td>
            </tr>
          @empty
            <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">No payments.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </main>
  @if(session('receipt_id'))
    <script>window.open(@json(route('accounting.feeReceipt', session('receipt_id'))), '_blank');</script>
  @endif
</x-Account-sidebar>
