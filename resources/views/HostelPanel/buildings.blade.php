<x-Hostel-sidebar>
  <x-slot name="title">Buildings</x-slot>
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
    <div>
      <h1 class="text-2xl font-bold">Buildings</h1>
      <p class="text-sm text-slate-500 mt-1">Gender-separated hostel blocks</p>
    </div>
    <button type="button" data-open-modal="#add-building" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">
      <i data-lucide="plus" class="w-4 h-4"></i> Add building
    </button>
  </div>

  @if (session('status'))
    <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
  @endif
  @if ($errors->any())
    <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
  @endif

  <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    @forelse ($buildings as $building)
      @php $gender = $building->gender === 'boys' ? 'Boys' : 'Girls'; @endphp
      @php
        $beds = (int) $building->beds_count;
        $occ = (int) $building->occupied_beds_count;
        $pct = $beds > 0 ? round($occ / $beds * 100) : 0;
      @endphp
      <a href="{{ route('hostel.rooms', ['building' => $building->code]) }}" class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 hover:border-indigo-200 hover:shadow-md transition">
        <div class="flex items-start justify-between mb-4">
          <div class="w-11 h-11 rounded-lg bg-indigo-50 text-indigo-600 grid place-items-center font-bold">{{ $building->code }}</div>
          <span class="text-xs px-2 py-1 rounded-full {{ $building->gender === 'boys' ? 'bg-sky-50 text-sky-700' : 'bg-rose-50 text-rose-700' }}">{{ $gender }}</span>
        </div>
        <h2 class="font-semibold">{{ $building->name }}</h2>
        <p class="text-xs text-slate-500 mt-1">{{ $building->floors }} {{ $building->floors === 1 ? 'floor' : 'floors' }} · {{ $building->rooms_count }} {{ $building->rooms_count === 1 ? 'room' : 'rooms' }}</p>
        <div class="mt-4">
          <div class="flex justify-between text-xs mb-1"><span>{{ $occ }}/{{ $beds }} beds</span><span>{{ $pct }}%</span></div>
          <div class="h-2 bg-slate-100 rounded-full overflow-hidden"><div class="h-full {{ $beds > 0 && $occ === $beds ? 'bg-amber-500' : 'bg-indigo-500' }}" style="width:{{ $pct }}%"></div></div>
        </div>
      </a>
    @empty
      <div class="col-span-full rounded-xl border border-dashed border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
        No buildings yet. Add the first hostel block to get started.
      </div>
    @endforelse
  </section>

  <div id="add-building" data-modal class="{{ $errors->any() ? '' : 'hidden' }} fixed inset-0 z-50 bg-slate-900/40 grid place-items-center p-4">
    <form method="POST" action="{{ route('hostel.buildings.store') }}" class="bg-white rounded-xl w-full max-w-md p-6 shadow-xl">
      @csrf
      <h3 class="font-semibold mb-4">Add building</h3>
      <div class="space-y-3">
        <label class="block text-sm font-medium text-slate-700">Building name
          <input name="name" value="{{ old('name') }}" required class="mt-1 w-full border border-slate-200 rounded-lg px-3 py-2 text-sm font-normal" placeholder="e.g. Block A" />
        </label>
        <label class="block text-sm font-medium text-slate-700">Code
          <input name="code" value="{{ old('code') }}" required maxlength="16" class="mt-1 w-full border border-slate-200 rounded-lg px-3 py-2 text-sm font-normal" placeholder="e.g. A" />
        </label>
        <label class="block text-sm font-medium text-slate-700">Gender
          <select name="gender" required class="mt-1 w-full border border-slate-200 rounded-lg px-3 py-2 text-sm font-normal">
            <option value="boys" @selected(old('gender') === 'boys')>Boys</option>
            <option value="girls" @selected(old('gender') === 'girls')>Girls</option>
          </select>
        </label>
        <label class="block text-sm font-medium text-slate-700">Floors
          <input name="floors" type="number" min="1" max="20" value="{{ old('floors', 1) }}" required class="mt-1 w-full border border-slate-200 rounded-lg px-3 py-2 text-sm font-normal" placeholder="e.g. 2" />
        </label>
      </div>
      <div class="mt-5 flex justify-end gap-2">
        <button type="button" data-close-modal class="px-4 py-2 text-sm border rounded-lg">Cancel</button>
        <button type="submit" class="px-4 py-2 text-sm bg-indigo-600 text-white rounded-lg">Save</button>
      </div>
    </form>
  </div>
</x-Hostel-sidebar>
