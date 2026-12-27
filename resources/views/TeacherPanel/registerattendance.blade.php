<x-Teacher-sidebar>
  <main class="flex-1 md:ml-64 p-6 md:p-10 min-w-0 overflow-x-auto">
    <div class="max-w-7xl mx-auto min-w-0">
      <header class="relative bg-white p-4 md:p-6 rounded-lg shadow-sm mb-6">
        <div class="absolute left-0 top-0 bottom-0 w-1 rounded-l-lg bg-indigo-800 opacity-25"></div>
        <div class="flex items-center gap-3 relative pl-3 md:pl-4">
          <button id="sidebarToggle" class="md:hidden p-2 bg-indigo-600 text-white rounded"><i class="bi bi-list"></i></button>
          <div>
            <h1 class="text-xl md:text-2xl font-bold text-indigo-800">Attendance Register</h1>
            <p class="text-sm text-gray-500">{{ $className }} · {{ $editing ? 'Editing saved register' : 'New register' }}</p>
          </div>
        </div>
      </header>

      @if(session('success'))<div class="mb-4 px-4 py-3 rounded bg-green-50 border border-green-200 text-green-800">{{ session('success') }}</div>@endif
      @if($errors->any())<div class="mb-4 px-4 py-3 rounded bg-red-50 border border-red-200 text-red-800"><ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

      <section class="bg-white p-6 rounded-lg shadow-sm">
        <form method="GET" action="{{ route('teacher.registerstudentattendance.view') }}" class="flex flex-wrap gap-3 items-end mb-6">
          <div>
            <label class="text-sm text-gray-600">Date</label>
            <input type="date" name="date" value="{{ $date }}" class="block border rounded px-3 py-2">
          </div>
          <button class="px-3 py-2 border rounded">Load date</button>
          <a href="{{ route('studentattendancereport') }}" class="px-3 py-2 text-indigo-600 text-sm">View records</a>
        </form>

        <form method="POST" action="{{ route('teacher.registerstudentattendance.save') }}">
          @csrf
          <input type="hidden" name="date" value="{{ $date }}">
          <div class="flex gap-2 mb-4">
            <button type="button" id="markAllPresent" class="px-3 py-2 bg-green-600 text-white rounded text-sm">All present</button>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-sm">
              <thead class="bg-indigo-50 text-indigo-700 text-left">
                <tr><th class="p-3">Student</th><th class="p-3">Status</th><th class="p-3">Note</th></tr>
              </thead>
              <tbody>
                @forelse($students as $student)
                  @php $row = $existing[$student->id] ?? null; $status = $row?->status ?? 1; @endphp
                  <tr class="border-t">
                    <td class="p-3">{{ $student->fname }} {{ $student->lname }}</td>
                    <td class="p-3">
                      <label class="mr-3"><input type="radio" class="status-radio" name="status[{{ $student->id }}]" value="1" @checked($status == 1)> Present</label>
                      <label><input type="radio" class="status-radio" name="status[{{ $student->id }}]" value="0" @checked($status == 0)> Absent</label>
                    </td>
                    <td class="p-3"><input type="text" name="note[{{ $student->id }}]" value="{{ $row->note ?? '' }}" class="border rounded px-2 py-1 w-full" placeholder="Optional"></td>
                  </tr>
                @empty
                  <tr><td colspan="3" class="p-6 text-center text-gray-500">No students in this class.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
          @if($students->isNotEmpty())
            <button class="mt-4 px-4 py-2 bg-indigo-600 text-white rounded">Save attendance</button>
          @endif
        </form>
      </section>
    </div>
  </main>
  <script>
    document.getElementById('markAllPresent')?.addEventListener('click', () => {
      document.querySelectorAll('input.status-radio[value="1"]').forEach(el => el.checked = true);
    });
  </script>
</x-Teacher-sidebar>
