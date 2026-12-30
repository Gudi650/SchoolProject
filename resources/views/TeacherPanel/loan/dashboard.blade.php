<x-Teacher-sidebar>
    <x-slot name="title">Loan Applications</x-slot>

    <main class="p-2 sm:p-6 bg-slate-50 min-h-screen ml-0 md:ml-64 w-full">
        @if(session('success'))
            <div class="flash-message mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-green-800">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="flash-message mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-800">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="flash-message mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-amber-900">{{ $errors->first() }}</div>
        @endif

        <div class="mb-6 rounded-lg border border-indigo-100 bg-indigo-50 px-4 sm:px-6 py-4">
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Loan Applications</h1>
                    <p class="text-xs sm:text-sm text-slate-700 mt-1">Apply for a staff loan and follow the request until it is disbursed.</p>
                </div>
                <div class="pt-3">
                    @if($canApply)
                        <button id="open-apply-modal" type="button" class="px-3 sm:px-4 py-2 text-xs sm:text-sm font-medium text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 flex items-center gap-2 shadow-sm">
                            <i data-lucide="plus-circle" class="w-4 h-4"></i>
                            Apply for Loan
                        </button>
                    @else
                        <span class="text-sm text-slate-600">{{ $openLoan ? 'You already have an open loan.' : 'No active loan types available.' }}</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="mb-8 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 xl:gap-8">
            <div class="flex flex-col items-center bg-white border border-indigo-100 rounded-xl p-6 shadow-sm h-full">
                <i data-lucide="file-text" class="w-8 h-8 text-indigo-600 mb-2"></i>
                <p class="text-sm text-slate-600 mb-1">Current Application Status</p>
                <span class="px-3 py-1 text-xs font-semibold rounded-full bg-amber-100 text-amber-700 mb-2">{{ $openLoan ? str_replace('_', ' ', ucfirst($openLoan->status)) : 'No open loan' }}</span>
                <p class="text-xs text-slate-500 text-center">{{ $openLoan ? $openLoan->loan_reference : 'Click Apply for Loan to begin.' }}</p>
            </div>
            <div class="flex flex-col items-center bg-white border border-green-100 rounded-xl p-6 shadow-sm h-full">
                <i data-lucide="badge-check" class="w-8 h-8 text-green-600 mb-2"></i>
                <p class="text-sm text-slate-600 mb-1">Eligibility</p>
                <span class="px-3 py-1 text-xs font-semibold rounded-full {{ $canApply ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-600' }} mb-2">{{ $canApply ? 'Eligible' : 'Not eligible now' }}</span>
                <p class="text-xs text-slate-500 text-center">One open loan at a time. Amount cannot exceed the type max or salary limit.</p>
            </div>
            <div class="flex flex-col items-center bg-white border border-blue-100 rounded-xl p-6 shadow-sm h-full">
                <i data-lucide="info" class="w-8 h-8 text-blue-600 mb-2"></i>
                <p class="text-sm text-slate-600 mb-1">Loan Options</p>
                <ul class="text-xs text-slate-700 list-disc list-inside mb-2">
                    @forelse($loanTypes as $loanType)
                        <li>{{ $loanType->name }} (up to Tsh {{ number_format($loanType->max_amount, 0) }}, {{ $loanType->duration_months }} months)</li>
                    @empty
                        <li>No active loan types available at the moment.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 mb-6">
            <h2 class="text-base sm:text-lg font-semibold text-slate-900 mb-4 flex items-center gap-2">
                <span class="w-1 h-6 bg-indigo-600 rounded"></span>
                Your Applications
            </h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-indigo-50 border-b border-indigo-100">
                        <tr>
                            <th class="px-4 py-3 font-medium text-indigo-900">Reference</th>
                            <th class="px-4 py-3 font-medium text-indigo-900">Type</th>
                            <th class="px-4 py-3 font-medium text-indigo-900">Amount</th>
                            <th class="px-4 py-3 font-medium text-indigo-900">Duration</th>
                            <th class="px-4 py-3 font-medium text-indigo-900">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($loanApplications as $application)
                            <tr>
                                <td class="px-4 py-3">{{ $application->loan_reference }}</td>
                                <td class="px-4 py-3">{{ $application->loanType->name ?? '-' }}</td>
                                <td class="px-4 py-3">Tsh {{ number_format($application->amount, 0) }}</td>
                                <td class="px-4 py-3">{{ $application->duration_months }} months</td>
                                <td class="px-4 py-3"><span class="px-2 py-1 text-xs font-medium rounded-full bg-indigo-50 text-indigo-700">{{ str_replace('_', ' ', ucfirst($application->status)) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-3 text-slate-500">No applications yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @include('TeacherPanel.loan.applyLoan_modal')
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var openBtn = document.getElementById('open-apply-modal');
            var modal = document.getElementById('applyLoanModal');
            if (openBtn && modal) {
                openBtn.addEventListener('click', function() {
                    modal.classList.remove('hidden');
                    if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
                });
            }
        });
    </script>
</x-Teacher-sidebar>
