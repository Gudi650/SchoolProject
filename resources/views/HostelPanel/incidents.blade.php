<x-Hostel-sidebar>
  <x-slot name="title">Incidents</x-slot>
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
      <h1 class="text-2xl font-bold">Incidents</h1>
      <p class="text-sm text-slate-500 mt-1">Discipline, health, and maintenance notes</p>
    </div>
    <button type="button" data-open-modal="#incident" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg">
      <i data-lucide="plus" class="w-4 h-4"></i> Report
    </button>
  </div>
  <div class="space-y-3">
    @foreach ([
      ['High','B-12','Peter Mushi','Missed night check','Today 21:10'],
      ['Medium','C-02','Neema Ally','Broken window latch','Yesterday'],
      ['Low','A-04','Hassan Ally','Noise after lights out','2 days ago'],
    ] as $r)
      <article class="bg-white rounded-xl border border-slate-200 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <div class="flex items-center gap-2 mb-1">
            <span class="text-xs px-2 py-0.5 rounded-full {{ $r[0]==='High' ? 'bg-rose-50 text-rose-700' : ($r[0]==='Medium' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600') }}">{{ $r[0] }}</span>
            <span class="text-xs text-slate-500">Room {{ $r[1] }}</span>
          </div>
          <p class="font-medium">{{ $r[3] }}</p>
          <p class="text-sm text-slate-500">{{ $r[2] }} · {{ $r[4] }}</p>
        </div>
        <button class="text-sm text-indigo-600">View</button>
      </article>
    @endforeach
  </div>
  <div id="incident" data-modal class="hidden fixed inset-0 z-50 bg-slate-900/40 grid place-items-center p-4">
    <div class="bg-white rounded-xl w-full max-w-md p-6 shadow-xl">
      <h3 class="font-semibold mb-4">Report incident</h3>
      <div class="space-y-3">
        <label class="block text-sm font-medium text-slate-700">Student
          <input class="mt-1 w-full border rounded-lg px-3 py-2 text-sm font-normal" placeholder="Student name" />
        </label>
        <label class="block text-sm font-medium text-slate-700">Room
          <input class="mt-1 w-full border rounded-lg px-3 py-2 text-sm font-normal" placeholder="e.g. A-04" />
        </label>
        <label class="block text-sm font-medium text-slate-700">Severity
          <select class="mt-1 w-full border rounded-lg px-3 py-2 text-sm font-normal"><option>Low</option><option>Medium</option><option>High</option></select>
        </label>
        <label class="block text-sm font-medium text-slate-700">Notes
          <textarea class="mt-1 w-full border rounded-lg px-3 py-2 text-sm font-normal" rows="3" placeholder="What happened"></textarea>
        </label>
      </div>
      <div class="mt-5 flex justify-end gap-2">
        <button data-close-modal class="px-4 py-2 text-sm border rounded-lg">Cancel</button>
        <button data-close-modal class="px-4 py-2 text-sm bg-indigo-600 text-white rounded-lg">Save</button>
      </div>
    </div>
  </div>
</x-Hostel-sidebar>
