<x-Teacher-sidebar>
    <main class="flex-1 md:ml-64 p-6 md:p-10 min-w-0 overflow-x-auto">
        <div class="max-w-7xl mx-auto min-w-0">
          <header class="relative bg-white p-4 md:p-6 rounded-lg shadow-sm mb-6">
            <div class="absolute left-0 top-0 bottom-0 w-1 rounded-l-lg bg-indigo-800 opacity-25"></div>
            <div class="flex items-center gap-3 relative pl-3 md:pl-4">
              <button id="sidebarToggle" class="md:hidden p-2 bg-indigo-600 text-white rounded"><i class="bi bi-list"></i></button>
              <div>
                <h1 class="text-xl md:text-2xl font-bold text-indigo-800">Post Exam Results</h1>
                <p class="text-sm text-gray-500">Enter marks for an open exam and your assigned class/subject.</p>
              </div>
            </div>
          </header>

          @if(session('success'))<div class="mb-4 px-4 py-3 rounded bg-green-50 border border-green-200 text-green-800">{{ session('success') }}</div>@endif
          @if(session('error'))<div class="mb-4 px-4 py-3 rounded bg-red-50 border border-red-200 text-red-800">{{ session('error') }}</div>@endif
          @if($errors->any())<div class="mb-4 px-4 py-3 rounded bg-red-50 border border-red-200 text-red-800"><ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

          <section class="bg-white p-6 rounded-lg shadow-sm mb-6">
            <form method="GET" action="{{ route('teacher.postresults') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3">
              <select name="exam_id" required class="border rounded px-3 py-2">
                <option value="">Select exam</option>
                @foreach($openExams as $item)
                  <option value="{{ $item->id }}" @selected(($exam->id ?? null) == $item->id)>{{ $item->label() }} ({{ $item->status }})</option>
                @endforeach
              </select>
              <select name="class_id" required class="border rounded px-3 py-2">
                <option value="">Select class</option>
                @foreach($assigned->unique('class_id') as $row)
                  <option value="{{ $row->class_id }}" @selected($classId == $row->class_id)>{{ $row->classAvailable->name ?? 'Class' }}</option>
                @endforeach
              </select>
              <select name="subject_id" required class="border rounded px-3 py-2">
                <option value="">Select subject</option>
                @foreach($assigned as $row)
                  <option value="{{ $row->availablesubject_id }}" data-class="{{ $row->class_id }}" @selected($subjectId == $row->availablesubject_id && (!$classId || $classId == $row->class_id))>{{ $row->availablesubject->subject_name ?? 'Subject' }} · {{ $row->classAvailable->name ?? '' }}</option>
                @endforeach
              </select>
              <button class="bg-indigo-600 text-white rounded px-3 py-2">Load students</button>
            </form>
            @if($openExams->isEmpty())
              <p class="text-sm text-gray-500 mt-3">No open exams. <a href="{{ route('teacher.exams') }}" class="text-indigo-600">Create and open one first.</a></p>
            @endif
          </section>

          @if($exam && $classId && $subjectId)
            @if($locked)
              <div class="mb-4 px-4 py-3 rounded bg-amber-50 border border-amber-200 text-amber-800">This exam is published. Marks are locked.</div>
            @endif

            @if($studentresults->isEmpty() && !$locked)
              <section class="bg-white p-6 rounded-lg shadow-sm">
                <h2 class="text-lg font-semibold mb-4">Enter marks</h2>
                @if($students->isEmpty())
                  <p class="text-gray-500">No students in this class.</p>
                @else
                  <form method="POST" action="{{ route('teacher.postresults.submit') }}">
                    @csrf
                    <input type="hidden" name="exam_id" value="{{ $exam->id }}">
                    <input type="hidden" name="class_id" value="{{ $classId }}">
                    <input type="hidden" name="subject_id" value="{{ $subjectId }}">
                    <div class="overflow-x-auto">
                      <table class="w-full text-sm">
                        <thead class="bg-indigo-50 text-indigo-700 text-left"><tr><th class="p-3">Student</th><th class="p-3">Marks</th><th class="p-3">Remarks</th></tr></thead>
                        <tbody>
                          @foreach($students as $student)
                            <tr class="border-t">
                              <td class="p-3">{{ $student->fname }} {{ $student->lname }}<input type="hidden" name="student_id[]" value="{{ $student->id }}"></td>
                              <td class="p-3"><input type="number" name="score[]" min="0" max="100" required class="border rounded px-2 py-1 w-24"></td>
                              <td class="p-3"><input type="text" name="remarks[]" class="border rounded px-2 py-1 w-full" placeholder="Optional"></td>
                            </tr>
                          @endforeach
                        </tbody>
                      </table>
                    </div>
                    <button class="mt-4 px-4 py-2 bg-green-600 text-white rounded">Save results</button>
                  </form>
                @endif
              </section>
            @else
              <section class="bg-white p-6 rounded-lg shadow-sm">
                <div class="flex flex-wrap gap-4 mb-4 text-sm">
                  <div>Average: <strong>{{ $averagescore !== null ? round($averagescore, 1) : '—' }}</strong></div>
                  <div>Top: <strong>{{ $highestScore ?? '—' }}</strong></div>
                  <div>Lowest: <strong>{{ $lowestScore ?? '—' }}</strong></div>
                </div>
                <div class="overflow-x-auto">
                  <table class="w-full text-sm">
                    <thead class="bg-indigo-50 text-indigo-700 text-left"><tr><th class="p-3">Student</th><th class="p-3">Marks</th><th class="p-3">Remarks</th>@unless($locked)<th class="p-3">Action</th>@endunless</tr></thead>
                    <tbody>
                      @forelse($studentresults as $result)
                        <tr class="border-t">
                          <td class="p-3">{{ $result->students->fname ?? '' }} {{ $result->students->lname ?? '' }}</td>
                          <td class="p-3 font-medium">{{ $result->score }}</td>
                          <td class="p-3 text-gray-600">{{ $result->remarks ?: '—' }}</td>
                          @unless($locked)
                            <td class="p-3">
                              <button type="button" class="edit-row text-indigo-700 bg-indigo-50 px-2 py-1 rounded"
                                data-id="{{ $result->id }}"
                                data-name="{{ trim(($result->students->fname ?? '').' '.($result->students->lname ?? '')) }}"
                                data-marks="{{ $result->score }}"
                                data-remarks="{{ $result->remarks }}">Edit</button>
                            </td>
                          @endunless
                        </tr>
                      @empty
                        <tr><td colspan="4" class="p-4 text-center text-gray-500">No results posted yet.</td></tr>
                      @endforelse
                    </tbody>
                  </table>
                </div>
              </section>
            @endif
          @endif
        </div>
    </main>

    <div id="editRowModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-40">
      <div class="bg-white w-full max-w-md rounded-lg p-6 shadow-xl">
        <h2 class="text-lg font-semibold text-indigo-800 mb-4">Edit result</h2>
        <form method="POST" action="{{ route('teacher.editexamresults.submit') }}" class="space-y-3">
          @csrf
          <input type="hidden" name="exam_id" value="{{ $exam->id ?? '' }}">
          <input type="hidden" name="class_id" value="{{ $classId }}">
          <input type="hidden" name="subject_id" value="{{ $subjectId }}">
          <input type="hidden" id="editResultId" name="result_id">
          <input id="editStudent" class="w-full border rounded px-3 py-2" disabled>
          <input id="editMarks" type="number" name="score" min="0" max="100" class="w-full border rounded px-3 py-2">
          <input id="editRemarks" name="remarks" class="w-full border rounded px-3 py-2">
          <div class="flex justify-end gap-2">
            <button type="button" id="cancelEditBtn" class="px-3 py-2 border rounded">Cancel</button>
            <button class="px-3 py-2 bg-indigo-600 text-white rounded">Save</button>
          </div>
        </form>
      </div>
    </div>
    <script>
      const modal = document.getElementById('editRowModal');
      document.querySelectorAll('.edit-row').forEach(btn => btn.addEventListener('click', () => {
        document.getElementById('editResultId').value = btn.dataset.id;
        document.getElementById('editStudent').value = btn.dataset.name;
        document.getElementById('editMarks').value = btn.dataset.marks;
        document.getElementById('editRemarks').value = btn.dataset.remarks || '';
        modal.classList.remove('hidden'); modal.classList.add('flex');
      }));
      document.getElementById('cancelEditBtn')?.addEventListener('click', () => { modal.classList.add('hidden'); modal.classList.remove('flex'); });
      const classSelect = document.querySelector('select[name="class_id"]');
      const subjectSelect = document.querySelector('select[name="subject_id"]');
      function filterSubjects() {
        const classId = classSelect?.value;
        [...(subjectSelect?.options || [])].forEach(opt => {
          if (!opt.value) return;
          opt.hidden = classId && opt.dataset.class !== classId;
        });
        if (subjectSelect?.selectedOptions[0]?.hidden) subjectSelect.value = '';
      }
      classSelect?.addEventListener('change', filterSubjects);
      filterSubjects();
    </script>
</x-Teacher-sidebar>
