@php
  $tone = ['occupied'=>'bg-indigo-50 border-indigo-200 text-indigo-800','vacant'=>'bg-emerald-50 border-emerald-200 text-emerald-800','reserved'=>'bg-amber-50 border-amber-200 text-amber-800','maintenance'=>'bg-slate-100 border-slate-200 text-slate-600'];
  $gender = $room->building->gender === 'boys' ? 'Boys' : 'Girls';
@endphp
<x-Hostel-sidebar>
  <x-slot name="title">Room {{ $room->building->code }}-{{ $room->room_number }}</x-slot>
  <a href="{{ route('hostel.rooms') }}" class="text-sm text-indigo-600 mb-4 inline-flex items-center gap-1"><i data-lucide="arrow-left" class="w-4 h-4"></i> Rooms</a>
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 mt-3">
    <div>
      <h1 class="text-2xl font-bold">Room {{ $room->building->code }}-{{ $room->room_number }}</h1>
      <p class="text-sm text-slate-500 mt-1">{{ $room->building->name }} · {{ $gender }} · Floor {{ $room->floor }} · Bed map</p>
    </div>
    <a href="{{ route('hostel.allocations') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg">Assign vacant bed</a>
  </div>
  <div class="flex flex-wrap gap-3 mb-6 text-xs">
    <span class="px-2 py-1 rounded-full bg-emerald-50 text-emerald-700">Vacant</span>
    <span class="px-2 py-1 rounded-full bg-indigo-50 text-indigo-700">Occupied</span>
    <span class="px-2 py-1 rounded-full bg-amber-50 text-amber-700">Reserved</span>
    <span class="px-2 py-1 rounded-full bg-slate-100 text-slate-600">Maintenance</span>
  </div>
  <section class="grid grid-cols-2 md:grid-cols-4 gap-4">
    @foreach ($room->beds as $bed)
      <article class="rounded-xl border p-5 {{ $tone[$bed->status] ?? $tone['vacant'] }}">
        <div class="flex items-center justify-between mb-3">
          <p class="font-semibold">Bed {{ $bed->bed_number }}</p>
          <i data-lucide="bed" class="w-4 h-4"></i>
        </div>
        <p class="text-sm">{{ $bed->allocation?->student ? trim($bed->allocation->student->fname.' '.$bed->allocation->student->lname) : ucfirst($bed->status) }}</p>
      </article>
    @endforeach
  </section>
</x-Hostel-sidebar>
