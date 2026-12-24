@php $fmt = fn ($n) => money_format_app($n); @endphp
<x-Account-sidebar>
  <x-slot name="title">Search</x-slot>
  <main class="p-4 sm:p-6 bg-slate-50 min-h-screen space-y-6">
    <div>
      <h1 class="text-xl font-bold text-slate-900">Search</h1>
      <p class="text-sm text-slate-600 mt-1">
        @if(strlen($q) < 2)
          Type at least 2 characters in the header.
        @else
          Results for “{{ $q }}”
        @endif
      </p>
    </div>
    @if(empty($schoolId))
      <div class="rounded-xl border border-amber-200 bg-amber-50 p-6 text-slate-700">School context not found.</div>
    @elseif(strlen($q) >= 2)
      <div class="bg-white border rounded-xl overflow-hidden">
        <h2 class="px-4 py-3 font-semibold border-b bg-slate-50">Students ({{ $students->count() }})</h2>
        <div class="divide-y">
          @forelse($students as $s)
            <a href="{{ route('accounting.feeBalances.show', $s->id) }}" class="block px-4 py-3 hover:bg-indigo-50">
              <p class="font-medium">{{ trim($s->fname.' '.$s->lname) }}</p>
              <p class="text-xs text-slate-500">{{ $s->email ?: 'No email' }}</p>
            </a>
          @empty
            <p class="px-4 py-4 text-sm text-slate-500">No students.</p>
          @endforelse
        </div>
      </div>
      <div class="bg-white border rounded-xl overflow-hidden">
        <h2 class="px-4 py-3 font-semibold border-b bg-slate-50">Invoices ({{ $invoices->count() }})</h2>
        <div class="divide-y">
          @forelse($invoices as $inv)
            <a href="{{ route('accounting.printInvoice', $inv->id) }}" class="block px-4 py-3 hover:bg-indigo-50">
              <p class="font-medium">{{ $inv->invoice_number }} · {{ $inv->partyName() }}</p>
              <p class="text-xs text-slate-500">{{ ucfirst($inv->status) }} · {{ $fmt($inv->total) }}</p>
            </a>
          @empty
            <p class="px-4 py-4 text-sm text-slate-500">No invoices.</p>
          @endforelse
        </div>
      </div>
      <div class="bg-white border rounded-xl overflow-hidden">
        <h2 class="px-4 py-3 font-semibold border-b bg-slate-50">Fee payments ({{ $payments->count() }})</h2>
        <div class="divide-y">
          @forelse($payments as $p)
            <a href="{{ route('accounting.feeReceipt', $p->id) }}" class="block px-4 py-3 hover:bg-indigo-50">
              <p class="font-medium">{{ $fmt($p->amount) }} · {{ trim(($p->student->fname ?? '').' '.($p->student->lname ?? '')) ?: 'Student' }}</p>
              <p class="text-xs text-slate-500">{{ $p->paid_at?->format('Y-m-d') }} · {{ $p->reference ?: $p->payment_method }}</p>
            </a>
          @empty
            <p class="px-4 py-4 text-sm text-slate-500">No payments.</p>
          @endforelse
        </div>
      </div>
      <div class="bg-white border rounded-xl overflow-hidden">
        <h2 class="px-4 py-3 font-semibold border-b bg-slate-50">Admission payments ({{ ($admissionPayments ?? collect())->count() }})</h2>
        <div class="divide-y">
          @forelse($admissionPayments ?? [] as $p)
            <a href="{{ route('accounting.enrollmentIncome') }}" class="block px-4 py-3 hover:bg-indigo-50">
              <p class="font-medium">{{ $fmt($p->amount) }} · {{ trim(($p->applicant->studentEnrollment->fname ?? '').' '.($p->applicant->studentEnrollment->lname ?? '')) ?: 'Applicant' }}</p>
              <p class="text-xs text-slate-500">{{ $p->paid_at?->format('Y-m-d') }} · {{ $p->reference ?: $p->payment_method }}</p>
            </a>
          @empty
            <p class="px-4 py-4 text-sm text-slate-500">No admission payments.</p>
          @endforelse
        </div>
      </div>
      <div class="bg-white border rounded-xl overflow-hidden">
        <h2 class="px-4 py-3 font-semibold border-b bg-slate-50">Bank transactions ({{ $transactions->count() }})</h2>
        <div class="divide-y">
          @forelse($transactions as $t)
            <a href="{{ route('accounting.bankingCashManagement', ['txn' => $t->id]) }}" class="block px-4 py-3 hover:bg-indigo-50">
              <p class="font-medium">{{ ucfirst($t->type) }} {{ $fmt($t->amount) }} · {{ $t->account->name ?? 'Account' }}</p>
              <p class="text-xs text-slate-500">{{ $t->occurred_at?->format('Y-m-d') }} · {{ $t->description ?: $t->reference ?: '—' }}</p>
            </a>
          @empty
            <p class="px-4 py-4 text-sm text-slate-500">No transactions.</p>
          @endforelse
        </div>
      </div>
    @endif
  </main>
</x-Account-sidebar>
