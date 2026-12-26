<x-Hostel-sidebar>
  <x-slot name="title">Visitors</x-slot>
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
      <h1 class="text-2xl font-bold">Visitors</h1>
      <p class="text-sm text-slate-500 mt-1">Gate log for today</p>
    </div>
    <button type="button" data-open-modal="#visitor" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg" @disabled($students->isEmpty())>
      <i data-lucide="plus" class="w-4 h-4"></i> Log visitor
    </button>
  </div>

  @if (session('status'))
    <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
  @endif
  @if ($errors->any())
    <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
  @endif

  <section class="grid grid-cols-3 gap-4 mb-6">
    <article class="bg-white rounded-xl border p-4"><p class="text-xs text-slate-500">On site</p><p class="text-2xl font-bold">{{ $onSite }}</p></article>
    <article class="bg-white rounded-xl border p-4"><p class="text-xs text-slate-500">Checked out</p><p class="text-2xl font-bold">{{ $left }}</p></article>
    <article class="bg-white rounded-xl border p-4"><p class="text-xs text-slate-500">Today</p><p class="text-2xl font-bold">{{ $visitors->count() }}</p></article>
  </section>
  <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <table class="w-full text-sm">
      <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr>
        <th class="px-5 py-3 text-left">Visitor</th><th class="px-5 py-3 text-left">Student</th><th class="px-5 py-3 text-left">In</th><th class="px-5 py-3 text-left">Out</th><th class="px-5 py-3 text-left">Status</th><th class="px-5 py-3"></th>
      </tr></thead>
      <tbody class="divide-y divide-slate-100">
        @forelse ($visitors as $visitor)
          @php $onSiteNow = is_null($visitor->checked_out_at); @endphp
          <tr class="hover:bg-slate-50">
            <td class="px-5 py-3 font-medium">{{ $visitor->visitor_name }}</td>
            <td class="px-5 py-3">{{ trim(($visitor->student->fname ?? '').' '.($visitor->student->lname ?? '')) }}</td>
            <td class="px-5 py-3">{{ $visitor->checked_in_at?->format('H:i') }}</td>
            <td class="px-5 py-3">{{ $visitor->checked_out_at?->format('H:i') ?? '—' }}</td>
            <td class="px-5 py-3"><span class="text-xs px-2 py-1 rounded-full {{ $onSiteNow ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-100 text-slate-600' }}">{{ $onSiteNow ? 'On site' : 'Left' }}</span></td>
            <td class="px-5 py-3 text-right">
              @if ($onSiteNow)
                <form method="POST" action="{{ route('hostel.visitors.checkout', $visitor) }}">
                  @csrf
                  <button class="text-xs font-medium text-indigo-600">Check out</button>
                </form>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="6" class="px-5 py-8 text-center text-slate-500">No visitors logged today.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div id="visitor" data-modal class="{{ $errors->any() ? '' : 'hidden' }} fixed inset-0 z-50 bg-slate-900/40 grid place-items-center p-4">
    <form method="POST" action="{{ route('hostel.visitors.store') }}" class="bg-white rounded-xl w-full max-w-md p-6 shadow-xl">
      @csrf
      <h3 class="font-semibold mb-4">Log visitor</h3>
      <div class="space-y-3">
        <label class="block text-sm font-medium text-slate-700">Visitor name
          <input name="visitor_name" value="{{ old('visitor_name') }}" required class="mt-1 w-full border rounded-lg px-3 py-2 text-sm font-normal" placeholder="Full name" />
        </label>
        <label class="block text-sm font-medium text-slate-700">Student
          <select name="student_id" required class="mt-1 w-full border rounded-lg px-3 py-2 text-sm font-normal">
            <option value="">Select student</option>
            @foreach ($students as $student)
              <option value="{{ $student->id }}" @selected((string) old('student_id') === (string) $student->id)>{{ trim($student->fname.' '.$student->lname) }}</option>
            @endforeach
          </select>
        </label>
        <label class="block text-sm font-medium text-slate-700">Phone
          <input name="phone" value="{{ old('phone') }}" class="mt-1 w-full border rounded-lg px-3 py-2 text-sm font-normal" placeholder="07xx xxx xxx" />
        </label>
      </div>
      <div class="mt-5 flex justify-end gap-2">
        <button type="button" data-close-modal class="px-4 py-2 text-sm border rounded-lg">Cancel</button>
        <button type="submit" class="px-4 py-2 text-sm bg-indigo-600 text-white rounded-lg">Save</button>
      </div>
    </form>
  </div>
</x-Hostel-sidebar>
