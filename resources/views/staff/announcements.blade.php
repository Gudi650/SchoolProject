@php
  $role = auth()->user()?->roles;
  $sidebar = match ($role) {
    'accountant' => 'Account-sidebar',
    'librarian' => 'Libray-sidebar',
    default => 'Hostel-sidebar',
  };
@endphp
<x-dynamic-component :component="$sidebar">
  <div class="max-w-5xl mx-auto space-y-4">
    <header class="bg-white p-4 md:p-6 rounded-lg shadow-sm">
      <h1 class="text-lg md:text-2xl font-bold text-indigo-800">Announcements</h1>
      <p class="text-sm text-gray-500 mt-1">School notices for staff</p>
    </header>

    @forelse ($announcements as $announcement)
      <article class="bg-white p-5 rounded-lg shadow-sm border border-gray-100">
        <h3 class="text-lg font-semibold text-gray-900">{{ $announcement->title }}</h3>
        <div class="flex items-center gap-3 mt-2 text-sm text-gray-500">
          <span>{{ $announcement->created_at->format('M d, Y') }}</span>
          <span class="text-xs font-semibold uppercase px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700">{{ $announcementService->label($announcement) }}</span>
        </div>
        <p class="mt-4 text-gray-700 whitespace-pre-line">{{ $announcement->content }}</p>
        @if ($announcement->important_note)
          <div class="mt-3 p-3 rounded bg-yellow-50 border-l-4 border-yellow-400 text-sm text-gray-700">
            <strong>Important:</strong> {{ $announcement->important_note }}
          </div>
        @endif
        @if ($announcement->attachements)
          <a href="{{ asset('storage/' . $announcement->attachements) }}" download class="inline-block mt-3 text-sm text-indigo-600 hover:underline">
            {{ $announcement->attachment_original_name ?? 'Download attachment' }}
          </a>
        @endif
      </article>
    @empty
      <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-10 text-center text-gray-500">No announcements yet.</div>
    @endforelse

    @if ($announcements->hasPages())
      <div>{{ $announcements->links() }}</div>
    @endif
  </div>
</x-dynamic-component>
