<x-Hostel-sidebar>
  <x-slot name="title">Allocations</x-slot>
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
      <h1 class="text-2xl font-bold">Allocations</h1>
      <p class="text-sm text-slate-500 mt-1">Assign students to vacant beds by gender</p>
    </div>
    <button type="button" data-open-modal="#allocate" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">
      <i data-lucide="user-plus" class="w-4 h-4"></i> Allocate
    </button>
  </div>
  <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="p-4 border-b flex flex-col sm:flex-row gap-3">
      <input class="flex-1 bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-sm" placeholder="Search student..." />
      <select class="bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-sm"><option>All status</option><option>Pending</option><option>Checked in</option><option>Reserved</option></select>
    </div>
    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr>
          <th class="px-5 py-3 text-left">Student</th><th class="px-5 py-3 text-left">Gender</th><th class="px-5 py-3 text-left">Room / Bed</th><th class="px-5 py-3 text-left">Status</th><th class="px-5 py-3"></th>
        </tr></thead>
        <tbody class="divide-y divide-slate-100">
          @foreach ([['Amina Juma','F','C-02 / 1','Checked in'],['Peter Mushi','M','B-12 / 1','Pending'],['John Kimaro','M','A-08 / 1','Reserved'],['Neema Ally','F','C-02 / 1','Checked in'],['Grace Mtei','F','C-02 / 2','Checked in']] as $r)
            <tr class="hover:bg-slate-50">
              <td class="px-5 py-3 font-medium">{{ $r[0] }}</td>
              <td class="px-5 py-3">{{ $r[1] }}</td>
              <td class="px-5 py-3 text-slate-600">{{ $r[2] }}</td>
              <td class="px-5 py-3"><span class="text-xs px-2 py-1 rounded-full {{ $r[3]==='Checked in' ? 'bg-emerald-50 text-emerald-700' : ($r[3]==='Pending' ? 'bg-amber-50 text-amber-700' : 'bg-indigo-50 text-indigo-700') }}">{{ $r[3] }}</span></td>
              <td class="px-5 py-3 text-right"><a href="{{ route('hostel.checkin') }}" class="text-indigo-600 text-xs font-medium">Check in</a></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>

  <div id="allocate" data-modal class="hidden fixed inset-0 z-50 bg-slate-900/40 grid place-items-center p-4">
    <div class="bg-white rounded-xl w-full max-w-lg p-6 shadow-xl">
      <h3 class="font-semibold mb-1">Allocate bed</h3>
      <p class="text-xs text-slate-500 mb-4">Only matching gender and vacant beds are listed.</p>
      <div class="space-y-3">
        <label class="block text-sm font-medium text-slate-700">Student
          <input class="mt-1 w-full border rounded-lg px-3 py-2 text-sm font-normal" placeholder="Search student" />
        </label>
        <label class="block text-sm font-medium text-slate-700">Building
          <select class="mt-1 w-full border rounded-lg px-3 py-2 text-sm font-normal"><option>Block C · Girls</option><option>Block D · Girls</option></select>
        </label>
        <label class="block text-sm font-medium text-slate-700">Vacant bed
          <select class="mt-1 w-full border rounded-lg px-3 py-2 text-sm font-normal"><option>C-02 · Bed 4 vacant</option><option>C-07 · Bed 2 vacant</option><option>D-01 · Bed 1 vacant</option></select>
        </label>
      </div>
      <div class="mt-5 flex justify-end gap-2">
        <button data-close-modal class="px-4 py-2 text-sm border rounded-lg">Cancel</button>
        <button data-close-modal class="px-4 py-2 text-sm bg-indigo-600 text-white rounded-lg">Confirm</button>
      </div>
    </div>
  </div>
</x-Hostel-sidebar>
