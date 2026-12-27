<x-Teacher-sidebar>
    <main class="flex-1 md:ml-64 p-6 md:p-10 min-w-0 overflow-x-auto">
        <div class="max-w-7xl mx-auto min-w-0">
          <header class="relative bg-white p-4 md:p-6 rounded-lg shadow-sm mb-6">
            <div class="absolute left-0 top-0 bottom-0 w-1 rounded-l-lg bg-indigo-800 opacity-25"></div>
            <div class="flex items-center justify-between gap-4 relative pl-3 md:pl-4">
              <div class="flex items-center gap-3">
                <button id="sidebarToggle" class="md:hidden p-2 bg-indigo-600 text-white rounded"><i class="bi bi-list"></i></button>
                <div>
                  <h1 class="text-xl md:text-2xl font-bold text-indigo-800">Manage Exams</h1>
                  <p class="text-sm text-gray-500">Create an exam, open it for marks, then publish.</p>
                </div>
              </div>
            </div>
          </header>

          @if(session('success'))
            <div class="mb-4 px-4 py-3 rounded bg-green-50 border border-green-200 text-green-800">{{ session('success') }}</div>
          @endif
          @if(session('error'))
            <div class="mb-4 px-4 py-3 rounded bg-red-50 border border-red-200 text-red-800">{{ session('error') }}</div>
          @endif
          @if($errors->any())
            <div class="mb-4 px-4 py-3 rounded bg-red-50 border border-red-200 text-red-800">
              <ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
          @endif

          <section class="bg-white p-6 rounded-lg shadow-sm mb-6">
            <h2 class="text-lg font-semibold mb-4">Create exam</h2>
            <form method="POST" action="{{ route('teacher.exams.store') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3">
              @csrf
              <input name="name" required placeholder="Exam name e.g. Midterm" class="border rounded px-3 py-2" value="{{ old('name') }}">
              <input name="term" required placeholder="Term e.g. Term 1" class="border rounded px-3 py-2" value="{{ old('term') }}">
              <input type="date" name="exam_date" required class="border rounded px-3 py-2" value="{{ old('exam_date') }}">
              <button class="bg-indigo-600 text-white rounded px-3 py-2">Create draft</button>
              <div class="md:col-span-4">
                <p class="text-sm text-gray-600 mb-2">Classes</p>
                <div class="flex flex-wrap gap-3">
                  @foreach($classes as $class)
                    <label class="inline-flex items-center gap-2 text-sm border rounded px-3 py-2">
                      <input type="checkbox" name="class_ids[]" value="{{ $class->id }}" @checked(collect(old('class_ids', []))->contains($class->id))>
                      {{ $class->name }}
                    </label>
                  @endforeach
                </div>
              </div>
            </form>
          </section>

          <section class="bg-white p-6 rounded-lg shadow-sm">
            <h2 class="text-lg font-semibold mb-4">School exams</h2>
            <div class="overflow-x-auto">
              <table class="w-full text-sm">
                <thead class="bg-indigo-50 text-indigo-700 text-left">
                  <tr>
                    <th class="p-3">Exam</th>
                    <th class="p-3">Date</th>
                    <th class="p-3">Classes</th>
                    <th class="p-3">Status</th>
                    <th class="p-3">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse($exams as $exam)
                    <tr class="border-t">
                      <td class="p-3 font-medium">{{ $exam->label() }}</td>
                      <td class="p-3">{{ $exam->exam_date->format('M j, Y') }}</td>
                      <td class="p-3">{{ $exam->classes->pluck('name')->join(', ') }}</td>
                      <td class="p-3">
                        <span class="px-2 py-0.5 rounded-full text-xs {{ $exam->status === 'published' ? 'bg-green-100 text-green-800' : ($exam->status === 'open' ? 'bg-indigo-100 text-indigo-800' : 'bg-gray-100 text-gray-700') }}">{{ ucfirst($exam->status) }}</span>
                      </td>
                      <td class="p-3">
                        <div class="flex flex-wrap gap-2">
                          @if($exam->isDraft())
                            <form method="POST" action="{{ route('teacher.exams.open', $exam->id) }}">@csrf<button class="px-2 py-1 bg-indigo-600 text-white rounded text-xs">Open</button></form>
                          @endif
                          @if($exam->isOpen() || $exam->isPublished())
                            <a href="{{ route('teacher.postresults', ['exam_id' => $exam->id]) }}" class="px-2 py-1 border rounded text-xs">Marks</a>
                            <a href="{{ route('teacher.generateresults', ['exam_id' => $exam->id]) }}" class="px-2 py-1 border rounded text-xs">Generate</a>
                          @endif
                          @if($exam->isOpen())
                            <form method="POST" action="{{ route('teacher.exams.publish', $exam->id) }}">@csrf<button class="px-2 py-1 bg-green-600 text-white rounded text-xs">Publish</button></form>
                          @endif
                          @if($exam->isPublished())
                            <form method="POST" action="{{ route('teacher.exams.unpublish', $exam->id) }}">@csrf<button class="px-2 py-1 bg-amber-500 text-white rounded text-xs">Unpublish</button></form>
                          @endif
                        </div>
                      </td>
                    </tr>
                  @empty
                    <tr><td colspan="5" class="p-6 text-center text-gray-500">No exams yet.</td></tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </section>
        </div>
    </main>
</x-Teacher-sidebar>
