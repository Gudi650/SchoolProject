@php $fmt = fn ($n) => money_format_app($n); @endphp
<x-Account-sidebar>
  <x-slot name="title">Fee balances</x-slot>
  <main class="p-4 sm:p-6 bg-slate-50 min-h-screen">
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
      <div>
        <h1 class="text-xl font-bold text-slate-900">Fee balances</h1>
        <p class="text-sm text-slate-600">Billed from fee structure · paid from recorded payments</p>
      </div>
      <a href="{{ route('accounting.feeCollection') }}" class="text-sm text-indigo-600">Record payment</a>
    </div>
    <div class="grid sm:grid-cols-3 gap-4 mb-6">
      <div class="bg-white border rounded-xl p-4"><p class="text-xs text-slate-500">Students</p><p class="text-xl font-bold">{{ $stats['students'] }}</p></div>
      <div class="bg-white border rounded-xl p-4"><p class="text-xs text-slate-500">Still owing</p><p class="text-xl font-bold">{{ $stats['arrears'] }}</p></div>
      <div class="bg-white border rounded-xl p-4"><p class="text-xs text-slate-500">Outstanding</p><p class="text-xl font-bold">{{ $fmt($stats['due']) }}</p></div>
    </div>
    <div class="bg-white border rounded-xl overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="bg-indigo-50">
          <tr>
            <th class="px-4 py-3 text-left">Student</th>
            <th class="px-4 py-3 text-left">Class</th>
            <th class="px-4 py-3 text-right">Billed</th>
            <th class="px-4 py-3 text-right">Paid</th>
            <th class="px-4 py-3 text-right">Balance</th>
            <th class="px-4 py-3">Status</th>
          </tr>
        </thead>
        <tbody class="divide-y">
          @forelse($rows as $r)
            <tr>
              <td class="px-4 py-3"><a class="text-indigo-700 font-medium" href="{{ route('accounting.feeBalances.show', $r->student->id) }}">{{ trim($r->student->fname.' '.$r->student->lname) }}</a></td>
              <td class="px-4 py-3">{{ $r->student->classAvailables->name ?? '—' }}</td>
              <td class="px-4 py-3 text-right">{{ $fmt($r->billed) }}</td>
              <td class="px-4 py-3 text-right">{{ $fmt($r->paid) }}</td>
              <td class="px-4 py-3 text-right font-medium">{{ $fmt($r->balance) }}</td>
              <td class="px-4 py-3">{{ $r->status === 'paid' ? 'Paid' : ($r->status === 'partial' ? 'Partial' : ($r->status === 'arrears' ? 'Arrears' : 'No structure')) }}</td>
            </tr>
          @empty
            <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No students.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </main>
</x-Account-sidebar>
