<x-Hostel-sidebar>
  <x-slot name="title">Check-in/out</x-slot>
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
      <h1 class="text-2xl font-bold">Check-in / out</h1>
      <p class="text-sm text-slate-500 mt-1">Record arrival, keys, and checkout</p>
    </div>
    <button type="button" data-open-modal="#checkin" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg">
      <i data-lucide="log-in" class="w-4 h-4"></i> New check-in
    </button>
  </div>
  <div class="flex gap-2 mb-4">
    <button class="px-3 py-1.5 text-sm rounded-lg bg-indigo-50 text-indigo-700">In residence</button>
    <button class="px-3 py-1.5 text-sm rounded-lg bg-slate-100 text-slate-600">Due checkout</button>
  </div>
  <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <table class="w-full text-sm">
      <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr>
        <th class="px-5 py-3 text-left">Student</th><th class="px-5 py-3 text-left">Room</th><th class="px-5 py-3 text-left">Guardian</th><th class="px-5 py-3 text-left">Keys</th><th class="px-5 py-3 text-left">Since</th><th class="px-5 py-3"></th>
      </tr></thead>
      <tbody class="divide-y divide-slate-100">
        @foreach ([['Amina Juma','C-02','Mama Amina','Issued','12 Jan'],['Neema Ally','C-02','Mr Ally','Issued','14 Jan'],['Hassan Ally','A-04','Mama Hassan','Issued','10 Jan'],['Peter Mushi','B-12','Mr Mushi','Pending','—']] as $r)
          <tr class="hover:bg-slate-50">
            <td class="px-5 py-3 font-medium">{{ $r[0] }}</td>
            <td class="px-5 py-3">{{ $r[1] }}</td>
            <td class="px-5 py-3 text-slate-600">{{ $r[2] }}</td>
            <td class="px-5 py-3">{{ $r[3] }}</td>
            <td class="px-5 py-3 text-slate-600">{{ $r[4] }}</td>
            <td class="px-5 py-3 text-right"><button class="text-xs font-medium text-rose-600">Check out</button></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>

  <div id="checkin" data-modal class="hidden fixed inset-0 z-50 bg-slate-900/40 grid place-items-center p-4">
    <div class="bg-white rounded-xl w-full max-w-md p-6 shadow-xl">
      <h3 class="font-semibold mb-4">Check in student</h3>
      <div class="space-y-3">
        <label class="block text-sm font-medium text-slate-700">Student
          <input class="mt-1 w-full border rounded-lg px-3 py-2 text-sm font-normal" placeholder="Student name" />
        </label>
        <label class="block text-sm font-medium text-slate-700">Guardian name
          <input class="mt-1 w-full border rounded-lg px-3 py-2 text-sm font-normal" placeholder="Parent or guardian" />
        </label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" checked /> Issue room key</label>
      </div>
      <div class="mt-5 flex justify-end gap-2">
        <button data-close-modal class="px-4 py-2 text-sm border rounded-lg">Cancel</button>
        <button data-close-modal class="px-4 py-2 text-sm bg-indigo-600 text-white rounded-lg">Confirm check-in</button>
      </div>
    </div>
  </div>
</x-Hostel-sidebar>
