@php $fmt = fn ($n) => money_format_app($n); @endphp

<x-Account-sidebar>
  <x-slot name="title">Admission finance</x-slot>

  <main class="p-4 sm:p-6 bg-slate-50 min-h-screen">
    <div class="mb-6 rounded-lg border border-indigo-100 bg-indigo-50 px-4 sm:px-6 py-4">
      <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
        <div>
          <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Admission finance</h1>
          <p class="text-xs sm:text-sm text-slate-700 mt-1">Admission money only — not school fees. Posts to GL 4030.</p>
        </div>
        <a href="{{ route('accounting.incomeManagement') }}" class="px-3 sm:px-4 py-2 text-xs sm:text-sm font-medium text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-100 transition-colors flex items-center gap-2 justify-center w-full sm:w-auto">
          Back to income
        </a>
      </div>
    </div>

    @if(session('success'))<div class="mb-4 p-3 rounded-lg bg-green-50 text-green-800 text-sm">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="mb-4 p-3 rounded-lg bg-red-50 text-red-800 text-sm">{{ $errors->first() }}</div>@endif

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
      <div class="bg-white rounded-xl p-4 border border-indigo-100 shadow-sm">
        <p class="text-xs text-slate-600">Expected per student</p>
        <p class="text-xl font-bold text-slate-900 mt-2">{{ $fmt($stats['expected'] ?? 0) }}</p>
      </div>
      <div class="bg-white rounded-xl p-4 border border-green-100 shadow-sm">
        <p class="text-xs text-slate-600">Collected</p>
        <p class="text-xl font-bold text-slate-900 mt-2">{{ $fmt($stats['collected'] ?? 0) }}</p>
        <p class="text-xs text-slate-500 mt-1">{{ number_format($stats['count'] ?? 0) }} receipt(s)</p>
      </div>
      <div class="bg-white rounded-xl p-4 border border-amber-100 shadow-sm">
        <p class="text-xs text-slate-600">Unpaid students</p>
        <p class="text-xl font-bold text-slate-900 mt-2">{{ number_format($stats['unpaid'] ?? 0) }}</p>
      </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-6 mb-6">
      <form method="POST" action="{{ route('accounting.admissionFee.save') }}" class="bg-white border border-slate-200 rounded-xl p-6 space-y-3">
        @csrf
        <h2 class="font-semibold text-slate-900">Set admission amount</h2>
        <p class="text-xs text-slate-500">Same expected amount for every student at this school.</p>
        <input type="number" name="amount" step="0.01" min="0" required value="{{ old('amount', $expected ?? 0) }}" class="w-full border rounded-lg px-3 py-2">
        <button class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm">Save amount</button>
      </form>

      <form method="POST" action="{{ route('accounting.admissionPay.store') }}" class="bg-white border border-slate-200 rounded-xl p-6 space-y-3">
        @csrf
        <h2 class="font-semibold text-slate-900">Record admission payment</h2>
        <select name="student_id" required class="w-full border rounded-lg px-3 py-2">
          <option value="">Student</option>
          @foreach($students ?? [] as $s)
            <option value="{{ $s->id }}" @selected(old('student_id') == $s->id)>{{ trim($s->fname.' '.$s->lname) }}</option>
          @endforeach
        </select>
        <input type="number" name="amount" step="0.01" min="0.01" required placeholder="Amount" value="{{ old('amount', ($expected ?? 0) > 0 ? $expected : '') }}" class="w-full border rounded-lg px-3 py-2">
        <select name="payment_method" id="adm_method" required class="w-full border rounded-lg px-3 py-2">
          <option value="">Method</option>
          @foreach(['cash','mobile','bank'] as $m)
            <option value="{{ $m }}" @selected(old('payment_method') === $m)>{{ ucfirst($m) }}</option>
          @endforeach
        </select>
        <div id="adm_account_wrap" class="{{ old('payment_method') ? '' : 'hidden' }}">
          <select name="bank_account_id" id="adm_account" class="w-full border rounded-lg px-3 py-2">
            <option value="">Account</option>
            @foreach($accounts ?? [] as $a)
              <option value="{{ $a->id }}" data-kind="{{ $a->kind }}" @selected(old('bank_account_id') == $a->id)>{{ $a->name }} ({{ ucfirst($a->kind) }})</option>
            @endforeach
          </select>
          <p id="adm_account_empty" class="hidden text-xs text-amber-700 mt-1">No matching account. Add one under Banking first.</p>
        </div>
        <input type="datetime-local" name="paid_at" required value="{{ old('paid_at', now()->format('Y-m-d\TH:i')) }}" class="w-full border rounded-lg px-3 py-2">
        <input name="reference" placeholder="Reference (optional)" value="{{ old('reference') }}" class="w-full border rounded-lg px-3 py-2">
        <input name="notes" placeholder="Note (optional)" value="{{ old('notes') }}" class="w-full border rounded-lg px-3 py-2">
        <button class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm">Save payment</button>
      </form>
    </div>

    <div class="mb-6">
      <h2 class="text-base font-semibold text-slate-900 mb-3">Receipts</h2>
      <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="bg-indigo-50 border-b border-indigo-100">
            <tr>
              <th class="px-4 py-3 font-medium text-indigo-900">Date</th>
              <th class="px-4 py-3 font-medium text-indigo-900">Student</th>
              <th class="px-4 py-3 font-medium text-indigo-900">Amount</th>
              <th class="px-4 py-3 font-medium text-indigo-900">Method</th>
              <th class="px-4 py-3 font-medium text-indigo-900">Ref</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            @forelse($payments ?? [] as $p)
              <tr>
                <td class="px-4 py-3">{{ optional($p->paid_at)->format('Y-m-d') }}</td>
                <td class="px-4 py-3">{{ trim(($p->student->fname ?? '').' '.($p->student->lname ?? '')) ?: '—' }}</td>
                <td class="px-4 py-3 font-semibold">{{ $fmt($p->amount) }}</td>
                <td class="px-4 py-3">{{ ucfirst($p->payment_method) }}</td>
                <td class="px-4 py-3">{{ $p->reference ?: '—' }}</td>
              </tr>
            @empty
              <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">No admission payments yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <div>
      <h2 class="text-base font-semibold text-slate-900 mb-3">Unpaid (vs expected)</h2>
      <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="bg-indigo-50 border-b border-indigo-100">
            <tr>
              <th class="px-4 py-3 font-medium text-indigo-900">Student</th>
              <th class="px-4 py-3 font-medium text-indigo-900">Paid</th>
              <th class="px-4 py-3 font-medium text-indigo-900">Remaining</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            @forelse($unpaid ?? [] as $s)
              @php $paid = (float) (($paidMap[$s->id] ?? 0)); @endphp
              <tr>
                <td class="px-4 py-3">{{ trim($s->fname.' '.$s->lname) }}</td>
                <td class="px-4 py-3">{{ $fmt($paid) }}</td>
                <td class="px-4 py-3">{{ $fmt(max(0, ($expected ?? 0) - $paid)) }}</td>
              </tr>
            @empty
              <tr><td colspan="3" class="px-4 py-8 text-center text-slate-500">{{ ($expected ?? 0) > 0 ? 'Everyone has met the expected admission amount.' : 'Set an admission amount first.' }}</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </main>
  <script>
    const methodEl = document.getElementById('adm_method');
    const wrap = document.getElementById('adm_account_wrap');
    const accountEl = document.getElementById('adm_account');
    const emptyEl = document.getElementById('adm_account_empty');
    function kindFor(m) { return m === 'cash' ? 'cash' : 'bank'; }
    function filterAccounts() {
      const m = methodEl.value;
      wrap.classList.toggle('hidden', !m);
      accountEl.required = !!m;
      if (!m) { accountEl.value = ''; return; }
      const kind = kindFor(m);
      let visible = 0;
      [...accountEl.options].forEach((opt, i) => {
        if (i === 0) return;
        const show = opt.dataset.kind === kind;
        opt.hidden = !show;
        opt.disabled = !show;
        if (show) visible++;
      });
      if (accountEl.selectedOptions[0]?.hidden) accountEl.value = '';
      emptyEl.classList.toggle('hidden', visible > 0);
    }
    methodEl.addEventListener('change', filterAccounts);
    filterAccounts();
  </script>
</x-Account-sidebar>
