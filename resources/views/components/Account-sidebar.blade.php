<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>{{ $title ?? '' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
    @livewireStyles
    
  </head>
  <body class="antialiased bg-slate-50 text-slate-900">

    <button id="mobile-menu-button" aria-expanded="false" class="md:hidden fixed top-3 left-4 z-50 w-9 h-9 bg-gradient-to-br from-indigo-600 to-purple-600 text-white rounded-lg shadow-xl flex items-center justify-center ring-1 ring-white/30 backdrop-blur-sm transform transition-all duration-300 hover:scale-105 focus:outline-none">
      <span class="sr-only">Toggle navigation</span>
      <i data-lucide="menu" class="menu-icon w-4 h-4"></i>
      <i data-lucide="x" class="close-icon w-4 h-4 hidden"></i>
    </button>
    
    <div id="mobile-overlay" class="md:hidden fixed inset-0 bg-black/50 z-30 hidden"></div>

    <aside id="sidebar" class="fixed top-0 left-0 h-screen bg-white border-r border-slate-200 z-40 w-72 -translate-x-full md:translate-x-0 transition-all duration-300 ease-in-out flex flex-col shadow-sm">
      <div class="h-16 flex items-center justify-between px-4 border-b border-slate-200">
          <div class="flex items-center gap-3">
          <div class="brand-icon w-9 h-9 bg-indigo-600 rounded-lg flex items-center justify-center shadow-sm">
            <i data-lucide="building-2" class="w-5 h-5 text-white"></i>
          </div>
          <div class="brand-text">
            <h1 class="font-semibold text-sm text-indigo-700">Accountant Portal</h1>
            <p class="text-xs text-slate-500">Accountant</p>
          </div>
        </div>
        <button id="collapse-btn" aria-label="Collapse sidebar" class="hidden md:flex items-center justify-center w-8 h-8 rounded-full bg-white border-2 border-slate-200 text-slate-600 hover:border-indigo-400 hover:bg-indigo-50 hover:text-indigo-600 shadow-sm hover:shadow-md transition-all duration-200 group">
          <i data-lucide="chevron-left" class="w-4 h-4"></i>
        </button>
      </div>

      <nav class="flex-1 overflow-y-auto pt-2 px-3 min-h-0">
          <ul class="space-y-1">
          <li>
            <a href="{{ route('accounting.dashboard') }}" 
            class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('accounting.dashboard') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
              <i data-lucide="layout-dashboard" class="w-5 h-5"></i>
              <span class="flex-1 text-left text-sm font-medium nav-label">
                Dashboard
              </span>
            </a>
          </li>
          <li>
            <a href="{{ route('staff.announcements') }}"
            class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('staff.announcements') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
              <i data-lucide="megaphone" class="w-5 h-5"></i>
              <span class="flex-1 text-left text-sm font-medium nav-label">Announcements</span>
            </a>
          </li>
          
          <li>
            <div class="relative">
              <button id="feeToggle" aria-expanded="{{ request()->routeIs('accounting.feeManagement', 'accounting.feeAnalytics', 'accounting.feeStructure', 'accounting.feeCollection', 'accounting.feeBalances', 'accounting.feeBalances.show') ? 'true' : 'false' }}" class="w-full flex items-center justify-between gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('accounting.feeManagement', 'accounting.feeAnalytics', 'accounting.feeStructure', 'accounting.feeCollection', 'accounting.feeBalances', 'accounting.feeBalances.show') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                <span class="flex items-center gap-3">
                  <i data-lucide="dollar-sign" class="w-5 h-5"></i>
                  <span class="text-sm font-medium nav-label">Fee Management</span>
                </span>
                <span id="feeChevron" class="transition-transform duration-200 {{ request()->routeIs('accounting.feeManagement', 'accounting.feeAnalytics', 'accounting.feeStructure', 'accounting.feeCollection', 'accounting.feeBalances', 'accounting.feeBalances.show') ? 'rotate-180' : '' }}">
                  <i data-lucide="chevron-down" class="w-4 h-4 text-sm"></i>
                </span>
              </button>
              
              <ul id="feeMenu" class="{{ request()->routeIs('accounting.feeManagement', 'accounting.feeAnalytics', 'accounting.feeStructure', 'accounting.feeCollection','accounting.feeSettings','accounting.feeBalances','accounting.feeBalances.show') ? 'mt-1 space-y-1 pl-10' : 'hidden mt-1 space-y-1 pl-10' }}">
                <li>
                  <a href="{{ route('accounting.feeManagement') }}"
                  class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('accounting.feeManagement') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                    <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                    Fee Overview
                  </a>
                </li>
                <li>
                  <a href="{{ route('accounting.feeAnalytics') }}" 
                  class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('accounting.feeAnalytics') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                    <i data-lucide="bar-chart-3" class="w-4 h-4"></i>
                    Analytics
                  </a>
                </li>
                <li>
                  <a href="{{ route('accounting.feeStructure') }}" 
                  class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('accounting.feeStructure') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                    <i data-lucide="layers" class="w-4 h-4"></i>
                    Fee Structure
                  </a>
                </li>
                <li>
                  <a href="{{ route('accounting.feeCollection') }}" 
                  class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('accounting.feeCollection') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                    <i data-lucide="credit-card" class="w-4 h-4"></i>
                    Fee Collection
                  </a>
                </li>
                <li>
                  <a href="{{ route('accounting.feeBalances') }}"
                  class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('accounting.feeBalances', 'accounting.feeBalances.show') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                    <i data-lucide="scale" class="w-4 h-4"></i>
                    Balances
                  </a>
                </li>
                <li>
                  <a href="{{ route('accounting.feeSettings') }}" 
                  class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('accounting.feeSettings') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                    <i data-lucide="credit-card" class="w-4 h-4"></i>
                    Fee Settings
                  </a>
                </li>
              </ul>
            </div>
          </li>

          <li>
            <div class="relative">
              <button id="incomeToggle" aria-expanded="{{ request()->routeIs('accounting.incomeManagement', 'accounting.enrollmentIncome') ? 'true' : 'false' }}" class="w-full flex items-center justify-between gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('accounting.incomeManagement', 'accounting.enrollmentIncome') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                <span class="flex items-center gap-3">
                  <i data-lucide="trending-up" class="w-5 h-5"></i>
                  <span class="text-sm font-medium nav-label">Income</span>
                </span>
                <span id="incomeChevron" class="transition-transform duration-200 {{ request()->routeIs('accounting.incomeManagement', 'accounting.enrollmentIncome') ? 'rotate-180' : '' }}">
                  <i data-lucide="chevron-down" class="w-4 h-4 text-sm"></i>
                </span>
              </button>

              <ul id="incomeMenu" class="{{ request()->routeIs('accounting.incomeManagement', 'accounting.enrollmentIncome') ? 'mt-1 space-y-1 pl-10' : 'hidden mt-1 space-y-1 pl-10' }}">
                <li>
                  <a href="{{ route('accounting.incomeManagement') }}"
                  class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('accounting.incomeManagement') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                    <i data-lucide="bar-chart-3" class="w-4 h-4"></i>
                    Income Overview
                  </a>
                </li>
                <li>
                  <a href="{{ route('accounting.enrollmentIncome') }}"
                  class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('accounting.enrollmentIncome') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                    <i data-lucide="user-check" class="w-4 h-4"></i>
                    Admission Finances
                  </a>
                </li>
              </ul>
            </div>
          </li>

          <li>
            <a href="{{ route('accounting.expensesManagement') }}" 
            class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('accounting.expensesManagement') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
              <i data-lucide="trending-down" class="w-5 h-5"></i>
              <span class="flex-1 text-left text-sm font-medium nav-label">Expenses</span>
            </a>
          </li>

          <li>
            <div class="relative">
              <button id="payrollToggle" aria-expanded="{{ request()->routeIs('accounting.payrollSettings','accounting.payrollManagement') ? 'true' : 'false' }}" class="w-full flex items-center justify-between gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('accounting.payrollSettings', 'accounting.payrollManagement') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                <span class="flex items-center gap-3">
                  <i data-lucide="dollar-sign" class="w-5 h-5"></i>
                  <span class="text-sm font-medium nav-label">Payroll</span>
                </span>
                <span id="payrollChevron" class="transition-transform duration-200 {{ request()->routeIs('accounting.payrollManagement', 'accounting.payrollSettings') ? 'rotate-180' : '' }}">
                  <i data-lucide="chevron-down" class="w-4 h-4 text-sm"></i>
                </span>
              </button>
              
              <ul id="payrollMenu" class="{{ request()->routeIs('accounting.payrollManagement', 'accounting.payrollSettings') ? 'mt-1 space-y-1 pl-10' : 'hidden mt-1 space-y-1 pl-10' }}">
                
                <li>
                  <a href="{{ route('accounting.payrollManagement') }}" 
                  class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('accounting.payrollManagement') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                    <i data-lucide="layers" class="w-4 h-4"></i>
                    Payroll Records
                  </a>
                </li>

                <li>
                  <a href="{{ route('accounting.payrollSettings') }}" 
                  class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('accounting.payrollSettings') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                    <i data-lucide="settings" class="w-4 h-4"></i>
                    Payroll Settings
                  </a>
                </li>
              </ul>
            </div>
          </li>

          <!--Loan Links -->
          <li>
            <div class="relative">
              <button id="loanToggle" aria-expanded="{{ request()->routeIs('accounting.loansManagement', 'accounting.proposalManagement','accounting.loanDisbursements','accounting.loanRepayments','accounting.loanRepayments.show') ? 'true' : 'false' }}" class="w-full flex items-center justify-between gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('accounting.loansManagement', 'accounting.proposalManagement','accounting.loanDisbursements','accounting.loanRepayments','accounting.loanRepayments.show') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                <span class="flex items-center gap-3">
                  <i data-lucide="wallet" class="w-5 h-5"></i>
                  <span class="text-sm font-medium nav-label">Loans</span>
                </span>
                <span id="loanChevron" class="transition-transform duration-200 {{ request()->routeIs('accounting.loansManagement', 'accounting.proposalManagement') ? 'rotate-180' : '' }}">
                  <i data-lucide="chevron-down" class="w-4 h-4 text-sm"></i>
                </span>
              </button>
              
              <ul id="loanMenu" class="{{ request()->routeIs('accounting.loansManagement', 'accounting.proposalManagement','accounting.loanDisbursements','accounting.loanRepayments','accounting.loanRepayments.show') ? 'mt-1 space-y-1 pl-10' : 'hidden mt-1 space-y-1 pl-10' }}">
                
                <li>
                  <a href="{{ route('accounting.loansManagement') }}" 
                  class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('accounting.loansManagement') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                    <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                    Loan Dashboard
                  </a>
                </li>

                <li>
                  <a href="{{ route('accounting.proposalManagement') }}" 
                  class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('accounting.proposalManagement') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                    <i data-lucide="clipboard-list" class="w-4 h-4"></i>
                    Loan Applications
                  </a>
                </li>

                <li>
                  <a href="{{ route('accounting.loanDisbursements') }}" 
                  class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('accounting.loanDisbursements') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                    <i data-lucide="hand-coins" class="w-4 h-4"></i>
                    Disbursements
                  </a>
                </li>
                <li>
                  <a href="{{ route('accounting.loanRepayments') }}"
                  class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('accounting.loanRepayments', 'accounting.loanRepayments.show') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                    <i data-lucide="calendar-clock" class="w-4 h-4"></i>
                    Repayments
                  </a>
                </li>

              </ul>
            </div>
          </li>

          <li>
            <a href="{{ route('accounting.bankingCashManagement') }}" 
            class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('accounting.bankingCashManagement') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
              <i data-lucide="building-2" class="w-5 h-5"></i>
              <span class="flex-1 text-left text-sm font-medium nav-label">Banking & Cash</span>
            </a>
          </li>
          <li>
            <a href="{{ route('accounting.assets') }}"
            class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('accounting.assets') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
              <i data-lucide="warehouse" class="w-5 h-5"></i>
              <span class="flex-1 text-left text-sm font-medium nav-label">Assets</span>
            </a>
          </li>

          <li>


            <div class="relative">
              <button id="vendorToggle" aria-expanded="{{ request()->routeIs('accounting.vendorsManagement', 'accounting.createVendor', 'accounting.financeCategories') ? 'true' : 'false' }}" class="w-full flex items-center justify-between gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('accounting.vendorsManagement', 'accounting.createVendor', 'accounting.financeCategories') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                <span class="flex items-center gap-3">
                  <i data-lucide="pie-chart" class="w-5 h-5"></i>
                  <span class="text-sm font-medium nav-label">Vendors </span>
                </span>
                <span id="vendorChevron" class="transition-transform duration-200 {{ request()->routeIs('accounting.vendorsManagement', 'accounting.createVendor', 'accounting.financeCategories') ? 'rotate-180' : '' }}">
                  <i data-lucide="chevron-down" class="w-4 h-4 text-sm"></i>
                </span>
              </button>
              
              <ul id="vendorMenu" class="{{ request()->routeIs('accounting.vendorsManagement', 'accounting.createVendor', 'accounting.financeCategories') ? 'mt-1 space-y-1 pl-10' : 'hidden mt-1 space-y-1 pl-10' }}">

                <li>
                  <a href="{{ route('accounting.vendorsManagement') }}" 
                  class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('accounting.vendorsManagement') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                    <i data-lucide="bar-chart-3" class="w-4 h-4"></i>
                    Vendor Management
                  </a>
                </li>

                <li>
                  <a href="{{ route('accounting.createVendor') }}" 
                  class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('accounting.createVendor') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                    <i data-lucide="layers" class="w-4 h-4"></i>
                    Add New Vendor
                  </a>
                </li>
                <li>
                  <a href="{{ route('accounting.financeCategories') }}"
                  class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('accounting.financeCategories') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                    <i data-lucide="tags" class="w-4 h-4"></i>
                    Categories
                  </a>
                </li>

              </ul>
            </div>


          </li>

          <li>

            <div class="relative">
              <button id="budgetToggle" aria-expanded="{{ request()->routeIs('accounting.budgetingManagement', 'accounting.createBudget', 'accounting.departmentManagement') ? 'true' : 'false' }}" class="w-full flex items-center justify-between gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('accounting.budgetingManagement', 'accounting.createBudget', 'accounting.departmentManagement') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                <span class="flex items-center gap-3">
                  <i data-lucide="pie-chart" class="w-5 h-5"></i>
                  <span class="text-sm font-medium nav-label">Budget Management</span>
                </span>
                <span id="budgetChevron" class="transition-transform duration-200 {{ request()->routeIs('accounting.budgetingManagement', 'accounting.createBudget', 'accounting.departmentManagement') ? 'rotate-180' : '' }}">
                  <i data-lucide="chevron-down" class="w-4 h-4 text-sm"></i>
                </span>
              </button>
              
              <ul id="budgetMenu" class="{{ request()->routeIs('accounting.budgetingManagement', 'accounting.createBudget', 'accounting.departmentManagement') ? 'mt-1 space-y-1 pl-10' : 'hidden mt-1 space-y-1 pl-10' }}">
                <li>
                  <a href="{{ route('accounting.budgetingManagement') }}" 
                  class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('accounting.budgetingManagement') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                    <i data-lucide="bar-chart-3" class="w-4 h-4"></i>
                    Budget Analysis
                  </a>
                </li>
                <li>
                  <a href="{{ route('accounting.createBudget') }}" 
                  class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('accounting.createBudget') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                    <i data-lucide="layers" class="w-4 h-4"></i>
                    Create Budget
                  </a>
                </li>
                <li>
                  <a href="{{ route('accounting.departmentManagement') }}" 
                  class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('accounting.departmentManagement') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                    <i data-lucide="credit-card" class="w-4 h-4"></i>
                    Department Management
                  </a>
                </li>
              </ul>
            </div>

          </li>

          <li>
            <div class="relative">
              <button id="reportsToggle" aria-expanded="{{ request()->routeIs('accounting.reportsManagement', 'accounting.reports.balanceSheet', 'accounting.reports.trialBalance', 'accounting.reports.cashFlow', 'accounting.reports.profitLoss', 'accounting.ledger.*') ? 'true' : 'false' }}" class="w-full flex items-center justify-between gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('accounting.reportsManagement', 'accounting.reports.balanceSheet', 'accounting.reports.trialBalance', 'accounting.reports.cashFlow', 'accounting.reports.profitLoss', 'accounting.ledger.*') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                <span class="flex items-center gap-3">
                  <i data-lucide="file-text" class="w-5 h-5"></i>
                  <span class="text-sm font-medium nav-label">Reports</span>
                </span>
                <span id="reportsChevron" class="transition-transform duration-200 {{ request()->routeIs('accounting.reportsManagement', 'accounting.reports.balanceSheet', 'accounting.reports.trialBalance', 'accounting.reports.cashFlow', 'accounting.reports.profitLoss', 'accounting.ledger.*') ? 'rotate-180' : '' }}">
                  <i data-lucide="chevron-down" class="w-4 h-4 text-sm"></i>
                </span>
              </button>

              <ul id="reportsMenu" class="{{ request()->routeIs('accounting.reportsManagement', 'accounting.reports.balanceSheet', 'accounting.reports.trialBalance', 'accounting.reports.cashFlow', 'accounting.reports.profitLoss', 'accounting.ledger.*') ? 'mt-1 space-y-1 pl-10' : 'hidden mt-1 space-y-1 pl-10' }}">
                <li>
                  <a href="{{ route('accounting.reportsManagement') }}"
                  class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('accounting.reportsManagement') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                    <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                    Reports Dashboard
                  </a>
                </li>
                <li>
                  <a href="{{ route('accounting.ledger.chart') }}"
                  class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('accounting.ledger.chart', 'accounting.ledger.account') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                    <i data-lucide="book-open" class="w-4 h-4"></i>
                    Chart of accounts
                  </a>
                </li>
                <li>
                  <a href="{{ route('accounting.ledger.journals') }}"
                  class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('accounting.ledger.journals') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                    <i data-lucide="book" class="w-4 h-4"></i>
                    Journals
                  </a>
                </li>
                <li>
                  <a href="{{ route('accounting.reports.balanceSheet') }}"
                  class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('accounting.reports.balanceSheet') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                    <i data-lucide="scale" class="w-4 h-4"></i>
                    Balance Sheet
                  </a>
                </li>
                <li>
                  <a href="{{ route('accounting.reports.trialBalance') }}"
                  class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('accounting.reports.trialBalance') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                    <i data-lucide="list-checks" class="w-4 h-4"></i>
                    Trial Balance
                  </a>
                </li>
                <li>
                  <a href="{{ route('accounting.reports.cashFlow') }}"
                  class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('accounting.reports.cashFlow') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                    <i data-lucide="arrow-left-right" class="w-4 h-4"></i>
                    Cash Flow
                  </a>
                </li>
                <li>
                  <a href="{{ route('accounting.reports.profitLoss') }}"
                  class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('accounting.reports.profitLoss') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
                    <i data-lucide="line-chart" class="w-4 h-4"></i>
                    Profit & Loss
                  </a>
                </li>
              </ul>
            </div>
          </li>

          <li>
            <a href="{{ route('accounting.invoiceManagement') }}"
             class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('accounting.invoiceManagement') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}">
             <i data-lucide="credit-card" class="w-5 h-5"></i>
             <span class="flex-1 text-left text-sm font-medium nav-label">Invoicing</span>
            </a>
          </li>

          <li>
            <a href="{{ route('accounting.settings') }}" 
            class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('accounting.settings') ? 'text-indigo-700 bg-indigo-100/50' : 'text-slate-700 hover:bg-indigo-100/50 hover:text-indigo-700' }}"><i data-lucide="settings" class="w-5 h-5"></i><span class="flex-1 text-left text-sm font-medium nav-label">Settings</span>
            </a>
          </li>
        </ul>
      </nav>

      <div class="px-3 py-4 border-t border-slate-200 bg-white">
          <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" id="logout-btn" class="w-full relative pl-10 pr-3 py-2.5 rounded-lg text-sm font-medium text-red-700 border border-red-100 hover:bg-red-100 hover:text-red-800 transition-colors">
              <span class="logout-icon absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-red-600">
                <i data-lucide="log-out" class="w-5 h-5"></i>
              </span>
              <span class="logout-label block w-full text-center">Logout</span>
            </button>
          </form>
      </div>
    
    </aside>

    <div id="main-wrapper" class="md:pl-72 relative z-0 transition-all duration-300 ease-in-out">
      <header class="h-16 sticky top-0 z-30 bg-white border-b border-slate-200 pl-16 pr-6 md:pl-6 flex items-center justify-between">
        <div class="flex-1 max-w-xl">
          <form action="{{ route('accounting.search') }}" method="GET" class="relative">
            <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-slate-400"></i>
            <input type="search" name="q" value="{{ request('q') }}" minlength="2" required placeholder="Search students, invoices, payments..." class="w-full pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" />
          </form>
        </div>

        <div class="flex items-center gap-4">
          <div class="hidden md:block text-sm text-slate-600">
            <span class="font-medium">Today:</span>
            <span id="date-text"></span>
          </div>

          <div class="flex items-center gap-3 pl-3 pr-2 py-1.5">
            <div class="text-right hidden sm:block">
              <p class="text-sm font-medium text-slate-900">{{ trim((auth()->user()->fname ?? '').' '.(auth()->user()->lname ?? '')) ?: 'Accountant' }}</p>
              <p class="text-xs text-slate-500">{{ ucfirst(str_replace('_', ' ', auth()->user()->roles ?? 'accountant')) }}</p>
            </div>
            <div class="w-9 h-9 bg-blue-500 rounded-full flex items-center justify-center">
              <i data-lucide="user" class="w-5 h-5 text-white"></i>
            </div>
            <i data-lucide="chevron-down" class="hidden w-4 h-4 text-slate-400"></i>
          </div>
        </div>
      </header>

      <main class="p-6 bg-white min-h-[calc(100vh-4rem)]">

        <!--main content-->
        {{ $slot }}

      </main>
    </div>


