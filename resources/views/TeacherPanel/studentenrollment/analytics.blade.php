<x-Teacher-sidebar>
    <main class="flex-1 md:ml-64 p-6 md:p-10 min-w-0 overflow-x-auto">
        <div class="max-w-7xl mx-auto">
            <header class="bg-white p-4 md:p-6 rounded-lg shadow-sm mb-6 border-l-4 border-indigo-600">
                <div class="flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <button id="sidebarToggle" class="md:hidden p-2 bg-indigo-600 text-white rounded"><i class="bi bi-list"></i></button>
                        <div>
                            <h1 class="text-xl md:text-2xl font-bold text-indigo-800">Enrollment Analytics</h1>
                            <p class="text-sm text-gray-500 mt-1">Application pipeline for your school</p>
                        </div>
                    </div>
                    <a href="{{ route('teacher.studentenrollment.applicants') }}" class="text-sm text-indigo-600">View applicants</a>
                </div>
            </header>

            <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                @foreach([
                    ['label' => 'Pending', 'value' => $stats['pending']],
                    ['label' => 'Interview', 'value' => $stats['approved']],
                    ['label' => 'Passed', 'value' => $stats['passed']],
                    ['label' => 'Admitted', 'value' => $stats['admitted']],
                    ['label' => 'Rejected / Failed', 'value' => $stats['rejected']],
                ] as $kpi)
                <div class="p-4 bg-white rounded-lg shadow-sm">
                    <div class="text-sm text-gray-500">{{ $kpi['label'] }}</div>
                    <div class="text-2xl font-semibold text-indigo-800">{{ $kpi['value'] }}</div>
                </div>
                @endforeach
            </section>
        </div>
    </main>
</x-Teacher-sidebar>
