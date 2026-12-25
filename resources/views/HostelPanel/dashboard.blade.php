<x-Hostel-sidebar>
  <x-slot name="title">Hostel Dashboard</x-slot>

  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
      <h1 class="text-2xl font-bold">Hostel overview</h1>
      <p class="text-sm text-slate-500 mt-1">{{ now()->format('l, M j, Y') }}</p>
    </div>
    <a href="{{ route('hostel.allocations') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 shadow-sm">
      <i data-lucide="user-plus" class="w-4 h-4"></i> Allocate bed
    </a>
  </div>

  <div class="mb-6 flex flex-wrap gap-2">
    <a href="{{ route('hostel.rooms') }}" class="text-xs px-3 py-1 rounded-full bg-amber-50 text-amber-800 border border-amber-200">Room B-12 is full</a>
    <a href="{{ route('hostel.fees') }}" class="text-xs px-3 py-1 rounded-full bg-red-50 text-red-700 border border-red-200">2 unpaid hostel fees</a>
    <a href="{{ route('hostel.checkin') }}" class="text-xs px-3 py-1 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200">1 overdue check-out</a>
  </div>

  <div class="bg-gradient-to-br from-indigo-600 to-indigo-700 rounded-xl p-6 lg:p-8 text-white shadow-xl mb-6">
    <div class="flex items-start justify-between gap-4">
      <div>
        <p class="text-indigo-100 text-sm font-medium mb-2">Occupancy</p>
        <h2 class="text-4xl font-bold mb-2">86%</h2>
        <p class="text-indigo-100 text-sm">172 residents · 28 vacant beds · 4 buildings</p>
      </div>
      <div class="bg-white/20 p-4 rounded-xl"><i data-lucide="bed-double" class="w-8 h-8"></i></div>
    </div>
    <div class="mt-5 h-2 rounded-full bg-white/20 overflow-hidden"><div class="h-full bg-white rounded-full" style="width:86%"></div></div>
  </div>

  <section class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    @foreach ([['Residents','172','users','indigo'],['Vacant beds','28','bed','emerald'],['Pending','6','clock','amber'],['Incidents today','1','alert-triangle','rose']] as [$l,$n,$i,$c])
      <article class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-lg bg-{{ $c }}-50 text-{{ $c }}-600 grid place-items-center"><i data-lucide="{{ $i }}" class="w-5 h-5"></i></div>
          <div><p class="text-xs text-slate-500">{{ $l }}</p><p class="text-xl font-bold">{{ $n }}</p></div>
        </div>
      </article>
    @endforeach
  </section>

  <section class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">
    <article class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
      <div class="p-5 border-b border-slate-200 flex justify-between items-center">
        <h2 class="font-semibold">Recent allocations</h2>
        <a href="{{ route('hostel.allocations') }}" class="text-sm text-indigo-600">View all</a>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr>
            <th class="px-5 py-3 text-left">Student</th><th class="px-5 py-3 text-left">Room</th><th class="px-5 py-3 text-left">Bed</th><th class="px-5 py-3 text-left">Status</th>
          </tr></thead>
          <tbody class="divide-y divide-slate-100">
            @foreach ([['Amina Juma','A-04','2','Checked in'],['Peter Mushi','B-12','1','Pending'],['Neema Ally','C-02','3','Checked in'],['John Kimaro','A-08','4','Reserved']] as $r)
              <tr class="hover:bg-slate-50">
                <td class="px-5 py-3 font-medium">{{ $r[0] }}</td>
                <td class="px-5 py-3 text-slate-600">{{ $r[1] }}</td>
                <td class="px-5 py-3 text-slate-600">{{ $r[2] }}</td>
                <td class="px-5 py-3"><span class="text-xs px-2 py-1 rounded-full {{ $r[3]==='Checked in' ? 'bg-emerald-50 text-emerald-700' : ($r[3]==='Pending' ? 'bg-amber-50 text-amber-700' : 'bg-indigo-50 text-indigo-700') }}">{{ $r[3] }}</span></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </article>
    <article class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
      <h2 class="font-semibold mb-4">By building</h2>
      <div class="space-y-4">
        @foreach ([['Block A · Boys',92],['Block B · Boys',100],['Block C · Girls',78],['Block D · Girls',74]] as [$n,$p])
          <div>
            <div class="flex justify-between text-sm mb-1"><span>{{ $n }}</span><span class="text-slate-500">{{ $p }}%</span></div>
            <div class="h-2 bg-slate-100 rounded-full overflow-hidden"><div class="h-full {{ $p===100 ? 'bg-amber-500' : 'bg-indigo-500' }} rounded-full" style="width:{{ $p }}%"></div></div>
          </div>
        @endforeach
      </div>
    </article>
  </section>

  <section>
    <h2 class="text-sm font-semibold uppercase tracking-wider mb-4">Quick actions</h2>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
      @foreach ([['hostel.allocations','user-plus','Allocate'],['hostel.checkin','log-in','Check-in'],['hostel.visitors','users','Log visitor'],['hostel.incidents','alert-triangle','Report incident']] as [$rt,$ic,$lb])
        <a href="{{ route($rt) }}" class="flex flex-col items-center p-6 bg-white border border-slate-200 rounded-xl shadow-sm hover:bg-indigo-50 hover:border-indigo-200">
          <div class="p-3 rounded-xl bg-indigo-50 text-indigo-600 mb-3"><i data-lucide="{{ $ic }}" class="w-5 h-5"></i></div>
          <span class="text-sm font-medium">{{ $lb }}</span>
        </a>
      @endforeach
    </div>
  </section>
</x-Hostel-sidebar>
