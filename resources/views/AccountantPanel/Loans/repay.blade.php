@php $fmt = fn ($n) => money_format_app($n); $open = in_array($loan->status, ['disbursed', 'active'], true) && $loan->remaining() > 0.009; @endphp

<x-Account-sidebar>
  <x-slot name="title">Loan {{ $loan->loan_reference }}</x-slot>
  <main class="p-4 sm:p-6 bg-slate-50 min-h-screen">
    <a href="{{ route('accounting.loanRepayments') }}" class="text-sm text-indigo-600">← Repayments</a>
    <h1 class="text-xl font-bold mt-2">{{ $loan->loan_reference }}</h1>
    <p class="text-sm text-slate-600 mb-6">{{ trim(($loan->user->fname ?? '').' '.($loan->user->lname ?? '')) }} · {{ $loan->loanType->name ?? 'Loan' }}</p>
    @if(session('success'))<div class="mb-4 p-3 rounded-lg bg-green-50 text-green-800 text-sm">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="mb-4 p-3 rounded-lg bg-red-50 text-red-800 text-sm">{{ $errors->first() }}</div>@endif
    <div class="grid sm:grid-cols-4 gap-4 mb-6">
      <div class="bg-white border rounded-xl p-4"><p class="text-xs text-slate-500">To repay</p><p class="text-lg font-bold">{{ $fmt($loan->total_repayment) }}</p></div>
      <div class="bg-white border rounded-xl p-4"><p class="text-xs text-slate-500">Paid</p><p class="text-lg font-bold">{{ $fmt($loan->total_paid) }}</p></div>
      <div class="bg-white border rounded-xl p-4"><p class="text-xs text-slate-500">Outstanding</p><p class="text-lg font-bold">{{ $fmt($loan->remaining()) }}</p></div>
      <div class="bg-white border rounded-xl p-4"><p class="text-xs text-slate-500">Installment</p><p class="text-lg font-bold">{{ $fmt($loan->monthly_installment) }}</p></div>
    </div>
    <div class="grid lg:grid-cols-2 gap-6">
      <div class="bg-white border rounded-xl overflow-x-auto">
        <h2 class="px-4 py-3 font-semibold border-b bg-indigo-50 text-sm">Schedule</h2>
        <table class="w-full text-sm">
          <thead><tr><th class="px-4 py-2 text-left">#</th><th class="px-4 py-2 text-left">Due</th><th class="px-4 py-2 text-right">Amount</th><th class="px-4 py-2 text-right">Allocated</th><th class="px-4 py-2">Status</th></tr></thead>
          <tbody class="divide-y">
            @foreach($schedule as $row)
              <tr>
                <td class="px-4 py-2">{{ $row['n'] }}</td>
                <td class="px-4 py-2">{{ $row['date']->format('Y-m-d') }}</td>
                <td class="px-4 py-2 text-right">{{ $fmt($row['due']) }}</td>
                <td class="px-4 py-2 text-right">{{ $fmt($row['paid']) }}</td>
                <td class="px-4 py-2">{{ ucfirst($row['status']) }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
        <p class="px-4 py-2 text-xs text-slate-500">Allocated from total paid (payroll + cash). Not a separate receipt per payroll run.</p>
      </div>
      <div class="bg-white border rounded-xl p-6">
        <h2 class="font-semibold mb-4">Record cash / bank payment</h2>
        @if($open && !empty($payrollPendingThisMonth))
          <p class="mb-4 text-sm text-amber-800 bg-amber-50 border border-amber-100 rounded-lg p-3">Payroll for {{ now()->format('F Y') }} has not run. If you process it, the usual installment will still come off salary. This cash is extra.</p>
        @endif
        @if($open)
          <form method="POST" action="{{ route('accounting.loanRepayments.store', $loan->id) }}" class="space-y-3">
            @csrf
            <div>
              <label class="block text-sm mb-1">Amount</label>
              <input type="number" name="amount" step="0.01" min="0.01" max="{{ $loan->remaining() }}" required value="{{ old('amount', $loan->remaining() < $loan->monthly_installment ? $loan->remaining() : $loan->monthly_installment) }}" class="w-full border rounded-lg px-3 py-2">
              <p class="text-xs text-slate-500 mt-1">Max {{ $fmt($loan->remaining()) }}</p>
            </div>
            <div>
              <label class="block text-sm mb-1">Method</label>
              <select name="payment_method" id="fee_method" required class="w-full border rounded-lg px-3 py-2">
                <option value="">Select</option>
                @foreach(['cash','mobile','bank'] as $m)<option value="{{ $m }}" @selected(old('payment_method')===$m)>{{ ucfirst($m) }}</option>@endforeach
              </select>
            </div>
            <div id="fee_account_wrap" class="{{ old('payment_method') ? '' : 'hidden' }}">
              <label class="block text-sm mb-1" id="fee_account_label">Account</label>
              <select name="bank_account_id" id="fee_account" class="w-full border rounded-lg px-3 py-2">
                <option value="">Select account</option>
                @foreach($accounts as $a)
                  <option value="{{ $a->id }}" data-kind="{{ $a->kind }}" @selected(old('bank_account_id')==$a->id)>{{ $a->name }} ({{ ucfirst($a->kind) }})</option>
                @endforeach
              </select>
              <p id="fee_account_empty" class="hidden text-xs text-amber-700 mt-1">No matching account. Add one under Banking first.</p>
            </div>
            <div>
              <label class="block text-sm mb-1">Paid at</label>
              <input type="datetime-local" name="paid_at" required value="{{ old('paid_at', now()->format('Y-m-d\TH:i')) }}" class="w-full border rounded-lg px-3 py-2">
            </div>
            <div>
              <label class="block text-sm mb-1">Reference</label>
              <input name="reference" value="{{ old('reference') }}" class="w-full border rounded-lg px-3 py-2">
            </div>
            <div>
              <label class="block text-sm mb-1">Notes</label>
              <textarea name="notes" rows="2" class="w-full border rounded-lg px-3 py-2">{{ old('notes') }}</textarea>
            </div>
            <button class="w-full py-2.5 bg-indigo-600 text-white rounded-lg">Save payment</button>
          </form>

          <script>
            const methodEl = document.getElementById('fee_method');
            const wrap = document.getElementById('fee_account_wrap');
            const accountEl = document.getElementById('fee_account');
            const emptyEl = document.getElementById('fee_account_empty');
            const labelEl = document.getElementById('fee_account_label');
            function kindFor(m) { return m === 'cash' ? 'cash' : 'bank'; }
            function filterAccounts() {
              const m = methodEl.value;
              wrap.classList.toggle('hidden', !m);
              accountEl.required = !!m;
              if (!m) { accountEl.value = ''; return; }
              const kind = kindFor(m);
              labelEl.textContent = kind === 'cash' ? 'Cash account' : 'Bank account';
              let visible = 0;
              [...accountEl.options].forEach((opt, i) => {
                if (i === 0) return;
                const show = opt.dataset.kind === kind;
                opt.hidden = !show; opt.disabled = !show;
                if (show) visible++;
              });
              if (accountEl.selectedOptions[0]?.hidden) accountEl.value = '';
              emptyEl.classList.toggle('hidden', visible > 0);
            }
            methodEl.addEventListener('change', filterAccounts);
            filterAccounts();
          </script>

        @else
          <p class="text-sm text-slate-600">This loan is {{ $loan->status }}. No further cash payment needed.</p>
        @endif
      </div>
    </div>
  </main>
</x-Account-sidebar>
