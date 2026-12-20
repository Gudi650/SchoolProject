<x-Account-sidebar>
	<x-slot name="title">Loan Disbursements</x-slot>

	<main class="p-4 sm:p-6 bg-slate-50 min-h-screen">
		@if (session('success') || session('error'))
			<div id="loan-action-alert"
				class="mb-4 rounded-lg border px-4 py-3 text-sm {{ session('success') ? 'border-green-200 bg-green-50 text-green-800' : 'border-red-200 bg-red-50 text-red-800' }}"
				role="alert">
				<div class="flex items-start justify-between gap-3">
					<p>{{ session('success') ?? session('error') }}</p>
					<button type="button" class="text-current/80 hover:text-current" aria-label="Close alert"
						onclick="document.getElementById('loan-action-alert')?.remove()">
						<i data-lucide="x" class="w-4 h-4"></i>
					</button>
				</div>
			</div>
		@endif

		<div class="mb-6 rounded-lg border border-indigo-100 bg-indigo-50 px-4 sm:px-6 py-4">
			<div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
				<div>
					<h1 class="text-xl sm:text-2xl font-bold text-slate-900">Loan Disbursements</h1>
					<p class="text-xs sm:text-sm text-slate-700 mt-1">Release approved loans and track disbursement records in one place</p>
				</div>
			</div>
		</div>

		<div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6 mb-6">
			<div class="bg-white rounded-xl p-4 sm:p-6 border border-indigo-100 shadow-sm">
				<div class="flex items-center gap-3 mb-2">
					<div class="p-2 rounded-md bg-indigo-100">
						<i data-lucide="clipboard-check" class="w-4 h-4 text-indigo-600"></i>
					</div>
					<p class="text-xs sm:text-sm text-slate-600">Approved Queue</p>
				</div>
				<p class="text-xl sm:text-2xl font-bold text-slate-900">{{ $approvedQueue }}</p>
				<p class="text-xs sm:text-sm text-slate-600 mt-2">Waiting for release</p>
			</div>

			<div class="bg-white rounded-xl p-4 sm:p-6 border border-cyan-100 shadow-sm">
				<div class="flex items-center gap-3 mb-2">
					<div class="p-2 rounded-md bg-cyan-100">
						<i data-lucide="hand-coins" class="w-4 h-4 text-cyan-600"></i>
					</div>
					<p class="text-xs sm:text-sm text-slate-600">Disbursed Today</p>
				</div>
				<p class="text-xl sm:text-2xl font-bold text-slate-900">{{ $disbursedToday }}</p>
				<p class="text-xs sm:text-sm text-cyan-600 mt-2">{{ money_format_app($disbursedTodayAmount / 100000, 1) }}L released</p>
			</div>

		</div>

		<div class="space-y-6 mb-6">
			<div>
				<h2 class="text-base sm:text-lg font-semibold text-slate-900 mb-4 flex items-center gap-2">
					<span class="w-1 h-6 bg-indigo-600 rounded"></span>
					Ready for Disbursement (Approved)
				</h2>
				<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
					<table class="w-full text-left text-sm">
						<thead class="bg-indigo-50 border-b border-indigo-100">
							<tr>
								<th class="px-4 py-3 font-medium text-indigo-900">Proposal ID</th>
								<th class="px-4 py-3 font-medium text-indigo-900">Applicant</th>
								<th class="px-4 py-3 font-medium text-indigo-900">Loan Type</th>
								<th class="px-4 py-3 font-medium text-indigo-900">Approved Amount</th>
								<th class="px-4 py-3 font-medium text-indigo-900">Approved Date</th>
								<th class="px-4 py-3 font-medium text-indigo-900">Status</th>
								<th class="px-4 py-3 font-medium text-indigo-900 w-72">Action</th>
							</tr>
						</thead>
						<tbody class="divide-y divide-slate-100">
							@if ($approvedLoans->count() > 0)
								@foreach ($approvedLoans as $loan)
									<tr class="hover:bg-indigo-50 transition-colors">
										<td class="px-4 py-3">{{ $loan->loan_reference }}</td>
										<td class="px-4 py-3">{{ $loan->user->fname ?? 'N/A' }} {{ $loan->user->lname ?? '' }}</td>
										<td class="px-4 py-3">{{ $loan->loanType->name ?? 'N/A' }}</td>
										<td class="px-4 py-3 font-semibold text-slate-900">{{ money_format_app($loan->amount, 0) }}</td>
										<td class="px-4 py-3">{{ optional($loan->approved_at)->format('Y-m-d') ?? $loan->created_at->format('Y-m-d') }}</td>
										<td class="px-4 py-3"><span class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-700">Approved</span></td>
										<td class="px-4 py-3 w-72">

											<div class="flex items-center justify-start gap-2 whitespace-nowrap">

												<button type="button" class="js-loan-view-toggle inline-flex items-center gap-1.5 px-2 py-1 rounded-md border border-blue-200 text-blue-700 bg-blue-50 hover:bg-blue-100 text-xs font-medium" data-target="disb-detail-approved-{{ $loan->id }}" aria-expanded="false">
													<i data-lucide="eye" class="w-4 h-4"></i>
														<span class="js-toggle-label">View</span>
												</button>

												<button type="button" class="js-open-disburse inline-flex items-center gap-1.5 px-2 py-1 rounded-md border border-cyan-200 text-cyan-700 bg-cyan-50 hover:bg-cyan-100 text-xs font-medium" data-action="{{ route('accounting.loanDisburse', $loan->id) }}" data-ref="{{ $loan->loan_reference }}">
													<i data-lucide="hand-coins" class="w-4 h-4"></i>
													Disburse
												</button>
                                                
											</div>

										</td>
									</tr>
									<tr id="disb-detail-approved-{{ $loan->id }}" class="hidden bg-slate-50/60">
										<td colspan="7" class="px-4 py-4">
											<div class="rounded-lg border border-slate-200 bg-white p-4">
												<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 ">
													<div><p class="text-slate-500">Reference</p><p class="font-semibold text-slate-800">{{ $loan->loan_reference }}</p></div>
													<div><p class="text-slate-500">Applicant</p><p class="font-semibold text-slate-800">{{ $loan->user->fname ?? 'N/A' }} {{ $loan->user->lname ?? '' }}</p></div>
													<div><p class="text-slate-500">Loan Type</p><p class="font-semibold text-slate-800">{{ $loan->loanType->name ?? 'N/A' }}</p></div>
													<div><p class="text-slate-500">Status</p><p class="font-semibold text-slate-800">{{ ucfirst(str_replace('_', ' ', $loan->status)) }}</p></div>
													<div><p class="text-slate-500">Amount</p><p class="font-semibold text-slate-800">{{ money_format_app($loan->amount, 2) }}</p></div>
													<div><p class="text-slate-500">Duration</p><p class="font-semibold text-slate-800">{{ $loan->duration_months }} months</p></div>
													<div><p class="text-slate-500">Approved At</p><p class="font-semibold text-slate-800">{{ optional($loan->approved_at)->format('Y-m-d H:i') ?? '-' }}</p></div>
													<div><p class="text-slate-500">Monthly Installment</p><p class="font-semibold text-slate-800">{{ money_format_app($loan->monthly_installment ?? 0, 2) }}</p></div>
													<div><p class="text-slate-500">Interest Rate</p><p class="font-semibold text-slate-800">{{ number_format($loan->interest_rate, 2) }}%</p></div>
													<div><p class="text-slate-500">Total Interest</p><p class="font-semibold text-slate-800">{{ money_format_app($loan->total_interest ?? 0, 2) }}</p></div>
													<div><p class="text-slate-500">Total Repayment</p><p class="font-semibold text-slate-800">{{ money_format_app($loan->total_repayment ?? 0, 2) }}</p></div>
													<div><p class="text-slate-500">Remarks</p><p class="font-semibold text-slate-800">{{ $loan->remarks ?: '-' }}</p></div>
													<div>
														<p class="text-slate-500 mb-1">Attachment</p>
														@if ($loan->attachment)
															@php
																$attachmentName = $loan->attachment_original_name ?: basename($loan->attachment);
																$attachmentExtension = strtoupper(pathinfo($loan->attachment, PATHINFO_EXTENSION));
															@endphp
															<div class="flex items-center justify-between gap-2 rounded-md border border-slate-200 bg-slate-50 px-3 py-2">
																<div class="min-w-0">
																	<p class="text-[11px] text-slate-500">{{ $attachmentExtension ?: 'FILE' }}</p>
																	<p class="text-sm font-semibold text-slate-800 truncate" title="{{ $attachmentName }}">{{ $attachmentName }}</p>
																</div>
																<a href="{{ asset('storage/' . $loan->attachment) }}" target="_blank" class="inline-flex items-center gap-1 rounded-md border border-indigo-200 bg-white px-2 py-1 text-xs font-medium text-indigo-700 hover:bg-indigo-50">
																	<i data-lucide="external-link" class="w-3.5 h-3.5"></i>
																	Open
																</a>
															</div>
														@else
															<div class="rounded-md border border-dashed border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-500">
																No attachment uploaded
															</div>
														@endif
													</div>
												</div>
												<div class="mt-3 border-t border-slate-100 pt-3 ">
													<p class="text-slate-500">Purpose</p>
													<p class="text-slate-800">{{ $loan->purpose ?: 'No purpose provided' }}</p>
												</div>
											</div>
										</td>
									</tr>
								@endforeach
							@else
								<tr>
									<td colspan="7" class="px-4 py-6 text-center text-sm text-slate-500">No applications</td>
								</tr>
							@endif
						</tbody>
					</table>
				</div>
			</div>

			<div>
				<h2 class="text-base sm:text-lg font-semibold text-slate-900 mb-4 flex items-center gap-2">
					<span class="w-1 h-6 bg-cyan-500 rounded"></span>
					Recent Disbursements
				</h2>
				<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
					<table class="w-full text-left text-sm">
						<thead class="bg-indigo-50 border-b border-indigo-100">
							<tr>
								<th class="px-4 py-3 font-medium text-indigo-900">Proposal ID</th>
								<th class="px-4 py-3 font-medium text-indigo-900">Applicant</th>
								<th class="px-4 py-3 font-medium text-indigo-900">Amount</th>
								<th class="px-4 py-3 font-medium text-indigo-900">Method</th>
								<th class="px-4 py-3 font-medium text-indigo-900">Reference</th>
								<th class="px-4 py-3 font-medium text-indigo-900">Disbursed On</th>
								<th class="px-4 py-3 font-medium text-indigo-900">Status</th>
								<th class="px-4 py-3 font-medium text-indigo-900 w-72">Action</th>
							</tr>
						</thead>
						<tbody class="divide-y divide-slate-100">
							@if ($recentDisbursements->count() > 0)
								@foreach ($recentDisbursements as $loan)
									<tr class="hover:bg-indigo-50 transition-colors">
										<td class="px-4 py-3">{{ $loan->loan_reference }}</td>
										<td class="px-4 py-3">{{ $loan->user->fname ?? 'N/A' }} {{ $loan->user->lname ?? '' }}</td>
										<td class="px-4 py-3 font-semibold text-slate-900">{{ money_format_app($loan->amount, 0) }}</td>
										<td class="px-4 py-3">{{ $loan->disbursement_method ? ucfirst($loan->disbursement_method) : '—' }}{{ $loan->disbursementAccount ? ' · '.$loan->disbursementAccount->name : '' }}</td>
										<td class="px-4 py-3">{{ $loan->loan_reference }}</td>
										<td class="px-4 py-3">{{ optional($loan->disbursed_at)->format('Y-m-d') ?? '-' }}</td>
										<td class="px-4 py-3">
											@if ($loan->status === 'disbursed')
												<span class="px-2 py-1 text-xs font-medium rounded-full bg-cyan-100 text-cyan-700">Disbursed</span>
											@elseif ($loan->status === 'active')
												<span class="px-2 py-1 text-xs font-medium rounded-full bg-indigo-100 text-indigo-700">Active</span>
											@else
												<span class="px-2 py-1 text-xs font-medium rounded-full bg-slate-100 text-slate-700">Completed</span>
											@endif
										</td>
										<td class="px-4 py-3 w-72">
											<div class="flex items-center justify-start gap-2 whitespace-nowrap">
												<button type="button" class="js-loan-view-toggle inline-flex items-center gap-1.5 px-2 py-1 rounded-md border border-blue-200 text-blue-700 bg-blue-50 hover:bg-blue-100 text-xs font-medium" data-target="disb-detail-recent-{{ $loan->id }}" aria-expanded="false">
													<i data-lucide="eye" class="w-4 h-4"></i>
														<span class="js-toggle-label">View</span>
												</button>
											</div>
										</td>
									</tr>
									<tr id="disb-detail-recent-{{ $loan->id }}" class="hidden bg-slate-50/60">
										<td colspan="8" class="px-4 py-4">
											<div class="rounded-lg border border-slate-200 bg-white p-4">
												<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
													<div><p class="text-slate-500">Reference</p><p class="font-semibold text-slate-800">{{ $loan->loan_reference }}</p></div>
													<div><p class="text-slate-500">Applicant</p><p class="font-semibold text-slate-800">{{ $loan->user->fname ?? 'N/A' }} {{ $loan->user->lname ?? '' }}</p></div>
													<div><p class="text-slate-500">Loan Type</p><p class="font-semibold text-slate-800">{{ $loan->loanType->name ?? 'N/A' }}</p></div>
													<div><p class="text-slate-500">Status</p><p class="font-semibold text-slate-800">{{ ucfirst(str_replace('_', ' ', $loan->status)) }}</p></div>
													<div><p class="text-slate-500">Amount</p><p class="font-semibold text-slate-800">{{ money_format_app($loan->amount, 2) }}</p></div>
													<div><p class="text-slate-500">Disbursed At</p><p class="font-semibold text-slate-800">{{ optional($loan->disbursed_at)->format('Y-m-d H:i') ?? '-' }}</p></div>
													<div><p class="text-slate-500">Approved At</p><p class="font-semibold text-slate-800">{{ optional($loan->approved_at)->format('Y-m-d H:i') ?? '-' }}</p></div>
													<div><p class="text-slate-500">Duration</p><p class="font-semibold text-slate-800">{{ $loan->duration_months }} months</p></div>
													<div><p class="text-slate-500">Monthly Installment</p><p class="font-semibold text-slate-800">{{ money_format_app($loan->monthly_installment ?? 0, 2) }}</p></div>
													<div><p class="text-slate-500">Total Paid</p><p class="font-semibold text-slate-800">{{ money_format_app($loan->total_paid ?? 0, 2) }}</p></div>
													<div><p class="text-slate-500">Total Repayment</p><p class="font-semibold text-slate-800">{{ money_format_app($loan->total_repayment ?? 0, 2) }}</p></div>
													<div><p class="text-slate-500">Remarks</p><p class="font-semibold text-slate-800">{{ $loan->remarks ?: '-' }}</p></div>
													<div>
														<p class="text-slate-500 mb-1">Attachment</p>
														@if ($loan->attachment)
															@php
																$attachmentName = $loan->attachment_original_name ?: basename($loan->attachment);
																$attachmentExtension = strtoupper(pathinfo($loan->attachment, PATHINFO_EXTENSION));
															@endphp
															<div class="flex items-center justify-between gap-2 rounded-md border border-slate-200 bg-slate-50 px-3 py-2">
																<div class="min-w-0">
																	<p class="text-[11px] text-slate-500">{{ $attachmentExtension ?: 'FILE' }}</p>
																	<p class="text-sm font-semibold text-slate-800 truncate" title="{{ $attachmentName }}">{{ $attachmentName }}</p>
																</div>
																<a href="{{ asset('storage/' . $loan->attachment) }}" target="_blank" class="inline-flex items-center gap-1 rounded-md border border-indigo-200 bg-white px-2 py-1 text-xs font-medium text-indigo-700 hover:bg-indigo-50">
																	<i data-lucide="external-link" class="w-3.5 h-3.5"></i>
																	Open
																</a>
															</div>
														@else
															<div class="rounded-md border border-dashed border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-500">
																No attachment uploaded
															</div>
														@endif
													</div>
												</div>
												<div class="mt-3 border-t border-slate-100 pt-3 ">
													<p class="text-slate-500">Purpose</p>
													<p class="text-slate-800">{{ $loan->purpose ?: 'No purpose provided' }}</p>
												</div>
											</div>
										</td>
									</tr>
								@endforeach
							@else
								<tr>
									<td colspan="8" class="px-4 py-6 text-center text-sm text-slate-500">No applications</td>
								</tr>
							@endif
						</tbody>
					</table>
				</div>
			</div>
		</div>
		<div id="disburseModal" class="fixed inset-0 bg-black/40 z-50 hidden items-center justify-center p-4">
			<form id="disburseForm" method="POST" class="bg-white rounded-xl p-6 w-full max-w-md space-y-3">
				@csrf
				<h3 class="font-semibold">Disburse <span id="disburseRef"></span></h3>
				<p class="text-xs text-slate-500">Money leaves the selected school account.</p>
				<div>
					<label class="block text-sm mb-1">Method</label>
					<select name="payment_method" id="fee_method" required class="w-full border rounded-lg px-3 py-2">
						<option value="">Select</option>
						@foreach(['cash','mobile','bank'] as $m)<option value="{{ $m }}">{{ ucfirst($m) }}</option>@endforeach
					</select>
				</div>
				<div id="fee_account_wrap" class="hidden">
					<label class="block text-sm mb-1" id="fee_account_label">Account</label>
					<select name="bank_account_id" id="fee_account" required class="w-full border rounded-lg px-3 py-2">
						<option value="">Select account</option>
						@foreach($accounts ?? [] as $a)
							<option value="{{ $a->id }}" data-kind="{{ $a->kind }}">{{ $a->name }} ({{ ucfirst($a->kind) }})</option>
						@endforeach
					</select>
					<p id="fee_account_empty" class="hidden text-xs text-amber-700 mt-1">No matching account. Add one under Banking first.</p>
				</div>
				<div>
					<label class="block text-sm mb-1">Reference (optional)</label>
					<input name="reference" class="w-full border rounded-lg px-3 py-2">
				</div>
				<div class="flex justify-end gap-2">
					<button type="button" id="disburseCancel" class="px-3 py-2 border rounded-lg">Cancel</button>
					<button class="px-3 py-2 bg-indigo-600 text-white rounded-lg">Confirm disbursement</button>
				</div>
			</form>
		</div>
	</main>
	<script>
		document.addEventListener('DOMContentLoaded', function () {
			const alertBox = document.getElementById('loan-action-alert');
			if (alertBox) {
				setTimeout(function () {
					alertBox.remove();
				}, 4000);
			}

			const modal = document.getElementById('disburseModal');
			const form = document.getElementById('disburseForm');
			document.querySelectorAll('.js-open-disburse').forEach(function (btn) {
				btn.addEventListener('click', function () {
					form.action = btn.dataset.action;
					document.getElementById('disburseRef').textContent = btn.dataset.ref || '';
					modal.classList.remove('hidden');
					modal.classList.add('flex');
				});
			});
			document.getElementById('disburseCancel')?.addEventListener('click', function () {
				modal.classList.add('hidden');
				modal.classList.remove('flex');
			});
			const methodEl = document.getElementById('fee_method');
			const wrap = document.getElementById('fee_account_wrap');
			const accountEl = document.getElementById('fee_account');
			const emptyEl = document.getElementById('fee_account_empty');
			const labelEl = document.getElementById('fee_account_label');
			function kindFor(m) { return m === 'cash' ? 'cash' : 'bank'; }
			function filterAccounts() {
				const m = methodEl.value;
				wrap.classList.toggle('hidden', !m);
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
			methodEl?.addEventListener('change', filterAccounts);

			document.querySelectorAll('.js-loan-view-toggle').forEach(function (button) {
				button.addEventListener('click', function () {
					const targetId = button.getAttribute('data-target');
					const row = document.getElementById(targetId);
					if (!row) return;

					const isHidden = row.classList.contains('hidden');
					row.classList.toggle('hidden');
					button.setAttribute('aria-expanded', isHidden ? 'true' : 'false');

					const label = button.querySelector('.js-toggle-label');
					if (label) {
						label.textContent = isHidden ? 'Hide' : 'View';
					}
				});
			});
		});
	</script>
</x-Account-sidebar>
