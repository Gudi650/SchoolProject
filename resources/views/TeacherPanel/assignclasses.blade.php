<x-Teacher-sidebar>
    <style>
      .tc-avatar{ width:28px; height:28px; border-radius:9999px; display:inline-flex; align-items:center; justify-content:center; font-weight:600; background:#eef2ff; color:#3730a3; border:1px solid #e6e9f8; font-size:12px; }
      .table-card{ background:linear-gradient(180deg, #ffffff 0%, #fbfdff 100%); border:1px solid #eef2ff; border-radius:.75rem; box-shadow:0 6px 18px rgba(15,23,42,0.06); }
    </style>
    <main class="flex-1 md:ml-64 p-6 md:p-10 min-w-0 overflow-x-auto">
        <div class="max-w-7xl mx-auto min-w-0">
          <header class="relative bg-white p-4 md:p-6 rounded-lg shadow-sm mb-6">
            <div class="absolute left-0 top-0 bottom-0 w-1 rounded-l-lg bg-indigo-800 opacity-25"></div>
            <div class="flex items-center justify-between gap-4 relative pl-3 md:pl-4">
              <div class="flex items-center gap-3">
                <button id="sidebarToggle" aria-label="Open sidebar" class="md:hidden p-2 bg-indigo-600 text-white rounded shadow"><i class="bi bi-list"></i></button>
                <div>
                  <h1 class="text-lg md:text-2xl font-bold text-indigo-800">Assign Class Teachers</h1>
                  <p class="hidden sm:block text-sm text-gray-500 mt-1">Easily assign or update class teachers. All changes are instant and editable.</p>
                </div>
              </div>
              <div class="flex items-center gap-3">
                <div class="text-sm text-gray-500 text-right">Good morning, Teacher</div>
                <div class="h-9 w-9 rounded-full bg-indigo-100 flex items-center justify-center text-indigo-700 shadow-sm"><i class="bi bi-person-fill"></i></div>
              </div>
            </div>
          </header>

          @if(session('success'))<div class="mb-4 px-4 py-3 rounded bg-green-50 border border-green-200 text-green-800">{{ session('success') }}</div>@endif
          @if(session('error'))<div class="mb-4 px-4 py-3 rounded bg-red-50 border border-red-200 text-red-800">{{ session('error') }}</div>@endif

          <section class="mb-6 max-w-full mx-auto">
            <form action="{{ route('teacher.assignclasses.submit') }}" method="POST" class="flex flex-col md:flex-row md:items-end gap-4 bg-white p-4 rounded shadow">
              @csrf
              <div class="flex-1">
                <label class="block text-sm font-medium text-gray-700 mb-1">Class</label>
                <select name="class-available_id" class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-400" required>
                  <option value="">Select Class</option>
                  @foreach($classes as $class)<option value="{{ $class->id }}">{{ $class->name }}</option>@endforeach
                </select>
              </div>
              <div class="flex-1">
                <label class="block text-sm font-medium text-gray-700 mb-1">Teacher</label>
                <select name="teacher_id" class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-400" required>
                  <option value="">Select Teacher</option>
                  @foreach($classTeachers as $row)
                    <option value="{{ $row->teacher_id }}">{{ $row->teacher->fname }} {{ $row->teacher->lname }}</option>
                  @endforeach
                </select>
              </div>
              <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-6 py-2 rounded shadow transition">Assign</button>
            </form>
          </section>

          <section class="bg-white p-4 rounded shadow-sm">
            <div class="overflow-x-auto hidden md:block">
              <div class="table-card overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                  <thead class="bg-indigo-50">
                    <tr>
                      <th class="px-6 py-3 text-left text-xs font-medium text-indigo-700 uppercase tracking-wider">Class</th>
                      <th class="px-6 py-3 text-left text-xs font-medium text-indigo-700 uppercase tracking-wider">Class Teacher</th>
                      <th class="px-6 py-3 text-center text-xs font-medium text-indigo-700 uppercase tracking-wider">Actions</th>
                    </tr>
                  </thead>
                  <tbody class="bg-white divide-y divide-gray-100">
                    @foreach($classes as $class)
                      @php $assigned = $assignedByClass[$class->id] ?? null; @endphp
                      <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 font-medium">{{ $class->name }}</td>
                        <td class="px-6 py-4">
                          @if($assigned)
                            <div class="flex items-center gap-3">
                              <div class="tc-avatar">{{ strtoupper(substr($assigned->teacher->fname,0,1).substr($assigned->teacher->lname,0,1)) }}</div>
                              <div class="text-sm font-medium">{{ $assigned->teacher->fname }} {{ $assigned->teacher->lname }}</div>
                            </div>
                          @else
                            <span class="text-gray-500">No class teacher</span>
                          @endif
                        </td>
                        <td class="px-6 py-4 text-center">
                          @if($assigned)
                            <form method="POST" action="{{ route('teacher.assignclasses.unassign', $class->id) }}">
                              @csrf
                              <button class="inline-flex items-center gap-2 px-3 py-1 border rounded-full text-sm text-red-600 hover:bg-red-50">Unassign</button>
                            </form>
                          @endif
                        </td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            </div>

            <div class="md:hidden space-y-3">
              @foreach($classes as $class)
                @php $assigned = $assignedByClass[$class->id] ?? null; @endphp
                <article class="p-3 border rounded-md bg-white shadow-sm">
                  <div class="flex items-center justify-between gap-4">
                    <div>
                      <div class="font-medium">{{ $class->name }}</div>
                      <div class="text-xs text-gray-500">{{ $assigned ? $assigned->teacher->fname.' '.$assigned->teacher->lname : 'No class teacher' }}</div>
                    </div>
                    @if($assigned)
                      <form method="POST" action="{{ route('teacher.assignclasses.unassign', $class->id) }}">
                        @csrf
                        <button class="text-sm text-red-600">Unassign</button>
                      </form>
                    @endif
                  </div>
                </article>
              @endforeach
            </div>
          </section>
        </div>
    </main>
</x-Teacher-sidebar>
