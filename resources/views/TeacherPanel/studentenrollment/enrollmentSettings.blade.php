<x-Teacher-sidebar>
    <main class="flex-1 md:ml-64 p-6 md:p-10 min-w-0 overflow-x-auto">
        <div class="max-w-3xl mx-auto space-y-6">
            <header class="bg-white p-4 md:p-6 rounded-lg shadow-sm border-l-4 border-indigo-600">
                <div class="flex items-center gap-3">
                    <button id="sidebarToggle" class="md:hidden p-2 bg-indigo-600 text-white rounded"><i class="bi bi-list"></i></button>
                    <div>
                        <h1 class="text-xl md:text-2xl font-bold text-indigo-800">Enrollment Settings</h1>
                        <p class="text-sm text-gray-500">Open applications, set the interview fee, and class seats.</p>
                    </div>
                </div>
            </header>

            @if(session('success'))
                <div class="px-4 py-3 rounded bg-green-50 border border-green-200 text-green-800">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="px-4 py-3 rounded bg-red-50 border border-red-200 text-red-800">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('teacher.studentenrollment.settings.save') }}" class="bg-white rounded-lg shadow-sm p-6 space-y-6">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Academic year</label>
                        <input name="academic_year" value="{{ old('academic_year', $setting->academic_year) }}" class="w-full border rounded-md px-3 py-2 text-sm" placeholder="2026-2027">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Interview fee</label>
                        <input type="number" step="0.01" min="0" name="interview_fee" value="{{ old('interview_fee', $fee) }}" class="w-full border rounded-md px-3 py-2 text-sm">
                        <p class="text-xs text-gray-500 mt-1">0 means Passed does not require payment. Accountant still records payments.</p>
                    </div>
                </div>

                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <input type="checkbox" name="applications_open" value="1" @checked(old('applications_open', $setting->applications_open))>
                    Applications open
                </label>

                <div>
                    <h2 class="text-sm font-semibold text-gray-800 mb-3">Class capacity</h2>
                    <div class="space-y-2">
                        @foreach($classes as $class)
                            <div class="flex items-center gap-3">
                                <div class="w-32 text-sm">{{ $class->name }}</div>
                                <input type="number" min="1" name="capacity[{{ $class->id }}]" value="{{ old('capacity.'.$class->id, $class->capacity) }}" placeholder="No limit" class="w-32 border rounded-md px-3 py-2 text-sm">
                                <span class="text-xs text-gray-500">{{ $class->students_count }} enrolled</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <button class="bg-indigo-600 text-white px-4 py-2 rounded-md text-sm">Save settings</button>
            </form>
        </div>
    </main>
</x-Teacher-sidebar>
