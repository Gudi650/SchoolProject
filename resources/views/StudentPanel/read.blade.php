<x-Student-sidebar>
@php
  $levels = ['all' => 'All levels', 'primary' => 'Primary', 'secondary' => 'Secondary', 'advanced' => 'Advanced'];
@endphp

<main class="flex-1 md:ml-64 p-6 md:p-10 min-w-0">
  <header class="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
    <div>
      <h1 class="text-2xl font-semibold text-gray-900">Read</h1>
      <p class="text-sm text-gray-500 mt-1">Search saved books and free titles from OpenStax and Open Library.</p>
    </div>
    <form method="GET" action="{{ route('student.read') }}" class="relative w-full sm:w-80" id="readSearchForm">
      <input type="hidden" name="level" value="{{ $level }}">
      @if($subject !== '')
        <input type="hidden" name="subject" value="{{ $subject }}">
      @endif
      <i class="bi bi-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
      <input type="search" name="q" id="readSearchInput" value="{{ $search }}" placeholder="Search saved books and online catalogs" class="w-full pl-9 {{ $search !== '' ? 'pr-16' : 'pr-3' }} py-2 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-200 focus:border-indigo-400">
      @if($search !== '')
        <a href="{{ route('student.read', array_filter(['level' => $level !== 'all' ? $level : null, 'subject' => $subject ?: null])) }}"
           class="absolute right-2 top-1/2 -translate-y-1/2 text-xs font-medium text-indigo-600 hover:text-indigo-800">Clear</a>
      @endif
    </form>
  </header>

  <div class="flex flex-wrap gap-2 mb-3">
    @foreach($levels as $key => $label)
      <a href="{{ route('student.read', ['level' => $key, 'subject' => $subject, 'q' => $search]) }}"
         class="px-3 py-1.5 text-xs font-medium rounded-full {{ $level === $key ? 'bg-indigo-600 text-white' : 'bg-white border border-gray-200 text-gray-600' }}">{{ $label }}</a>
    @endforeach
  </div>

  <div class="flex flex-wrap gap-2 mb-6">
    <a href="{{ route('student.read', ['level' => $level, 'q' => $search]) }}"
       class="px-3 py-1.5 text-xs font-medium rounded-full {{ $subject === '' ? 'bg-indigo-600 text-white' : 'bg-white border border-gray-200 text-gray-600' }}">All subjects</a>
    @foreach($subjects as $name)
      <a href="{{ route('student.read', ['level' => $level, 'subject' => $name, 'q' => $search]) }}"
         class="px-3 py-1.5 text-xs font-medium rounded-full {{ $subject === $name ? 'bg-indigo-600 text-white' : 'bg-white border border-gray-200 text-gray-600' }}">{{ $name }}</a>
    @endforeach
  </div>

  @if($search !== '')
    <p class="text-sm text-gray-500 mb-4">
      Results for “{{ $search }}”.
      <a href="{{ route('student.read', array_filter(['level' => $level !== 'all' ? $level : null, 'subject' => $subject ?: null])) }}" class="text-indigo-600 hover:underline">Cancel search</a>
    </p>
  @endif

  @if($books->isEmpty())
    <div class="bg-white rounded-xl border border-dashed border-indigo-200 p-10 text-center">
      <div class="mx-auto h-16 w-16 rounded-full bg-indigo-50 text-indigo-600 flex items-center justify-center text-2xl mb-4">
        <i class="bi bi-book"></i>
      </div>
      <h2 class="text-lg font-semibold text-gray-900">No e-books found</h2>
      <p class="text-sm text-gray-500 mt-2 max-w-md mx-auto">Try another subject or search. Free books load from OpenStax and Open Library.</p>
    </div>
  @else
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
      @foreach($books as $book)
        <article class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden flex flex-col">
          <div class="h-40 bg-indigo-50 flex items-center justify-center text-indigo-400 text-4xl overflow-hidden">
            @if($book->cover_url)
              <img src="{{ $book->cover_url }}" alt="" class="h-full w-full object-cover">
            @else
              <i class="bi bi-journal-richtext"></i>
            @endif
          </div>
          <div class="p-4 flex-1 flex flex-col">
            <p class="text-[11px] uppercase tracking-wide text-indigo-500">{{ $book->subject }} · {{ $book->source === 'openstax' ? 'OpenStax' : 'Open Library' }}</p>
            <h3 class="font-semibold text-gray-900 line-clamp-2 mt-1">{{ $book->title }}</h3>
            <p class="text-sm text-gray-500 mt-1">{{ $book->author ?: '—' }}</p>
            <button type="button"
                    class="mt-4 w-full py-2 text-sm font-medium rounded-lg bg-indigo-600 text-white hover:bg-indigo-700"
                    data-read-title="{{ $book->title }}"
                    data-read-embed="{{ $book->embed_url ?: $book->read_url }}"
                    data-read-url="{{ $book->read_url }}">Read</button>
          </div>
        </article>
      @endforeach
    </div>
  @endif
</main>

<div id="readerModal" class="hidden fixed inset-0 z-50 bg-slate-900/70 flex flex-col">
  <div class="flex items-center justify-between px-4 py-3 bg-white border-b gap-3">
    <p id="readerTitle" class="font-medium text-sm truncate">Reader</p>
    <div class="flex items-center gap-2">
      <a id="readerOpen" href="#" target="_blank" rel="noopener" class="px-3 py-1.5 text-sm border rounded-lg">Open</a>
      <button type="button" id="readerClose" class="px-3 py-1.5 text-sm border rounded-lg">Close</button>
    </div>
  </div>
  <iframe id="readerFrame" class="flex-1 w-full bg-white" title="E-book reader"></iframe>
</div>

<script>
  const modal = document.getElementById('readerModal');
  const frame = document.getElementById('readerFrame');
  document.querySelectorAll('[data-read-embed]').forEach((button) => {
    button.addEventListener('click', () => {
      document.getElementById('readerTitle').textContent = button.dataset.readTitle;
      document.getElementById('readerOpen').href = button.dataset.readUrl;
      frame.src = button.dataset.readEmbed;
      modal.classList.remove('hidden');
    });
  });
  document.getElementById('readerClose').addEventListener('click', () => {
    modal.classList.add('hidden');
    frame.src = '';
  });
  const searchForm = document.getElementById('readSearchForm');
  const searchInput = document.getElementById('readSearchInput');
  const hadSearch = @json($search !== '');
  searchForm?.addEventListener('submit', () => {
    if (searchInput.value.trim() === '') {
      searchInput.removeAttribute('name');
    }
  });
  searchInput?.addEventListener('search', () => {
    if (hadSearch && searchInput.value.trim() === '') {
      searchForm.submit();
    }
  });
</script>
</x-Student-sidebar>
