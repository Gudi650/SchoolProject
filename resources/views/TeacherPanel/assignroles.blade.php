<x-Teacher-sidebar>
    <main class="flex-1 md:ml-64 p-6 md:p-10 min-w-0 overflow-x-auto">
        <div class="max-w-7xl mx-auto min-w-0">
          <header class="relative bg-white p-4 md:p-6 rounded-lg shadow-sm mb-6">
            <div class="absolute left-0 top-0 bottom-0 w-1 rounded-l-lg bg-indigo-800 opacity-25"></div>
            <div class="flex items-center justify-between gap-4 relative pl-3 md:pl-4">
              <div class="flex items-center gap-3">
                <button id="sidebarToggle" aria-label="Open sidebar" class="md:hidden p-2 bg-indigo-600 text-white rounded"><i class="bi bi-list"></i></button>
                <div>
                  <h1 class="text-xl md:text-2xl font-bold text-indigo-800">Assign Roles</h1>
                  <p class="text-sm text-gray-500 mt-1">Assign or update staff roles quickly and efficiently</p>
                </div>
              </div>
              <div class="flex items-center gap-3">
                <div class="text-sm text-gray-500">Good morning, Teacher</div>
                <button aria-label="Profile" class="h-9 w-9 rounded-full bg-indigo-600 text-white flex items-center justify-center"><i class="bi bi-person-fill"></i></button>
              </div>
            </div>
          </header>

          @if(session('success'))<div class="mb-4 px-4 py-3 rounded bg-green-50 border border-green-200 text-green-800">{{ session('success') }}</div>@endif
          @if(session('error'))<div class="mb-4 px-4 py-3 rounded bg-red-50 border border-red-200 text-red-800">{{ session('error') }}</div>@endif

          <section class="mb-6">
            <input id="search" class="w-full md:w-1/2 border px-3 py-2 rounded-md" placeholder="Search by name...">
          </section>

          <section class="bg-white p-4 rounded shadow-sm">
            <div class="overflow-x-auto hidden md:block">
              <table class="w-full table-auto text-left rounded-md bg-white shadow-sm">
                <thead class="border-b">
                  <tr>
                    <th class="p-3 bg-indigo-100 text-indigo-700 font-semibold text-sm">Teacher</th>
                    <th class="p-3 bg-indigo-100 text-indigo-700 font-semibold text-sm">Current Role</th>
                    <th class="p-3 bg-indigo-100 text-indigo-700 font-semibold text-sm">Assign Role</th>
                    <th class="p-3 bg-indigo-100 text-indigo-700 font-semibold text-sm">Actions</th>
                  </tr>
                </thead>
                <tbody id="tableBody" class="divide-y divide-gray-100">
                  @forelse($teachers as $teacher)
                    @php $taken = $teacher->assignedroles->pluck('teacher_role_id'); @endphp
                    <tr class="border-b assign-row" data-name="{{ strtolower($teacher->fname.' '.$teacher->lname) }}">
                      <td class="p-3 align-top">
                        <div class="font-medium">{{ $teacher->fname }} {{ $teacher->lname }}</div>
                        <div class="text-sm text-gray-500">{{ $teacher->subject_specialization ?: $teacher->email }}</div>
                      </td>
                      <td class="p-3 align-top">
                        @forelse($teacher->assignedroles->unique('teacher_role_id') as $assigned)
                          <span class="inline-block bg-indigo-50 text-indigo-700 text-xs px-2 py-1 rounded mr-1 mb-1">{{ $assigned->teacherRole->name ?? 'Role' }}</span>
                        @empty
                          <span class="text-gray-500">No role assigned Yet</span>
                        @endforelse
                      </td>
                      <td class="p-3 align-top">
                        <form method="POST" action="{{ route('teacher.assignroles.submit') }}" class="flex gap-2">
                          @csrf
                          <input type="hidden" name="teacher_id" value="{{ $teacher->id }}">
                          <select name="teacher_role_id" class="assign-select border px-2 py-1 rounded cursor-pointer" required>
                            <option value="">Select role</option>
                            @foreach($teacherroles as $role)
                              @if(!$taken->contains($role->id))
                                <option value="{{ $role->id }}">{{ $role->name }}</option>
                              @endif
                            @endforeach
                          </select>
                          <button class="px-3 py-1 bg-indigo-600 text-white rounded text-sm">Add</button>
                        </form>
                      </td>
                      <td class="p-3 align-top space-y-1">
                        @foreach($teacher->assignedroles->unique('teacher_role_id') as $assigned)
                          <form method="POST" action="{{ route('teacher.assignroles.remove', $assigned->id) }}">
                            @csrf @method('DELETE')
                            <button class="px-2 py-1 text-sm bg-red-100 text-red-600 rounded"><i class="bi bi-trash"></i> {{ $assigned->teacherRole->name ?? 'Role' }}</button>
                          </form>
                        @endforeach
                      </td>
                    </tr>
                  @empty
                    <tr><td colspan="4" class="p-3 text-center text-gray-500">No teachers found.</td></tr>
                  @endforelse
                </tbody>
              </table>
            </div>

            <div id="cardsWrap" class="md:hidden space-y-3">
              @foreach($teachers as $teacher)
                @php $taken = $teacher->assignedroles->pluck('teacher_role_id'); @endphp
                <div class="bg-white p-4 rounded shadow assign-row" data-name="{{ strtolower($teacher->fname.' '.$teacher->lname) }}">
                  <div class="font-medium">{{ $teacher->fname }} {{ $teacher->lname }}</div>
                  <div class="text-xs text-gray-500 mb-2">{{ $teacher->assignedroles->unique('teacher_role_id')->map(fn ($r) => $r->teacherRole->name ?? 'Role')->join(', ') ?: 'No role assigned Yet' }}</div>
                  <form method="POST" action="{{ route('teacher.assignroles.submit') }}" class="flex gap-2">
                    @csrf
                    <input type="hidden" name="teacher_id" value="{{ $teacher->id }}">
                    <select name="teacher_role_id" class="w-full border rounded px-2 py-1 text-sm" required>
                      <option value="">Select role</option>
                      @foreach($teacherroles as $role)
                        @if(!$taken->contains($role->id))
                          <option value="{{ $role->id }}">{{ $role->name }}</option>
                        @endif
                      @endforeach
                    </select>
                    <button class="px-3 py-1 bg-indigo-600 text-white rounded text-sm">Add</button>
                  </form>
                  @foreach($teacher->assignedroles->unique('teacher_role_id') as $assigned)
                    <form method="POST" action="{{ route('teacher.assignroles.remove', $assigned->id) }}" class="mt-2">
                      @csrf @method('DELETE')
                      <button class="px-2 py-1 text-sm bg-red-100 text-red-600 rounded"><i class="bi bi-trash"></i> {{ $assigned->teacherRole->name ?? 'Role' }}</button>
                    </form>
                  @endforeach
                </div>
              @endforeach
            </div>
          </section>
        </div>
    </main>
    <script>
      document.getElementById('search')?.addEventListener('input', function () {
        const q = this.value.toLowerCase();
        document.querySelectorAll('.assign-row').forEach(row => row.classList.toggle('hidden', q && !row.dataset.name.includes(q)));
      });
    </script>
</x-Teacher-sidebar>
