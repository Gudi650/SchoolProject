<x-Account-sidebar>
    <x-slot name="title">Payroll Settings</x-slot>
    
    <main class="p-4 sm:p-6 bg-slate-50 min-h-screen">
        <div class="max-w-full mx-auto px-6">

        @if(session('success'))
            <div id="successAlert" class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700 transition-opacity duration-300">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div id="errorAlert" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 transition-opacity duration-300">
                {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div id="validationErrorsAlert" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 transition-opacity duration-300">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        
        <!-- Page Header -->
        <div class="mb-6 rounded-lg border border-indigo-100 bg-indigo-50 px-4 sm:px-6 py-4">
            <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900">Payroll Management</h2>
                    <p class="text-xs sm:text-sm text-slate-700 mt-1">Manage staff and teacher payroll settings</p>
                </div>
                <div class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
                    <button type="button" onclick="openTemporaryChangeModal()" class="inline-flex items-center justify-center px-3 sm:px-4 py-2 text-xs sm:text-sm bg-white hover:bg-indigo-50 text-indigo-700 border border-indigo-200 font-medium rounded-lg shadow-sm transition-colors duration-150 w-full sm:w-auto">
                        <i data-lucide="sliders-horizontal" class="w-4 h-4 mr-2"></i>
                        Temporary Adjustment
                    </button>
                    <button type="button" onclick="openAddModal()" class="inline-flex items-center justify-center px-3 sm:px-4 py-2 text-xs sm:text-sm bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg shadow-sm transition-colors duration-150 w-full sm:w-auto">
                        <i data-lucide="plus" class="w-4 h-4 mr-2"></i>
                        Add New Employee
                    </button>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
            <div class="bg-white rounded-xl p-6 border border-green-100 shadow-sm">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 bg-indigo-100 rounded-lg flex items-center justify-center">
                        <i data-lucide="users" class="w-6 h-6 text-indigo-600"></i>
                    </div>
                    <div>
                        <p class="text-sm text-slate-600">Total Employees</p>
                        <p class="text-2xl font-bold text-slate-900">{{ $totalEmployees ?? 0 }}</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                        <i data-lucide="graduation-cap" class="w-6 h-6 text-green-600"></i>
                    </div>
                    <div>
                        <p class="text-sm text-slate-600">Teachers</p>
                        <p class="text-2xl font-bold text-slate-900">{{ $totalTeachers ?? 0 }}</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl p-6 border border-indigo-100 shadow-sm">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 bg-indigo-100 rounded-lg flex items-center justify-center">
                        <i data-lucide="user-check" class="w-6 h-6 text-indigo-600"></i>
                    </div>
                    <div>
                        <p class="text-sm text-slate-600">Staff</p>
                        <p class="text-2xl font-bold text-slate-900">{{ $totalStaff ?? 0 }}</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl p-6 border border-amber-100 shadow-sm">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 bg-amber-100 rounded-lg flex items-center justify-center">
                        <i data-lucide="dollar-sign" class="w-6 h-6 text-amber-600"></i>
                    </div>
                    <div>
                        <p class="text-sm text-slate-600">Monthly Payroll</p>
                        <p class="text-2xl font-bold text-slate-900">{{ money_format_app($totalPayroll ?? 0) }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter and Search Section -->
        <div class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm mb-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="md:col-span-1">
                    <input type="text" id="searchEmployee" placeholder="Search by name or ID..." class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-colors text-sm">
                </div>
                <div>
                    <select id="filterType" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-colors text-sm">
                        <option value="">All Types</option>
                        <option value="teacher">Teachers</option>
                        <option value="staff">Staff</option>
                        <option value="admin">Administrative</option>
                    </select>
                </div>
                <div>
                    <select id="filterStatus" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-colors text-sm">
                        <option value="">All Status</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div>
                    <button onclick="resetFilters()" class="w-full inline-flex items-center justify-center px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium rounded-lg transition-colors duration-150 text-sm">
                        <i data-lucide="refresh-cw" class="w-4 h-4 mr-2"></i>
                        Reset
                    </button>
                </div>
            </div>
        </div>

        <!-- Payroll Table -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center gap-2">
                <span class="w-1 h-6 bg-indigo-600 rounded"></span>
                <h5 class="text-lg font-semibold text-slate-900">Employee Payroll Records</h5>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200" id="payrollTable">
                    <thead class="bg-indigo-50 border-b border-indigo-100">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-indigo-900 uppercase tracking-wider">Employee ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-indigo-900 uppercase tracking-wider">Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-indigo-900 uppercase tracking-wider">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-indigo-900 uppercase tracking-wider">Position</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-indigo-900 uppercase tracking-wider">Gross Salary</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-indigo-900 uppercase tracking-wider">Allowances</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-indigo-900 uppercase tracking-wider">Deductions</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-indigo-900 uppercase tracking-wider">Taxable Salary</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-indigo-900 uppercase tracking-wider">Payment</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-indigo-900 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-indigo-900 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-slate-100">
                        @forelse($employees ?? [] as $employee)
                        <tr id="employeeRow{{ $employee->id }}" class="hover:bg-indigo-50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-slate-900">{{ $employee->employee_id }}</td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-10 w-10">
                                        <div class="h-10 w-10 rounded-full bg-indigo-100 flex items-center justify-center">
                                            <span class="text-indigo-600 font-semibold text-sm">{{ strtoupper(substr($employee->name, 0, 1)) }}</span>
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-slate-900">{{ $employee->name }}</div>
                                        <div class="text-sm text-slate-500">{{ $employee->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $employee->type === 'teacher' ? 'bg-green-100 text-green-800' : 'bg-indigo-100 text-indigo-800' }}">
                                    {{ ucfirst($employee->type) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">{{ $employee->position }}</td>

                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">Tsh {{ number_format($employee->base_salary, 2) }}</td>

                            <td class="px-6 py-4 whitespace-nowrap text-sm text-green-600">Tsh {{ number_format($employee->allowances ?? 0, 2) }}</td>

                            <td class="px-6 py-4 whitespace-nowrap text-sm text-red-600">Tsh {{ number_format($employee->deductions ?? 0, 2) }}</td>

                            <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-slate-900">{{ money_format_app($employee->net_salary) }}</td>

                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600">
                                @if($employee->payment_method === 'bank')
                                <i data-lucide="landmark" class="w-4 h-4 inline mr-1"></i>Bank
                                @else
                                <i data-lucide="banknote" class="w-4 h-4 inline mr-1"></i>Cash
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($employee->status === 'active')
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Active</span>
                                @else
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-slate-100 text-slate-700">Inactive</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                <button id="viewEmployeeBtn{{ $employee->id }}" onclick="viewEmployee({{ $employee->id }})" class="text-indigo-600 hover:text-indigo-900 mx-1" title="View">
                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                </button>

                                <button
                                    type="button"
                                    onclick="openTemporaryChangeModal('{{ $employee->id }}', '{{ addslashes($employee->name) }}')"
                                    class="text-indigo-600 hover:text-indigo-900 mx-1"
                                    title="Add Temporary Adjustment">
                                    <i data-lucide="calendar-plus" class="w-4 h-4"></i>
                                </button>

                                <!--add form with method post and action to the route for deleting an employee record, the form should be hidden and should be submitted when the delete button is clicked-->
                                <form id="deleteEmployeeForm{{ $employee->id }}" method="POST" action="{{ route('accounting.payrollSettings.delete', $employee->id ? $employee->id : null ) }}" class="hidden">
                                    @csrf
                                    @method('DELETE')
                                </form>
                                <button
                                    onclick="editEmployee(this)"
                                    data-payroll-id="{{ $employee->id }}"
                                    data-employee-id="{{ $employee->id }}"
                                    data-employee-code="{{ $employee->employee_id }}"
                                    data-employee-name="{{ $employee->name }}"
                                    data-employee-email="{{ $employee->email }}"
                                    data-employee-type="{{ $employee->type }}"
                                    data-employee-position="{{ $employee->position }}"
                                    data-base-salary="{{ $employee->base_salary }}"
                                    data-payment-method="{{ $employee->payment_method }}"
                                    data-status="{{ $employee->status }}"
                                    data-housing-allowance="{{ $employee->allowances_data['housing_allowance'] ?? 0 }}"
                                    data-transport-allowance="{{ $employee->allowances_data['transport_allowance'] ?? 0 }}"
                                    data-meal-allowance="{{ $employee->allowances_data['meal_allowance'] ?? 0 }}"
                                    data-medical-allowance="{{ $employee->allowances_data['medical_allowance'] ?? 0 }}"
                                    data-extra-time-allowance="{{ $employee->allowances_data['extra_time'] ?? 0 }}"
                                    data-other-allowance="{{ $employee->allowances_data['other_allowances'] ?? 0 }}"
                                    data-tax-deduction="{{ $employee->deductions_data['PAYE'] ?? 0 }}"
                                    data-insurance-deduction="{{ $employee->deductions_data['NHIF_contribution'] ?? 0 }}"
                                    data-provident-fund="{{ $employee->deductions_data['NSSF_contribution'] ?? 0 }}"
                                    data-loan-deduction="{{ $employee->deductions_data['loan_deductions'] ?? 0 }}"
                                    data-other-deduction="{{ $employee->deductions_data['other_deductions'] ?? 0 }}"
                                    data-heslb-deduction="{{ $employee->deductions_data['heslb_deduction'] ?? 0 }}"
                                    class="text-amber-600 hover:text-amber-900 mx-1"
                                    title="Edit">
                                    <i data-lucide="edit" class="w-4 h-4"></i>
                                </button>

                                <button onclick="deleteEmployee(this)" data-employee-id="{{ $employee->id }}" data-employee-name="{{ $employee->name }}" class="text-red-600 hover:text-red-900 mx-1" title="Delete">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </td>
                        </tr>
                        <tr id="employeeDetailsRow{{ $employee->id }}" class="hidden bg-indigo-50/40 border-b border-indigo-100">
                            <td colspan="11" class="px-6 py-4">
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div class="rounded-lg border border-slate-200 bg-white p-4">
                                        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-2">Allowances Breakdown</p>
                                        <div class="space-y-1 text-sm text-slate-700">
                                            <p>Housing: <span class="font-medium">Tsh {{ number_format($employee->allowances_data['housing_allowance'] ?? 0, 2) }}</span></p>
                                            <p>Transport: <span class="font-medium">Tsh {{ number_format($employee->allowances_data['transport_allowance'] ?? 0, 2) }}</span></p>
                                            <p>Meal: <span class="font-medium">Tsh {{ number_format($employee->allowances_data['meal_allowance'] ?? 0, 2) }}</span></p>
                                            <p>Medical: <span class="font-medium">Tsh {{ number_format($employee->allowances_data['medical_allowance'] ?? 0, 2) }}</span></p>
                                            <p>Extra Time: <span class="font-medium">Tsh {{ number_format($employee->allowances_data['extra_time'] ?? 0, 2) }}</span></p>
                                            <p>Other: <span class="font-medium">Tsh {{ number_format($employee->allowances_data['other_allowances'] ?? 0, 2) }}</span></p>
                                        </div>
                                    </div>
                                    <div class="rounded-lg border border-slate-200 bg-white p-4">
                                        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-2">Deductions Breakdown</p>
                                        <div class="space-y-1 text-sm text-slate-700">
                                            <p>PAYE: <span class="font-medium">Tsh {{ number_format($employee->deductions_data['PAYE'] ?? 0, 2) }}</span></p>
                                            <p>NHIF: <span class="font-medium">Tsh {{ number_format($employee->deductions_data['NHIF_contribution'] ?? 0, 2) }}</span></p>
                                            <p>NSSF: <span class="font-medium">Tsh {{ number_format($employee->deductions_data['NSSF_contribution'] ?? 0, 2) }}</span></p>
                                            <p>Loan: <span class="font-medium">Tsh {{ number_format($employee->deductions_data['loan_deductions'] ?? 0, 2) }}</span></p>
                                            <p>Other: <span class="font-medium">Tsh {{ number_format($employee->deductions_data['other_deductions'] ?? 0, 2) }}</span></p>
                                            <p>HESLB: <span class="font-medium">Tsh {{ number_format($employee->deductions_data['heslb_deduction'] ?? 0, 2) }}</span></p>
                                        </div>
                                    </div>
                                    <div class="rounded-lg border border-slate-200 bg-white p-4">
                                        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-2">Payroll Snapshot</p>
                                        <div class="space-y-1 text-sm text-slate-700">
                                            <p>Employee: <span class="font-medium">{{ $employee->name }}</span></p>
                                            <p>Type: <span class="font-medium">{{ ucfirst($employee->type) }}</span></p>
                                            <p>Position: <span class="font-medium">{{ $employee->position }}</span></p>
                                            <p>Payment Method: <span class="font-medium">{{ ucfirst($employee->payment_method) }}</span></p>
                                            <p>Gross Salary: <span class="font-medium">Tsh {{ number_format($employee->base_salary, 2) }}</span></p>
                                            <p>Taxable Salary: <span class="font-medium">Tsh {{ number_format($employee->net_salary, 2) }}</span></p>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="11" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center justify-center">
                                    <i data-lucide="users" class="w-16 h-16 text-slate-300 mb-4"></i>
                                    <p class="text-slate-500 text-sm">No payroll records found. Click "Add New Employee" to get started.</p>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if(isset($employees) && $employees->hasPages())
            <div class="px-6 py-4 border-t border-slate-200">
                {{ $employees->links() }}
            </div>
            @endif
        </div>

        </div>
    </main>

    <!-- Add/Edit Payroll Modal -->
    <div id="payrollModal" class="hidden fixed inset-0 bg-black/50 z-[9999] flex items-center justify-center p-4" style="margin-left: 280px !important; left: 0;">
        <div class="w-full max-w-3xl max-h-[95vh] bg-white shadow-2xl rounded-xl flex flex-col overflow-hidden">
            <div class="flex justify-between items-center px-6 py-4 border-b border-indigo-100 bg-indigo-50 flex-shrink-0">
                <h3 class="text-xl font-bold text-slate-900" id="modalTitle">
                    <i data-lucide="user-plus" class="w-5 h-5 inline mr-2"></i>
                    Add New Employee to Payroll
                </h3>
                <button onclick="closeModal()" type="button" class="text-slate-400 hover:text-slate-600 hover:bg-slate-100 p-2 rounded-lg transition-colors flex-shrink-0">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            
            <form id="payrollForm" method="POST" action="{{ route('accounting.payrollSettings.save') }}" class="flex flex-col h-full overflow-hidden">
                @csrf
                <input type="hidden" id="payrollConfigId" name="payroll_config_id" value="">
                <input type="hidden" id="formMethod" name="_method" value="">
                <input type="hidden" id="taxable_income" name="taxable_income" value="{{ old('taxable_income', 0) }}">
                <div class="flex-1 overflow-y-auto px-6 py-5">
                    
                    <!-- Teacher Search Section -->
                    <div class="mb-8 pb-6 border-b-2 border-slate-200">
                        <h6 class="text-indigo-600 font-bold text-base mb-4">
                            <i data-lucide="search" class="w-4 h-4 inline mr-2"></i>
                            Find Teacher or Staff Member
                        </h6>
                        <div class="space-y-3">
                            <div>
                                <label for="teacher_select" class="block text-sm font-semibold text-slate-700 mb-2">Select by Name or ID</label>
                                <select id="teacher_select" name="teacher_select" class="w-full px-3 py-2.5 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
                                    <option value="">Select a teacher...</option>
                                    @forelse($teachers ?? [] as $teacher)
                                        <option 
                                            value="{{ $teacher->id }}" 
                                            data-name="{{ $teacher->fname }} {{ $teacher->lname }}" 
                                            data-idnumber="{{ $teacher->id ?? ($teacher->id_number ?? '') }}" 
                                            data-position="{{ $teacher->position ?? '' }}">
                                            {{ $teacher->fname }} {{ $teacher->lname }}
                                            @if(!empty($teacher->employee_id ?? ($teacher->id ?? ''))) ({{ $teacher->employee_id ?? $teacher->id }}) @endif
                                        </option>
                                    @empty
                                        <option value="" disabled>No teachers available</option>
                                    @endforelse
                                </select>
                                <p class="mt-1 text-xs text-slate-500">This list will be populated by Laravel.</p>
                            </div>
                            
                            <!-- Selected Teacher Info (Hidden by default) -->
                            <div id="selectedTeacherInfo" class="hidden p-4 bg-indigo-50 border border-indigo-200 rounded-lg">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <p class="text-sm text-slate-600 mb-1">Selected Teacher:</p>
                                        <p id="selectedTeacherName" class="text-lg font-bold text-indigo-600"></p>
                                        <p id="selectedTeacherId" class="text-sm text-slate-500 mt-1"></p>
                                        <p id="selectedTeacherPosition" class="text-sm text-slate-500"></p>
                                    </div>
                                    <button type="button" onclick="clearSelectedTeacher()" class="text-indigo-600 hover:text-indigo-700 p-1 hover:bg-indigo-100 rounded">
                                        <i data-lucide="x" class="w-4 h-4"></i>
                                    </button>
                                </div>
                                <input type="hidden" id="selected_teacher_id" name="teacher_id">
                            </div>
                            
                            <!-- Toggle for New Employee -->
                            <div class="flex items-center gap-2 pt-2">
                                <input type="hidden" name="create_new_employee" value="0">
                                <input type="checkbox" id="createNewEmployee" name="create_new_employee" value="1" {{ old('create_new_employee') ? 'checked' : '' }} class="w-4 h-4 text-indigo-600 rounded focus:ring-2 focus:ring-indigo-500 cursor-pointer">
                                <label for="createNewEmployee" class="text-sm font-medium text-slate-700 cursor-pointer">
                                    Create new employee record (if not found above)
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Personal Information (Hidden by default, shown when creating new or toggle is checked) -->
                    <div id="personalInfoSection" class="mb-8 hidden">
                        <h6 class="text-indigo-600 font-bold text-base mb-4 pb-2 border-b-2 border-indigo-200">
                            <i data-lucide="user" class="w-4 h-4 inline mr-2"></i>
                            Personal Information
                        </h6>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="employee_id" class="block text-sm font-semibold text-slate-700 mb-2">Employee ID</label>
                                <input type="text" id="employee_id" name="employee_id" readonly placeholder="Auto-generated when saving" class="w-full px-3 py-2.5 border border-slate-300 rounded-lg bg-slate-50 text-slate-600 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm cursor-not-allowed">
                                <p class="mt-1 text-xs text-slate-500">This ID is generated automatically by the system.</p>
                            </div>
                            <div>
                                <label for="name" class="block text-sm font-semibold text-slate-700 mb-2">Full Name <span class="text-red-600">*</span></label>
                                <input type="text" id="name" name="name" value="{{ old('name') }}" class="w-full px-3 py-2.5 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
                            </div>
                            <div>
                                <label for="email" class="block text-sm font-semibold text-slate-700 mb-2">Email Address</label>
                                <input type="email" id="email" name="email" value="{{ old('email') }}" class="w-full px-3 py-2.5 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
                                <p class="mt-1 text-xs text-slate-500">Optional</p>
                            </div>
                            <div>
                                <label for="phone" class="block text-sm font-semibold text-slate-700 mb-2">Phone Number <span class="text-red-600">*</span></label>
                                <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" class="w-full px-3 py-2.5 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
                            </div>
                            <div>
                                <label for="type" class="block text-sm font-semibold text-slate-700 mb-2">Employee Type <span class="text-red-600">*</span></label>
                                <select id="type" name="type" class="w-full px-3 py-2.5 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
                                    <option value="">Select Type</option>
                                    <option value="teacher" {{ old('type') === 'teacher' ? 'selected' : '' }}>Teacher</option>
                                    <option value="staff" {{ old('type') === 'staff' ? 'selected' : '' }}>Staff</option>
                                    <option value="admin" {{ old('type') === 'admin' ? 'selected' : '' }}>Administrative</option>
                                </select>
                            </div>
                            <div>
                                <label for="position" class="block text-sm font-semibold text-slate-700 mb-2">Position/Designation <span class="text-red-600">*</span></label>
                                <input type="text" id="position" name="position" placeholder="e.g., Mathematics Teacher" value="{{ old('position') }}" class="w-full px-3 py-2.5 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
                            </div>
                        </div>
                    </div>

                    <!-- Salary Information -->
                    <div class="mb-8">
                        <h6 class="text-indigo-600 font-bold text-base mb-4 pb-2 border-b-2 border-indigo-200">
                            <i data-lucide="dollar-sign" class="w-4 h-4 inline mr-2"></i>
                            Salary Information
                        </h6>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="base_salary" class="block text-sm font-medium text-slate-700 mb-1">Base Salary <span class="text-red-600">*</span></label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-500">$</span>
                                    <input type="number" id="base_salary" name="base_salary" step="0.01" min="0" required value="{{ old('base_salary') }}" class="w-full pl-8 pr-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Allowances -->
                    <div class="mb-6">
                        <h6 class="text-indigo-700 font-semibold mb-4 pb-2 border-b border-slate-200">
                            <i data-lucide="plus-circle" class="w-4 h-4 inline mr-2"></i>
                            Allowances
                        </h6>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label for="housing_allowance" class="block text-sm font-medium text-slate-700 mb-1">Housing Allowance</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-500">$</span>
                                    <input type="number" id="housing_allowance" name="housing_allowance" step="0.01" min="0" value="{{ old('housing_allowance', '0') }}" class="w-full pl-8 pr-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
                                </div>
                            </div>
                            <div>
                                <label for="transport_allowance" class="block text-sm font-medium text-slate-700 mb-1">Transport Allowance</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-500">$</span>
                                    <input type="number" id="transport_allowance" name="transport_allowance" step="0.01" min="0" value="{{ old('transport_allowance', '0') }}" class="w-full pl-8 pr-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
                                </div>
                            </div>
                            <div>
                                <label for="meal_allowance" class="block text-sm font-medium text-slate-700 mb-1">Meal Allowance</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-500">$</span>
                                    <input type="number" id="meal_allowance" name="meal_allowance" step="0.01" min="0" value="{{ old('meal_allowance', '0') }}" class="w-full pl-8 pr-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
                                </div>
                            </div>
                            <div>
                                <label for="medical_allowance" class="block text-sm font-medium text-slate-700 mb-1">Medical Allowance</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-500">$</span>
                                    <input type="number" id="medical_allowance" name="medical_allowance" step="0.01" min="0" value="{{ old('medical_allowance', '0') }}" class="w-full pl-8 pr-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
                                </div>
                            </div>
                            <div>
                                <label for="extra_time_allowance" class="block text-sm font-medium text-slate-700 mb-1">Extra Time Allowance</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-500">$</span>
                                    <input type="number" id="extra_time_allowance" name="extra_time_allowance" step="0.01" min="0" value="{{ old('extra_time_allowance', '0') }}" class="w-full pl-8 pr-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
                                </div>
                            </div>
                            <div>
                                <label for="other_allowance" class="block text-sm font-medium text-slate-700 mb-1">Other Allowances</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-500">$</span>
                                    <input type="number" id="other_allowance" name="other_allowance" step="0.01" min="0" value="{{ old('other_allowance', '0') }}" class="w-full pl-8 pr-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Deductions -->
                    <div class="mb-6">
                        <h6 class="text-indigo-700 font-semibold mb-4 pb-2 border-b border-slate-200">
                            <i data-lucide="minus-circle" class="w-4 h-4 inline mr-2"></i>
                            Deductions
                        </h6>
                        <div class="mb-4 flex flex-wrap items-center gap-4 sm:gap-6">
                            <!-- Toggle for HESLB Loan Deduction -->
                            <div class="flex items-center gap-2 px-3 py-2 rounded-lg bg-slate-50 border border-slate-200">
                                <input type="hidden" name="heslb_loan" value="0">
                                <input type="checkbox" id="heslb_loan" name="heslb_loan" value="1" {{ old('heslb_loan') ? 'checked' : '' }} class="w-4 h-4 text-indigo-600 rounded focus:ring-2 focus:ring-indigo-500 cursor-pointer">
                                <label for="heslb_loan" class="text-sm font-medium text-slate-700 cursor-pointer">HESLB loan</label>
                            </div>

                            <!--toogle for Health Insurance Deductions -->
                            <div class="flex items-center gap-2 px-3 py-2 rounded-lg bg-slate-50 border border-slate-200">
                                <input type="hidden" name="health_insurance" value="0">
                                <input type="checkbox" id="health_insurance" name="health_insurance" value="1" {{ old('health_insurance') ? 'checked' : '' }} class="w-4 h-4 text-indigo-600 rounded focus:ring-2 focus:ring-indigo-500 cursor-pointer">
                                <label for="health_insurance" class="text-sm font-medium text-slate-700 cursor-pointer">Health Insurance Deduction</label>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label for="tax_deduction" class="block text-sm font-medium text-slate-700 mb-1">Payee Tax</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-500">$</span>
                                    <input type="number" id="tax_deduction" name="tax_deduction" step="0.01" min="0" value="{{ old('tax_deduction', '0') }}" class="w-full pl-8 pr-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
                                </div>
                            </div>
                            <div>
                                <label for="insurance_deduction" class="block text-sm font-medium text-slate-700 mb-1">Health Insurance</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-500">$</span>
                                    <input type="number" id="insurance_deduction" name="insurance_deduction" step="0.01" min="0" value="{{ old('insurance_deduction', '0.00') }}" readonly class="w-full pl-8 pr-3 py-2 border border-slate-300 rounded-lg bg-slate-50 text-slate-700 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
                                </div>
                            </div>
                            <div>
                                <label for="provident_fund" class="block text-sm font-medium text-slate-700 mb-1">Provident Fund</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-500">$</span>
                                    <input type="number" id="provident_fund" name="provident_fund" step="0.01" min="0" value="{{ old('provident_fund', '0') }}" class="w-full pl-8 pr-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
                                </div>
                            </div>
                            <div>
                                <label for="loan_deduction" class="block text-sm font-medium text-slate-700 mb-1">Loan Deduction</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-500">$</span>
                                    <input type="number" id="loan_deduction" name="loan_deduction" step="0.01" min="0" value="{{ old('loan_deduction', '0') }}" class="w-full pl-8 pr-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
                                </div>
                            </div>
                            <div>
                                <label for="other_deduction" class="block text-sm font-medium text-slate-700 mb-1">Other Deductions</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-500">$</span>
                                    <input type="number" id="other_deduction" name="other_deduction" step="0.01" min="0" value="{{ old('other_deduction', '0') }}" class="w-full pl-8 pr-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
                                </div>
                            </div>
                            <div>
                                <label for="heslb_deduction" class="block text-sm font-medium text-slate-700 mb-1">HESLB Deduction Amount</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-500">$</span>
                                    <input type="number" id="heslb_deduction" name="heslb_deduction" step="0.01" min="0" value="{{ old('heslb_deduction', '0.00') }}" readonly class="w-full pl-8 pr-3 py-2 border border-slate-300 rounded-lg bg-slate-50 text-slate-700 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
                                </div>
                            </div>
                        </div>  
                    </div>

                    <!-- PAYE Calculator (Livewire) -->
                    <div class="mb-6">
                        @livewire('payee-calculator')
                    </div>

                    <!-- Payment Information -->
                    <div class="mb-6">
                        <h6 class="text-indigo-700 font-semibold mb-4 pb-2 border-b border-slate-200">
                            <i data-lucide="landmark" class="w-4 h-4 inline mr-2"></i>
                            Payment Information
                        </h6>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="md:col-span-2">
                                <label for="payment_method" class="block text-sm font-medium text-slate-700 mb-1">Payment Method <span class="text-red-600">*</span></label>
                                <select id="payment_method" name="payment_method" required class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
                                    <option value="">Select Method</option>
                                    <option value="bank" {{ old('payment_method') === 'bank' ? 'selected' : '' }}>Bank Transfer</option>
                                    <option value="cash" {{ old('payment_method') === 'cash' ? 'selected' : '' }}>Cash</option>
                                    <option value="check" {{ old('payment_method') === 'check' ? 'selected' : '' }}>Check</option>
                                </select>
                            </div>
                            <div id="bankDetailsSection" class="md:col-span-2 hidden">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label for="bank_name" class="block text-sm font-medium text-slate-700 mb-1">Bank Name</label>
                                        <input type="text" id="bank_name" name="bank_name" value="{{ old('bank_name') }}" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
                                    </div>
                                    <div>
                                        <label for="account_number" class="block text-sm font-medium text-slate-700 mb-1">Account Number</label>
                                        <input type="text" id="account_number" name="account_number" value="{{ old('account_number') }}" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
                                    </div>
                                    <div>
                                        <label for="account_name" class="block text-sm font-medium text-slate-700 mb-1">Account Holder Name</label>
                                        <input type="text" id="account_name" name="account_name" value="{{ old('account_name') }}" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
                                    </div>
                                    <div>
                                        <label for="ifsc_code" class="block text-sm font-medium text-slate-700 mb-1">IFSC/Routing Code</label>
                                        <input type="text" id="ifsc_code" name="ifsc_code" value="{{ old('ifsc_code') }}" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
                                    </div>
                                    <div class="md:col-span-2">
                                        <label for="branch_name" class="block text-sm font-medium text-slate-700 mb-1">Branch Name</label>
                                        <input type="text" id="branch_name" name="branch_name" value="{{ old('branch_name') }}" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Additional Information -->
                    <div class="mb-6">
                        <h6 class="text-indigo-700 font-semibold mb-4 pb-2 border-b border-slate-200">
                            <i data-lucide="info" class="w-4 h-4 inline mr-2"></i>
                            Additional Information
                        </h6>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="status" class="block text-sm font-medium text-slate-700 mb-1">Employment Status <span class="text-red-600">*</span></label>
                                <select id="status" name="status" required class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
                                    <option value="active" {{ old('status') === 'active' ? 'selected' : '' }}>Active</option>
                                    <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                                    <option value="on_leave" {{ old('status') === 'on_leave' ? 'selected' : '' }}>On Leave</option>
                                </select>
                            </div>
                            <div>
                                <label for="contract_type" class="block text-sm font-medium text-slate-700 mb-1">Contract Type</label>
                                <select id="contract_type" name="contract_type" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
                                    <option value="permanent" {{ old('contract_type') === 'permanent' ? 'selected' : '' }}>Permanent</option>
                                    <option value="temporary" {{ old('contract_type') === 'temporary' ? 'selected' : '' }}>Temporary</option>
                                    <option value="contract" {{ old('contract_type') === 'contract' ? 'selected' : '' }}>Contract</option>
                                </select>
                            </div>
                            <div class="md:col-span-2">
                                <label for="notes" class="block text-sm font-medium text-slate-700 mb-1">Notes/Remarks</label>
                                <textarea id="notes" name="notes" rows="3" placeholder="Any additional information..." class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">{{ old('notes') }}</textarea>
                            </div>
                        </div>
                    </div>

                </div>

                <div class="flex flex-col sm:flex-row justify-end gap-3 px-6 py-4 border-t border-slate-200 bg-slate-50 flex-shrink-0">
                    <button type="button" id="payrollCancelBtn" onclick="handlePayrollCancel()" class="px-5 py-2.5 text-slate-700 bg-white border border-slate-300 font-semibold rounded-lg transition-colors text-sm hover:bg-red-300 hover:border-red-400 disabled:opacity-50 disabled:cursor-not-allowed">
                        <i id="payrollCancelIcon" data-lucide="x" class="w-4 h-4 inline mr-2"></i>
                        <i id="payrollCancelLoader" data-lucide="loader" class="w-4 h-4 inline mr-2 hidden animate-spin"></i>
                        Cancel
                    </button>
                    <button type="submit" id="submitBtn" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-lg transition-colors shadow-md text-sm disabled:opacity-50 disabled:cursor-not-allowed">
                        <i id="submitIcon" data-lucide="save" class="w-4 h-4 inline mr-2"></i>
                        <i id="submitLoader" data-lucide="loader" class="w-4 h-4 inline mr-2 hidden animate-spin"></i>
                        <span id="submitText">Save Employee</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Temporary Payroll Change Modal -->
    <div id="temporaryChangeModal" class="hidden fixed inset-0 bg-black/50 z-[10000] flex items-center justify-center p-4" style="margin-left: 280px !important; left: 0;" onclick="if(event.target === this) closeTemporaryChangeModal()">
        <div class="w-full max-w-2xl bg-white rounded-xl shadow-2xl border border-slate-200 overflow-hidden">
            <div class="flex justify-between items-center px-6 py-4 border-b border-indigo-100 bg-indigo-50">
                <h3 class="text-lg font-bold text-slate-900">
                    <i data-lucide="sliders-horizontal" class="w-5 h-5 inline mr-2"></i>
                    Add Temporary Payroll Adjustment
                </h3>
                <button type="button" onclick="closeTemporaryChangeModal()" class="text-slate-400 hover:text-slate-600 hover:bg-slate-100 p-2 rounded-lg transition-colors">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form id="temporaryChangeForm" method="POST" action="{{ route('accounting.payrollChanges.storeTemporary') }}" class="px-6 py-5 space-y-4">
                @csrf

                <div>
                    <label for="temporary_payroll_configuration_id" class="block text-sm font-semibold text-slate-700 mb-2">Employee Payroll Record <span class="text-red-600">*</span></label>
                    <select id="temporary_payroll_configuration_id" name="payroll_configuration_id" required class="w-full px-3 py-2.5 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
                        <option value="">Select employee payroll record...</option>
                        @foreach($employees ?? [] as $employee)
                            <option value="{{ $employee->id }}">{{ $employee->name }} ({{ $employee->employee_id }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="temporary_adjustment_type" class="block text-sm font-semibold text-slate-700 mb-2">Adjustment Type <span class="text-red-600">*</span></label>
                        <select id="temporary_adjustment_type" name="adjustment_type" required class="w-full px-3 py-2.5 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
                            <option value="manual_deduction">Temporary Deduction</option>
                            <option value="manual_allowance">Temporary Allowance</option>
                        </select>
                    </div>
                    <div>
                        <label for="temporary_manual_amount" class="block text-sm font-semibold text-slate-700 mb-2">Amount <span class="text-red-600">*</span></label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-500">$</span>
                            <input type="number" id="temporary_manual_amount" name="manual_amount" step="0.01" min="0.01" required class="w-full pl-8 pr-3 py-2.5 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm" placeholder="0.00">
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="temporary_start_date" class="block text-sm font-semibold text-slate-700 mb-2">Start Date <span class="text-red-600">*</span></label>
                        <input type="date" id="temporary_start_date" name="start_date" required class="w-full px-3 py-2.5 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
                    </div>
                    <div>
                        <label for="temporary_end_date" class="block text-sm font-semibold text-slate-700 mb-2">End Date</label>
                        <input type="date" id="temporary_end_date" name="end_date" class="w-full px-3 py-2.5 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
                    </div>
                </div>

                <div>
                    <label for="temporary_status" class="block text-sm font-semibold text-slate-700 mb-2">Status <span class="text-red-600">*</span></label>
                    <select id="temporary_status" name="status" required class="w-full px-3 py-2.5 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm">
                        <option value="active">Active (apply now)</option>
                        <option value="scheduled">Scheduled (apply by dates)</option>
                    </select>
                </div>

                <div>
                    <label for="temporary_notes" class="block text-sm font-semibold text-slate-700 mb-2">Notes</label>
                    <textarea id="temporary_notes" name="notes" rows="3" class="w-full px-3 py-2.5 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-sm" placeholder="e.g. Temporary transport allowance for April and May"></textarea>
                </div>

                <div class="flex justify-end gap-3 pt-2 border-t border-slate-200">
                    <button type="button" id="temporaryCancelBtn" onclick="handleTemporaryCancel()" class="px-4 py-2 text-sm font-medium text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-100 transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                        <i id="temporaryCancelIcon" data-lucide="x" class="w-4 h-4 inline mr-2"></i>
                        <i id="temporaryCancelLoader" data-lucide="loader" class="w-4 h-4 inline mr-2 hidden animate-spin"></i>
                        Cancel
                    </button>
                    <button type="submit" id="temporarySubmitBtn" class="px-4 py-2 text-sm font-semibold text-white bg-indigo-600 border border-indigo-600 rounded-lg hover:bg-indigo-700 hover:border-indigo-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                        <i id="temporarySubmitIcon" data-lucide="save" class="w-4 h-4 inline mr-2"></i>
                        <i id="temporarySubmitLoader" data-lucide="loader" class="w-4 h-4 inline mr-2 hidden animate-spin"></i>
                        <span id="temporarySubmitText">Save Temporary Change</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteConfirmModal" class="hidden fixed inset-0 bg-black/50 z-[10000] flex items-center justify-center p-4" onclick="if(event.target === this) closeDeleteModal()">
        <div class="w-full max-w-md bg-white rounded-xl shadow-2xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 bg-red-50">
                <h4 class="text-lg font-bold text-slate-900 flex items-center">
                    <i data-lucide="alert-triangle" class="w-5 h-5 mr-2 text-red-600"></i>
                    Confirm Delete
                </h4>
            </div>
            <div class="px-5 py-4">
                <p class="text-sm text-slate-700">Are you sure you want to delete <span id="deleteEmployeeName" class="font-semibold"></span> from payroll?</p>
                <p class="text-xs text-slate-500 mt-2">This action cannot be undone.</p>
            </div>
            <div class="px-5 py-4 bg-slate-50 border-t border-slate-200 flex justify-end gap-3">
                <button type="button" onclick="closeDeleteModal()" class="px-4 py-2 text-sm font-medium text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-100 transition-colors">
                    Cancel
                </button>
                <button type="button" id="deleteBtn" onclick="confirmDeleteEmployee()" class="px-4 py-2 text-sm font-semibold text-white bg-red-600 border border-red-600 rounded-lg hover:bg-red-700 hover:border-red-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                    <i id="deleteIcon" data-lucide="trash-2" class="w-4 h-4 inline mr-2"></i>
                    <i id="deleteLoader" data-lucide="loader" class="w-4 h-4 inline mr-2 hidden animate-spin"></i>
                    <span id="deleteText">Delete</span>
                </button>
            </div>
        </div>
    </div>

    <script>
        // Utility: Initialize Lucide icons
        function initLucideIcons() {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }

        // Utility: Get element value or fallback
        function getNumericValue(elementId) {
            return parseFloat(document.getElementById(elementId)?.value) || 0;
        }

        // Modal mode tracking
        let isEditMode = false;

        // Modal functions
        function openAddModal() {
            isEditMode = false;
            const payrollModal = document.getElementById('payrollModal');
            const payrollForm = document.getElementById('payrollForm');
            
            payrollModal.classList.remove('hidden');
            payrollForm.reset();
            payrollForm.method = 'POST';
            payrollForm.action = '{{ route("accounting.payrollSettings.save") }}';
            
            document.getElementById('payrollConfigId').value = '';
            document.getElementById('formMethod').value = '';
            document.getElementById('modalTitle').innerHTML = '<i data-lucide="user-plus" class="w-5 h-5 inline mr-2"></i>Add New Employee to Payroll';
            document.getElementById('personalInfoSection').classList.add('hidden');
            document.getElementById('selectedTeacherInfo').classList.add('hidden');
            document.getElementById('bankDetailsSection').classList.add('hidden');

            const heslbDeductionField = document.getElementById('heslb_deduction');
            if (heslbDeductionField) {
                heslbDeductionField.value = '0.00';
            }
            
            const insuranceDeductionField = document.getElementById('insurance_deduction');
            if (insuranceDeductionField) {
                insuranceDeductionField.value = '0.00';
            }
            
            // Reset submit button state
            const submitBtn = document.getElementById('submitBtn');
            const submitIcon = document.getElementById('submitIcon');
            const submitLoader = document.getElementById('submitLoader');
            const submitText = document.getElementById('submitText');
            
            if (submitBtn && submitIcon && submitLoader && submitText) {
                submitBtn.disabled = false;
                submitIcon.classList.remove('hidden');
                submitLoader.classList.add('hidden');
                submitText.textContent = 'Save Employee';
            }
            
            calculateNetSalary();
            setTimeout(syncPayeeCalculator, 0);
            initLucideIcons();
        }

        function closeModal() {
            document.getElementById('payrollModal').classList.add('hidden');

            const cancelBtn = document.getElementById('payrollCancelBtn');
            const cancelIcon = document.getElementById('payrollCancelIcon');
            const cancelLoader = document.getElementById('payrollCancelLoader');

            if (cancelBtn && cancelIcon && cancelLoader) {
                cancelBtn.disabled = false;
                cancelIcon.classList.remove('hidden');
                cancelLoader.classList.add('hidden');
            }
        }

        function handlePayrollCancel() {
            const cancelBtn = document.getElementById('payrollCancelBtn');
            const cancelIcon = document.getElementById('payrollCancelIcon');
            const cancelLoader = document.getElementById('payrollCancelLoader');

            if (cancelBtn && cancelIcon && cancelLoader) {
                cancelBtn.disabled = true;
                cancelIcon.classList.add('hidden');
                cancelLoader.classList.remove('hidden');
            }

            setTimeout(() => {
                closeModal();
            }, 200);
        }

        function openTemporaryChangeModal(payrollConfigId = '', employeeName = '') {
            const modal = document.getElementById('temporaryChangeModal');
            const form = document.getElementById('temporaryChangeForm');
            const payrollSelect = document.getElementById('temporary_payroll_configuration_id');
            const startDateInput = document.getElementById('temporary_start_date');

            if (form) {
                form.reset();
            }

            if (payrollSelect && payrollConfigId) {
                payrollSelect.value = payrollConfigId;
            }

            if (startDateInput) {
                startDateInput.value = new Date().toISOString().split('T')[0];
            }

            modal?.classList.remove('hidden');
            initLucideIcons();
        }

        function closeTemporaryChangeModal() {
            const modal = document.getElementById('temporaryChangeModal');
            modal?.classList.add('hidden');

            const submitBtn = document.getElementById('temporarySubmitBtn');
            const submitIcon = document.getElementById('temporarySubmitIcon');
            const submitLoader = document.getElementById('temporarySubmitLoader');
            const submitText = document.getElementById('temporarySubmitText');

            if (submitBtn && submitIcon && submitLoader && submitText) {
                submitBtn.disabled = false;
                submitIcon.classList.remove('hidden');
                submitLoader.classList.add('hidden');
                submitText.textContent = 'Save Temporary Change';
            }

            const cancelBtn = document.getElementById('temporaryCancelBtn');
            const cancelIcon = document.getElementById('temporaryCancelIcon');
            const cancelLoader = document.getElementById('temporaryCancelLoader');

            if (cancelBtn && cancelIcon && cancelLoader) {
                cancelBtn.disabled = false;
                cancelIcon.classList.remove('hidden');
                cancelLoader.classList.add('hidden');
            }
        }

        function handleTemporaryCancel() {
            const cancelBtn = document.getElementById('temporaryCancelBtn');
            const cancelIcon = document.getElementById('temporaryCancelIcon');
            const cancelLoader = document.getElementById('temporaryCancelLoader');

            if (cancelBtn && cancelIcon && cancelLoader) {
                cancelBtn.disabled = true;
                cancelIcon.classList.add('hidden');
                cancelLoader.classList.remove('hidden');
            }

            setTimeout(() => {
                closeTemporaryChangeModal();
            }, 200);
        }

        // Calculate Net Salary in real-time
        function calculateNetSalary() {
            const baseSalary = parseFloat(removeCommas(document.getElementById('base_salary')?.value)) || 0;
            
            // Allowances
            const allowances = getTotalAllowances();
            
            // Deductions
            const deductions = [
                'tax_deduction', 'insurance_deduction', 'provident_fund',
                'loan_deduction', 'other_deduction'
            ].reduce((sum, id) => sum + (parseFloat(removeCommas(document.getElementById(id)?.value)) || 0), 0);

            const heslbEnabled = document.getElementById('heslb_loan')?.checked;
            const heslbAmount = heslbEnabled
                ? (parseFloat(removeCommas(document.getElementById('heslb_deduction')?.value || '0')) || 0)
                : 0;
            
            const netSalary = baseSalary + allowances - deductions - heslbAmount;
            const netSalaryDisplay = document.getElementById('netSalaryDisplay');

            if (netSalaryDisplay) {
                netSalaryDisplay.textContent = '$' + netSalary.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            }
        }

        function getTotalAllowances() {
            return [
                'housing_allowance', 'transport_allowance', 'meal_allowance',
                'medical_allowance', 'extra_time_allowance', 'other_allowance'
            ].reduce((sum, id) => sum + (parseFloat(removeCommas(document.getElementById(id)?.value || '0')) || 0), 0);
        }

        function syncPayeeCalculator() {
            if (!window.Livewire || typeof window.Livewire.dispatch !== 'function') {
                return;
            }

            const baseSalary = parseFloat(removeCommas(document.getElementById('base_salary')?.value || '0')) || 0;
            const allowances = getTotalAllowances();
            const heslbEnabled = !!document.getElementById('heslb_loan')?.checked;
            const healthInsuranceEnabled = !!document.getElementById('health_insurance')?.checked;

            window.Livewire.dispatch('update:baseSalary', { value: baseSalary });
            window.Livewire.dispatch('update:allowances', { value: allowances });
            window.Livewire.dispatch('update:heslbEnabled', { value: heslbEnabled });
            window.Livewire.dispatch('update:healthInsuranceEnabled', { value: healthInsuranceEnabled });
        }

        // Select/Clear Teacher functions
        function selectTeacher(teacherId, name, idNumber, position) {
            document.getElementById('selected_teacher_id').value = teacherId;
            document.getElementById('selectedTeacherName').textContent = name;
            document.getElementById('selectedTeacherId').textContent = `ID: ${idNumber}`;
            document.getElementById('selectedTeacherPosition').textContent = position;
            document.getElementById('selectedTeacherInfo').classList.remove('hidden');
            document.getElementById('personalInfoSection').classList.add('hidden');
            document.getElementById('createNewEmployee').checked = false;
        }

        function clearSelectedTeacher(keepCreateNewEmployeeChecked = false) {
            document.getElementById('selected_teacher_id').value = '';
            document.getElementById('selectedTeacherInfo').classList.add('hidden');
            const teacherSelect = document.getElementById('teacher_select');
            if (teacherSelect) teacherSelect.value = '';
            if (!keepCreateNewEmployeeChecked) {
                document.getElementById('createNewEmployee').checked = false;
            }
        }

        // Table filtering (search and filters combined)
        function applyTableFilters() {
            const searchValue = document.getElementById('searchEmployee')?.value.toLowerCase() || '';
            const typeFilter = document.getElementById('filterType')?.value.toLowerCase() || '';
            const statusFilter = document.getElementById('filterStatus')?.value.toLowerCase() || '';
            const tableRows = document.querySelectorAll('#payrollTable tbody tr');
            
            tableRows.forEach(row => {
                if (row.cells.length <= 1) return;
                
                const rowText = row.textContent.toLowerCase();
                const typeCell = row.cells[2]?.textContent.toLowerCase() || '';
                const statusCell = row.cells[9]?.textContent.toLowerCase() || '';
                
                const searchMatch = !searchValue || rowText.includes(searchValue);
                const typeMatch = !typeFilter || typeCell.includes(typeFilter);
                const statusMatch = !statusFilter || statusCell.includes(statusFilter);
                
                row.style.display = (searchMatch && typeMatch && statusMatch) ? '' : 'none';
            });
        }

        function resetFilters() {
            document.getElementById('searchEmployee').value = '';
            document.getElementById('filterType').value = '';
            document.getElementById('filterStatus').value = '';
            applyTableFilters();
        }

        // Placeholder functions for backend (Laravel will handle)
        function viewEmployee(id) {
            const detailRow = document.getElementById(`employeeDetailsRow${id}`);
            const triggerBtn = document.getElementById(`viewEmployeeBtn${id}`);

            if (!detailRow) {
                return;
            }

            const isCurrentlyHidden = detailRow.classList.contains('hidden');

            document.querySelectorAll('[id^="employeeDetailsRow"]').forEach(row => {
                row.classList.add('hidden');
            });

            document.querySelectorAll('[id^="viewEmployeeBtn"]').forEach(button => {
                button.classList.remove('text-indigo-900');
                button.classList.add('text-indigo-600');
            });

            if (isCurrentlyHidden) {
                detailRow.classList.remove('hidden');
                if (triggerBtn) {
                    triggerBtn.classList.remove('text-indigo-600');
                    triggerBtn.classList.add('text-indigo-900');
                }
            }
        }

        function editEmployee(buttonElement) {
            const data = buttonElement?.dataset || {};
            isEditMode = true;

            const payrollConfigId = data.payrollId;
            const payrollModal = document.getElementById('payrollModal');
            const payrollForm = document.getElementById('payrollForm');
            const modalTitle = document.getElementById('modalTitle');
            const personalInfoSection = document.getElementById('personalInfoSection');
            const selectedTeacherInfo = document.getElementById('selectedTeacherInfo');
            const bankDetailsSection = document.getElementById('bankDetailsSection');
            const createNewEmployee = document.getElementById('createNewEmployee');
            const teacherSelect = document.getElementById('teacher_select');
            const selectedTeacherId = document.getElementById('selected_teacher_id');

            payrollModal?.classList.remove('hidden');
            payrollForm?.reset();

            // Set up form for edit mode (PUT request)
            if (payrollForm) {
                payrollForm.method = 'POST';
                payrollForm.action = `{{ route('accounting.payrollSettings.update', ':id') }}`.replace(':id', payrollConfigId);
            }
            const payrollConfigIdField = document.getElementById('payrollConfigId');
            if (payrollConfigIdField) {
                payrollConfigIdField.value = payrollConfigId;
            }
            const formMethodField = document.getElementById('formMethod');
            if (formMethodField) {
                formMethodField.value = 'PUT';
            }

            if (modalTitle) {
                modalTitle.innerHTML = '<i data-lucide="edit" class="w-5 h-5 inline mr-2"></i>Edit Employee Payroll';
            }

            personalInfoSection?.classList.remove('hidden');
            selectedTeacherInfo?.classList.add('hidden');

            if (createNewEmployee) {
                createNewEmployee.checked = true;
            }

            if (teacherSelect) {
                teacherSelect.value = '';
            }

            if (selectedTeacherId) {
                selectedTeacherId.value = '';
            }

            const employeeIdField = document.getElementById('employee_id');
            const nameField = document.getElementById('name');
            const emailField = document.getElementById('email');
            const typeField = document.getElementById('type');
            const positionField = document.getElementById('position');
            const baseSalaryField = document.getElementById('base_salary');
            const paymentMethodField = document.getElementById('payment_method');
            const statusField = document.getElementById('status');

            if (employeeIdField) employeeIdField.value = data.employeeCode || '';
            if (nameField) nameField.value = data.employeeName || '';
            if (emailField) emailField.value = data.employeeEmail || '';
            if (typeField) typeField.value = data.employeeType || '';
            if (positionField) positionField.value = data.employeePosition || '';
            if (baseSalaryField) baseSalaryField.value = data.baseSalary || '';
            if (paymentMethodField) paymentMethodField.value = data.paymentMethod || '';
            if (statusField) statusField.value = data.status || 'active';

            // Prefill allowances
            if (document.getElementById('housing_allowance')) document.getElementById('housing_allowance').value = data.housingAllowance || '0';
            if (document.getElementById('transport_allowance')) document.getElementById('transport_allowance').value = data.transportAllowance || '0';
            if (document.getElementById('meal_allowance')) document.getElementById('meal_allowance').value = data.mealAllowance || '0';
            if (document.getElementById('medical_allowance')) document.getElementById('medical_allowance').value = data.medicalAllowance || '0';
            if (document.getElementById('extra_time_allowance')) document.getElementById('extra_time_allowance').value = data.extraTimeAllowance || '0';
            if (document.getElementById('other_allowance')) document.getElementById('other_allowance').value = data.otherAllowance || '0';

            // Prefill deductions
            if (document.getElementById('tax_deduction')) document.getElementById('tax_deduction').value = data.taxDeduction || '0';
            if (document.getElementById('insurance_deduction')) document.getElementById('insurance_deduction').value = data.insuranceDeduction || '0';
            if (document.getElementById('provident_fund')) document.getElementById('provident_fund').value = data.providentFund || '0';
            if (document.getElementById('loan_deduction')) document.getElementById('loan_deduction').value = data.loanDeduction || '0';
            if (document.getElementById('other_deduction')) document.getElementById('other_deduction').value = data.otherDeduction || '0';
            if (document.getElementById('heslb_deduction')) document.getElementById('heslb_deduction').value = data.heslbDeduction || '0';

            bankDetailsSection?.classList.toggle('hidden', (data.paymentMethod || '') !== 'bank');

            const submitBtn = document.getElementById('submitBtn');
            const submitIcon = document.getElementById('submitIcon');
            const submitLoader = document.getElementById('submitLoader');
            const submitText = document.getElementById('submitText');

            if (submitBtn && submitIcon && submitLoader && submitText) {
                submitBtn.disabled = false;
                submitIcon.classList.remove('hidden');
                submitLoader.classList.add('hidden');
                submitText.textContent = 'Update Employee';
            }

            calculateNetSalary();
            setTimeout(syncPayeeCalculator, 0);
            initLucideIcons();
        }

        let selectedEmployeeIdToDelete = null;

        function deleteEmployee(buttonElement) {
            const employeeId = buttonElement?.dataset?.employeeId;
            const employeeName = buttonElement?.dataset?.employeeName || 'this employee';

            selectedEmployeeIdToDelete = employeeId;

            const deleteEmployeeName = document.getElementById('deleteEmployeeName');
            if (deleteEmployeeName) {
                deleteEmployeeName.textContent = employeeName;
            }

            const deleteModal = document.getElementById('deleteConfirmModal');
            deleteModal?.classList.remove('hidden');
            initLucideIcons();
        }

        function closeDeleteModal() {
            const deleteModal = document.getElementById('deleteConfirmModal');
            deleteModal?.classList.add('hidden');

            const deleteEmployeeName = document.getElementById('deleteEmployeeName');
            if (deleteEmployeeName) {
                deleteEmployeeName.textContent = '';
            }

            // Reset delete button state
            const deleteBtn = document.getElementById('deleteBtn');
            const deleteIcon = document.getElementById('deleteIcon');
            const deleteLoader = document.getElementById('deleteLoader');
            const deleteText = document.getElementById('deleteText');
            
            if (deleteBtn && deleteIcon && deleteLoader && deleteText) {
                deleteBtn.disabled = false;
                deleteIcon.classList.remove('hidden');
                deleteLoader.classList.add('hidden');
                deleteText.textContent = 'Delete';
            }

            selectedEmployeeIdToDelete = null;
        }

        function confirmDeleteEmployee() {
            if (!selectedEmployeeIdToDelete) {
                closeDeleteModal();
                return;
            }

            // Show loader and disable button
            const deleteBtn = document.getElementById('deleteBtn');
            const deleteIcon = document.getElementById('deleteIcon');
            const deleteLoader = document.getElementById('deleteLoader');
            const deleteText = document.getElementById('deleteText');
        
            if (deleteBtn && deleteIcon && deleteLoader && deleteText) {
                deleteBtn.disabled = true;
                deleteIcon.classList.add('hidden');
                deleteLoader.classList.remove('hidden');
                deleteText.textContent = 'Deleting...';
            }

            const deleteForm = document.getElementById(`deleteEmployeeForm${selectedEmployeeIdToDelete}`);
            if (deleteForm) {
                deleteForm.submit();
                return;
            }

            console.log('Delete form not found for employee:', selectedEmployeeIdToDelete);
            closeDeleteModal();
        }

        // Format number input with commas
        function formatNumberWithCommas(value) {
            return value.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        }

        // Remove commas from input value for processing
        function removeCommas(value) {
            return String(value ?? '').replace(/,/g, '');
        }

        // Auto-dismiss alert messages after 5 seconds
        function autoDismissAlerts() {
            const alerts = ['successAlert', 'errorAlert', 'validationErrorsAlert'];
            
            alerts.forEach(alertId => {
                const alertElement = document.getElementById(alertId);
                if (alertElement) {
                    setTimeout(() => {
                        alertElement.style.opacity = '0';
                        alertElement.style.pointerEvents = 'none';
                        setTimeout(() => {
                            alertElement.style.display = 'none';
                        }, 300);
                    }, 5000);
                }
            });
        }

        // Initialize all event listeners on DOMContentLoaded
        document.addEventListener('DOMContentLoaded', function() {
            // Listen to calculated values coming from Livewire PAYE calculator
            window.addEventListener('payee-calculated', function(event) {
                const payload = Array.isArray(event.detail) ? event.detail[0] : event.detail;

                if (!payload) {
                    return;
                }

                const taxInput = document.getElementById('tax_deduction');
                if (taxInput) {
                    const calculatedTax = Number(payload.taxDeduction ?? 0);
                    taxInput.value = calculatedTax.toFixed(2);
                }

                const heslbInput = document.getElementById('heslb_deduction');
                if (heslbInput) {
                    const calculatedHeslb = Number(payload.heslbDeduction ?? 0);
                    heslbInput.value = calculatedHeslb.toFixed(2);
                }

                // Show calculated health insurance deduction in the form
                const healthInsuranceInput = document.getElementById('insurance_deduction');
                if (healthInsuranceInput) {
                    const calculatedHealthInsurance = Number(payload.healthInsuranceDeduction ?? 0);
                    healthInsuranceInput.value = calculatedHealthInsurance.toFixed(2);
                }

                const taxableIncomeInput = document.getElementById('taxable_income');
                if (taxableIncomeInput) {
                    const calculatedTaxableIncome = Number(payload.taxableIncome ?? 0);
                    taxableIncomeInput.value = calculatedTaxableIncome.toFixed(2);
                }

                calculateNetSalary();
            });

            // Validation error clearing on input
            document.addEventListener('input', function(e) {
                if (e.target.tagName === 'INPUT' || e.target.tagName === 'SELECT') {
                    e.target.classList.remove('border-red-500', 'ring-red-500');
                }
            });

            // Salary calculation inputs
            const salaryInputs = [
                'base_salary', 'housing_allowance', 'transport_allowance', 'meal_allowance',
                'medical_allowance', 'extra_time_allowance', 'other_allowance', 'tax_deduction', 'insurance_deduction',
                'provident_fund', 'loan_deduction', 'other_deduction'
            ];
            
            salaryInputs.forEach(inputId => {
                const element = document.getElementById(inputId);
                if (element) {
                    // Format on blur (when user leaves field)
                    element.addEventListener('blur', function() {
                        const cleaned = removeCommas(this.value);
                        if (cleaned && !isNaN(cleaned)) {
                            this.value = parseFloat(cleaned).toFixed(2);
                            calculateNetSalary();
                            if (inputId === 'base_salary' || inputId.includes('allowance')) {
                                syncPayeeCalculator();
                            }
                        }
                    });
                    
                    // Recalculate on input
                    element.addEventListener('input', function() {
                        calculateNetSalary();
                        if (inputId === 'base_salary' || inputId.includes('allowance')) {
                            syncPayeeCalculator();
                        }
                    });
                }
            });

            // Payment method change
            const paymentMethod = document.getElementById('payment_method');
            if (paymentMethod) {
                paymentMethod.addEventListener('change', function() {
                    const bankSection = document.getElementById('bankDetailsSection');
                    bankSection?.classList.toggle('hidden', this.value !== 'bank');
                });
            }

            // Teacher dropdown selection
            const teacherSelect = document.getElementById('teacher_select');
            if (teacherSelect) {
                teacherSelect.addEventListener('change', function() {
                    const opt = this.selectedOptions[0];
                    if (!opt || !this.value) {
                        clearSelectedTeacher();
                        return;
                    }
                    selectTeacher(
                        this.value,
                        opt.dataset.name || '',
                        opt.dataset.idnumber || '',
                        opt.dataset.position || ''
                    );
                });
            }

            // Create new employee toggle
            const createNewCheckbox = document.getElementById('createNewEmployee');
            if (createNewCheckbox) {
                createNewCheckbox.addEventListener('change', function() {
                    const personalInfoSection = document.getElementById('personalInfoSection');
                    if (this.checked) {
                        personalInfoSection?.classList.remove('hidden');
                        clearSelectedTeacher(true);
                    } else {
                        personalInfoSection?.classList.add('hidden');
                    }
                });
            }

            const heslbLoanCheckbox = document.getElementById('heslb_loan');
            if (heslbLoanCheckbox) {
                heslbLoanCheckbox.addEventListener('change', function() {
                    const heslbInput = document.getElementById('heslb_deduction');
                    if (!this.checked && heslbInput) {
                        heslbInput.value = '0.00';
                    }
                    syncPayeeCalculator();
                    calculateNetSalary();
                });
            }

            // Health Insurance toggle:
            // 1) When checked => ask Livewire to calculate health insurance deduction
            // 2) When unchecked => reset displayed amount to 0.00
            const healthInsuranceCheckbox = document.getElementById('health_insurance');
            if (healthInsuranceCheckbox) {
                healthInsuranceCheckbox.addEventListener('change', function() {
                    const insuranceInput = document.getElementById('insurance_deduction');

                    if (!this.checked && insuranceInput) {
                        insuranceInput.value = '0.00';
                    }

                    // Send latest values to Livewire so it can calculate percentage-based deduction
                    syncPayeeCalculator();
                    calculateNetSalary();
                });
            }

            // Form validation on submit
            const payrollForm = document.getElementById('payrollForm');
            if (payrollForm) {
                payrollForm.addEventListener('submit', function(e) {
                    const selectedTeacherId = document.getElementById('selected_teacher_id')?.value;
                    const createNewEmployee = document.getElementById('createNewEmployee')?.checked;
                    
                    // Validate personal info if creating new employee
                    if (createNewEmployee || (!selectedTeacherId && !createNewEmployee)) {
                        const requiredFields = ['name', 'phone', 'type', 'position'];
                        let isValid = true;
                        
                        requiredFields.forEach(fieldId => {
                            const field = document.getElementById(fieldId);
                            if (!field?.value.trim()) {
                                field?.classList.add('border-red-500', 'ring-red-500');
                                isValid = false;
                            } else {
                                field?.classList.remove('border-red-500', 'ring-red-500');
                            }
                        });
                        
                        if (!isValid) {
                            e.preventDefault();
                            alert('Please fill in all required personal information fields.');
                            return;
                        }
                    }
                    
                    // Validate financial info (always required)
                    const baseSalary = document.getElementById('base_salary')?.value;
                    const paymentMethod = document.getElementById('payment_method')?.value;
                    
                    if (!baseSalary || baseSalary <= 0) {
                        e.preventDefault();
                        alert('Please enter a valid base salary.');
                        document.getElementById('base_salary')?.focus();
                        return;
                    }
                    
                    if (!paymentMethod) {
                        e.preventDefault();
                        alert('Please select a payment method.');
                        document.getElementById('payment_method')?.focus();
                        return;
                    }
                    
                    // Show loader, hide save icon, disable button on successful validation
                    const submitBtn = document.getElementById('submitBtn');
                    const submitIcon = document.getElementById('submitIcon');
                    const submitLoader = document.getElementById('submitLoader');
                    const submitText = document.getElementById('submitText');
                    
                    if (submitBtn && submitIcon && submitLoader && submitText) {
                        submitIcon.classList.add('hidden');
                        submitLoader.classList.remove('hidden');
                        submitBtn.disabled = true;
                        submitText.textContent = 'Saving...';
                    }
                });
            }

            const temporaryChangeForm = document.getElementById('temporaryChangeForm');
            if (temporaryChangeForm) {
                temporaryChangeForm.addEventListener('submit', function() {
                    const submitBtn = document.getElementById('temporarySubmitBtn');
                    const submitIcon = document.getElementById('temporarySubmitIcon');
                    const submitLoader = document.getElementById('temporarySubmitLoader');
                    const submitText = document.getElementById('temporarySubmitText');

                    if (submitBtn && submitIcon && submitLoader && submitText) {
                        submitBtn.disabled = true;
                        submitIcon.classList.add('hidden');
                        submitLoader.classList.remove('hidden');
                        submitText.textContent = 'Saving...';
                    }
                });
            }

            // Table search
            const searchEmployee = document.getElementById('searchEmployee');
            if (searchEmployee) {
                searchEmployee.addEventListener('input', applyTableFilters);
            }

            // Table filters
            const filterType = document.getElementById('filterType');
            const filterStatus = document.getElementById('filterStatus');
            if (filterType) filterType.addEventListener('change', applyTableFilters);
            if (filterStatus) filterStatus.addEventListener('change', applyTableFilters);

            // Initialize Lucide icons
            initLucideIcons();

            // Initial sync so calculator starts with current form values
            syncPayeeCalculator();
            
            // Auto-dismiss alerts after 5 seconds
            autoDismissAlerts();
        });
    </script>

</x-Account-sidebar>
