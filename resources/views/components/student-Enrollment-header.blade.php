<!-- Header -->
<div class="mb-10 text-center">
    <div class="inline-flex items-center justify-center p-3 bg-blue-600 rounded-xl shadow-lg mb-4">
        <svg class="w-8 h-8 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
            <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
        </svg>
    </div>
    <h1 class="text-3xl font-bold text-slate-900 tracking-tight">Student Enrollment</h1>
    <p class="mt-2 text-slate-600">New student registration form{{ !empty($academicYear) ? ' for academic year '.$academicYear : '' }}</p>
</div>

<!-- End Header -->