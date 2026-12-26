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

  @if ($fullRooms->isNotEmpty() || $reserved > 0 || $visitorsOnSite > 0)
    <div class="mb-6 flex flex-wrap gap-2">
      @foreach ($fullRooms as $room)
        <a href="{{ route('hostel.rooms.show', $room) }}" class="text-xs px-3 py-1 rounded-full bg-amber-50 text-amber-800 border border-amber-200">Room {{ $room->building->code }}-{{ $room->room_number }} is full</a>
      @endforeach
      @if ($reserved > 0)
        <a href="{{ route('hostel.allocations') }}" class="text-xs px-3 py-1 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200">{{ $reserved }} reserved {{ $reserved === 1 ? 'bed' : 'beds' }}</a>
      @endif
      @if ($visitorsOnSite > 0)
        <a href="{{ route('hostel.visitors') }}" class="text-xs px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">{{ $visitorsOnSite }} {{ $visitorsOnSite === 1 ? 'visitor' : 'visitors' }} on site</a>
      @endif
    </div>
  @endif

  <div class="bg-gradient-to-br from-indigo-600 to-indigo-700 rounded-xl p-6 lg:p-8 text-white shadow-xl mb-6">
    <div class="flex items-start justify-between gap-4">
      <div>
        <p class="text-indigo-100 text-sm font-medium mb-2">Occupancy</p>
        <h2 class="text-4xl font-bold mb-2">{{ $occupancy }}%</h2>
        <p class="text-indigo-100 text-sm">{{ $residents }} {{ $residents === 1 ? 'resident' : 'residents' }} · {{ $vacantBeds }} vacant {{ $vacantBeds === 1 ? 'bed' : 'beds' }} · {{ $buildings->count() }} {{ $buildings->count() === 1 ? 'building' : 'buildings' }}</p>
      </div>
      <div class="bg-white/20 p-4 rounded-xl"><i data-lucide="bed-double" class="w-8 h-8"></i></div>
    </div>
    <div class="mt-5 h-2 rounded-full bg-white/20 overflow-hidden"><div class="h-full bg-white rounded-full" style="width:{{ $occupancy }}%"></div></div>
  </div>

  <section class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    @foreach ([['Residents', $residents, 'users', 'indigo'], ['Vacant beds', $vacantBeds, 'bed', 'emerald'], ['Reserved', $reserved, 'clock', 'amber'], ['Visitors on site', $visitorsOnSite, 'users', 'rose']] as [$l, $n, $i, $c])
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
            @forelse ($recentAllocations as $allocation)
              @php
                $student = $allocation->student;
                $bed = $allocation->bed;
                $room = $bed?->room;
                $label = $allocation->status === 'checked_in' ? 'Checked in' : 'Reserved';
              @endphp
              <tr class="hover:bg-slate-50">
                <td class="px-5 py-3 font-medium">{{ trim(($student->fname ?? '').' '.($student->lname ?? '')) }}</td>
                <td class="px-5 py-3 text-slate-600">{{ $room?->building?->code }}-{{ $room?->room_number }}</td>
                <td class="px-5 py-3 text-slate-600">{{ $bed?->bed_number }}</td>
                <td class="px-5 py-3"><span class="text-xs px-2 py-1 rounded-full {{ $allocation->status === 'checked_in' ? 'bg-emerald-50 text-emerald-700' : 'bg-indigo-50 text-indigo-700' }}">{{ $label }}</span></td>
              </tr>
            @empty
              <tr><td colspan="4" class="px-5 py-8 text-center text-slate-500">No allocations yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </article>
    <article class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
      <h2 class="font-semibold mb-4">By building</h2>
      <div class="space-y-4">
        @forelse ($buildings as $building)
          @php
            $beds = (int) $building->beds_count;
            $occ = (int) $building->occupied_beds_count;
            $pct = $beds > 0 ? (int) round($occ / $beds * 100) : 0;
            $gender = $building->gender === 'boys' ? 'Boys' : 'Girls';
          @endphp
          <a href="{{ route('hostel.rooms', ['building' => $building->code]) }}" class="block">
            <div class="flex justify-between text-sm mb-1"><span>{{ $building->name }} · {{ $gender }}</span><span class="text-slate-500">{{ $pct }}%</span></div>
            <div class="h-2 bg-slate-100 rounded-full overflow-hidden"><div class="h-full {{ $beds > 0 && $occ === $beds ? 'bg-amber-500' : 'bg-indigo-500' }} rounded-full" style="width:{{ $pct }}%"></div></div>
          </a>
        @empty
          <p class="text-sm text-slate-500">No buildings yet.</p>
        @endforelse
      </div>
    </article>
  </section>

  <section>
    <h2 class="text-sm font-semibold uppercase tracking-wider mb-4">Quick actions</h2>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
      @foreach ([['hostel.allocations', 'user-plus', 'Allocate'], ['hostel.rooms', 'bed-double', 'Rooms'], ['hostel.visitors', 'users', 'Log visitor'], ['hostel.buildings', 'building-2', 'Buildings']] as [$rt, $ic, $lb])
        <a href="{{ route($rt) }}" class="flex flex-col items-center p-6 bg-white border border-slate-200 rounded-xl shadow-sm hover:bg-indigo-50 hover:border-indigo-200">
          <div class="p-3 rounded-xl bg-indigo-50 text-indigo-600 mb-3"><i data-lucide="{{ $ic }}" class="w-5 h-5"></i></div>
          <span class="text-sm font-medium">{{ $lb }}</span>
        </a>
      @endforeach
    </div>
  </section>
</x-Hostel-sidebar>