</body>

@livewireScripts

<script>
 //initialize lucide icons
 lucide.createIcons();

    // Minimal, compact page JS
    document.addEventListener('DOMContentLoaded', function(){
        if (window.lucide && typeof window.lucide.replace === 'function') try{ window.lucide.replace(); }catch(e){}

        const sidebar = document.getElementById('sidebar');
        const mobileBtn = document.getElementById('mobile-menu-button');
        const overlay = document.getElementById('mobile-overlay');
        const collapseBtn = document.getElementById('collapse-btn');
        const mainWrapper = document.getElementById('main-wrapper');

        // Fee Management dropdown toggle
        const feeToggle = document.getElementById('feeToggle');
        const feeMenu = document.getElementById('feeMenu');
        const feeChevron = document.getElementById('feeChevron');
        
        if (feeToggle && feeMenu && feeChevron) {
          feeToggle.addEventListener('click', () => {
            const open = feeMenu.classList.toggle('hidden') === false;
            feeToggle.setAttribute('aria-expanded', open);
            feeChevron.classList.toggle('rotate-180', open);
          });
          // keep chevron in sync when a child link is clicked (helps when navigation is prevented)
          feeMenu.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => {
              feeMenu.classList.remove('hidden');
              feeToggle.setAttribute('aria-expanded', 'true');
              feeChevron.classList.add('rotate-180');
            });
          });
          // Close dropdown when clicking outside
          document.addEventListener('click', (e) => {
            if (!feeToggle.contains(e.target) && !feeMenu.contains(e.target)) {
              feeMenu.classList.add('hidden');
              feeToggle.setAttribute('aria-expanded', 'false');
              feeChevron.classList.remove('rotate-180');
            }
          });
        }

        // Payroll dropdown toggle
        const incomeToggle = document.getElementById('incomeToggle');
        const incomeMenu = document.getElementById('incomeMenu');
        const incomeChevron = document.getElementById('incomeChevron');

        if (incomeToggle && incomeMenu && incomeChevron) {
          incomeToggle.addEventListener('click', () => {
            const open = incomeMenu.classList.toggle('hidden') === false;
            incomeToggle.setAttribute('aria-expanded', open);
            incomeChevron.classList.toggle('rotate-180', open);
          });
          // keep chevron in sync when a child link is clicked
          incomeMenu.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => {
              incomeMenu.classList.remove('hidden');
              incomeToggle.setAttribute('aria-expanded', 'true');
              incomeChevron.classList.add('rotate-180');
            });
          });
          // Close dropdown when clicking outside
          document.addEventListener('click', (e) => {
            if (!incomeToggle.contains(e.target) && !incomeMenu.contains(e.target)) {
              incomeMenu.classList.add('hidden');
              incomeToggle.setAttribute('aria-expanded', 'false');
              incomeChevron.classList.remove('rotate-180');
            }
          });
        }

        // Payroll dropdown toggle
        const payrollToggle = document.getElementById('payrollToggle');
        const payrollMenu = document.getElementById('payrollMenu');
        const payrollChevron = document.getElementById('payrollChevron');
        
        if (payrollToggle && payrollMenu && payrollChevron) {
          payrollToggle.addEventListener('click', () => {
            const open = payrollMenu.classList.toggle('hidden') === false;
            payrollToggle.setAttribute('aria-expanded', open);
            payrollChevron.classList.toggle('rotate-180', open);
          });
          // keep chevron in sync when a child link is clicked
          payrollMenu.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => {
              payrollMenu.classList.remove('hidden');
              payrollToggle.setAttribute('aria-expanded', 'true');
              payrollChevron.classList.add('rotate-180');
            });
          });
          // Close dropdown when clicking outside
          document.addEventListener('click', (e) => {
            if (!payrollToggle.contains(e.target) && !payrollMenu.contains(e.target)) {
              payrollMenu.classList.add('hidden');
              payrollToggle.setAttribute('aria-expanded', 'false');
              payrollChevron.classList.remove('rotate-180');
            }
          });
        }

        // Loans dropdown toggle
        const loanToggle = document.getElementById('loanToggle');
        const loanMenu = document.getElementById('loanMenu');
        const loanChevron = document.getElementById('loanChevron');
        
        if (loanToggle && loanMenu && loanChevron) {
          loanToggle.addEventListener('click', () => {
            const open = loanMenu.classList.toggle('hidden') === false;
            loanToggle.setAttribute('aria-expanded', open);
            loanChevron.classList.toggle('rotate-180', open);
          });
          // keep chevron in sync when a child link is clicked
          loanMenu.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => {
              loanMenu.classList.remove('hidden');
              loanToggle.setAttribute('aria-expanded', 'true');
              loanChevron.classList.add('rotate-180');
            });
          });
          // Close dropdown when clicking outside
          document.addEventListener('click', (e) => {
            if (!loanToggle.contains(e.target) && !loanMenu.contains(e.target)) {
              loanMenu.classList.add('hidden');
              loanToggle.setAttribute('aria-expanded', 'false');
              loanChevron.classList.remove('rotate-180');
            }
          });
        }

        // Vendor dropdown toggle
        const vendorToggle = document.getElementById('vendorToggle');
        const vendorMenu = document.getElementById('vendorMenu');
        const vendorChevron = document.getElementById('vendorChevron');
        
        if (vendorToggle && vendorMenu && vendorChevron) {
          vendorToggle.addEventListener('click', () => {
            const open = vendorMenu.classList.toggle('hidden') === false;
            vendorToggle.setAttribute('aria-expanded', open);
            vendorChevron.classList.toggle('rotate-180', open);
          });
          // keep chevron in sync when a child link is clicked
          vendorMenu.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => {
              vendorMenu.classList.remove('hidden');
              vendorToggle.setAttribute('aria-expanded', 'true');
              vendorChevron.classList.add('rotate-180');
            });
          });
          // Close dropdown when clicking outside
          document.addEventListener('click', (e) => {
            if (!vendorToggle.contains(e.target) && !vendorMenu.contains(e.target)) {
              vendorMenu.classList.add('hidden');
              vendorToggle.setAttribute('aria-expanded', 'false');
              vendorChevron.classList.remove('rotate-180');
            }
          });
        }

        //budget managment dropdown toggle
        const budgetToggle = document.getElementById('budgetToggle');
        const budgetMenu = document.getElementById('budgetMenu');
        const budgetChevron = document.getElementById('budgetChevron');

        if (budgetToggle && budgetMenu && budgetChevron) {
          budgetToggle.addEventListener('click', () => {
            const open = budgetMenu.classList.toggle('hidden') === false;
            budgetToggle.setAttribute('aria-expanded', open);
            budgetChevron.classList.toggle('rotate-180', open);
          });
          // keep chevron in sync when a child link is clicked
          budgetMenu.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => {
              budgetMenu.classList.remove('hidden');
              budgetToggle.setAttribute('aria-expanded', 'true');
              budgetChevron.classList.add('rotate-180');
            });
          });
          // Close dropdown when clicking outside
          document.addEventListener('click', (e) => {
            if (!budgetToggle.contains(e.target) && !budgetMenu.contains(e.target)) {
              budgetMenu.classList.add('hidden');
              budgetToggle.setAttribute('aria-expanded', 'false');
              budgetChevron.classList.remove('rotate-180');
            }
          });
        }

        // reports dropdown toggle
        const reportsToggle = document.getElementById('reportsToggle');
        const reportsMenu = document.getElementById('reportsMenu');
        const reportsChevron = document.getElementById('reportsChevron');

        if (reportsToggle && reportsMenu && reportsChevron) {
          reportsToggle.addEventListener('click', () => {
            const open = reportsMenu.classList.toggle('hidden') === false;
            reportsToggle.setAttribute('aria-expanded', open);
            reportsChevron.classList.toggle('rotate-180', open);
          });
          // keep chevron in sync when a child link is clicked
          reportsMenu.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => {
              reportsMenu.classList.remove('hidden');
              reportsToggle.setAttribute('aria-expanded', 'true');
              reportsChevron.classList.add('rotate-180');
            });
          });
          // Close dropdown when clicking outside
          document.addEventListener('click', (e) => {
            if (!reportsToggle.contains(e.target) && !reportsMenu.contains(e.target)) {
              reportsMenu.classList.add('hidden');
              reportsToggle.setAttribute('aria-expanded', 'false');
              reportsChevron.classList.remove('rotate-180');
            }
          });
        }

        // mobile toggle
        if (mobileBtn && overlay && sidebar){
          mobileBtn.addEventListener('click', ()=>{ overlay.classList.toggle('hidden'); sidebar.classList.toggle('-translate-x-full'); mobileBtn.querySelector('.menu-icon')?.classList.toggle('hidden'); mobileBtn.querySelector('.close-icon')?.classList.toggle('hidden'); });
          overlay.addEventListener('click', ()=>{ overlay.classList.add('hidden'); sidebar.classList.add('-translate-x-full'); mobileBtn.querySelector('.menu-icon')?.classList.remove('hidden'); mobileBtn.querySelector('.close-icon')?.classList.add('hidden'); });
        }

        // collapse/expand sidebar
        if (collapseBtn && sidebar){
          collapseBtn.addEventListener('click', ()=>{
            const isExpanded = sidebar.classList.contains('w-72');
            sidebar.classList.toggle('w-72', !isExpanded); sidebar.classList.toggle('w-20', isExpanded);
            if (mainWrapper) { mainWrapper.classList.toggle('md:pl-72', !isExpanded); mainWrapper.classList.toggle('md:pl-20', isExpanded); }
            
            // Toggle all navigation links
            sidebar.querySelectorAll('nav a').forEach(a=>{ 
              a.classList.toggle('justify-center', isExpanded); 
              a.querySelector('.nav-label')?.classList.toggle('hidden', isExpanded); 
              a.querySelector('.item-badge')?.classList.toggle('hidden', isExpanded); 
            });
            
            // Toggle fee toggle button
            if (feeToggle) {
              feeToggle.classList.toggle('justify-center', isExpanded);
              feeToggle.querySelectorAll('.nav-label').forEach(label => {
                label.classList.toggle('hidden', isExpanded);
              });
            }
            
            // Toggle payroll toggle button
            if (incomeToggle) {
              incomeToggle.classList.toggle('justify-center', isExpanded);
              incomeToggle.querySelectorAll('.nav-label').forEach(label => {
                label.classList.toggle('hidden', isExpanded);
              });
            }

            // Toggle payroll toggle button
            if (payrollToggle) {
              payrollToggle.classList.toggle('justify-center', isExpanded);
              payrollToggle.querySelectorAll('.nav-label').forEach(label => {
                label.classList.toggle('hidden', isExpanded);
              });
            }

            // Toggle loan toggle button
            if (loanToggle) {
              loanToggle.classList.toggle('justify-center', isExpanded);
              loanToggle.querySelectorAll('.nav-label').forEach(label => {
                label.classList.toggle('hidden', isExpanded);
              });
            }
            
            // Toggle vendor toggle button
            if (vendorToggle) {
              vendorToggle.classList.toggle('justify-center', isExpanded);
              vendorToggle.querySelectorAll('.nav-label').forEach(label => {
                label.classList.toggle('hidden', isExpanded);
              });
            }
            
            // Toggle budget toggle button
            if (budgetToggle) {
              budgetToggle.classList.toggle('justify-center', isExpanded);
              budgetToggle.querySelectorAll('.nav-label').forEach(label => {
                label.classList.toggle('hidden', isExpanded);
              });
            }

            // Toggle reports toggle button
            if (reportsToggle) {
              reportsToggle.classList.toggle('justify-center', isExpanded);
              reportsToggle.querySelectorAll('.nav-label').forEach(label => {
                label.classList.toggle('hidden', isExpanded);
              });
            }
            
            // Hide fee menu chevron and dropdown when collapsed
            if (isExpanded && feeMenu && feeToggle && feeChevron) {
              feeMenu.classList.add('hidden');
              feeToggle.setAttribute('aria-expanded', 'false');
              feeChevron.classList.remove('rotate-180');
              feeChevron.classList.add('hidden');
            } else if (!isExpanded && feeChevron) {
              feeChevron.classList.remove('hidden');
            }
            
            // Hide payroll menu chevron and dropdown when collapsed
            if (isExpanded && incomeMenu && incomeToggle && incomeChevron) {
              incomeMenu.classList.add('hidden');
              incomeToggle.setAttribute('aria-expanded', 'false');
              incomeChevron.classList.remove('rotate-180');
              incomeChevron.classList.add('hidden');
            } else if (!isExpanded && incomeChevron) {
              incomeChevron.classList.remove('hidden');
            }

            // Hide payroll menu chevron and dropdown when collapsed
            if (isExpanded && payrollMenu && payrollToggle && payrollChevron) {
              payrollMenu.classList.add('hidden');
              payrollToggle.setAttribute('aria-expanded', 'false');
              payrollChevron.classList.remove('rotate-180');
              payrollChevron.classList.add('hidden');
            } else if (!isExpanded && payrollChevron) {
              payrollChevron.classList.remove('hidden');
            }

            // Hide loan menu chevron and dropdown when collapsed
            if (isExpanded && loanMenu && loanToggle && loanChevron) {
              loanMenu.classList.add('hidden');
              loanToggle.setAttribute('aria-expanded', 'false');
              loanChevron.classList.remove('rotate-180');
              loanChevron.classList.add('hidden');
            } else if (!isExpanded && loanChevron) {
              loanChevron.classList.remove('hidden');
            }
            
            // Hide vendor menu chevron and dropdown when collapsed
            if (isExpanded && vendorMenu && vendorToggle && vendorChevron) {
              vendorMenu.classList.add('hidden');
              vendorToggle.setAttribute('aria-expanded', 'false');
              vendorChevron.classList.remove('rotate-180');
              vendorChevron.classList.add('hidden');
            } else if (!isExpanded && vendorChevron) {
              vendorChevron.classList.remove('hidden');
            }
            
            // Hide budget menu chevron and dropdown when collapsed
            if (isExpanded && budgetMenu && budgetToggle && budgetChevron) {
              budgetMenu.classList.add('hidden');
              budgetToggle.setAttribute('aria-expanded', 'false');
              budgetChevron.classList.remove('rotate-180');
              budgetChevron.classList.add('hidden');
            } else if (!isExpanded && budgetChevron) {
              budgetChevron.classList.remove('hidden');
            }

            // Hide reports menu chevron and dropdown when collapsed
            if (isExpanded && reportsMenu && reportsToggle && reportsChevron) {
              reportsMenu.classList.add('hidden');
              reportsToggle.setAttribute('aria-expanded', 'false');
              reportsChevron.classList.remove('rotate-180');
              reportsChevron.classList.add('hidden');
            } else if (!isExpanded && reportsChevron) {
              reportsChevron.classList.remove('hidden');
            }
            
            // Hide fee menu labels
            if (feeMenu) {
              feeMenu.querySelectorAll('.nav-label').forEach(label => {
                label.classList.toggle('hidden', isExpanded);
              });
            }
            
            // Hide payroll menu labels
            if (incomeMenu) {
              incomeMenu.querySelectorAll('.nav-label').forEach(label => {
                label.classList.toggle('hidden', isExpanded);
              });
            }

            // Hide payroll menu labels
            if (payrollMenu) {
              payrollMenu.querySelectorAll('.nav-label').forEach(label => {
                label.classList.toggle('hidden', isExpanded);
              });
            }

            // Hide loan menu labels
            if (loanMenu) {
              loanMenu.querySelectorAll('.nav-label').forEach(label => {
                label.classList.toggle('hidden', isExpanded);
              });
            }
            
            // Hide vendor menu labels
            if (vendorMenu) {
              vendorMenu.querySelectorAll('.nav-label').forEach(label => {
                label.classList.toggle('hidden', isExpanded);
              });
            }
            
            // Hide budget menu labels
            if (budgetMenu) {
              budgetMenu.querySelectorAll('.nav-label').forEach(label => {
                label.classList.toggle('hidden', isExpanded);
              });
            }

            // Hide reports menu labels
            if (reportsMenu) {
              reportsMenu.querySelectorAll('.nav-label').forEach(label => {
                label.classList.toggle('hidden', isExpanded);
              });
            }
            
            sidebar.querySelector('.brand-text')?.classList.toggle('hidden', isExpanded); 
            sidebar.querySelector('.brand-icon')?.classList.toggle('hidden', isExpanded);
            collapseBtn.querySelector('i')?.classList.toggle('rotate-180', isExpanded);

            // logout compact toggle (simple class toggles)
            const logoutBtn = document.getElementById('logout-btn');
            const label = logoutBtn?.querySelector('.logout-label');
            const iconWrap = logoutBtn?.querySelector('.logout-icon');
            if (logoutBtn){
              if (isExpanded){
                // switch to compact
                logoutBtn.classList.add('inline-flex','items-center','justify-center','w-10','h-10','mx-auto','my-2');
                if (iconWrap) { iconWrap.classList.remove('absolute','left-3','top-1/2','-translate-y-1/2'); iconWrap.classList.add('flex','items-center','justify-center'); }
                if (label) label.classList.add('hidden');
              } else {
                // restore
                logoutBtn.classList.remove('inline-flex','items-center','justify-center','w-10','h-10','mx-auto','my-2');
                if (iconWrap) { iconWrap.classList.remove('flex','items-center','justify-center'); iconWrap.classList.add('absolute','left-3','top-1/2','-translate-y-1/2'); }
                if (label) label.classList.remove('hidden');
              }
            }
          });
        }

        // date and logout
        const dateEl = document.getElementById('date-text'); if (dateEl) dateEl.textContent = new Date().toLocaleDateString('en-US', { weekday:'short', year:'numeric', month:'short', day:'numeric' });

    });

</script>
</html>