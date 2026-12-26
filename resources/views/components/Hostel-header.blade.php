<header class="h-16 bg-white border-b border-slate-200 flex items-center justify-between px-4 lg:px-8 sticky top-0 z-30">
  <div class="flex items-center gap-4 flex-1">
    <button class="p-2 -ml-2 text-slate-500 hover:bg-slate-100 rounded-lg lg:hidden" data-open-mobile>
      <i data-lucide="menu" class="w-5 h-5"></i>
    </button>
    <div class="max-w-md w-full hidden sm:block relative">
      <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
      <input type="text" placeholder="Search student, room, or bed..." class="w-full bg-slate-50 border border-slate-200 rounded-lg pl-10 pr-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500" />
    </div>
  </div>
  <div class="flex items-center gap-2 sm:gap-4">
    <div class="relative" data-menu-wrap>
      <button class="p-2 text-slate-500 hover:bg-slate-100 rounded-lg" data-menu-button="notif">
        <i data-lucide="bell" class="w-5 h-5"></i>
      </button>
      <div class="absolute right-0 mt-2 hidden w-80 bg-white border border-slate-200 rounded-xl shadow-lg overflow-hidden" data-menu-panel="notif">
        <div class="p-3 border-b border-slate-100"><p class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider">Notifications</p></div>
        <div class="p-2 space-y-2">
          <div class="p-2 rounded-md bg-amber-50 text-amber-800 text-sm">Room B-12 is full</div>
          <div class="p-2 rounded-md bg-red-50 text-red-700 text-sm">2 unpaid hostel fees</div>
          <div class="p-2 rounded-md bg-indigo-50 text-indigo-700 text-sm">Visitor waiting at gate</div>
        </div>
      </div>
    </div>
    <div class="relative" data-menu-wrap>
      <button class="h-9 w-9 rounded-full bg-indigo-100 text-indigo-700 text-sm font-semibold" data-menu-button="profile">{{ strtoupper(substr(trim((auth()->user()?->fname ?? '').' '.(auth()->user()?->lname ?? '')) ?: 'W', 0, 1)) }}</button>
      <div class="absolute right-0 mt-2 hidden w-44 rounded-xl border border-slate-200 bg-white p-2 shadow-lg" data-menu-panel="profile">
        <a href="{{ route('hostel.settings') }}" class="block rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-100">Settings</a>
        <form action="{{ route('logout') }}" method="POST">
          @csrf
          <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-rose-600 hover:bg-rose-50">
            <i data-lucide="log-out" class="w-4 h-4"></i> Logout
          </button>
        </form>
      </div>
    </div>
  </div>
</header>
