<x-Teacher-sidebar>
    <main class="flex-1 md:ml-64 p-6 md:p-10 min-w-0 overflow-x-auto">
        <div class="max-w-7xl mx-auto space-y-6">
            <header class="bg-white p-4 md:p-6 rounded-lg shadow-sm border-l-4 border-indigo-600">
                <div class="flex items-center gap-3">
                    <button id="sidebarToggle" class="md:hidden p-2 bg-indigo-600 text-white rounded"><i class="bi bi-list"></i></button>
                    <div>
                        <h1 class="text-xl md:text-2xl font-bold text-indigo-800">Applicants</h1>
                        <p class="text-sm text-gray-500">Review, interview, then admit into a class.</p>
                    </div>
                </div>
            </header>

            @if(session('success'))
                <div class="px-4 py-3 rounded bg-green-50 border border-green-200 text-green-800">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="px-4 py-3 rounded bg-red-50 border border-red-200 text-red-800">{{ session('error') }}</div>
            @endif

            @foreach([
                ['title' => 'Pending review', 'rows' => $pendingapplicants, 'empty' => 'No pending applications.'],
                ['title' => 'Approved for interview', 'rows' => $approvedapplicants, 'empty' => 'No applicants waiting for interview.'],
                ['title' => 'Passed — ready to admit', 'rows' => $passedapplicants, 'empty' => 'No passed applicants yet.'],
                ['title' => 'Admitted', 'rows' => $admittedapplicants, 'empty' => 'No admitted students yet.'],
                ['title' => 'Rejected / Failed', 'rows' => $rejectedapplicants, 'empty' => 'No rejected or failed applications.'],
            ] as $group)
                <section class="bg-white rounded-lg shadow-sm overflow-hidden">
                    <div class="p-4 border-b flex justify-between">
                        <h2 class="font-semibold text-gray-800">{{ $group['title'] }}</h2>
                        <span class="text-sm text-gray-500">{{ $group['rows']->count() }}</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-50 text-gray-600">
                                <tr>
                                    <th class="px-4 py-3">Student</th>
                                    <th class="px-4 py-3">Class</th>
                                    <th class="px-4 py-3">Applied</th>
                                    <th class="px-4 py-3">Status</th>
                                    <th class="px-4 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                @forelse($group['rows'] as $applicant)
                                    @php $en = $applicant->studentEnrollment; $p = $en?->parentEnrollment; @endphp
                                    <tr>
                                        <td class="px-4 py-3">
                                            <div class="font-medium">{{ $en->fname }} {{ $en->lname }}</div>
                                            <div class="text-xs text-gray-500">{{ $en->email ?? $p?->email }}</div>
                                        </td>
                                        <td class="px-4 py-3">{{ $applicant->gradeLabel() }}</td>
                                        <td class="px-4 py-3">{{ $applicant->created_at->format('M d, Y') }}</td>
                                        <td class="px-4 py-3 capitalize">{{ $applicant->status }}</td>
                                        <td class="px-4 py-3">
                                            <div class="flex flex-wrap justify-end gap-2">
                                                <button type="button" onclick="document.getElementById('app-{{ $applicant->id }}').classList.toggle('hidden')" class="px-2 py-1 border rounded">View</button>
                                                @if($applicant->status === 'pending')
                                                    <form method="POST" action="{{ route('teacher.studentenrollment.approveapplicant', $applicant->id) }}">@csrf<button class="px-2 py-1 bg-green-600 text-white rounded">Approve</button></form>
                                                    <form method="POST" action="{{ route('teacher.studentenrollment.rejectapplicant', $applicant->id) }}">@csrf<button class="px-2 py-1 bg-red-600 text-white rounded">Reject</button></form>
                                                @endif
                                                @if($applicant->status === 'approved')
                                                    <form method="POST" action="{{ route('teacher.studentenrollment.passapplicant', $applicant->id) }}">@csrf<button class="px-2 py-1 bg-green-600 text-white rounded">Passed</button></form>
                                                    <form method="POST" action="{{ route('teacher.studentenrollment.failapplicant', $applicant->id) }}">@csrf<button class="px-2 py-1 bg-red-600 text-white rounded">Failed</button></form>
                                                @endif
                                                @if($applicant->status === 'passed')
                                                    <form method="POST" action="{{ route('teacher.studentenrollment.admitapplicant', $applicant->id) }}" class="flex gap-2">
                                                        @csrf
                                                        <select name="class_id" class="border rounded px-2 py-1">
                                                            @foreach($classes as $class)
                                                                <option value="{{ $class->id }}" @selected($applicant->class_id == $class->id)>{{ $class->name }}</option>
                                                            @endforeach
                                                        </select>
                                                        @if($subclasses->isNotEmpty())
                                                            <select name="subclass_id" class="border rounded px-2 py-1">
                                                                <option value="">No subclass</option>
                                                                @foreach($subclasses as $subclass)
                                                                    <option value="{{ $subclass->id }}">{{ $subclass->subclass_name }}</option>
                                                                @endforeach
                                                            </select>
                                                        @endif
                                                        <button class="px-2 py-1 bg-indigo-600 text-white rounded">Admit</button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                    <tr id="app-{{ $applicant->id }}" class="hidden bg-gray-50">
                                        <td colspan="5" class="px-4 py-4 text-sm text-gray-700 space-y-1">
                                            <div><strong>Name:</strong> {{ $en->fname }} {{ $en->mname }} {{ $en->lname }}</div>
                                            <div><strong>DOB:</strong> {{ $en->date_of_birth }} · {{ $en->gender }}</div>
                                            <div><strong>Contact:</strong> {{ $en->phone }} · {{ $en->email }}</div>
                                            <div><strong>Address:</strong> {{ $en->street }} {{ $en->ward }} {{ $en->city }}</div>
                                            <div><strong>Guardian:</strong> {{ $p?->fname }} {{ $p?->lname }} · {{ $p?->relationship }} · {{ $p?->phone }} · {{ $p?->email }}</div>
                                            <div><strong>Previous school:</strong> {{ $applicant->previous_school_name ?: '—' }} · {{ $applicant->previous_grades ?: '—' }}</div>
                                            @if($applicant->birth_certificate)
                                                <a class="text-indigo-600" href="{{ asset('storage/'.$applicant->birth_certificate) }}" target="_blank">Birth certificate</a>
                                            @endif
                                            @foreach(json_decode($applicant->academic_records ?? '[]', true) ?: [] as $path)
                                                <a class="text-indigo-600 block" href="{{ asset('storage/'.$path) }}" target="_blank">Academic record</a>
                                            @endforeach
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">{{ $group['empty'] }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            @endforeach
        </div>
    </main>
</x-Teacher-sidebar>
