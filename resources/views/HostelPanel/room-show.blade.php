@php
  $maps = [
    'A-04' => ['gender'=>'Boys','beds'=>[['1','Amina Juma','occupied'],['2','Hassan Ally','occupied'],['3','Juma Said','occupied'],['4',null,'vacant']]],
    'A-08' => ['gender'=>'Boys','beds'=>[['1','John Kimaro','reserved'],['2','Said Omar','occupied'],['3',null,'vacant'],['4',null,'vacant']]],
    'A-11' => ['gender'=>'Boys','beds'=>[['1',null,'vacant'],['2',null,'vacant'],['3',null,'vacant'],['4',null,'vacant']]],
    'B-12' => ['gender'=>'Boys','beds'=>[['1','Peter Mushi','occupied'],['2','Ali Hassan','occupied'],['3','Musa Juma','occupied'],['4','Eric Paul','occupied']]],
    'B-03' => ['gender'=>'Boys','beds'=>[['1',null,'maintenance'],['2',null,'maintenance'],['3',null,'maintenance'],['4',null,'maintenance']]],
    'C-02' => ['gender'=>'Girls','beds'=>[['1','Neema Ally','occupied'],['2','Grace Mtei','occupied'],['3','Fatma Said','occupied'],['4',null,'vacant']]],
    'C-07' => ['gender'=>'Girls','beds'=>[['1','Rehema John','occupied'],['2',null,'vacant'],['3',null,'vacant'],['4',null,'vacant']]],
    'D-01' => ['gender'=>'Girls','beds'=>[['1',null,'vacant'],['2',null,'vacant'],['3',null,'vacant'],['4',null,'vacant']]],
  ];
  $room = $maps[$roomId] ?? $maps['A-04'];
  $tone = ['occupied'=>'bg-indigo-50 border-indigo-200 text-indigo-800','vacant'=>'bg-emerald-50 border-emerald-200 text-emerald-800','reserved'=>'bg-amber-50 border-amber-200 text-amber-800','maintenance'=>'bg-slate-100 border-slate-200 text-slate-600'];
@endphp
<x-Hostel-sidebar>
  <x-slot name="title">Room {{ $roomId }}</x-slot>
  <a href="{{ route('hostel.rooms') }}" class="text-sm text-indigo-600 mb-4 inline-flex items-center gap-1"><i data-lucide="arrow-left" class="w-4 h-4"></i> Rooms</a>
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 mt-3">
    <div>
      <h1 class="text-2xl font-bold">Room {{ $roomId }}</h1>
      <p class="text-sm text-slate-500 mt-1">{{ $room['gender'] }} · Bed map</p>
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
    @foreach ($room['beds'] as [$num, $who, $st])
      <article class="rounded-xl border p-5 {{ $tone[$st] }}">
        <div class="flex items-center justify-between mb-3">
          <p class="font-semibold">Bed {{ $num }}</p>
          <i data-lucide="bed" class="w-4 h-4"></i>
        </div>
        <p class="text-sm">{{ $who ?: ucfirst($st) }}</p>
      </article>
    @endforeach
  </section>
</x-Hostel-sidebar>
