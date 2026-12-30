<x-Teacher-sidebar>
    <main class="flex-1 md:ml-64 p-6 md:p-10 min-w-0 overflow-x-auto">
      <div class="w-full min-w-0">
          <header class="relative bg-white p-4 md:p-6 rounded-lg shadow-sm mb-6">
            <div class="absolute left-0 top-0 bottom-0 w-1 rounded-l-lg bg-indigo-800 opacity-25"></div>
            <div class="flex items-center justify-between gap-4 relative pl-3 md:pl-4">
              <div class="flex items-center gap-3">
                <button id="sidebarToggle" aria-label="Open sidebar" class="md:hidden p-2 bg-indigo-600 text-white rounded"><i class="bi bi-list"></i></button>
                <div>
                  <h1 class="text-lg md:text-2xl font-bold text-indigo-800">Assign Classes & Subjects</h1>
                  <p class="hidden sm:block text-sm text-gray-500 mt-1">Assign which class section and subject each teacher will handle</p>
                </div>
              </div>
              <div class="flex items-center gap-3">
                <div class="text-sm text-gray-500 text-right">Good morning, Teacher</div>
                <div class="h-9 w-9 rounded-full bg-indigo-100 flex items-center justify-center text-indigo-700"><i class="bi bi-person-circle text-xl"></i></div>
              </div>
            </div>
          </header>

          @if(session('success'))<div class="mb-4 px-4 py-3 rounded bg-green-50 border border-green-200 text-green-800">{{ session('success') }}</div>@endif
          @if(session('error'))<div class="mb-4 px-4 py-3 rounded bg-red-50 border border-red-200 text-red-800">{{ session('error') }}</div>@endif

          <section class="mb-6">
            <input id="search" class="w-full md:w-1/2 border border-gray-200 px-3 py-2 rounded-md text-sm" placeholder="Search by name...">
          </section>

          <section class="bg-white p-4 rounded shadow-sm">
            <div class="overflow-x-auto hidden md:block">
              <table class="min-w-full divide-y divide-gray-100 bg-white">
                <thead class="bg-white">
                  <tr>
                    <th class="p-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Teacher</th>
                    <th class="p-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Current Assignments</th>
                    <th class="p-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Quick Assign</th>
                    <th class="p-4 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">Manage</th>
                  </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                  @forelse($teachers as $teacher)
                    <tr class="hover:bg-indigo-50/20 border-b border-gray-100 assign-row" data-name="{{ strtolower($teacher->fname.' '.$teacher->lname) }}">
                      <td class="p-4 align-middle">
                        <div class="font-medium text-sm text-gray-800">{{ $teacher->fname }} {{ $teacher->lname }}</div>
                        @if($teacher->subject_specialization)
                          <span class="text-xs bg-slate-100 text-slate-700 px-2 py-0.5 rounded-full">{{ $teacher->subject_specialization }}</span>
                        @endif
                      </td>
                      <td class="p-4 align-middle">
                        @forelse($assignedTeachers->where('teacher_id', $teacher->id) as $assigned)
                          <div class="inline-flex items-center gap-2 bg-indigo-50 text-indigo-700 px-2 py-0.5 rounded text-xs mb-1">
                            {{ $assigned->classAvailable->name ?? 'Class' }} • {{ $assigned->availablesubject->subject_name ?? 'Subject' }}
                          </div>
                        @empty
                          <div class="text-sm text-gray-400">No assignments</div>
                        @endforelse
                      </td>
                      <td class="p-4 align-middle">
                        <form method="POST" action="{{ route('teacher.assignsubjects.submit') }}" class="flex flex-wrap items-center gap-2">
                          @csrf
                          <input type="hidden" name="teacher_id" value="{{ $teacher->id }}">
                          <select name="class_id" class="border px-2 py-1 rounded text-sm" required>
                            @foreach($classes as $class)<option value="{{ $class->id }}">{{ $class->name }}</option>@endforeach
                          </select>
                          <select name="availablesubject_id" class="border px-2 py-1 rounded text-sm" required>
                            @foreach($subjects as $subject)<option value="{{ $subject->id }}">{{ $subject->subject_name }}</option>@endforeach
                          </select>
                          <button class="px-3 py-1 bg-indigo-600 text-white rounded text-sm">Assign</button>
                        </form>
                      </td>
                      <td class="p-4 align-middle text-center">
                        @foreach($assignedTeachers->where('teacher_id', $teacher->id) as $assigned)
                          <form method="POST" action="{{ route('teacher.assignsubjects.remove', $assigned->id) }}" class="inline">
                            @csrf @method('DELETE')
                            <button class="px-2 py-1 text-xs bg-red-100 text-red-600 rounded mb-1">Remove {{ $assigned->classAvailable->name ?? '' }} {{ $assigned->availablesubject->subject_name ?? '' }}</button>
                          </form>
                        @endforeach
                      </td>
                    </tr>
                  @empty
                    <tr><td colspan="4" class="p-4 text-sm text-red-600">No teachers found for your school.</td></tr>
                  @endforelse
                </tbody>
              </table>
            </div>

            <div class="md:hidden space-y-3">
              @foreach($teachers as $teacher)
                <div class="p-3 border rounded-md bg-white assign-row" data-name="{{ strtolower($teacher->fname.' '.$teacher->lname) }}">
                  <div class="font-medium text-sm">{{ $teacher->fname }} {{ $teacher->lname }}</div>
                  <div class="mt-2 flex flex-wrap gap-1">
                    @forelse($assignedTeachers->where('teacher_id', $teacher->id) as $assigned)
                      <span class="bg-indigo-50 text-indigo-700 px-2 py-0.5 rounded text-xs">{{ $assigned->classAvailable->name ?? 'Class' }} • {{ $assigned->availablesubject->subject_name ?? 'Subject' }}</span>
                    @empty
                      <span class="text-xs text-gray-400">Not assigned yet</span>
                    @endforelse
                  </div>
                  <form method="POST" action="{{ route('teacher.assignsubjects.submit') }}" class="mt-2 flex flex-wrap gap-2">
                    @csrf
                    <input type="hidden" name="teacher_id" value="{{ $teacher->id }}">
                    <select name="class_id" class="border px-2 py-1 rounded text-sm">@foreach($classes as $class)<option value="{{ $class->id }}">{{ $class->name }}</option>@endforeach</select>
                    <select name="availablesubject_id" class="border px-2 py-1 rounded text-sm">@foreach($subjects as $subject)<option value="{{ $subject->id }}">{{ $subject->subject_name }}</option>@endforeach</select>
                    <button class="px-3 py-1 bg-indigo-600 text-white rounded text-sm">Assign</button>
                  </form>
                  @foreach($assignedTeachers->where('teacher_id', $teacher->id) as $assigned)
                    <form method="POST" action="{{ route('teacher.assignsubjects.remove', $assigned->id) }}" class="mt-1">
                      @csrf @method('DELETE')
                      <button class="text-xs text-red-600">Remove {{ $assigned->classAvailable->name ?? '' }} {{ $assigned->availablesubject->subject_name ?? '' }}</button>
                    </form>
                  @endforeach
                </div>
              @endforeach
            </div>
          </section>
      </div>
    </main>
    <script>
      document.getElementById('search')?.addEventListener('input', function () {
        const q = this.value.toLowerCase();
        document.querySelectorAll('.assign-row').forEach(row => row.classList.toggle('hidden', q && !row.dataset.name.includes(q)));
      });
    </script>
</x-Teacher-sidebar>
