<?php

namespace App\Http\Controllers;

use App\Models\HealthInsurance;
use App\Models\LoanConfigurations;
use App\Models\LoanType;
use App\Models\NSSFPSSF;
use App\Services\AccountantContextService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class AccountantSettings extends Controller
{
    public function __construct(private AccountantContextService $accountantContext)
    {
    }

    public function showSettings()
    {
        $schoolId = $this->accountantContext->requireSchoolId();

        return view('AccountantPanel.settings', [
            'user' => Auth::user(),
            'nssf' => NSSFPSSF::where('school_id', $schoolId)->first(),
            'loan' => LoanConfigurations::where('school_id', $schoolId)->first(),
            'loanTypes' => LoanType::where('school_id', $schoolId)->orderBy('name')->get(),
            'health' => HealthInsurance::with('ranges')->where('school_id', $schoolId)->first(),
        ]);
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'fname' => 'required|string|max:100',
            'lname' => 'required|string|max:100',
            'email' => 'required|email|max:255|unique:users,email,'.Auth::id(),
        ]);
        Auth::user()->update($data);

        return back()->with('success', 'Profile updated.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:8|confirmed',
        ]);
        Auth::user()->update(['password' => Hash::make($data['password'])]);

        return back()->with('success', 'Password updated.');
    }

    public function saveContributions(Request $request)
    {
        $validated = $request->validate([
            'nssf_contribution' => 'nullable|numeric|min:0|max:100',
            'psssf_contribution' => 'nullable|numeric|min:0|max:100',
            'contribution_type' => 'required|in:nssf,psssf',
        ]);

        $schoolId = $this->accountantContext->requireSchoolId();
        if ($validated['contribution_type'] === 'nssf') {
            $updatedData = [
                'contribution_type' => 'nssf',
                'nssf_contribution' => ($validated['nssf_contribution'] ?? 0) / 100,
                'psssf_contribution' => 0,
            ];
        } else {
            $updatedData = [
                'contribution_type' => 'psssf',
                'psssf_contribution' => ($validated['psssf_contribution'] ?? 0) / 100,
                'nssf_contribution' => 0,
            ];
        }

        NSSFPSSF::updateOrCreate(['school_id' => $schoolId], $updatedData);

        return redirect()->route('accounting.settings')->with('success', 'Contributions updated successfully.');
    }

    public function saveHealthInsuranceSettings(Request $request)
    {
        $validated = $request->validate([
            'health_insurance_provider' => 'nullable|string|max:255',
            'employer_contribution' => 'nullable|numeric|min:0',
            'employee_contribution' => 'nullable|numeric|min:0',
            'other_insurance_provider' => 'nullable|string|max:255',
            'contribution_type' => 'nullable|string|in:percentage,fixed',
            'insurance_has_ranges_hidden' => 'nullable|string|in:yes,no',
            'range_lower_bound' => 'nullable|array',
            'range_lower_bound.*' => 'nullable|numeric|min:0|max:999999.99',
            'range_upper_bound' => 'nullable|array',
            'range_upper_bound.*' => 'nullable|numeric|min:0|max:999999.99',
            'range_employer_contribution' => 'nullable|array',
            'range_employer_contribution.*' => 'nullable|numeric|min:0',
            'range_employee_contribution' => 'nullable|array',
            'range_employee_contribution.*' => 'nullable|numeric|min:0',
        ]);

        $provider = $validated['health_insurance_provider'] ?? null;
        $providerName = $provider === 'other' ? ($validated['other_insurance_provider'] ?? null) : $provider;
        $contributionType = $validated['contribution_type'] ?? 'percentage';
        $rawEmployee = $validated['employee_contribution'] ?? null;
        $rawEmployer = $validated['employer_contribution'] ?? null;
        $employeeContribution = $contributionType === 'percentage' && $rawEmployee !== null ? $rawEmployee / 100 : $rawEmployee;
        $employerContribution = $contributionType === 'percentage' && $rawEmployer !== null ? $rawEmployer / 100 : $rawEmployer;
        $rangeEmployee = [];
        $rangeEmployer = [];
        if (($validated['insurance_has_ranges_hidden'] ?? 'no') === 'yes') {
            $rangeEmployee = array_map(fn ($c) => $contributionType === 'percentage' ? $c / 100 : $c, $validated['range_employee_contribution'] ?? []);
            $rangeEmployer = array_map(fn ($c) => $contributionType === 'percentage' ? $c / 100 : $c, $validated['range_employer_contribution'] ?? []);
        }

        try {
            $schoolId = $this->accountantContext->requireSchoolId();
            $healthInsurance = HealthInsurance::updateOrCreate(
                ['school_id' => $schoolId],
                [
                    'provider_name' => $providerName,
                    'type' => $contributionType,
                    'employee_contribution' => $employeeContribution ?? 0,
                    'employer_contribution' => $employerContribution ?? 0,
                    'has_ranges' => ($validated['insurance_has_ranges_hidden'] ?? 'no') === 'yes',
                ]
            );
            $healthInsurance->ranges()->delete();
            if ($healthInsurance->has_ranges && isset($validated['range_lower_bound'])) {
                $rangesData = [];
                for ($i = 0; $i < count($validated['range_lower_bound']); $i++) {
                    $rangesData[] = [
                        'health_insurance_id' => $healthInsurance->id,
                        'lower_bound' => $validated['range_lower_bound'][$i],
                        'upper_bound' => $validated['range_upper_bound'][$i] ?? 0,
                        'employee_contribution' => $rangeEmployee[$i] ?? 0,
                        'employer_contribution' => $rangeEmployer[$i] ?? 0,
                    ];
                }
                $healthInsurance->ranges()->createMany($rangesData);
            }
        } catch (QueryException $exception) {
            Log::error('Health insurance save failed (database)', ['message' => $exception->getMessage()]);

            return back()->withInput()->with('error', 'Could not save health insurance settings.');
        }

        return redirect()->route('accounting.settings')->with('success', 'Health insurance settings updated successfully.');
    }

    public function saveLoanSettings(Request $request)
    {
        $request->merge([
            'enable_paye' => $request->boolean('enable_paye'),
            'allow_override' => $request->boolean('allow_override'),
            'warn_exceed_multiplier' => $request->boolean('warn_exceed_multiplier'),
            'warn_exceed_duration' => $request->boolean('warn_exceed_duration'),
            'notify_on_approval' => $request->boolean('notify_on_approval'),
            'notify_on_deduction' => $request->boolean('notify_on_deduction'),
            'notify_on_completion' => $request->boolean('notify_on_completion'),
        ]);

        $validated = $request->validate([
            'max_loan_multiplier' => 'required|numeric|min:1|max:10',
            'min_interest_rate' => 'required|numeric|min:0|max:100',
            'enable_paye' => 'boolean',
            'approval_levels' => 'required|integer|min:1|max:5',
            'allow_override' => 'boolean',
            'warn_exceed_multiplier' => 'boolean',
            'warn_exceed_duration' => 'boolean',
            'notify_on_approval' => 'boolean',
            'notify_on_deduction' => 'boolean',
            'notify_on_completion' => 'boolean',
        ]);
        foreach (['enable_paye', 'allow_override', 'warn_exceed_multiplier', 'warn_exceed_duration', 'notify_on_approval', 'notify_on_deduction', 'notify_on_completion'] as $flag) {
            $validated[$flag] = $request->boolean($flag);
        }

        $schoolId = $this->accountantContext->requireSchoolId();
        $validated['school_id'] = $schoolId;
        LoanConfigurations::updateOrCreate(['school_id' => $schoolId], $validated);

        $loanTypeIds = [];
        foreach ($request->input('loan_types', []) as $typeData) {
            if (! is_array($typeData) || empty($typeData['name'])) {
                continue;
            }
            $typeValidated = validator($typeData, [
                'id' => 'nullable|integer|exists:loan_types,id',
                'name' => 'required|string|max:100',
                'max_amount' => 'required|numeric|min:0',
                'interest_rate' => 'required|numeric|min:0|max:100',
                'duration_months' => 'required|integer|min:1|max:60',
                'status' => 'required|in:active,inactive',
            ])->validate();
            $typeValidated['school_id'] = $schoolId;
            $id = $typeValidated['id'] ?? null;
            unset($typeValidated['id']);
            $loanType = $id
                ? tap(LoanType::where('school_id', $schoolId)->findOrFail($id))->update($typeValidated)
                : LoanType::create($typeValidated);
            $loanTypeIds[] = $loanType->id;
        }
        $q = LoanType::where('school_id', $schoolId);
        if ($loanTypeIds) {
            $q->whereNotIn('id', $loanTypeIds)->delete();
        } else {
            $q->delete();
        }

        return redirect()->route('accounting.settings')->with('success', 'Loan settings updated successfully.');
    }
}
