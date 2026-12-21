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
        <p class="text-sm text-slate-700">Book value = cost − posted depreciation (1510). Run once per open month.</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <form method="POST" action="{{ route('accounting.assets.depreciate') }}" onsubmit="return confirm('Post depreciation for {{ now()->format('F Y') }}? Bank will not change.')">
          @csrf
          <button class="px-4 py-2 border border-slate-300 bg-white rounded-lg text-sm">Post depreciation</button>
        </form>
        <button type="button" onclick="openAsset()" class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm">Add asset</button>
      </div>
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
        <thead class="bg-indigo-50"><tr><th class="px-4 py-3 text-left">Asset</th><th class="px-4 py-3 text-left">Category</th><th class="px-4 py-3 text-left">Acquired</th><th class="px-4 py-3 text-right">Cost</th><th class="px-4 py-3 text-right">Book value</th><th class="px-4 py-3">Status</th><th class="px-4 py-3"></th></tr></thead>
        <tbody class="divide-y">
          @forelse($assets as $a)
            <tr>
              <td class="px-4 py-3 font-medium">{{ $a->name }}<div class="text-xs text-slate-500">{{ $a->location ?: '—' }}</div></td>
              <td class="px-4 py-3">{{ ucfirst($a->category) }}</td>
              <td class="px-4 py-3">{{ $a->acquired_at?->format('Y-m-d') }}</td>
              <td class="px-4 py-3 text-right">{{ $fmt($a->cost) }}</td>
              <td class="px-4 py-3 text-right">{{ $fmt($a->bookValue()) }}</td>
              <td class="px-4 py-3">{{ $a->status === 'in_use' ? 'In use' : 'Disposed' }}</td>
              <td class="px-4 py-3 text-right whitespace-nowrap">
                <button type="button" class="text-indigo-700 text-xs" onclick='openAsset(@json($a))'>Edit</button>
                <form method="POST" action="{{ route('accounting.assets.destroy', $a->id) }}" class="inline" onsubmit="return confirm('Delete this asset?')">@csrf @method('DELETE')<button class="text-red-700 text-xs">Delete</button></form>
              </td>
            </tr>
          @empty
            <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">No assets yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div id="assetModal" class="fixed inset-0 bg-black/40 z-50 hidden items-center justify-center p-4">
      <form method="POST" id="assetForm" class="bg-white rounded-xl p-6 w-full max-w-md space-y-3 max-h-[90vh] overflow-y-auto">
        @csrf
        <input type="hidden" name="_method" id="assetMethod" value="POST">
        <h3 class="font-semibold" id="assetTitle">Add asset</h3>
        <div>
          <label for="a_name" class="block text-xs font-medium text-slate-600 mb-1">Asset name</label>
          <input name="name" id="a_name" required placeholder="e.g. Projector — Room 12" class="w-full border rounded-lg px-3 py-2">
        </div>
        <div>
          <label for="a_category" class="block text-xs font-medium text-slate-600 mb-1">Category</label>
          <select name="category" id="a_category" required class="w-full border rounded-lg px-3 py-2">
            @foreach($cats as $c)<option value="{{ $c }}">{{ ucfirst($c) }}</option>@endforeach
          </select>
        </div>
        <div>
          <label for="a_cost" class="block text-xs font-medium text-slate-600 mb-1">Purchase cost</label>
          <input type="number" name="cost" id="a_cost" step="0.01" min="0" required placeholder="What you paid" class="w-full border rounded-lg px-3 py-2">
        </div>
        <div>
          <label for="a_life" class="block text-xs font-medium text-slate-600 mb-1">Years it will last</label>
          <input type="number" name="useful_life_years" id="a_life" min="1" max="100" required placeholder="e.g. 5" class="w-full border rounded-lg px-3 py-2">
          <p class="text-[11px] text-slate-500 mt-0.5">Used to spread the cost over time (depreciation).</p>
        </div>
        <div>
          <label for="a_salvage" class="block text-xs font-medium text-slate-600 mb-1">Value left at end (optional)</label>
          <input type="number" name="salvage" id="a_salvage" step="0.01" min="0" placeholder="0 if it will be worth nothing" class="w-full border rounded-lg px-3 py-2">
        </div>
        <div>
          <label for="a_acquired" class="block text-xs font-medium text-slate-600 mb-1">Date bought</label>
          <input type="date" name="acquired_at" id="a_acquired" required class="w-full border rounded-lg px-3 py-2">
        </div>
        <div id="a_fund_wrap">
          <label class="block text-xs font-medium text-slate-600 mb-1">How it is funded</label>
          <select name="fund" id="a_fund" class="w-full border rounded-lg px-3 py-2" onchange="document.getElementById('a_bank_wrap').classList.toggle('hidden', this.value!=='paid')">
            <option value="paid">Paid from bank / cash</option>
            <option value="owned">Already owned (opening equity)</option>
          </select>
          <div id="a_bank_wrap" class="mt-2">
            <label class="block text-xs font-medium text-slate-600 mb-1">Pay from</label>
            <select name="bank_account_id" id="a_bank" class="w-full border rounded-lg px-3 py-2">
              <option value="">Select account</option>
              @foreach($accounts ?? [] as $acc)
                <option value="{{ $acc->id }}">{{ $acc->name }} ({{ ucfirst($acc->kind) }})</option>
              @endforeach
            </select>
          </div>
        </div>
        <div>
          <label for="a_location" class="block text-xs font-medium text-slate-600 mb-1">Where it is (optional)</label>
          <input name="location" id="a_location" placeholder="e.g. Library, Block B" class="w-full border rounded-lg px-3 py-2">
        </div>
        <div>
          <label for="a_notes" class="block text-xs font-medium text-slate-600 mb-1">Notes (optional)</label>
          <textarea name="notes" id="a_notes" rows="2" placeholder="Serial number, condition, etc." class="w-full border rounded-lg px-3 py-2"></textarea>
        </div>
        <div>
          <label for="a_status" class="block text-xs font-medium text-slate-600 mb-1">Status</label>
          <select name="status" id="a_status" class="w-full border rounded-lg px-3 py-2">
            <option value="in_use">In use — still owned by the school</option>
            <option value="disposed">Disposed — sold, scrapped, or gone</option>
          </select>
        </div>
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
        document.getElementById('a_life').value = row?.useful_life_years || 5;
        document.getElementById('a_salvage').value = row?.salvage || 0;
        document.getElementById('a_acquired').value = (row?.acquired_at || '').slice(0, 10);
        document.getElementById('a_location').value = row?.location || '';
        document.getElementById('a_notes').value = row?.notes || '';
        document.getElementById('a_status').value = row?.status || 'in_use';
        document.getElementById('a_fund_wrap').classList.toggle('hidden', !!row);
        document.getElementById('a_fund').required = !row;
        document.getElementById('a_bank').required = false;
        m.classList.remove('hidden'); m.classList.add('flex');
      }
    </script>
  </main>
</x-Account-sidebar>
