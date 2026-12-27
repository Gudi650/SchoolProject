<x-Teacher-sidebar>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <main class="flex-1 md:ml-64 p-6 md:p-10 min-w-0 overflow-x-auto">
        <div class="max-w-7xl mx-auto min-w-0">
          <header class="relative bg-white p-4 md:p-6 rounded-lg shadow-sm mb-6">
            <div class="absolute left-0 top-0 bottom-0 w-1 rounded-l-lg bg-indigo-800 opacity-25"></div>
            <div class="flex items-center gap-3 relative pl-3 md:pl-4">
              <button id="sidebarToggle" class="md:hidden p-2 bg-indigo-600 text-white rounded"><i class="bi bi-list"></i></button>
              <div>
                <h1 class="text-xl md:text-2xl font-bold text-indigo-800">Exam Results Analysis</h1>
                <p class="text-sm text-gray-500">Compare current marks with the previous exam.</p>
              </div>
            </div>
          </header>

          <section class="bg-white p-6 rounded-lg shadow-sm mb-6">
            <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-3">
              <select name="class_id" class="border rounded px-3 py-2">
                <option value="">Class</option>
                @foreach($classes as $class)<option value="{{ $class->id }}" @selected($classId == $class->id)>{{ $class->name }}</option>@endforeach
              </select>
              <select name="subject_id" class="border rounded px-3 py-2">
                <option value="">Subject</option>
                @foreach($subjects as $subject)<option value="{{ $subject->id }}" @selected($subjectId == $subject->id)>{{ $subject->subject_name }}</option>@endforeach
              </select>
              <select name="exam_id" class="border rounded px-3 py-2">
                <option value="">Current exam</option>
                @foreach($exams as $exam)<option value="{{ $exam->id }}" @selected($examId == $exam->id)>{{ $exam->label() }}</option>@endforeach
              </select>
              <button class="bg-indigo-600 text-white rounded px-3 py-2">Analyze</button>
            </form>
          </section>

          <section class="bg-white p-6 rounded-lg shadow-sm mb-6">
            <div class="flex justify-between mb-4">
              <div>
                <h2 class="text-lg font-semibold">Subject comparison</h2>
                <p class="text-sm text-gray-500">{{ $current?->label() ?? 'No exam' }} vs {{ $previous?->label() ?? 'no previous exam' }}</p>
              </div>
            </div>
            <div class="bg-gray-50 p-4 rounded-md"><canvas id="comparisonChart" height="280"></canvas></div>
            <div class="mt-4 grid grid-cols-2 gap-3">
              <div class="p-3 border rounded"><div class="text-sm text-gray-500">Current average</div><div id="avgCurrent" class="text-2xl font-bold">--</div></div>
              <div class="p-3 border rounded"><div class="text-sm text-gray-500">Previous average</div><div id="avgPrevious" class="text-2xl font-bold">--</div></div>
            </div>
            <div class="mt-4 overflow-x-auto">
              <table class="w-full text-sm">
                <thead class="bg-gray-100 text-left"><tr><th class="p-3">Student</th><th class="p-3">Current</th><th class="p-3">Previous</th><th class="p-3">Δ</th></tr></thead>
                <tbody>
                  @forelse($comparison as $row)
                    <tr class="border-t">
                      <td class="p-3">{{ $row['name'] }}</td>
                      <td class="p-3">{{ $row['current'] ?? '—' }}</td>
                      <td class="p-3">{{ $row['previous'] ?? '—' }}</td>
                      <td class="p-3">{{ is_numeric($row['current']) && is_numeric($row['previous']) ? ($row['current'] - $row['previous']) : '—' }}</td>
                    </tr>
                  @empty
                    <tr><td colspan="4" class="p-4 text-center text-gray-500">Choose class, subject, and exam to compare.</td></tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </section>

          <section class="bg-white p-6 rounded-lg shadow-sm">
            <h2 class="text-lg font-semibold mb-4">Class average over time</h2>
            <div class="bg-gray-50 p-4 rounded"><canvas id="classAvgChart" height="240"></canvas></div>
          </section>
        </div>
    </main>
    <script>
      const comparison = @json($comparison);
      const series = @json($series);
      const currentScores = comparison.map(r => r.current).filter(v => v !== null);
      const previousScores = comparison.map(r => r.previous).filter(v => v !== null);
      const avg = arr => arr.length ? (arr.reduce((a,b)=>a+b,0)/arr.length).toFixed(1) : '--';
      document.getElementById('avgCurrent').textContent = avg(currentScores);
      document.getElementById('avgPrevious').textContent = avg(previousScores);

      new Chart(document.getElementById('comparisonChart'), {
        type: 'line',
        data: {
          labels: comparison.map(r => r.name),
          datasets: [
            { label: 'Previous', data: comparison.map(r => r.previous), borderColor: 'rgba(99,102,241,0.8)', tension: 0.2 },
            { label: 'Current', data: comparison.map(r => r.current), borderColor: 'rgba(16,185,129,0.85)', tension: 0.2 }
          ]
        },
        options: { responsive: true, scales: { y: { beginAtZero: true, max: 100 } } }
      });

      const colors = ['rgba(99,102,241,0.85)','rgba(16,185,129,0.85)','rgba(234,88,12,0.85)','rgba(14,165,233,0.85)'];
      new Chart(document.getElementById('classAvgChart'), {
        type: 'line',
        data: {
          labels: series.exams || [],
          datasets: Object.keys(series.subjects || {}).map((name, i) => ({
            label: name, data: series.subjects[name], borderColor: colors[i % colors.length], tension: 0.2
          }))
        },
        options: { responsive: true, scales: { y: { beginAtZero: true, max: 100 } } }
      });
    </script>
</x-Teacher-sidebar>
