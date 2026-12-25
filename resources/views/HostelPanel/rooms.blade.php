@php
  $rooms = [
    ['id'=>'A-04','building'=>'A','gender'=>'Boys','floor'=>1,'cap'=>4,'occ'=>3,'status'=>'Occupied'],
    ['id'=>'A-08','building'=>'A','gender'=>'Boys','floor'=>2,'cap'=>4,'occ'=>2,'status'=>'Occupied'],
    ['id'=>'A-11','building'=>'A','gender'=>'Boys','floor'=>2,'cap'=>4,'occ'=>0,'status'=>'Vacant'],
    ['id'=>'B-12','building'=>'B','gender'=>'Boys','floor'=>1,'cap'=>4,'occ'=>4,'status'=>'Occupied'],
    ['id'=>'B-03','building'=>'B','gender'=>'Boys','floor'=>1,'cap'=>4,'occ'=>0,'status'=>'Maintenance'],
    ['id'=>'C-02','building'=>'C','gender'=>'Girls','floor'=>1,'cap'=>4,'occ'=>3,'status'=>'Occupied'],
    ['id'=>'C-07','building'=>'C','gender'=>'Girls','floor'=>2,'cap'=>4,'occ'=>1,'status'=>'Occupied'],
    ['id'=>'D-01','building'=>'D','gender'=>'Girls','floor'=>1,'cap'=>4,'occ'=>0,'status'=>'Vacant'],
  ];
  $filter = request('building');
  if ($filter) $rooms = array_values(array_filter($rooms, fn ($r) => $r['building'] === $filter));
@endphp
<x-Hostel-sidebar>
  <x-slot name="title">Rooms</x-slot>
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
      <h1 class="text-2xl font-bold">Rooms</h1>
      <p class="text-sm text-slate-500 mt-1">Open a room to see the bed map</p>
    </div>
    <button type="button" data-open-modal="#add-room" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">
      <i data-lucide="plus" class="w-4 h-4"></i> Add room
    </button>
  </div>
  <div class="bg-white rounded-xl border border-slate-200 p-4 mb-6 flex flex-wrap gap-2">
    <a href="{{ route('hostel.rooms') }}" class="px-3 py-1.5 text-sm rounded-lg {{ !$filter ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-50 text-slate-600' }}">All</a>
    @foreach (['A','B','C','D'] as $b)
      <a href="{{ route('hostel.rooms', ['building'=>$b]) }}" class="px-3 py-1.5 text-sm rounded-lg {{ $filter===$b ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-50 text-slate-600' }}">Block {{ $b }}</a>
    @endforeach
  </div>
  <section class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
    @foreach ($rooms as $room)
      @php
        $chip = $room['status']==='Vacant' ? 'bg-emerald-50 text-emerald-700' : ($room['status']==='Maintenance' ? 'bg-amber-50 text-amber-700' : ($room['occ']===$room['cap'] ? 'bg-rose-50 text-rose-700' : 'bg-indigo-50 text-indigo-700'));
      @endphp
      <a href="{{ route('hostel.rooms.show', $room['id']) }}" class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm hover:border-indigo-200 hover:shadow-md">
        <div class="flex items-center justify-between mb-3">
          <p class="font-semibold">{{ $room['id'] }}</p>
          <span class="text-[10px] px-2 py-0.5 rounded-full {{ $chip }}">{{ $room['status'] }}</span>
        </div>
        <p class="text-xs text-slate-500">Block {{ $room['building'] }} · {{ $room['gender'] }} · Floor {{ $room['floor'] }}</p>
        <div class="mt-3 flex gap-1">
          @for ($i=1; $i<=$room['cap']; $i++)
            <span class="h-2 flex-1 rounded-full {{ $i <= $room['occ'] ? 'bg-indigo-500' : 'bg-emerald-300' }}"></span>
          @endfor
        </div>
        <p class="text-xs text-slate-500 mt-2">{{ $room['occ'] }}/{{ $room['cap'] }} beds</p>
      </a>
    @endforeach
  </section>

  <div id="add-room" data-modal class="hidden fixed inset-0 z-50 bg-slate-900/40 grid place-items-center p-4">
    <div class="bg-white rounded-xl w-full max-w-md p-6 shadow-xl">
      <h3 class="font-semibold mb-4">Add room</h3>
      <div class="space-y-3">
        <input class="w-full border rounded-lg px-3 py-2 text-sm" placeholder="Room number" />
        <select class="w-full border rounded-lg px-3 py-2 text-sm"><option>Block A</option><option>Block B</option><option>Block C</option><option>Block D</option></select>
        <input type="number" class="w-full border rounded-lg px-3 py-2 text-sm" placeholder="Beds" value="4" />
      </div>
      <div class="mt-5 flex justify-end gap-2">
        <button data-close-modal class="px-4 py-2 text-sm border rounded-lg">Cancel</button>
        <button data-close-modal class="px-4 py-2 text-sm bg-indigo-600 text-white rounded-lg">Save</button>
      </div>
    </div>
  </div>
</x-Hostel-sidebar>
