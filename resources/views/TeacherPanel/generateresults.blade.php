<x-Teacher-sidebar>
    <main class="flex-1 md:ml-64 p-6 md:p-10 min-w-0 overflow-x-auto">
        <div class="max-w-7xl mx-auto min-w-0">
          <header class="relative bg-white p-4 md:p-6 rounded-lg shadow-sm mb-6">
            <div class="absolute left-0 top-0 bottom-0 w-1 rounded-l-lg bg-indigo-800 opacity-25"></div>
            <div class="flex items-center gap-3 relative pl-3 md:pl-4">
              <button id="sidebarToggle" class="md:hidden p-2 bg-indigo-600 text-white rounded"><i class="bi bi-list"></i></button>
              <div>
                <h1 class="text-xl md:text-2xl font-bold text-indigo-800">Generate Exam Results</h1>
                <p class="text-sm text-gray-500">Compute totals, averages, and class ranks.</p>
              </div>
            </div>
          </header>

          @if(session('success'))<div class="mb-4 px-4 py-3 rounded bg-green-50 border border-green-200 text-green-800">{{ session('success') }}</div>@endif
          @if($errors->any())<div class="mb-4 px-4 py-3 rounded bg-red-50 border border-red-200 text-red-800"><ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

          <section class="bg-white p-6 rounded-lg shadow-sm mb-6">
            <form method="GET" action="{{ route('teacher.generateresults') }}" class="grid grid-cols-1 md:grid-cols-3 gap-3">
              <select name="exam_id" required class="border rounded px-3 py-2" onchange="this.form.submit()">
                <option value="">Select exam</option>
                @foreach($exams as $item)
                  <option value="{{ $item->id }}" @selected(($exam->id ?? null) == $item->id)>{{ $item->label() }}</option>
                @endforeach
              </select>
              <select name="class_id" required class="border rounded px-3 py-2">
                <option value="">Select class</option>
                @foreach($classes as $class)
                  <option value="{{ $class->id }}" @selected($classId == $class->id)>{{ $class->name }}</option>
                @endforeach
              </select>
              <button class="bg-indigo-600 text-white rounded px-3 py-2">Load</button>
            </form>
          </section>

          @if($exam && $classId)
            @if($missing->isNotEmpty())
              <div class="mb-4 px-4 py-3 rounded bg-amber-50 border border-amber-200 text-amber-800">
                Missing marks: {{ $missing->map(fn($row) => $row->availablesubject->subject_name ?? 'Subject')->join(', ') }}
              </div>
            @endif

            <section class="bg-white p-6 rounded-lg shadow-sm">
              <div class="flex justify-end gap-2 mb-4">
                @unless($exam->isPublished())
                  <form method="POST" action="{{ route('teacher.savegeneratedresults') }}">
                    @csrf
                    <input type="hidden" name="exam_id" value="{{ $exam->id }}">
                    <input type="hidden" name="class_id" value="{{ $classId }}">
                    <button class="px-3 py-2 bg-green-600 text-white rounded">{{ $saved ? 'Regenerate' : 'Save results' }}</button>
                  </form>
                  <form method="POST" action="{{ route('teacher.exams.publish', $exam->id) }}">@csrf<button class="px-3 py-2 bg-indigo-600 text-white rounded">Publish exam</button></form>
                @else
                  <span class="text-sm text-green-700">Published</span>
                @endunless
              </div>

              <div class="overflow-x-auto">
                <table class="w-full text-sm">
                  <thead class="bg-indigo-50 text-indigo-700 text-left">
                    <tr>
                      <th class="p-3">Rank</th>
                      <th class="p-3">Student</th>
                      @foreach($subjects as $subject)<th class="p-3 text-center">{{ $subject->subject_name }}</th>@endforeach
                      <th class="p-3 text-right">Total</th>
                      <th class="p-3 text-right">Average</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse($students as $student)
                      <tr class="border-t">
                        <td class="p-3">{{ $resultSummaries[$student->id]['rank'] ?? '—' }}</td>
                        <td class="p-3">{{ $student->fname }} {{ $student->lname }}</td>
                        @foreach($subjects as $subject)
                          @php $score = $examResults->where('student_id', $student->id)->where('subject_id', $subject->id)->first(); @endphp
                          <td class="p-3 text-center">{{ $score->score ?? '—' }}</td>
                        @endforeach
                        <td class="p-3 text-right">{{ $resultSummaries[$student->id]['total_score'] ?? '—' }}</td>
                        <td class="p-3 text-right">{{ isset($resultSummaries[$student->id]) ? number_format($resultSummaries[$student->id]['average_score'], 2) : '—' }}</td>
                      </tr>
                    @empty
                      <tr><td colspan="6" class="p-6 text-center text-gray-500">No marks posted for this class yet.</td></tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </section>
          @endif
        </div>
    </main>
</x-Teacher-sidebar>
