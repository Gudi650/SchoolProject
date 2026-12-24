<x-Student-sidebar>
@php $books = $books ?? collect(); @endphp

<main class="flex-1 md:ml-64 p-6 md:p-10 min-w-0">
  <header class="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
    <div>
      <h1 class="text-2xl font-semibold text-gray-900">Read</h1>
      <p class="text-sm text-gray-500 mt-1">School e-books. Open a title to read in the browser.</p>
    </div>
    <div class="relative w-full sm:w-72">
      <i class="bi bi-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
      <input type="search" placeholder="Search title or author" class="w-full pl-9 pr-3 py-2 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-indigo-200 focus:border-indigo-400">
    </div>
  </header>

  <div class="flex flex-wrap gap-2 mb-6">
    <button type="button" class="px-3 py-1.5 text-xs font-medium rounded-full bg-indigo-600 text-white">All</button>
    <button type="button" class="px-3 py-1.5 text-xs font-medium rounded-full bg-white border border-gray-200 text-gray-600">Textbooks</button>
    <button type="button" class="px-3 py-1.5 text-xs font-medium rounded-full bg-white border border-gray-200 text-gray-600">Story</button>
    <button type="button" class="px-3 py-1.5 text-xs font-medium rounded-full bg-white border border-gray-200 text-gray-600">Reference</button>
  </div>

  @if($books->isEmpty())
    <div class="bg-white rounded-xl border border-dashed border-indigo-200 p-10 text-center">
      <div class="mx-auto h-16 w-16 rounded-full bg-indigo-50 text-indigo-600 flex items-center justify-center text-2xl mb-4">
        <i class="bi bi-book"></i>
      </div>
      <h2 class="text-lg font-semibold text-gray-900">No e-books yet</h2>
      <p class="text-sm text-gray-500 mt-2 max-w-md mx-auto">When the library adds a PDF, it will show here. You will tap Read and it opens on this page.</p>
    </div>
  @else
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
      @foreach($books as $book)
        <article class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden flex flex-col">
          <div class="h-40 bg-indigo-50 flex items-center justify-center text-indigo-400 text-4xl">
            @if(!empty($book->cover_url))
              <img src="{{ $book->cover_url }}" alt="" class="h-full w-full object-cover">
            @else
              <i class="bi bi-journal-richtext"></i>
            @endif
          </div>
          <div class="p-4 flex-1 flex flex-col">
            <h3 class="font-semibold text-gray-900 line-clamp-2">{{ $book->title }}</h3>
            <p class="text-sm text-gray-500 mt-1">{{ $book->author ?: '—' }}</p>
            <button type="button" class="mt-4 w-full py-2 text-sm font-medium rounded-lg bg-indigo-600 text-white hover:bg-indigo-700">Read</button>
          </div>
        </article>
      @endforeach
    </div>
  @endif
</main>

<div id="readerModal" class="hidden fixed inset-0 z-50 bg-slate-900/70 flex flex-col">
  <div class="flex items-center justify-between px-4 py-3 bg-white border-b">
    <p class="font-medium text-sm truncate">Reader</p>
    <button type="button" onclick="document.getElementById('readerModal').classList.add('hidden')" class="px-3 py-1.5 text-sm border rounded-lg">Close</button>
  </div>
  <div class="flex-1 bg-slate-100 flex items-center justify-center text-slate-500 text-sm">PDF opens here when a file is attached.</div>
</div>
</x-Student-sidebar>
