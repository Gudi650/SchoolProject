<x-Teacher-sidebar>
    <main class="flex-1 md:ml-64 p-6 md:p-10 min-w-0 overflow-x-auto">
        <div class="w-full min-w-0 space-y-6">
            <header class="relative bg-white p-4 md:p-6 rounded-lg shadow-sm">
                <div class="absolute left-0 top-0 bottom-0 w-1 rounded-l-lg bg-indigo-800 opacity-25"></div>
                <div class="flex items-center gap-3 relative pl-3 md:pl-4">
                    <button id="sidebarToggle" class="md:hidden p-2 bg-indigo-600 text-white rounded"><i class="bi bi-list"></i></button>
                    <div>
                        <h1 class="text-lg md:text-2xl font-bold text-indigo-800">Assignments</h1>
                        <p class="text-sm text-gray-500 mt-1">Post classwork for a class and subject you teach. Students can view it only.</p>
                    </div>
                </div>
            </header>

            @if (session('success'))
                <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                </div>
            @endif

            @php
                $editPair = $editing
                    ? $assigned->first(fn ($row) => $row->class_id == $editing->{'class-available_id'} && $row->availablesubject_id == $editing->subject_id)
                    : null;
            @endphp

            <section class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
                <div class="xl:col-span-1 bg-white rounded-lg shadow-sm p-5">
                    <h2 class="text-lg font-semibold text-gray-800 mb-1">{{ $editing ? 'Edit assignment' : 'New assignment' }}</h2>
                    <p class="text-sm text-gray-500 mb-4">Choose one of your class and subject pairs.</p>

                    <form action="{{ $editing ? route('teacher.assignments.update', $editing->id) : route('teacher.assignments.submit') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        @if ($editing) @method('PUT') @endif

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1" for="title">Title</label>
                            <input id="title" name="title" type="text" value="{{ old('title', $editing->title ?? '') }}" class="w-full rounded-md border border-gray-200 px-3 py-2 text-sm">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1" for="assigned_id">Class and subject</label>
                            <select id="assigned_id" name="assigned_id" class="w-full rounded-md border border-gray-200 px-3 py-2 text-sm bg-white">
                                <option value="">Select class and subject</option>
                                @foreach ($assigned as $row)
                                    <option value="{{ $row->id }}" @selected(old('assigned_id', $editPair->id ?? '') == $row->id)>
                                        {{ $row->classAvailable->name ?? 'Class' }} · {{ $row->availablesubject->subject_name ?? 'Subject' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1" for="due_date">Due date</label>
                            <input id="due_date" name="due_date" type="date" value="{{ old('due_date', optional($editing?->due_date)->format('Y-m-d')) }}" class="w-full rounded-md border border-gray-200 px-3 py-2 text-sm bg-white">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1" for="attachment">Attachment</label>
                            <input id="attachment" name="attachment" type="file" class="w-full rounded-md border border-gray-200 px-3 py-2 text-sm bg-white">
                            @if ($editing?->attachment)
                                <a href="{{ asset('storage/' . $editing->attachment) }}" target="_blank" class="mt-1 inline-block text-sm text-indigo-600">Current file</a>
                            @endif
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1" for="description">Instructions</label>
                            <textarea id="description" name="description" rows="6" class="w-full rounded-md border border-gray-200 px-3 py-2 text-sm">{{ old('description', $editing->description ?? '') }}</textarea>
                        </div>

                        <div class="flex gap-2">
                            @if ($editing)
                                <button name="action" value="save" class="flex-1 rounded-md bg-indigo-600 px-4 py-2 text-white text-sm">Save</button>
                                @if ($editing->status !== 'published')
                                    <button name="action" value="publish" class="flex-1 rounded-md bg-green-600 px-4 py-2 text-white text-sm">Publish</button>
                                @endif
                                <a href="{{ route('teacher.assignments') }}" class="rounded-md border px-4 py-2 text-sm">Cancel</a>
                            @else
                                <button name="action" value="draft" class="flex-1 rounded-md border px-4 py-2 text-sm">Save draft</button>
                                <button name="action" value="publish" class="flex-1 rounded-md bg-indigo-600 px-4 py-2 text-white text-sm">Publish</button>
                            @endif
                        </div>
                    </form>
                </div>

                <div class="xl:col-span-2 bg-white rounded-lg shadow-sm p-5">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
                        <h2 class="text-lg font-semibold text-gray-800">Your assignments</h2>
                        <form method="GET" class="flex gap-2">
                            <select name="status" class="rounded-md border border-gray-200 px-3 py-2 text-sm" onchange="this.form.submit()">
                                <option value="">All</option>
                                <option value="draft" @selected(request('status') === 'draft')>Draft</option>
                                <option value="published" @selected(request('status') === 'published')>Published</option>
                                <option value="closed" @selected(request('status') === 'closed')>Closed</option>
                            </select>
                        </form>
                    </div>

                    <div class="space-y-4">
                        @forelse ($assignments as $assignment)
                            @php $label = $assignment->displayLabel(); @endphp
                            <article class="rounded-lg border border-gray-100 bg-gray-50 p-4">
                                <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
                                    <div>
                                        <h3 class="text-base font-semibold text-gray-800">{{ $assignment->title }}</h3>
                                        <div class="mt-1 text-sm text-gray-500 flex flex-wrap gap-x-3">
                                            <span>{{ $assignment->classAvailable->name ?? 'Class' }}</span>
                                            <span>{{ $assignment->subject->subject_name ?? 'Subject' }}</span>
                                            <span>Due {{ $assignment->due_date?->format('M d, Y') }}</span>
                                        </div>
                                    </div>
                                    <span class="text-sm rounded-full px-3 py-1 self-start {{ $label === 'Draft' ? 'bg-gray-200 text-gray-700' : ($label === 'Closed' ? 'bg-gray-100 text-gray-600' : ($label === 'Overdue' ? 'bg-red-50 text-red-700' : 'bg-indigo-50 text-indigo-700')) }}">{{ $label }}</span>
                                </div>
                                <p class="mt-3 text-sm text-gray-700 whitespace-pre-line">{{ $assignment->description }}</p>
                                <div class="mt-4 flex flex-wrap items-center gap-2 text-sm">
                                    @if ($assignment->attachment)
                                        <a href="{{ asset('storage/' . $assignment->attachment) }}" target="_blank" class="text-indigo-600">View file</a>
                                    @endif
                                    <a href="{{ route('teacher.assignments', ['edit' => $assignment->id]) }}" class="rounded-md border px-3 py-1">Edit</a>
                                    @if ($assignment->status !== 'published')
                                        <form method="POST" action="{{ route('teacher.assignments.publish', $assignment->id) }}">@csrf<button class="rounded-md bg-indigo-600 text-white px-3 py-1">Publish</button></form>
                                    @endif
                                    @if ($assignment->status === 'published')
                                        <form method="POST" action="{{ route('teacher.assignments.close', $assignment->id) }}">@csrf<button class="rounded-md border px-3 py-1">Close</button></form>
                                    @endif
                                    <form method="POST" action="{{ route('teacher.assignments.destroy', $assignment->id) }}" onsubmit="return confirm('Delete this assignment?')">
                                        @csrf @method('DELETE')
                                        <button class="rounded-md border border-red-200 text-red-600 px-3 py-1">Delete</button>
                                    </form>
                                </div>
                            </article>
                        @empty
                            <div class="rounded-lg border border-dashed border-gray-200 bg-gray-50 p-8 text-center text-sm text-gray-500">No assignments yet.</div>
                        @endforelse
                    </div>
                </div>
            </section>
        </div>
    </main>
</x-Teacher-sidebar>
