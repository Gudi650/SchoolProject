<div>
    <div class="flex flex-col md:flex-row md:items-center gap-3 mb-4">
        <input type="search" wire:model.live.debounce.300ms="searchTerm" placeholder="Search student..." class="border rounded px-3 py-2 flex-1">
        <div class="flex gap-2">
            <button type="button" wire:click="setStatus('all')" class="px-3 py-1 rounded-full text-sm {{ $statusFilter === 'all' ? 'bg-indigo-50 text-indigo-700' : 'border' }}">All</button>
            <button type="button" wire:click="setStatus('present')" class="px-3 py-1 rounded-full text-sm {{ $statusFilter === 'present' ? 'bg-indigo-50 text-indigo-700' : 'border' }}">Present</button>
            <button type="button" wire:click="setStatus('absent')" class="px-3 py-1 rounded-full text-sm {{ $statusFilter === 'absent' ? 'bg-indigo-50 text-indigo-700' : 'border' }}">Absent</button>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-indigo-50 text-indigo-700">
                <tr>
                    <th class="p-3">Date</th>
                    <th class="p-3">Student</th>
                    <th class="p-3">Status</th>
                    <th class="p-3">Note</th>
                    <th class="p-3">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr class="border-b">
                        <td class="p-3">{{ $row->date }}</td>
                        <td class="p-3">{{ trim(($row->student->fname ?? '').' '.($row->student->lname ?? '')) }}</td>
                        <td class="p-3">
                            <span class="px-2 py-1 rounded-full text-xs {{ $row->status == 1 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                {{ $row->status == 1 ? 'Present' : 'Absent' }}
                            </span>
                        </td>
                        <td class="p-3 text-gray-600">{{ $row->note ?: '—' }}</td>
                        <td class="p-3">
                            <a href="{{ route('teacher.registerstudentattendance.view', ['date' => $row->date]) }}" class="text-indigo-600">Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-4 text-center text-gray-500">No attendance records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $rows->links() }}</div>
</div>
