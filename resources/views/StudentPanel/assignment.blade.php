<x-Student-sidebar>
    @php
      $subjects = $assignments->pluck('subject')->filter()->unique('id')->values();
    @endphp

    <main class="flex-1 md:ml-64 p-6 md:p-10 min-w-0 overflow-x-auto">
      <div class="w-full min-w-0 space-y-6">
        <header class="relative bg-white p-4 md:p-6 rounded-lg shadow-sm">
          <div class="absolute left-0 top-0 bottom-0 w-1 rounded-l-lg bg-indigo-800 opacity-25"></div>
          <div class="flex items-center justify-between gap-4 relative pl-3 md:pl-4">
            <div class="flex items-center gap-3">
              <button id="sidebarToggle" class="md:hidden p-2 bg-indigo-600 text-white rounded"><i class="bi bi-list"></i></button>
              <div>
                <h1 class="text-lg md:text-2xl font-bold text-indigo-800">Assignments</h1>
                <p class="text-sm text-gray-500 mt-1">View only. Your teacher posts the classwork.</p>
              </div>
            </div>
            <div class="hidden sm:block w-full max-w-sm">
              <input id="search" type="search" placeholder="Search assignments" class="w-full rounded-md border border-gray-200 bg-white px-3 py-2 text-sm" />
            </div>
          </div>
        </header>

        <div class="bg-white rounded-lg shadow-sm p-4 flex flex-col sm:flex-row items-start sm:items-center gap-3">
          <select id="filterSubject" class="w-full sm:w-auto rounded-md border border-gray-200 bg-white px-3 py-2 text-sm">
            <option value="">All subjects</option>
            @foreach ($subjects as $subject)
              <option value="{{ $subject->subject_name }}">{{ $subject->subject_name }}</option>
            @endforeach
          </select>
          <select id="filterStatus" class="w-full sm:w-auto rounded-md border border-gray-200 bg-white px-3 py-2 text-sm">
            <option value="">All</option>
            <option value="open">Open</option>
            <option value="due_today">Due today</option>
            <option value="overdue">Overdue</option>
            <option value="closed">Closed</option>
          </select>
          <div class="sm:ml-auto text-sm text-gray-500">{{ $assignments->count() }} assignments</div>
        </div>

        <div id="assignmentsList" class="space-y-4">
          @forelse ($assignments as $assignment)
            @php $status = $assignment->displayStatus(); @endphp
            <article class="assignment-card bg-white p-4 md:p-5 rounded-lg shadow-sm border border-gray-100" data-subject="{{ $assignment->subject->subject_name ?? '' }}" data-status="{{ $status }}">
              <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                <div>
                  <h3 class="font-semibold text-gray-900">{{ $assignment->title }}</h3>
                  <div class="mt-1 text-sm text-gray-500 flex flex-wrap gap-x-3">
                    <span>{{ $assignment->subject->subject_name ?? 'Subject' }}</span>
                    <span>{{ $assignment->classAvailable->name ?? 'Class' }}</span>
                    <span>Due {{ $assignment->due_date?->format('M d, Y') }}</span>
                    <span>{{ trim(($assignment->teacher->fname ?? '') . ' ' . ($assignment->teacher->lname ?? '')) }}</span>
                  </div>
                </div>
                <span class="text-xs font-semibold uppercase tracking-wide px-3 py-1 rounded-full self-start {{ $status === 'overdue' ? 'text-red-700 bg-red-50' : ($status === 'closed' ? 'text-gray-600 bg-gray-100' : 'text-indigo-700 bg-indigo-50') }}">{{ $assignment->displayLabel() }}</span>
              </div>
              <p class="text-sm text-gray-700 mt-3 leading-6 whitespace-pre-line">{{ $assignment->description }}</p>
              @if ($assignment->attachment)
                <a href="{{ asset('storage/' . $assignment->attachment) }}" download class="mt-4 inline-flex items-center gap-2 text-indigo-600 text-sm">
                  <i class="bi bi-file-earmark-arrow-down"></i> Download attachment
                </a>
              @endif
            </article>
          @empty
            <div class="rounded-lg border border-dashed border-gray-200 bg-white p-8 text-center shadow-sm">
              <h3 class="text-base font-semibold text-gray-800">No assignments yet</h3>
              <p class="mt-1 text-sm text-gray-500">Your teacher has not posted any assignments for your class yet.</p>
            </div>
          @endforelse
        </div>
      </div>
    </main>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const searchInput = document.getElementById('search');
      const subjectFilter = document.getElementById('filterSubject');
      const statusFilter = document.getElementById('filterStatus');
      const cards = Array.from(document.querySelectorAll('.assignment-card'));

      function applyFilters() {
        const searchTerm = (searchInput?.value || '').toLowerCase();
        const subjectValue = subjectFilter?.value || '';
        const statusValue = statusFilter?.value || '';
        cards.forEach(card => {
          const subject = (card.dataset.subject || '').toLowerCase();
          const status = (card.dataset.status || '').toLowerCase();
          const text = card.textContent.toLowerCase();
          const ok = (!searchTerm || text.includes(searchTerm))
            && (!subjectValue || subject === subjectValue.toLowerCase())
            && (!statusValue || status === statusValue);
          card.classList.toggle('hidden', !ok);
        });
      }

      searchInput?.addEventListener('input', applyFilters);
      subjectFilter?.addEventListener('change', applyFilters);
      statusFilter?.addEventListener('change', applyFilters);
    });
  </script>
</x-Student-sidebar>
