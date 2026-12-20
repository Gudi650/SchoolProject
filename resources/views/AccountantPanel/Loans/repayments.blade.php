@php $fmt = fn ($n) => money_format_app($n); @endphp
<x-Account-sidebar>
  <x-slot name="title">Loan repayments</x-slot>
  <main class="p-4 sm:p-6 bg-slate-50 min-h-screen">
    <div class="mb-6">
      <h1 class="text-xl font-bold text-slate-900">Loan repayments</h1>
      <p class="text-sm text-slate-600">Payroll deductions and cash/bank payments</p>
    </div>
    <div class="bg-white border rounded-xl overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="bg-indigo-50">
          <tr>
            <th class="px-4 py-3 text-left">Loan</th>
            <th class="px-4 py-3 text-left">Borrower</th>
            <th class="px-4 py-3 text-right">Installment</th>
            <th class="px-4 py-3 text-right">Paid</th>
            <th class="px-4 py-3 text-right">Outstanding</th>
            <th class="px-4 py-3">Status</th>
          </tr>
        </thead>
        <tbody class="divide-y">
          @forelse($loans as $loan)
            <tr>
              <td class="px-4 py-3"><a class="text-indigo-700 font-medium" href="{{ route('accounting.loanRepayments.show', $loan->id) }}">{{ $loan->loan_reference }}</a><div class="text-xs text-slate-500">{{ $loan->loanType->name ?? '' }}</div></td>
              <td class="px-4 py-3">{{ trim(($loan->user->fname ?? '').' '.($loan->user->lname ?? '')) ?: '—' }}</td>
              <td class="px-4 py-3 text-right">{{ $fmt($loan->monthly_installment) }}</td>
              <td class="px-4 py-3 text-right">{{ $fmt($loan->total_paid) }}</td>
              <td class="px-4 py-3 text-right font-medium">{{ $fmt($loan->remaining()) }}</td>
              <td class="px-4 py-3">{{ ucfirst($loan->status) }}</td>
            </tr>
          @empty
            <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No disbursed loans.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </main>
</x-Account-sidebar>
