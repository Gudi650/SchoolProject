@php
  $user = $user ?? auth()->user();
  $nssf = $nssf ?? null;
  $loan = $loan ?? null;
  $loanTypes = $loanTypes ?? collect();
  $health = $health ?? null;
  $nssfType = old('contribution_type', $nssf->contribution_type ?? 'nssf');
  $nssfPct = old('nssf_contribution', $nssf ? ((float) $nssf->nssf_contribution * 100) : 10);
  $psssfPct = old('psssf_contribution', $nssf ? ((float) $nssf->psssf_contribution * 100) : 5);
  $knownProviders = ['nhif','jubilee','aar','strategis','resolution-health','metropolitan'];
  $healthProvider = old('health_insurance_provider', $health->provider_name ?? '');
  $healthIsOther = $healthProvider && ! in_array($healthProvider, $knownProviders, true);
  $healthType = old('contribution_type', $health->type ?? 'percentage');
  $hasRanges = old('insurance_has_ranges_hidden', ($health?->has_ranges ? 'yes' : 'no'));
  $pct = fn ($v, $type) => $type === 'percentage' ? round(((float) $v) * 100, 2) : (float) $v;
@endphp
<x-Account-sidebar>
  <x-slot name="title">Settings</x-slot>
  <main class="p-4 sm:p-6 bg-slate-50 min-h-screen space-y-6">
            <div>
      <h1 class="text-xl font-bold text-slate-900">Settings</h1>
      <p class="text-sm text-slate-600">School payroll, loans, insurance, and your account</p>
            </div>
    @if(session('success'))<div class="p-3 rounded-lg bg-green-50 text-green-800 text-sm">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="p-3 rounded-lg bg-red-50 text-red-800 text-sm">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="p-3 rounded-lg bg-amber-50 text-amber-800 text-sm">{{ $errors->first() }}</div>@endif

    <div class="grid lg:grid-cols-3 gap-6">
      <nav class="bg-white border rounded-xl p-3 h-fit lg:sticky lg:top-6 space-y-1">
        <a href="#profile" class="block px-3 py-2 rounded-lg text-sm hover:bg-indigo-50">Profile</a>
        <a href="#contributions" class="block px-3 py-2 rounded-lg text-sm hover:bg-indigo-50">NSSF / PSSSF</a>
        <a href="#loan-settings" class="block px-3 py-2 rounded-lg text-sm hover:bg-indigo-50">Loans</a>
        <a href="#health-insurance" class="block px-3 py-2 rounded-lg text-sm hover:bg-indigo-50">Health insurance</a>
        <a href="#password" class="block px-3 py-2 rounded-lg text-sm hover:bg-indigo-50">Password</a>
      </nav>

      <div class="lg:col-span-2 space-y-6">
        <div id="profile" class="bg-white border rounded-xl p-6">
          <h2 class="font-semibold mb-4">Profile</h2>
          <form method="POST" action="{{ route('accounting.settings.profile') }}" class="space-y-3">
            @csrf
            <div class="grid sm:grid-cols-2 gap-3">
              <div><label class="text-sm">First name</label><input name="fname" value="{{ old('fname', $user->fname) }}" required class="mt-1 w-full border rounded-lg px-3 py-2"></div>
              <div><label class="text-sm">Last name</label><input name="lname" value="{{ old('lname', $user->lname) }}" required class="mt-1 w-full border rounded-lg px-3 py-2"></div>
            </div>
            <div><label class="text-sm">Email</label><input type="email" name="email" value="{{ old('email', $user->email) }}" required class="mt-1 w-full border rounded-lg px-3 py-2"></div>
            <p class="text-xs text-slate-500">Role: {{ $user->roles ?: 'accountant' }}</p>
            <button class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm">Save profile</button>
          </form>
        </div>

        <div id="contributions" class="bg-white border rounded-xl p-6">
          <h2 class="font-semibold mb-4">NSSF / PSSSF</h2>
          <form method="POST" action="{{ route('accounting.contributionsSettings') }}" class="space-y-4">
            @csrf
            <label class="flex items-center gap-2 text-sm"><input type="radio" name="contribution_type" value="nssf" id="nssfToggle" {{ $nssfType === 'nssf' ? 'checked' : '' }}> NSSF</label>
            <div id="nssfPercentageField" class="{{ $nssfType === 'nssf' ? '' : 'hidden' }}">
              <input type="number" step="0.01" min="0" max="100" name="nssf_contribution" value="{{ $nssfPct }}" class="w-40 border rounded-lg px-3 py-2"> %
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="radio" name="contribution_type" value="psssf" id="pssfToggle" {{ $nssfType === 'psssf' ? 'checked' : '' }}> PSSSF</label>
            <div id="pssfPercentageField" class="{{ $nssfType === 'psssf' ? '' : 'hidden' }}">
              <input type="number" step="0.01" min="0" max="100" name="psssf_contribution" value="{{ $psssfPct }}" class="w-40 border rounded-lg px-3 py-2"> %
            </div>
            <button class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm">Save contributions</button>
          </form>
          </div>

        <div id="loan-settings" class="bg-white border rounded-xl p-6">
          <h2 class="font-semibold mb-4">Loan settings</h2>
          <form method="POST" action="{{ route('accounting.loanSettings.save') }}" class="space-y-4">
            @csrf
            <div class="grid sm:grid-cols-2 gap-3">
              <div><label class="text-sm">Max multiplier</label><input type="number" name="max_loan_multiplier" min="1" max="10" step="0.1" value="{{ old('max_loan_multiplier', $loan->max_loan_multiplier ?? 3) }}" required class="mt-1 w-full border rounded-lg px-3 py-2"></div>
              <div><label class="text-sm">Min interest % (BOT)</label><input type="number" name="min_interest_rate" step="0.01" value="{{ old('min_interest_rate', $loan->min_interest_rate ?? 5.75) }}" required class="mt-1 w-full border rounded-lg px-3 py-2"></div>
              <div class="hidden"><label class="text-sm">Approval levels</label>
                <select name="approval_levels" class="mt-1 w-full border rounded-lg px-3 py-2">
                  @for($i=1;$i<=5;$i++)<option value="{{ $i }}" @selected((int) old('approval_levels', $loan->approval_levels ?? 1) === $i)>{{ $i }}</option>@endfor
                </select>
              </div>
            </div>
            <div class="grid sm:grid-cols-2 gap-2 text-sm">
              <label><input type="checkbox" name="enable_paye" value="1" @checked(old('enable_paye', $loan->enable_paye ?? false))> Enable PAYE</label>
              <label><input type="checkbox" name="allow_override" value="1" @checked(old('allow_override', $loan->allow_override ?? false))> Allow override</label>
              <label><input type="checkbox" name="warn_exceed_multiplier" value="1" @checked(old('warn_exceed_multiplier', $loan->warn_exceed_multiplier ?? true))> Warn if over multiplier</label>
              <label><input type="checkbox" name="warn_exceed_duration" value="1" @checked(old('warn_exceed_duration', $loan->warn_exceed_duration ?? true))> Warn if long duration</label>
              <label class="hidden"><input type="checkbox" name="notify_on_approval" value="1" @checked(old('notify_on_approval', $loan->notify_on_approval ?? true))> Notify on approval</label>
              <label class="hidden"><input type="checkbox" name="notify_on_deduction" value="1" @checked(old('notify_on_deduction', $loan->notify_on_deduction ?? true))> Notify on deduction</label>
              <label class="hidden"><input type="checkbox" name="notify_on_completion" value="1" @checked(old('notify_on_completion', $loan->notify_on_completion ?? true))> Notify on completion</label>
            </div>
            <h3 class="font-medium pt-2">Loan types</h3>
            <div id="loanTypesList" class="space-y-3">
              @foreach($loanTypes as $i => $t)
                <div class="loan-type-card border rounded-lg p-3 space-y-2">
                  <input type="hidden" name="loan_types[{{ $i }}][id]" value="{{ $t->id }}">
                  <input name="loan_types[{{ $i }}][name]" value="{{ $t->name }}" required class="w-full border rounded px-2 py-1 text-sm" placeholder="Name">
                  <div class="flex flex-wrap gap-2">
                    <input type="number" name="loan_types[{{ $i }}][max_amount]" value="{{ $t->max_amount }}" step="0.01" min="0" required class="w-32 border rounded px-2 py-1 text-sm" placeholder="Max">
                    <input type="number" name="loan_types[{{ $i }}][interest_rate]" value="{{ $t->interest_rate }}" step="0.01" required class="w-24 border rounded px-2 py-1 text-sm" placeholder="%">
                    <input type="number" name="loan_types[{{ $i }}][duration_months]" value="{{ $t->duration_months }}" min="1" required class="w-24 border rounded px-2 py-1 text-sm" placeholder="Months">
                    <select name="loan_types[{{ $i }}][status]" class="border rounded px-2 py-1 text-sm">
                      <option value="active" @selected($t->status === 'active')>Active</option>
                      <option value="inactive" @selected($t->status === 'inactive')>Inactive</option>
                        </select>
                    <button type="button" class="delete-loan-type text-xs text-red-700">Remove</button>
                  </div>
                </div>
              @endforeach
            </div>
            <button type="button" id="addLoanTypeBtn" class="px-3 py-1.5 border rounded-lg text-sm">Add loan type</button>
            <div><button class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm">Save loan settings</button></div>
          </form>
                </div>

        <div id="health-insurance" class="bg-white border rounded-xl p-6">
          <h2 class="font-semibold mb-4">Health insurance</h2>
          <form method="POST" action="{{ route('accounting.healthInsuranceSettings') }}" id="healthInsuranceForm" class="space-y-3">
            @csrf
            <input type="hidden" name="insurance_has_ranges_hidden" id="insurance_has_ranges_hidden" value="{{ $hasRanges }}">
            <select name="health_insurance_provider" id="insuranceProviderSelect" class="w-full border rounded-lg px-3 py-2">
              <option value="">Choose provider</option>
              @foreach(['nhif'=>'NHIF','jubilee'=>'Jubilee','aar'=>'AAR','strategis'=>'Strategis','resolution-health'=>'Resolution Health','metropolitan'=>'Metropolitan','other'=>'Other'] as $val=>$lab)
                <option value="{{ $val }}" @selected($healthIsOther ? $val==='other' : $healthProvider===$val)>{{ $lab }}</option>
                    @endforeach
                  </select>
            <div id="otherInsuranceField" class="{{ $healthIsOther ? '' : 'hidden' }}">
              <input name="other_insurance_provider" value="{{ old('other_insurance_provider', $healthIsOther ? $healthProvider : '') }}" placeholder="Provider name" class="w-full border rounded-lg px-3 py-2">
                  </div>
            <div class="flex gap-4 text-sm">
              <label><input type="radio" name="contribution_type" value="percentage" class="health-contribution-type" @checked($healthType === 'percentage')> Percentage</label>
              <label><input type="radio" name="contribution_type" value="fixed" class="health-contribution-type" @checked($healthType === 'fixed')> Fixed (Tsh)</label>
            </div>
            <div class="flex gap-4 text-sm">
              <label><input type="radio" name="insurance_has_ranges" id="hasRangesYes" value="yes" @checked($hasRanges === 'yes')> Has rate ranges</label>
              <label><input type="radio" name="insurance_has_ranges" id="hasRangesNo" value="no" @checked($hasRanges !== 'yes')> No ranges</label>
            </div>
            <div id="defaultInsuranceContributionFields" class="grid sm:grid-cols-2 gap-3 {{ $hasRanges === 'yes' ? 'hidden' : '' }}">
              <div><label class="text-sm">Employer <span class="contribution-unit-label">(%)</span></label><input name="employer_contribution" id="employerContributionInput" type="number" step="0.01" min="0" value="{{ old('employer_contribution', $health ? $pct($health->employer_contribution, $healthType) : '') }}" class="mt-1 w-full border rounded-lg px-3 py-2"></div>
              <div><label class="text-sm">Employee <span class="contribution-unit-label">(%)</span></label><input name="employee_contribution" id="employeeContributionInput" type="number" step="0.01" min="0" value="{{ old('employee_contribution', $health ? $pct($health->employee_contribution, $healthType) : '') }}" class="mt-1 w-full border rounded-lg px-3 py-2"></div>
            </div>
            <div id="rateRangesSection" class="{{ $hasRanges === 'yes' ? '' : 'hidden' }} space-y-2">
              <div id="rangesContainer" class="space-y-2">
                @forelse($health?->ranges ?? [] as $r)
                  <div class="rangeRow grid sm:grid-cols-4 gap-2">
                    <input type="number" name="range_lower_bound[]" step="0.01" value="{{ $r->lower_bound }}" class="border rounded px-2 py-1" placeholder="Lower">
                    <input type="number" name="range_upper_bound[]" step="0.01" value="{{ $r->upper_bound }}" class="border rounded px-2 py-1" placeholder="Upper">
                    <input type="number" name="range_employer_contribution[]" step="0.01" value="{{ $pct($r->employer_contribution, $healthType) }}" class="border rounded px-2 py-1" placeholder="Employer">
                    <input type="number" name="range_employee_contribution[]" step="0.01" value="{{ $pct($r->employee_contribution, $healthType) }}" class="border rounded px-2 py-1" placeholder="Employee">
                  </div>
                @empty
                  <div class="rangeRow grid sm:grid-cols-4 gap-2">
                    <input type="number" name="range_lower_bound[]" step="0.01" class="border rounded px-2 py-1" placeholder="Lower">
                    <input type="number" name="range_upper_bound[]" step="0.01" class="border rounded px-2 py-1" placeholder="Upper">
                    <input type="number" name="range_employer_contribution[]" step="0.01" class="border rounded px-2 py-1" placeholder="Employer">
                    <input type="number" name="range_employee_contribution[]" step="0.01" class="border rounded px-2 py-1" placeholder="Employee">
                  </div>
                @endforelse
              </div>
              <button type="button" onclick="addRateRange()" class="text-sm px-3 py-1 border rounded-lg">Add range</button>
            </div>
            <button class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm">Save insurance</button>
          </form>
                </div>

        <div id="password" class="bg-white border rounded-xl p-6">
          <h2 class="font-semibold mb-4">Change password</h2>
          <form method="POST" action="{{ route('accounting.settings.password') }}" class="space-y-3 max-w-md">
            @csrf
            <input type="password" name="current_password" required placeholder="Current password" class="w-full border rounded-lg px-3 py-2">
            <input type="password" name="password" required minlength="8" placeholder="New password" class="w-full border rounded-lg px-3 py-2">
            <input type="password" name="password_confirmation" required placeholder="Confirm new password" class="w-full border rounded-lg px-3 py-2">
            <button class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm">Update password</button>
          </form>
            </div>
          </div>
        </div>
      </main>
