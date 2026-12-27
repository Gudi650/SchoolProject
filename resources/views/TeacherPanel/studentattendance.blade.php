<x-Teacher-sidebar>
  <main class="flex-1 md:ml-64 p-6 md:p-10 min-w-0 overflow-x-auto">
    <div class="max-w-7xl mx-auto min-w-0">
      <header class="relative bg-white p-4 md:p-6 rounded-lg shadow-sm mb-6">
        <div class="absolute left-0 top-0 bottom-0 w-1 rounded-l-lg bg-indigo-800 opacity-25"></div>
        <div class="flex items-center justify-between gap-4 relative pl-3 md:pl-4">
          <div class="flex items-center gap-3">
            <button id="sidebarToggle" class="md:hidden p-2 bg-indigo-600 text-white rounded"><i class="bi bi-list"></i></button>
            <div>
              <h1 class="text-xl md:text-2xl font-bold text-indigo-800">Attendance Records</h1>
              <p class="text-sm text-gray-500">{{ $className }}</p>
            </div>
          </div>
          <a href="{{ route('studentattendancereport.export') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-md bg-indigo-600 text-white text-sm">Export CSV</a>
        </div>
      </header>

      <section class="bg-white p-4 rounded-lg shadow mb-6">
        <livewire:student-attendance-table :classId="$classId" :schoolId="$schoolId" />
      </section>

      <a href="{{ route('teacher.registerstudentattendance.view') }}" class="inline-flex items-center gap-2 bg-indigo-600 text-white px-3 py-2 rounded">Register attendance</a>
    </div>
  </main>
</x-Teacher-sidebar>
