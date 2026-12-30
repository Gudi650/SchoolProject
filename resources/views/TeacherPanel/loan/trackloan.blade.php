<x-Teacher-sidebar>
	<x-slot name="title">Track My Loans</x-slot>

	<main class="p-4 sm:p-6 bg-slate-50 min-h-screen ml-0 md:ml-64 w-full max-w-none">
		<div class="mb-6 rounded-lg border border-indigo-100 bg-indigo-50 px-4 sm:px-6 py-4">
			<div>
				<h1 class="text-xl sm:text-2xl font-bold text-slate-900">My Loan Overview</h1>
				<p class="text-xs sm:text-sm text-slate-700 mt-1">Track your active loans, repayments, and upcoming installments.</p>
			</div>
		</div>

		<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6 mb-6">
			<div class="bg-white rounded-xl p-4 sm:p-6 border border-indigo-100 shadow-sm">
				<p class="text-xs sm:text-sm text-slate-600">Outstanding Balance</p>
				<p class="text-xl sm:text-2xl font-bold text-slate-900">Tsh {{ number_format($outstanding, 0) }}</p>
				<p class="text-xs sm:text-sm text-slate-600 mt-2">{{ $activeCount }} active loan{{ $activeCount == 1 ? '' : 's' }}</p>
			</div>
			<div class="bg-white rounded-xl p-4 sm:p-6 border border-green-100 shadow-sm">
				<p class="text-xs sm:text-sm text-slate-600">Paid So Far</p>
				<p class="text-xl sm:text-2xl font-bold text-slate-900">Tsh {{ number_format($paid, 0) }}</p>
			</div>
			<div class="bg-white rounded-xl p-4 sm:p-6 border border-amber-100 shadow-sm">
				<p class="text-xs sm:text-sm text-slate-600">Next Installment</p>
				<p class="text-xl sm:text-2xl font-bold text-slate-900">Tsh {{ number_format($nextAmount, 0) }}</p>
				<p class="text-xs sm:text-sm text-amber-600 mt-2">{{ $nextDate ? 'Due: '.$nextDate->format('Y-m-d') : 'None' }}</p>
			</div>
			<div class="bg-white rounded-xl p-4 sm:p-6 border border-blue-100 shadow-sm">
				<p class="text-xs sm:text-sm text-slate-600">Installments Left</p>
				<p class="text-xl sm:text-2xl font-bold text-slate-900">{{ $installmentsLeft }}</p>
				<p class="text-xs sm:text-sm text-blue-600 mt-2">Monthly</p>
			</div>
		</div>

		<div class="mb-6">
			<div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
				<h2 class="text-base sm:text-lg font-semibold text-slate-900 mb-4">Active Loan Repayment Progress</h2>
				<div class="overflow-x-auto">
					<table class="w-full text-left text-sm">
						<thead class="bg-indigo-50 border-b border-indigo-100">
							<tr>
								<th class="px-4 py-3 font-medium text-indigo-900">Loan ID</th>
								<th class="px-4 py-3 font-medium text-indigo-900">Principal</th>
								<th class="px-4 py-3 font-medium text-indigo-900">Paid</th>
								<th class="px-4 py-3 font-medium text-indigo-900">Remaining</th>
								<th class="px-4 py-3 font-medium text-indigo-900">Progress</th>
								<th class="px-4 py-3 font-medium text-indigo-900">Status</th>
							</tr>
						</thead>
						<tbody class="divide-y divide-slate-100">
							@forelse($loans as $loan)
								@php $pct = $loan->total_repayment > 0 ? min(100, round(($loan->total_paid / $loan->total_repayment) * 100)) : 0; @endphp
								<tr>
									<td class="px-4 py-3">{{ $loan->loan_reference }}</td>
									<td class="px-4 py-3">Tsh {{ number_format($loan->amount, 0) }}</td>
									<td class="px-4 py-3 text-green-700 font-semibold">Tsh {{ number_format($loan->total_paid, 0) }}</td>
									<td class="px-4 py-3 text-amber-700 font-semibold">Tsh {{ number_format($loan->remaining(), 0) }}</td>
									<td class="px-4 py-3 w-56">
										<div class="flex items-center gap-3">
											<div class="flex-1 bg-slate-100 rounded-full h-2"><div class="h-2 bg-indigo-600 rounded-full" style="width:{{ $pct }}%"></div></div>
											<span class="text-xs font-semibold text-slate-700">{{ $pct }}%</span>
										</div>
									</td>
									<td class="px-4 py-3"><span class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-700">{{ ucfirst($loan->status) }}</span></td>
								</tr>
							@empty
								<tr><td colspan="6" class="px-4 py-3 text-slate-500">No disbursed loans yet.</td></tr>
							@endforelse
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</main>
</x-Teacher-sidebar>
