<x-Hostel-sidebar>
  <x-slot name="title">Hostel Fees</x-slot>
  <div class="mb-6">
    <h1 class="text-2xl font-bold">Hostel fees</h1>
    <p class="text-sm text-slate-500 mt-1">Warden view only. Payments are recorded by the accountant.</p>
  </div>
  <section class="grid grid-cols-3 gap-4 mb-6">
    <article class="bg-white rounded-xl border p-4"><p class="text-xs text-slate-500">Paid</p><p class="text-2xl font-bold text-emerald-600">148</p></article>
    <article class="bg-white rounded-xl border p-4"><p class="text-xs text-slate-500">Unpaid</p><p class="text-2xl font-bold text-rose-600">2</p></article>
    <article class="bg-white rounded-xl border p-4"><p class="text-xs text-slate-500">Partial</p><p class="text-2xl font-bold text-amber-600">22</p></article>
  </section>
  <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <table class="w-full text-sm">
      <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr>
        <th class="px-5 py-3 text-left">Student</th><th class="px-5 py-3 text-left">Room</th><th class="px-5 py-3 text-left">Amount</th><th class="px-5 py-3 text-left">Status</th>
      </tr></thead>
      <tbody class="divide-y divide-slate-100">
        @foreach ([['Amina Juma','C-02','150,000','Paid'],['Peter Mushi','B-12','150,000','Unpaid'],['Neema Ally','C-02','80,000','Partial'],['John Kimaro','A-08','150,000','Unpaid']] as $r)
          <tr class="hover:bg-slate-50">
            <td class="px-5 py-3 font-medium">{{ $r[0] }}</td>
            <td class="px-5 py-3">{{ $r[1] }}</td>
            <td class="px-5 py-3">{{ $r[2] }}</td>
            <td class="px-5 py-3"><span class="text-xs px-2 py-1 rounded-full {{ $r[3]==='Paid' ? 'bg-emerald-50 text-emerald-700' : ($r[3]==='Unpaid' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">{{ $r[3] }}</span></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</x-Hostel-sidebar>
