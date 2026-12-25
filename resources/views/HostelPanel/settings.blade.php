<x-Hostel-sidebar>
  <x-slot name="title">Hostel Settings</x-slot>
  <div class="mb-8 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
    <div>
      <h1 class="text-2xl font-bold">Settings</h1>
      <p class="text-sm text-slate-500 mt-1">Hostel rules and warden preferences</p>
    </div>
    <button class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg">Save settings</button>
  </div>
  <div class="grid gap-6 lg:grid-cols-2">
    <section class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
      <h2 class="font-semibold">Rules</h2>
      <label class="block text-sm">Lights out<input type="time" value="21:30" class="mt-1 w-full border rounded-lg px-3 py-2" /></label>
      <label class="block text-sm">Visitor end time<input type="time" value="17:00" class="mt-1 w-full border rounded-lg px-3 py-2" /></label>
      <label class="flex items-center gap-2 text-sm"><input type="checkbox" checked /> Enforce gender-separated buildings</label>
      <label class="flex items-center gap-2 text-sm"><input type="checkbox" checked /> Block allocation if hostel fee unpaid</label>
    </section>
    <section class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
      <h2 class="font-semibold">Warden</h2>
      <label class="block text-sm">Display name<input class="mt-1 w-full border rounded-lg px-3 py-2" value="Hostel Warden" /></label>
      <label class="block text-sm">Phone<input class="mt-1 w-full border rounded-lg px-3 py-2" placeholder="07xx xxx xxx" /></label>
      <label class="flex items-center gap-2 text-sm"><input type="checkbox" checked /> Notify on new incident</label>
      <label class="flex items-center gap-2 text-sm"><input type="checkbox" checked /> Notify when a room is full</label>
    </section>
  </div>
</x-Hostel-sidebar>
