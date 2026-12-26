<x-Hostel-sidebar>
  <x-slot name="title">Rooms</x-slot>
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
      <h1 class="text-2xl font-bold">Rooms</h1>
      <p class="text-sm text-slate-500 mt-1">Open a room to see the bed map</p>
    </div>
    <button type="button" data-open-modal="#add-room" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700" @disabled($buildings->isEmpty())>
      <i data-lucide="plus" class="w-4 h-4"></i> Add room
    </button>
  </div>

  @if (session('status'))
    <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
  @endif
  @if ($errors->any())
    <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
  @endif

  <div class="bg-white rounded-xl border border-slate-200 p-4 mb-6 flex flex-wrap gap-2">
    <a href="{{ route('hostel.rooms') }}" class="px-3 py-1.5 text-sm rounded-lg {{ $filter === '' ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-50 text-slate-600' }}">All</a>
    @foreach ($buildings as $building)
      <a href="{{ route('hostel.rooms', ['building' => $building->code]) }}" class="px-3 py-1.5 text-sm rounded-lg {{ $filter === $building->code ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-50 text-slate-600' }}">{{ $building->name }}</a>
    @endforeach
  </div>

  <section class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
    @forelse ($rooms as $room)
      @php
        $occ = (int) $room->occupied_beds_count;
        $cap = (int) $room->capacity;
        $status = $room->status === 'maintenance' ? 'Maintenance' : ($occ === 0 ? 'Vacant' : 'Occupied');
        $chip = $status === 'Vacant' ? 'bg-emerald-50 text-emerald-700' : ($status === 'Maintenance' ? 'bg-amber-50 text-amber-700' : ($occ === $cap ? 'bg-rose-50 text-rose-700' : 'bg-indigo-50 text-indigo-700'));
        $gender = $room->building->gender === 'boys' ? 'Boys' : 'Girls';
      @endphp
      <a href="{{ route('hostel.rooms.show', $room) }}" class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm hover:border-indigo-200 hover:shadow-md">
        <div class="flex items-center justify-between mb-3">
          <p class="font-semibold">{{ $room->building->code }}-{{ $room->room_number }}</p>
          <span class="text-[10px] px-2 py-0.5 rounded-full {{ $chip }}">{{ $status }}</span>
        </div>
        <p class="text-xs text-slate-500">{{ $room->building->name }} · {{ $gender }} · Floor {{ $room->floor }}</p>
        <div class="mt-3 flex gap-1">
          @for ($i = 1; $i <= $cap; $i++)
            <span class="h-2 flex-1 rounded-full {{ $i <= $occ ? 'bg-indigo-500' : 'bg-emerald-300' }}"></span>
          @endfor
        </div>
        <p class="text-xs text-slate-500 mt-2">{{ $occ }}/{{ $cap }} beds</p>
      </a>
    @empty
      <div class="col-span-full rounded-xl border border-dashed border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
        {{ $buildings->isEmpty() ? 'Add a building first, then create rooms.' : 'No rooms yet. Add the first room to get started.' }}
      </div>
    @endforelse
  </section>

  <div id="add-room" data-modal class="{{ $errors->any() ? '' : 'hidden' }} fixed inset-0 z-50 bg-slate-900/40 grid place-items-center p-4">
    <form method="POST" action="{{ route('hostel.rooms.store') }}" class="bg-white rounded-xl w-full max-w-md p-6 shadow-xl">
      @csrf
      <h3 class="font-semibold mb-4">Add room</h3>
      <div class="space-y-3">
        <label class="block text-sm font-medium text-slate-700">Room number
          <input name="room_number" value="{{ old('room_number') }}" required class="mt-1 w-full border rounded-lg px-3 py-2 text-sm font-normal" placeholder="e.g. 04" />
        </label>
        <label class="block text-sm font-medium text-slate-700">Building
          <select name="hostel_building_id" required class="mt-1 w-full border rounded-lg px-3 py-2 text-sm font-normal">
            @foreach ($buildings as $building)
              <option value="{{ $building->id }}" @selected((string) old('hostel_building_id') === (string) $building->id)>{{ $building->name }} · {{ $building->gender === 'boys' ? 'Boys' : 'Girls' }}</option>
            @endforeach
          </select>
        </label>
        <label class="block text-sm font-medium text-slate-700">Floor
          <input name="floor" type="number" min="1" max="20" value="{{ old('floor', 1) }}" required class="mt-1 w-full border rounded-lg px-3 py-2 text-sm font-normal" placeholder="e.g. 1" />
        </label>
        <label class="block text-sm font-medium text-slate-700">Number of beds
          <input name="capacity" type="number" min="1" max="12" value="{{ old('capacity', 4) }}" required class="mt-1 w-full border rounded-lg px-3 py-2 text-sm font-normal" placeholder="e.g. 4" />
        </label>
      </div>
      <div class="mt-5 flex justify-end gap-2">
        <button type="button" data-close-modal class="px-4 py-2 text-sm border rounded-lg">Cancel</button>
        <button type="submit" class="px-4 py-2 text-sm bg-indigo-600 text-white rounded-lg">Save</button>
      </div>
    </form>
  </div>
</x-Hostel-sidebar>
