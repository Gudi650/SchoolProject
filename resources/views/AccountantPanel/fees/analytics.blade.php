@php
  $fmt = fn ($n) => money_format_app($n);
@endphp
<x-Account-sidebar>
  <x-slot name="title">Fee Analytics</x-slot>
  <main class="p-4 sm:p-6 bg-slate-50 min-h-screen">
    <div class="mb-6 rounded-lg border border-indigo-100 bg-indigo-50 px-4 sm:px-6 py-4">
      <h1 class="text-xl font-bold text-slate-900">Fee analytics</h1>
      <p class="text-sm text-slate-700 mt-1">Collections from recorded fee payments</p>
    </div>
    @if(empty($schoolId))
      <div class="rounded-xl border border-amber-200 bg-amber-50 p-6 text-slate-700">School context not found.</div>
    @else
      <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white border rounded-xl p-4"><p class="text-xs text-slate-500">This month</p><p class="text-xl font-bold">{{ $fmt($collectedMonth) }}</p><p class="text-xs text-slate-500 mt-1">Today {{ $fmt($collectedToday) }}</p></div>
        <div class="bg-white border rounded-xl p-4"><p class="text-xs text-slate-500">Year to date</p><p class="text-xl font-bold">{{ $fmt($collectedYtd) }}</p></div>
        <div class="bg-white border rounded-xl p-4"><p class="text-xs text-slate-500">Payments</p><p class="text-xl font-bold">{{ number_format($count) }}</p></div>
        <div class="bg-white border rounded-xl p-4"><p class="text-xs text-slate-500">Students who paid</p><p class="text-xl font-bold">{{ number_format($paidStudents) }} / {{ number_format($students) }}</p></div>
      </div>
      <div class="grid lg:grid-cols-2 gap-6 mb-6">
        <div class="bg-white border rounded-xl p-4">
          <h2 class="font-semibold mb-4">Last 6 months</h2>
          <div class="grid grid-cols-6 gap-2 text-center text-xs text-slate-600">
            @foreach($trend as $row)
              <div>
                <div class="h-20 bg-indigo-100 rounded-md flex items-end"><div class="w-full bg-indigo-500 rounded-md" style="height:{{ (int) round(($row['total'] / $trendMax) * 100) }}%"></div></div>
                <p class="mt-1">{{ $row['label'] }}</p>
              </div>
            @endforeach
          </div>
        </div>
        <div class="bg-white border rounded-xl p-4">
          <h2 class="font-semibold mb-4">By payment method</h2>
          @forelse($byMethod as $m)
            <div class="mb-3">
              <div class="flex justify-between text-sm mb-1"><span>{{ ucfirst($m->payment_method ?: 'other') }} ({{ $m->n }})</span><span class="font-medium">{{ $fmt($m->total) }}</span></div>
              <div class="h-2 bg-slate-100 rounded-full"><div class="h-2 bg-indigo-500 rounded-full" style="width:{{ (int) round(((float) $m->total / $methodMax) * 100) }}%"></div></div>
            </div>
          @empty
            <p class="text-sm text-slate-500">No payments yet.</p>
          @endforelse
        </div>
      </div>
      <div class="bg-white border rounded-xl overflow-x-auto">
        <table class="w-full text-sm">
          <thead class="bg-indigo-50"><tr><th class="px-4 py-3 text-left">When</th><th class="px-4 py-3 text-left">Student</th><th class="px-4 py-3 text-left">Method</th><th class="px-4 py-3 text-right">Amount</th></tr></thead>
          <tbody class="divide-y">
            @forelse($recent as $p)
              <tr>
                <td class="px-4 py-3">{{ $p->paid_at?->format('Y-m-d H:i') }}</td>
                <td class="px-4 py-3">{{ trim(($p->student->fname ?? '').' '.($p->student->lname ?? '')) ?: '—' }}</td>
                <td class="px-4 py-3">{{ ucfirst($p->payment_method) }}</td>
                <td class="px-4 py-3 text-right">{{ $fmt($p->amount) }}</td>
              </tr>
            @empty
              <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">No fee payments yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    @endif
  </main>
</x-Account-sidebar>
