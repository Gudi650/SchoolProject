@php
  $user = auth()->user();
  $name = trim(($user?->fname ?? '').' '.($user?->lname ?? '')) ?: 'Warden';
  $role = $user?->roles ?? 'hostel';
@endphp
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>{{ $title ?? 'Hostel' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@0.292.0"></script>
    <script>
      tailwind.config = { theme: { extend: { colors: { brand: { 50:'#eef2ff',100:'#e0e7ff',500:'#6366f1',600:'#4f46e5',700:'#4338ca' } } } } };
    </script>
    <style>
      @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
      :root { --sidebar-expanded: 16rem; --sidebar-collapsed: 5rem; }
      body { font-family: 'Inter', sans-serif; background: #f8fafc; color: #0f172a; }
      .app-sidebar { width: var(--sidebar-expanded); transition: width .25s ease, transform .25s ease; }
      .app-main { margin-left: var(--sidebar-expanded); transition: margin-left .25s ease; }
      body.sidebar-collapsed .app-sidebar { width: var(--sidebar-collapsed); }
      body.sidebar-collapsed .app-main { margin-left: var(--sidebar-collapsed); }
      body.sidebar-collapsed .label-text, body.sidebar-collapsed .sidebar-collapse-label { display: none; }
      @media (max-width: 1023px) {
        .app-sidebar { transform: translateX(-100%); width: var(--sidebar-expanded); }
        body.mobile-sidebar-open .app-sidebar { transform: translateX(0); }
        .app-main { margin-left: 0; }
      }
      .page-fade { animation: pageFade 350ms ease-out both; }
      @keyframes pageFade { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: none; } }
    </style>
  </head>
  <body class="bg-slate-50 text-slate-900">
    <div class="fixed inset-0 z-40 bg-slate-900/40 hidden lg:hidden" data-sidebar-overlay></div>
    <div class="flex min-h-screen">
      <aside class="app-sidebar fixed inset-y-0 left-0 z-50 flex flex-col border-r border-slate-200 bg-white">
        <div class="flex h-16 items-center justify-between border-b border-slate-200 px-4">
          <div class="flex items-center gap-3 overflow-hidden">
            <div class="grid h-10 w-10 place-items-center rounded-lg bg-brand-600 text-white font-bold">H</div>
            <span class="label-text whitespace-nowrap text-xl font-bold">Hostel</span>
          </div>
          <button class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:hidden" data-close-mobile>
            <i data-lucide="x" class="w-4 h-4"></i>
          </button>
        </div>
        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4 text-sm">
          @php
            $links = [
              ['hostel.dashboard', 'home', 'Dashboard'],
              ['staff.announcements', 'megaphone', 'Announcements'],
              ['hostel.buildings', 'building-2', 'Buildings'],
              ['hostel.rooms', 'bed-double', 'Rooms'],
              ['hostel.allocations', 'user-plus', 'Allocations'],
              ['hostel.checkin', 'log-in', 'Check-in/out'],
              ['hostel.visitors', 'users', 'Visitors'],
              ['hostel.incidents', 'alert-triangle', 'Incidents'],
              ['hostel.fees', 'wallet', 'Fees'],
              ['hostel.settings', 'settings', 'Settings'],
            ];
          @endphp
          @foreach ($links as [$route, $icon, $label])
            @if($route !== 'hostel.checkin' && $route !== 'hostel.fees' && $route !== 'hostel.settings' && $route !== 'hostel.incidents')
              @php $active = Route::is($route) || ($route === 'hostel.rooms' && Route::is('hostel.rooms.show')); @endphp
              
              <a href="{{ route($route) }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 {{ $active ? 'bg-brand-50 font-medium text-brand-700' : 'text-slate-600 hover:bg-slate-100' }}">
                <i data-lucide="{{ $icon }}" class="w-4 h-4"></i><span class="label-text">{{ $label }}</span>
              </a>
            @endif
          @endforeach
        </nav>
        <div class="border-t border-slate-200 p-4 space-y-3">
          <div class="flex items-center gap-3">
            <div class="h-10 w-10 rounded-full bg-indigo-100 text-indigo-700 grid place-items-center text-sm font-semibold">{{ strtoupper(substr($name, 0, 1)) }}</div>
            <div class="label-text">
              <p class="text-sm font-semibold">{{ $name }}</p>
              <p class="text-xs text-slate-500">{{ $role }}</p>
            </div>
          </div>
          <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-lg border border-rose-100 px-3 py-2 text-sm font-medium text-rose-600 hover:bg-rose-50">
              <i data-lucide="log-out" class="w-4 h-4"></i>
              <span class="label-text">Logout</span>
            </button>
          </form>
        </div>
        <button class="absolute -right-3 top-20 hidden h-6 w-6 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-400 shadow-sm hover:bg-slate-50 lg:flex" data-toggle-collapse>
          <i data-lucide="chevrons-left" class="w-3 h-3"></i>
        </button>
      </aside>
      <div class="app-main flex min-h-screen flex-1 flex-col">
        <x-Hostel-header />
        <main class="w-full max-w-7xl mx-auto p-4 lg:p-8 page-fade">{{ $slot }}</main>
      </div>
    </div>
    <script>
      (function () {
        var body = document.body;
        var overlay = document.querySelector('[data-sidebar-overlay]');
        function closeMobile() { body.classList.remove('mobile-sidebar-open'); overlay?.classList.add('hidden'); }
        document.querySelectorAll('[data-open-mobile]').forEach(b => b.addEventListener('click', () => { body.classList.add('mobile-sidebar-open'); overlay?.classList.remove('hidden'); }));
        document.querySelectorAll('[data-close-mobile]').forEach(b => b.addEventListener('click', closeMobile));
        overlay?.addEventListener('click', closeMobile);
        document.querySelector('[data-toggle-collapse]')?.addEventListener('click', () => body.classList.toggle('sidebar-collapsed'));
        document.querySelectorAll('[data-menu-button]').forEach(btn => btn.addEventListener('click', () => {
          var panel = document.querySelector('[data-menu-panel="' + btn.getAttribute('data-menu-button') + '"]');
          var hidden = panel?.classList.contains('hidden');
          document.querySelectorAll('[data-menu-panel]').forEach(p => p.classList.add('hidden'));
          if (hidden) panel.classList.remove('hidden');
        }));
        document.addEventListener('click', e => { if (!(e.target instanceof Element) || e.target.closest('[data-menu-wrap]')) return; document.querySelectorAll('[data-menu-panel]').forEach(p => p.classList.add('hidden')); });
        document.querySelectorAll('[data-open-modal]').forEach(btn => btn.addEventListener('click', () => document.querySelector(btn.getAttribute('data-open-modal'))?.classList.remove('hidden')));
        document.querySelectorAll('[data-close-modal]').forEach(btn => btn.addEventListener('click', () => btn.closest('[data-modal]')?.classList.add('hidden')));
        document.querySelectorAll('[data-modal]').forEach(m => m.addEventListener('click', e => { if (e.target === m) m.classList.add('hidden'); }));
      })();
      document.addEventListener('DOMContentLoaded', () => window.lucide?.createIcons());
      if (document.readyState !== 'loading') window.lucide?.createIcons();
    </script>
  </body>
</html>
