@php $fmt = fn ($n) => money_format_app($n); @endphp

<x-Account-sidebar>
  <x-slot name="title">Interview Applicants Finance</x-slot>

  <main class="p-4 sm:p-6 bg-slate-50 min-h-screen">
    <div class="mb-6 rounded-lg border border-indigo-100 bg-indigo-50 px-4 sm:px-6 py-4">
      <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
        <div>
          <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Interview Applicants finance</h1>
          <p class="text-xs sm:text-sm text-slate-700 mt-1">Interview applicants only — not students. Posts to GL 4030.</p>
        </div>
        <div class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
          <button type="button" onclick="document.getElementById('admAmountModal').classList.remove('hidden')" class="px-3 sm:px-4 py-2 text-xs sm:text-sm font-medium text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-100">Set amount</button>
          <button type="button" onclick="document.getElementById('admPayModal').classList.remove('hidden')" class="px-3 sm:px-4 py-2 text-xs sm:text-sm font-medium text-white bg-indigo-600 rounded-lg hover:bg-indigo-700">Record payment</button>
          <a href="{{ route('accounting.admissionPay.template') }}" class=" hidden px-3 sm:px-4 py-2 text-xs sm:text-sm font-medium text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-100 text-center">Download template</a>
          <button type="button" onclick="document.getElementById('admCsvModal').classList.remove('hidden')" class="px-3 sm:px-4 py-2 text-xs sm:text-sm font-medium text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-100">Import CSV</button>
          <a href="{{ route('accounting.incomeManagement') }}" class="px-3 sm:px-4 py-2 text-xs sm:text-sm font-medium text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-100 text-center">Back to income</a>
        </div>
      </div>
    </div>

    @if(session('success'))<div class="mb-4 p-3 rounded-lg bg-green-50 text-green-800 text-sm">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="mb-4 p-3 rounded-lg bg-red-50 text-red-800 text-sm">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="mb-4 p-3 rounded-lg bg-red-50 text-red-800 text-sm">{{ $errors->first() }}</div>@endif
    @if(($leftoverStudent ?? 0) > 0)<p class="mb-4 text-xs text-slate-600">{{ number_format($leftoverStudent) }} old student-only receipt(s) stay in history. Collected and unpaid ignore them.</p>@endif

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
      <div class="bg-white rounded-xl p-4 border border-indigo-100 shadow-sm">
        <p class="text-xs text-slate-600">Expected per applicant</p>
        <p class="text-xl font-bold text-slate-900 mt-2">{{ $fmt($stats['expected'] ?? 0) }}</p>
      </div>
      <div class="bg-white rounded-xl p-4 border border-green-100 shadow-sm">
        <p class="text-xs text-slate-600">Collected</p>
        <p class="text-xl font-bold text-slate-900 mt-2">{{ $fmt($stats['collected'] ?? 0) }}</p>
        <p class="text-xs text-slate-500 mt-1">{{ number_format($stats['count'] ?? 0) }} receipt(s)</p>
      </div>
      <div class="bg-white rounded-xl p-4 border border-amber-100 shadow-sm">
        <p class="text-xs text-slate-600">Unpaid applicants</p>
        <p class="text-xl font-bold text-slate-900 mt-2">{{ number_format($stats['unpaid'] ?? 0) }}</p>
      </div>
    </div>

    <div class="mb-6">
      <h2 class="text-base font-semibold text-slate-900 mb-3">Receipts</h2>
      <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="bg-indigo-50 border-b border-indigo-100">
            <tr>
              <th class="px-4 py-3 font-medium text-indigo-900">Date</th>
              <th class="px-4 py-3 font-medium text-indigo-900">Applicant</th>
              <th class="px-4 py-3 font-medium text-indigo-900">Amount</th>
              <th class="px-4 py-3 font-medium text-indigo-900">Method</th>
              <th class="px-4 py-3 font-medium text-indigo-900">Ref</th>
              <th class="px-4 py-3 font-medium text-indigo-900">Action</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            @forelse($payments ?? [] as $p)
              @php $voided = ($voidedIds ?? collect())->contains($p->id); @endphp
              <tr>
                <td class="px-4 py-3">{{ optional($p->paid_at)->format('Y-m-d') }}</td>
                <td class="px-4 py-3">{{ trim(($p->applicant->studentEnrollment->fname ?? '').' '.($p->applicant->studentEnrollment->lname ?? '')) ?: '—' }}</td>
                <td class="px-4 py-3 font-semibold">{{ $fmt($p->amount) }}</td>
                <td class="px-4 py-3">{{ ucfirst($p->payment_method) }}</td>
                <td class="px-4 py-3">{{ $p->reference ?: '—' }}</td>
                <td class="px-4 py-3">
                  @if($voided)
                    Voided
                  @else
                    <form method="POST" action="{{ route('accounting.admissionPay.void', $p) }}" class="flex gap-2 items-center" onsubmit="return confirm('Void this admission payment? Bank and ledger will both reverse.')">
                      @csrf
                      <input name="reason" required maxlength="255" placeholder="Reason" class="border rounded px-2 py-1 text-xs w-32">
                      <button class="text-xs px-2 py-1 border border-red-200 text-red-700 rounded">Void</button>
                    </form>
                  @endif
                </td>
              </tr>
            @empty
              <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No Interview Applicants payments yet.</td></tr>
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
              <th class="px-4 py-3 font-medium text-indigo-900">Applicant</th>
              <th class="px-4 py-3 font-medium text-indigo-900">Paid</th>
              <th class="px-4 py-3 font-medium text-indigo-900">Remaining</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            @forelse($unpaid ?? [] as $a)
              @php $paid = (float) (($paidMap[$a->id] ?? 0)); @endphp
              <tr>
                <td class="px-4 py-3">{{ trim(($a->studentEnrollment->fname ?? '').' '.($a->studentEnrollment->lname ?? '')) ?: '—' }}</td>
                <td class="px-4 py-3">{{ $fmt($paid) }}</td>
                <td class="px-4 py-3">{{ $fmt(max(0, ($expected ?? 0) - $paid)) }}</td>
              </tr>
            @empty
              <tr><td colspan="3" class="px-4 py-8 text-center text-slate-500">{{ ($expected ?? 0) > 0 ? 'Everyone has met the expected Interview Applicants amount.' : 'Set an Interview Applicants amount first.' }}</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </main>

  <div id="admAmountModal" class="fixed inset-0 z-50 {{ $errors->any() && !old('applicant_id') ? '' : 'hidden' }}">
    <div class="absolute inset-0 bg-slate-900/40" onclick="this.parentElement.classList.add('hidden')"></div>
    <form method="POST" action="{{ route('accounting.admissionFee.save') }}" class="relative mx-auto mt-16 w-full max-w-md bg-white rounded-xl p-6 space-y-3">
      @csrf
      <h2 class="font-semibold text-lg">Set Interview Applicants amount</h2>
      <p class="text-xs text-slate-500">Same expected amount for every student at this school.</p>
      <input type="number" name="amount" step="0.01" min="0" required value="{{ old('amount', $expected ?? 0) }}" class="w-full border rounded-lg px-3 py-2">
      <div class="flex justify-end gap-2">
        <button type="button" onclick="document.getElementById('admAmountModal').classList.add('hidden')" class="px-4 py-2 border rounded-lg text-sm">Cancel</button>
        <button class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm">Save amount</button>
      </div>
    </form>
  </div>

  <div id="admCsvModal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-slate-900/40" onclick="this.parentElement.classList.add('hidden')"></div>
    <form method="POST" action="{{ route('accounting.admissionPay.import') }}" enctype="multipart/form-data" class="relative mx-auto mt-16 w-full max-w-md bg-white rounded-xl p-6 space-y-3">
      @csrf
      <h2 class="font-semibold text-lg">Import Interview Applicants payments</h2>
      <p class="text-xs text-slate-500">Match student first/middle/last and parent first/middle/last. Email and phone are used only if names collide or names are missing. Change amount / method (cash, mobile, bank) / date only.</p>
      <a href="{{ route('accounting.admissionPay.template') }}" class="inline-block px-3 py-2 text-sm font-medium text-indigo-600 bg-indigo-50 rounded-lg">Download template</a>
      <input type="file" name="file" accept=".csv,.txt" required class="w-full text-sm">
      <div class="flex justify-end gap-2">
        <button type="button" onclick="document.getElementById('admCsvModal').classList.add('hidden')" class="px-4 py-2 border rounded-lg text-sm">Cancel</button>
        <button class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm">Import</button>
      </div>
    </form>
  </div>

  <div id="admPayModal" class="fixed inset-0 z-50 {{ old('applicant_id') ? '' : 'hidden' }}">
    <div class="absolute inset-0 bg-slate-900/40" onclick="this.parentElement.classList.add('hidden')"></div>
    <form method="POST" action="{{ route('accounting.admissionPay.store') }}" class="relative mx-auto mt-12 w-full max-w-md bg-white rounded-xl p-6 space-y-3 max-h-[90vh] overflow-y-auto">
      @csrf
      <h2 class="font-semibold text-lg">Record Interview Applicants payment</h2>
      <select name="applicant_id" required class="w-full border rounded-lg px-3 py-2">
        <option value="">Interview applicant</option>
        @foreach($applicants ?? [] as $a)
          <option value="{{ $a->id }}" @selected(old('applicant_id') == $a->id)>{{ trim(($a->studentEnrollment->fname ?? '').' '.($a->studentEnrollment->lname ?? '')) }} ({{ $a->status }})</option>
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
      <div class="flex justify-end gap-2">
        <button type="button" onclick="document.getElementById('admPayModal').classList.add('hidden')" class="px-4 py-2 border rounded-lg text-sm">Cancel</button>
        <button class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm">Save payment</button>
      </div>
    </form>
  </div>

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
