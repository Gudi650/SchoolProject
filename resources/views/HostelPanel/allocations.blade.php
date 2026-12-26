<x-Hostel-sidebar>
  <x-slot name="title">Allocations</x-slot>
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
      <h1 class="text-2xl font-bold">Allocations</h1>
      <p class="text-sm text-slate-500 mt-1">Assign students to vacant beds by gender</p>
    </div>
    <button type="button" data-open-modal="#allocate" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700" @disabled($students->isEmpty() || $beds->isEmpty())>
      <i data-lucide="user-plus" class="w-4 h-4"></i> Allocate
    </button>
  </div>

  @if (session('status'))
    <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
  @endif
  @if ($errors->any())
    <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
  @endif

  <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <form method="GET" action="{{ route('hostel.allocations') }}" class="p-4 border-b flex flex-col sm:flex-row gap-3">
      <input name="search" value="{{ $search }}" class="flex-1 bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-sm" placeholder="Search student..." />
      <select name="status" class="bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-sm">
        <option value="all" @selected($status === '' || $status === 'all')>All status</option>
        <option value="reserved" @selected($status === 'reserved')>Reserved</option>
        <option value="checked_in" @selected($status === 'checked_in')>Checked in</option>
      </select>
      <button class="px-4 py-2 text-sm bg-indigo-600 text-white rounded-lg">Filter</button>
    </form>
    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr>
          <th class="px-5 py-3 text-left">Student</th><th class="px-5 py-3 text-left">Gender</th><th class="px-5 py-3 text-left">Room / Bed</th><th class="px-5 py-3 text-left">Status</th><th class="px-5 py-3"></th>
        </tr></thead>
        <tbody class="divide-y divide-slate-100">
          @forelse ($allocations as $allocation)
            @php
              $student = $allocation->student;
              $bed = $allocation->bed;
              $room = $bed?->room;
              $label = $allocation->status === 'checked_in' ? 'Checked in' : 'Reserved';
            @endphp
            <tr class="hover:bg-slate-50">
              <td class="px-5 py-3 font-medium">{{ trim(($student->fname ?? '').' '.($student->lname ?? '')) }}</td>
              <td class="px-5 py-3">{{ strtolower($student->gender ?? '') === 'female' ? 'F' : 'M' }}</td>
              <td class="px-5 py-3 text-slate-600">{{ $room?->building?->code }}-{{ $room?->room_number }} / {{ $bed?->bed_number }}</td>
              <td class="px-5 py-3"><span class="text-xs px-2 py-1 rounded-full {{ $allocation->status === 'checked_in' ? 'bg-emerald-50 text-emerald-700' : 'bg-indigo-50 text-indigo-700' }}">{{ $label }}</span></td>
              <td class="px-5 py-3 text-right"><a href="{{ route('hostel.checkin') }}" class="text-indigo-600 text-xs font-medium">Check in</a></td>
            </tr>
          @empty
            <tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">No allocations yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div id="allocate" data-modal class="{{ $errors->any() ? '' : 'hidden' }} fixed inset-0 z-50 bg-slate-900/40 grid place-items-center p-4">
    <form method="POST" action="{{ route('hostel.allocations.store') }}" class="bg-white rounded-xl w-full max-w-lg p-6 shadow-xl">
      @csrf
      <h3 class="font-semibold mb-1">Allocate bed</h3>
      <p class="text-xs text-slate-500 mb-4">Only matching gender and vacant beds are listed.</p>
      <div class="space-y-3">
        <label class="block text-sm font-medium text-slate-700">Student
          <select name="student_id" id="alloc-student" required class="mt-1 w-full border rounded-lg px-3 py-2 text-sm font-normal">
            <option value="">Select student</option>
            @foreach ($students as $student)
              <option value="{{ $student->id }}" data-gender="{{ strtolower($student->gender) === 'female' ? 'girls' : 'boys' }}" @selected((string) old('student_id') === (string) $student->id)>
                {{ trim($student->fname.' '.$student->lname) }} · {{ strtolower($student->gender) === 'female' ? 'Female' : 'Male' }}
              </option>
            @endforeach
          </select>
        </label>
        <label class="block text-sm font-medium text-slate-700">Vacant bed
          <select name="hostel_bed_id" id="alloc-bed" required class="mt-1 w-full border rounded-lg px-3 py-2 text-sm font-normal">
            <option value="">Select vacant bed</option>
            @foreach ($beds as $bed)
              <option value="{{ $bed->id }}" data-gender="{{ $bed->room->building->gender }}" @selected((string) old('hostel_bed_id') === (string) $bed->id)>
                {{ $bed->room->building->name }} · {{ $bed->room->building->code }}-{{ $bed->room->room_number }} · Bed {{ $bed->bed_number }}
              </option>
            @endforeach
          </select>
        </label>
      </div>
      <div class="mt-5 flex justify-end gap-2">
        <button type="button" data-close-modal class="px-4 py-2 text-sm border rounded-lg">Cancel</button>
        <button type="submit" class="px-4 py-2 text-sm bg-indigo-600 text-white rounded-lg">Confirm</button>
      </div>
    </form>
  </div>
  <script>
    (function () {
      var student = document.getElementById('alloc-student');
      var bed = document.getElementById('alloc-bed');
      if (!student || !bed) return;
      function filterBeds() {
        var gender = student.options[student.selectedIndex]?.dataset.gender || '';
        Array.from(bed.options).forEach(function (opt, i) {
          if (i === 0) return;
          opt.hidden = gender !== '' && opt.dataset.gender !== gender;
        });
        if (bed.selectedOptions[0]?.hidden) bed.value = '';
      }
      student.addEventListener('change', filterBeds);
      filterBeds();
    })();
  </script>
</x-Hostel-sidebar>
