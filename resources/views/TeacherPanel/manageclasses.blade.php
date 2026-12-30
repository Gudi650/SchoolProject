<x-Teacher-sidebar>
    <main class="flex-1 md:ml-64 p-6 md:p-10 min-w-0">
        <div class="max-w-5xl mx-auto space-y-6">
            <header class="bg-white p-4 md:p-6 rounded-lg shadow-sm">
                <div class="flex items-center gap-3">
                    <button id="sidebarToggle" aria-label="Open sidebar" class="md:hidden p-2 bg-indigo-600 text-white rounded"><i class="bi bi-list"></i></button>
                    <div>
                        <h1 class="text-lg md:text-2xl font-bold text-indigo-800">Manage Classes</h1>
                        <p class="text-sm text-gray-500 mt-1">Add classes offered by your school or archive classes no longer in use.</p>
                    </div>
                </div>
            </header>

            @if (session('success'))
                <div class="px-4 py-3 rounded bg-green-50 border border-green-200 text-green-800">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="px-4 py-3 rounded bg-red-50 border border-red-200 text-red-800">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="px-4 py-3 rounded bg-red-50 border border-red-200 text-red-800">{{ $errors->first() }}</div>
            @endif

            <form action="{{ route('teacher.manageclasses.store') }}" method="POST" class="bg-white p-4 rounded-lg shadow-sm flex flex-col sm:flex-row sm:items-end gap-3">
                @csrf
                <div class="flex-1">
                    <label for="class-name" class="block text-sm font-medium text-gray-700 mb-1">Class name</label>
                    <input id="class-name" name="name" value="{{ old('name') }}" required maxlength="255" placeholder="e.g. Class 7 or Form 2" class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-400">
                </div>
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-6 py-2 rounded shadow">Add Class</button>
            </form>

            <section class="bg-white p-4 rounded-lg shadow-sm">
                <h2 class="font-semibold text-gray-900 mb-3">Active classes</h2>
                <div class="divide-y">
                    @forelse ($classes as $class)
                        <div class="flex items-center justify-between gap-4 py-3">
                            <span class="font-medium text-gray-800">{{ $class->name }}</span>
                            <form action="{{ route('teacher.manageclasses.archive', $class->id) }}" method="POST" onsubmit="return confirm('Archive this class? Existing student and academic records will be kept.');">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="text-sm text-red-600 hover:text-red-800">Archive</button>
                            </form>
                        </div>
                    @empty
                        <p class="py-3 text-sm text-gray-500">No active classes yet.</p>
                    @endforelse
                </div>
            </section>

            <section class="bg-white p-4 rounded-lg shadow-sm space-y-4">
                <div>
                    <h2 class="font-semibold text-gray-900">Subclasses</h2>
                    <p class="text-sm text-gray-500 mt-1">Create school-wide group names such as A or Blue. Students keep their class and can also be assigned to a subclass.</p>
                </div>
                <form action="{{ route('teacher.managesubclasses.store') }}" method="POST" class="flex flex-col sm:flex-row gap-3">
                    @csrf
                    <input name="subclass_name" value="{{ old('subclass_name') }}" required maxlength="255" placeholder="Subclass name, e.g. A or Blue" class="flex-1 border border-gray-300 rounded px-3 py-2">
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-6 py-2 rounded shadow">Add Subclass</button>
                </form>
                <div class="divide-y">
                    @forelse ($subclasses as $subclass)
                        <div class="flex items-center justify-between gap-4 py-3">
                            <span class="font-medium text-gray-800">{{ $subclass->subclass_name }} <span class="text-xs text-gray-500">({{ $subclass->students_count }} students)</span></span>
                            <form action="{{ route('teacher.managesubclasses.remove', $subclass->id) }}" method="POST" onsubmit="return confirm('Remove this subclass?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" @disabled($subclass->students_count > 0) class="text-sm text-red-600 disabled:text-gray-400 disabled:cursor-not-allowed">Remove</button>
                            </form>
                        </div>
                    @empty
                        <p class="py-3 text-sm text-gray-500">No subclasses created yet.</p>
                    @endforelse
                </div>
            </section>

            @if ($archivedClasses->isNotEmpty())
                <section class="bg-white p-4 rounded-lg shadow-sm">
                    <h2 class="font-semibold text-gray-900 mb-3">Archived classes</h2>
                    <div class="divide-y">
                        @foreach ($archivedClasses as $class)
                            <div class="flex items-center justify-between gap-4 py-3">
                                <span class="font-medium text-gray-600">{{ $class->name }}</span>
                                <form action="{{ route('teacher.manageclasses.restore', $class->id) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="text-sm text-indigo-600 hover:text-indigo-800">Restore</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    </main>
</x-Teacher-sidebar>
