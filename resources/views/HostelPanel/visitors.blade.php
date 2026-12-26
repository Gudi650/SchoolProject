<x-Hostel-sidebar>
  <x-slot name="title">Visitors</x-slot>
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
      <h1 class="text-2xl font-bold">Visitors</h1>
      <p class="text-sm text-slate-500 mt-1">Gate log for today</p>
    </div>
    <button type="button" data-open-modal="#visitor" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg">
      <i data-lucide="plus" class="w-4 h-4"></i> Log visitor
    </button>
  </div>
  <section class="grid grid-cols-3 gap-4 mb-6">
    <article class="bg-white rounded-xl border p-4"><p class="text-xs text-slate-500">On site</p><p class="text-2xl font-bold">3</p></article>
    <article class="bg-white rounded-xl border p-4"><p class="text-xs text-slate-500">Checked out</p><p class="text-2xl font-bold">11</p></article>
    <article class="bg-white rounded-xl border p-4"><p class="text-xs text-slate-500">Today</p><p class="text-2xl font-bold">14</p></article>
  </section>
  <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <table class="w-full text-sm">
      <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr>
        <th class="px-5 py-3 text-left">Visitor</th><th class="px-5 py-3 text-left">Student</th><th class="px-5 py-3 text-left">In</th><th class="px-5 py-3 text-left">Out</th><th class="px-5 py-3 text-left">Status</th>
      </tr></thead>
      <tbody class="divide-y divide-slate-100">
        @foreach ([['Mama Asha','Amina Juma','09:10','—','On site'],['John Mtei','Grace Mtei','10:02','11:20','Left'],['Mr Ally','Neema Ally','13:40','—','On site']] as $r)
          <tr class="hover:bg-slate-50">
            <td class="px-5 py-3 font-medium">{{ $r[0] }}</td>
            <td class="px-5 py-3">{{ $r[1] }}</td>
            <td class="px-5 py-3">{{ $r[2] }}</td>
            <td class="px-5 py-3">{{ $r[3] }}</td>
            <td class="px-5 py-3"><span class="text-xs px-2 py-1 rounded-full {{ $r[4]==='On site' ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-100 text-slate-600' }}">{{ $r[4] }}</span></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  <div id="visitor" data-modal class="hidden fixed inset-0 z-50 bg-slate-900/40 grid place-items-center p-4">
    <div class="bg-white rounded-xl w-full max-w-md p-6 shadow-xl">
      <h3 class="font-semibold mb-4">Log visitor</h3>
      <div class="space-y-3">
        <label class="block text-sm font-medium text-slate-700">Visitor name
          <input class="mt-1 w-full border rounded-lg px-3 py-2 text-sm font-normal" placeholder="Full name" />
        </label>
        <label class="block text-sm font-medium text-slate-700">Student
          <input class="mt-1 w-full border rounded-lg px-3 py-2 text-sm font-normal" placeholder="Student being visited" />
        </label>
        <label class="block text-sm font-medium text-slate-700">Phone
          <input class="mt-1 w-full border rounded-lg px-3 py-2 text-sm font-normal" placeholder="07xx xxx xxx" />
        </label>
      </div>
      <div class="mt-5 flex justify-end gap-2">
        <button data-close-modal class="px-4 py-2 text-sm border rounded-lg">Cancel</button>
        <button data-close-modal class="px-4 py-2 text-sm bg-indigo-600 text-white rounded-lg">Save</button>
      </div>
    </div>
  </div>
</x-Hostel-sidebar>
