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
  <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    @foreach ([
      ['A','Block A','Boys',2,24,48,44],
      ['B','Block B','Boys',2,20,40,40],
      ['C','Block C','Girls',3,18,54,42],
      ['D','Block D','Girls',2,16,48,36],
    ] as $b)
      <a href="{{ route('hostel.rooms', ['building' => $b[0]]) }}" class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 hover:border-indigo-200 hover:shadow-md transition">
        <div class="flex items-start justify-between mb-4">
          <div class="w-11 h-11 rounded-lg bg-indigo-50 text-indigo-600 grid place-items-center font-bold">{{ $b[0] }}</div>
          <span class="text-xs px-2 py-1 rounded-full {{ $b[2]==='Boys' ? 'bg-sky-50 text-sky-700' : 'bg-rose-50 text-rose-700' }}">{{ $b[2] }}</span>
        </div>
        <h2 class="font-semibold">{{ $b[1] }}</h2>
        <p class="text-xs text-slate-500 mt-1">{{ $b[3] }} floors · {{ $b[4] }} rooms</p>
        <div class="mt-4">
          <div class="flex justify-between text-xs mb-1"><span>{{ $b[6] }}/{{ $b[5] }} beds</span><span>{{ round($b[6]/$b[5]*100) }}%</span></div>
          <div class="h-2 bg-slate-100 rounded-full overflow-hidden"><div class="h-full {{ $b[6]===$b[5] ? 'bg-amber-500' : 'bg-indigo-500' }}" style="width:{{ round($b[6]/$b[5]*100) }}%"></div></div>
        </div>
      </a>
    @endforeach
  </section>

  <div id="add-building" data-modal class="hidden fixed inset-0 z-50 bg-slate-900/40 grid place-items-center p-4">
    <div class="bg-white rounded-xl w-full max-w-md p-6 shadow-xl">
      <h3 class="font-semibold mb-4">Add building</h3>
      <div class="space-y-3">
        <input class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm" placeholder="Building name" />
        <select class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm"><option>Boys</option><option>Girls</option></select>
        <input type="number" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm" placeholder="Floors" />
      </div>
      <div class="mt-5 flex justify-end gap-2">
        <button data-close-modal class="px-4 py-2 text-sm border rounded-lg">Cancel</button>
        <button data-close-modal class="px-4 py-2 text-sm bg-indigo-600 text-white rounded-lg">Save</button>
      </div>
    </div>
  </div>
</x-Hostel-sidebar>
