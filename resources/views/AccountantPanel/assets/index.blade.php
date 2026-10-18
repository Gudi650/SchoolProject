@php
  $fmt = fn ($n) => money_format_app($n);
  $cats = \App\Models\SchoolAsset::CATEGORIES;
@endphp
<x-Account-sidebar>
  <x-slot name="title">Assets</x-slot>
  <main class="p-4 sm:p-6 bg-slate-50 min-h-screen">
    <div class="mb-6 rounded-lg border border-indigo-100 bg-indigo-50 px-4 sm:px-6 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
      <div>
        <h1 class="text-xl font-bold text-slate-900">School assets</h1>
        <p class="text-sm text-slate-700">Buildings, vehicles, furniture, and equipment on the books</p>
      </div>
      <button type="button" onclick="openAsset()" class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm">Add asset</button>
    </div>
    @if(session('success'))<div class="mb-4 p-3 rounded-lg bg-green-50 text-green-800 text-sm">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="mb-4 p-3 rounded-lg bg-red-50 text-red-800 text-sm">{{ $errors->first() }}</div>@endif
    <div class="grid sm:grid-cols-3 gap-4 mb-6">
      <div class="bg-white border rounded-xl p-4"><p class="text-xs text-slate-500">Records</p><p class="text-xl font-bold">{{ $stats['count'] }}</p></div>
      <div class="bg-white border rounded-xl p-4"><p class="text-xs text-slate-500">In use</p><p class="text-xl font-bold">{{ $stats['inUse'] }}</p></div>
      <div class="bg-white border rounded-xl p-4"><p class="text-xs text-slate-500">Book value</p><p class="text-xl font-bold">{{ $fmt($stats['value']) }}</p></div>
    </div>
    <div class="bg-white border rounded-xl overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="bg-indigo-50"><tr><th class="px-4 py-3 text-left">Asset</th><th class="px-4 py-3 text-left">Category</th><th class="px-4 py-3 text-left">Acquired</th><th class="px-4 py-3 text-right">Cost</th><th class="px-4 py-3">Status</th><th class="px-4 py-3"></th></tr></thead>
        <tbody class="divide-y">
          @forelse($assets as $a)
            <tr>
              <td class="px-4 py-3 font-medium">{{ $a->name }}<div class="text-xs text-slate-500">{{ $a->location ?: '—' }}</div></td>
              <td class="px-4 py-3">{{ ucfirst($a->category) }}</td>
              <td class="px-4 py-3">{{ $a->acquired_at?->format('Y-m-d') }}</td>
              <td class="px-4 py-3 text-right">{{ $fmt($a->cost) }}</td>
              <td class="px-4 py-3">{{ $a->status === 'in_use' ? 'In use' : 'Disposed' }}</td>
              <td class="px-4 py-3 text-right whitespace-nowrap">
                <button type="button" class="text-indigo-700 text-xs" onclick='openAsset(@json($a))'>Edit</button>
                <form method="POST" action="{{ route('accounting.assets.destroy', $a->id) }}" class="inline" onsubmit="return confirm('Delete this asset?')">@csrf @method('DELETE')<button class="text-red-700 text-xs">Delete</button></form>
              </td>
            </tr>
          @empty
            <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No assets yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div id="assetModal" class="fixed inset-0 bg-black/40 z-50 hidden items-center justify-center p-4">
      <form method="POST" id="assetForm" class="bg-white rounded-xl p-6 w-full max-w-md space-y-3">
        @csrf
        <input type="hidden" name="_method" id="assetMethod" value="POST">
        <h3 class="font-semibold" id="assetTitle">Add asset</h3>
        <input name="name" id="a_name" required placeholder="Name" class="w-full border rounded-lg px-3 py-2">
        <select name="category" id="a_category" required class="w-full border rounded-lg px-3 py-2">
          @foreach($cats as $c)<option value="{{ $c }}">{{ ucfirst($c) }}</option>@endforeach
        </select>
        <input type="number" name="cost" id="a_cost" step="0.01" min="0" required placeholder="Cost" class="w-full border rounded-lg px-3 py-2">
        <input type="date" name="acquired_at" id="a_acquired" required class="w-full border rounded-lg px-3 py-2">
        <input name="location" id="a_location" placeholder="Location" class="w-full border rounded-lg px-3 py-2">
        <textarea name="notes" id="a_notes" rows="2" placeholder="Notes" class="w-full border rounded-lg px-3 py-2"></textarea>
        <select name="status" id="a_status" class="w-full border rounded-lg px-3 py-2">
          <option value="in_use">In use</option>
          <option value="disposed">Disposed</option>
        </select>
        <div class="flex justify-end gap-2">
          <button type="button" onclick="document.getElementById('assetModal').classList.add('hidden'); document.getElementById('assetModal').classList.remove('flex')" class="px-3 py-2 border rounded-lg">Cancel</button>
          <button class="px-3 py-2 bg-indigo-600 text-white rounded-lg">Save</button>
        </div>
      </form>
    </div>
    <script>
      function openAsset(row) {
        const m = document.getElementById('assetModal');
        const f = document.getElementById('assetForm');
        document.getElementById('assetMethod').value = row ? 'PUT' : 'POST';
        f.action = row ? @json(url('/assets')) + '/' + row.id : @json(route('accounting.assets.store'));
        document.getElementById('assetTitle').textContent = row ? 'Edit asset' : 'Add asset';
        document.getElementById('a_name').value = row?.name || '';
        document.getElementById('a_category').value = row?.category || 'equipment';
        document.getElementById('a_cost').value = row?.cost || '';
        document.getElementById('a_acquired').value = (row?.acquired_at || '').slice(0, 10);
        document.getElementById('a_location').value = row?.location || '';
        document.getElementById('a_notes').value = row?.notes || '';
        document.getElementById('a_status').value = row?.status || 'in_use';
        m.classList.remove('hidden'); m.classList.add('flex');
      }
    </script>
  </main>
</x-Account-sidebar>