</x-Account-sidebar>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const nssf = document.getElementById('nssfToggle');
  const pssf = document.getElementById('pssfToggle');
  const nssfF = document.getElementById('nssfPercentageField');
  const pssfF = document.getElementById('pssfPercentageField');
  function syncNssf() {
    nssfF.classList.toggle('hidden', !nssf.checked);
    pssfF.classList.toggle('hidden', !pssf.checked);
  }
  nssf?.addEventListener('change', syncNssf);
  pssf?.addEventListener('change', syncNssf);

  const list = document.getElementById('loanTypesList');
  document.getElementById('addLoanTypeBtn')?.addEventListener('click', function () {
    const i = list.children.length;
      const card = document.createElement('div');
    card.className = 'loan-type-card border rounded-lg p-3 space-y-2';
    card.innerHTML = `<input type="hidden" name="loan_types[${i}][id]" value="">
      <input name="loan_types[${i}][name]" required class="w-full border rounded px-2 py-1 text-sm" placeholder="Name">
      <div class="flex flex-wrap gap-2">
        <input type="number" name="loan_types[${i}][max_amount]" step="0.01" min="0" required class="w-32 border rounded px-2 py-1 text-sm" placeholder="Max">
        <input type="number" name="loan_types[${i}][interest_rate]" step="0.01" required class="w-24 border rounded px-2 py-1 text-sm" placeholder="%">
        <input type="number" name="loan_types[${i}][duration_months]" min="1" required class="w-24 border rounded px-2 py-1 text-sm" placeholder="Months">
        <select name="loan_types[${i}][status]" class="border rounded px-2 py-1 text-sm"><option value="active">Active</option><option value="inactive">Inactive</option></select>
        <button type="button" class="delete-loan-type text-xs text-red-700">Remove</button>
      </div>`;
    card.querySelector('.delete-loan-type').onclick = () => card.remove();
    list.appendChild(card);
  });
  list?.querySelectorAll('.delete-loan-type').forEach(btn => btn.onclick = () => btn.closest('.loan-type-card').remove());

  const other = document.getElementById('otherInsuranceField');
  document.getElementById('insuranceProviderSelect')?.addEventListener('change', function () {
    other.classList.toggle('hidden', this.value !== 'other');
  });
  const ranges = document.getElementById('rateRangesSection');
  const defaults = document.getElementById('defaultInsuranceContributionFields');
  const hidden = document.getElementById('insurance_has_ranges_hidden');
  document.getElementById('hasRangesYes')?.addEventListener('change', function () {
    if (this.checked) { ranges.classList.remove('hidden'); defaults.classList.add('hidden'); hidden.value = 'yes'; }
  });
  document.getElementById('hasRangesNo')?.addEventListener('change', function () {
    if (this.checked) { ranges.classList.add('hidden'); defaults.classList.remove('hidden'); hidden.value = 'no'; }
      });
    });
  function addRateRange() {
  const row = document.createElement('div');
  row.className = 'rangeRow grid sm:grid-cols-4 gap-2';
  row.innerHTML = `<input type="number" name="range_lower_bound[]" step="0.01" class="border rounded px-2 py-1" placeholder="Lower">
    <input type="number" name="range_upper_bound[]" step="0.01" class="border rounded px-2 py-1" placeholder="Upper">
    <input type="number" name="range_employer_contribution[]" step="0.01" class="border rounded px-2 py-1" placeholder="Employer">
    <input type="number" name="range_employee_contribution[]" step="0.01" class="border rounded px-2 py-1" placeholder="Employee">`;
  document.getElementById('rangesContainer').appendChild(row);
  }
</script>
