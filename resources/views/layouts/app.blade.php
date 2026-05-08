@php
    $u = auth()->user();

    // Sidebar role = the role the user CURRENTLY operates as. We base this on
    // active HR profiles, not stale role pivots — a former HR who's been
    // revoked from every company should see the Employee sidebar, because
    // they may be re-hired later in a different tier (Standard ↔ Head).
    $hasActiveHeadHr = $u && \App\Models\HeadHrProfile::where('user_id', $u->id)
        ->where('status', 'active')->exists();
    $hasActiveHr     = $u && \App\Models\HrProfile::where('user_id', $u->id)
        ->where('status', 'active')->exists();

    $role = match (true) {
        $u?->isSystemAdmin() => 'admin',
        $hasActiveHeadHr     => 'head_hr',
        $hasActiveHr         => 'hr',
        default              => 'employee',
    };
    $nav = match ($role) {
        'admin' => [
            ['route' => 'admin.dashboard',        'label' => 'Overview',         'icon' => 'home'],
            ['route' => 'admin.companies.index',  'label' => 'Companies',        'icon' => 'building'],
            ['route' => 'admin.identity.index',   'label' => 'Identity claims',  'icon' => 'document'],
            ['route' => 'admin.disputes.index',   'label' => 'Disputes',         'icon' => 'flag'],
            ['route' => 'admin.fraud.index',      'label' => 'Fraud cases',      'icon' => 'flag'],
            ['route' => 'admin.audit.index',      'label' => 'Audit log',        'icon' => 'shield'],
            ['route' => 'me.dashboard',           'label' => 'My history',       'icon' => 'briefcase'],
            ['route' => 'profile.edit',           'label' => 'Profile',          'icon' => 'document'],
        ],
        'head_hr' => [
            ['route' => 'hr.dashboard',              'label' => 'Overview',            'icon' => 'home'],
            ['route' => 'hr.experiences.create',     'label' => 'Add experience',      'icon' => 'plus'],
            ['route' => 'hr.experiences.active',     'label' => 'Active employees',    'icon' => 'document'],
            ['route' => 'hr.experiences.index',      'label' => 'Search history',      'icon' => 'search'],
            ['route' => 'hr.staff.index',            'label' => 'Manage HR staff',     'icon' => 'document'],
            ['route' => 'hr.head-hr-draft.form',     'label' => 'My Head HR record',   'icon' => 'briefcase'],
            ['route' => 'me.dashboard',              'label' => 'My history',          'icon' => 'briefcase'],
            ['route' => 'profile.edit',              'label' => 'Profile',             'icon' => 'document'],
        ],
        'hr' => [
            ['route' => 'hr.dashboard',           'label' => 'Overview',         'icon' => 'home'],
            ['route' => 'hr.experiences.create',  'label' => 'Add experience',   'icon' => 'plus'],
            ['route' => 'hr.experiences.active',  'label' => 'Active employees', 'icon' => 'document'],
            ['route' => 'hr.experiences.index',   'label' => 'Search history',   'icon' => 'search'],
            ['route' => 'me.dashboard',           'label' => 'My history',       'icon' => 'briefcase'],
            ['route' => 'profile.edit',           'label' => 'Profile',          'icon' => 'document'],
        ],
        default => [
            ['route' => 'me.dashboard',           'label' => 'My history',       'icon' => 'home'],
            ['route' => 'me.disputes',            'label' => 'My disputes',      'icon' => 'flag'],
            ['route' => 'profile.edit',           'label' => 'Profile',          'icon' => 'briefcase'],
        ],
    };
    $roleLabel = match ($role) {
        'admin'   => 'System Administrator',
        'head_hr' => 'Head HR',
        'hr'      => 'Standard HR',
        default   => 'Employee',
    };

    // Companies the signed-in user is HR (any tier) at — for the multi-company
    // switcher. People can be Head HR somewhere AND Standard HR elsewhere.
    $userCompanies   = collect();
    $activeCompanyId = null;
    if ($u && in_array($role, ['head_hr', 'hr'])) {
        $headIds = \App\Models\HeadHrProfile::where('user_id', $u->id)->where('status','active')->pluck('company_id');
        $hrIds   = \App\Models\HrProfile::where('user_id', $u->id)->where('status','active')->pluck('company_id');
        $companyIds = $headIds->merge($hrIds)->unique();
        $userCompanies = $companyIds->isEmpty()
            ? collect()
            : \App\Models\Company::whereIn('id', $companyIds)->orderBy('legal_name')->get();
        $sessId = session('hr.active_company_id');
        $activeCompanyId = $userCompanies->contains('id', $sessId)
            ? $sessId
            : optional($userCompanies->first())->id;
    }
@endphp
<!doctype html>
<html lang="en" class="h-full"
      x-data="{
          dark: localStorage.getItem('hra_theme') === 'dark',
          sidebarOpen: false,
          collapsed: localStorage.getItem('hra_sidebar') === 'collapsed'
      }"
      x-init="
          $watch('dark', v => { localStorage.setItem('hra_theme', v ? 'dark' : 'light'); document.documentElement.classList.toggle('dark', v); });
          $watch('collapsed', v => {
              localStorage.setItem('hra_sidebar', v ? 'collapsed' : 'expanded');
              document.documentElement.classList.toggle('hra-collapsed', v);
          });
          // Enable width/padding transitions only AFTER first paint, so the
          // initial state lands instantly without a flicker.
          requestAnimationFrame(() => {
              document.querySelectorAll('.hra-aside, .hra-main').forEach(el => el.classList.add('hra-ready'));
          });
      ">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- Synchronous bootstrap for theme + sidebar state. Runs before paint
         so neither dark mode nor a collapsed sidebar flashes when navigating. --}}
    <script>
      (function () {
        try {
          var t = localStorage.getItem('hra_theme');
          var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
          if (t === 'dark' || (!t && prefersDark)) {
            document.documentElement.classList.add('dark');
          }
          if (localStorage.getItem('hra_sidebar') === 'collapsed') {
            document.documentElement.classList.add('hra-collapsed');
          }
        } catch (_) {}
      })();
    </script>

    {{-- A neutral background colour applied immediately so the page never
         paints white before Tailwind loads. Mirrors `bg-cream-50` / `bg-ink-900`. --}}
    <style>
        html                              { background:#faf9f5; color:#1c1a16; }
        html.dark                         { background:#1c1a16; color:#f4ede2; }
        [x-cloak]                         { display:none !important; }

        /* Scroll without showing the scrollbar (used in collapsed sidebar) */
        .no-scrollbar                     { scrollbar-width: none; -ms-overflow-style: none; }
        .no-scrollbar::-webkit-scrollbar  { width: 0; height: 0; display: none; }

        /* --- Sidebar width: driven by `<html>` class so it's correct before
               Alpine boots. Without this, every navigation flickers the
               sidebar between expanded and collapsed. --- */
        @media (min-width: 768px) {
            html:not(.hra-collapsed) .hra-aside { width: 16rem; }
            html.hra-collapsed       .hra-aside { width: 4rem;  }
            html:not(.hra-collapsed) .hra-main  { padding-left: 16rem; }
            html.hra-collapsed       .hra-main  { padding-left: 4rem;  }
        }
        /* Disable the width transition on the very first paint so the
           initial state lands instantly. The `hra-ready` class is added
           by Alpine after first frame; from then on, toggles animate. */
        .hra-aside        { transition: transform 200ms ease; }
        .hra-aside.hra-ready { transition: transform 200ms ease, width 200ms ease; }
        .hra-main         { transition: none; }
        .hra-main.hra-ready { transition: padding 200ms ease; }
        /* Pre-Alpine, the data-attributes drive label visibility — overriding
           x-cloak's blanket hide. Without this override the labels are
           hidden by [x-cloak] until Alpine boots and removes x-cloak,
           causing a one-frame "dance" on every page navigation. */
        .hra-aside [data-collapsed-hide="1"][x-cloak]   { display: revert !important; }
        .hra-aside [data-collapsed-show="1"][x-cloak]   { display: revert !important; }

        /* Then the html class flips visibility for whichever side shouldn't
           show in the current sidebar mode. */
        html.hra-collapsed       .hra-aside [data-collapsed-hide="1"] { display: none !important; }
        html:not(.hra-collapsed) .hra-aside [data-collapsed-show="1"] { display: none !important; }

        /* Drive the chevron rotation from the html class too, so it doesn't
           flip after Alpine boots. */
        html.hra-collapsed       .hra-collapse-arrow { transform: rotate(180deg); }

        /* Source-of-truth content for collapsed-mode tooltips. The actual
           rendered tooltip is portaled into <body> by JS so it can never be
           clipped by an ancestor's overflow setting. */
        .hra-tip                          { display: none; }

        /* The portaled tooltip element itself. Positioned with `fixed` so
           viewport coords work regardless of any overflow ancestors. */
        #hra-tooltip {
            position: fixed; pointer-events: none; z-index: 100;
            background: #1c1a16; color: #f4ede2;
            padding: 4px 8px; border-radius: 6px; font-size: 11px;
            white-space: nowrap;
            opacity: 0; transform: translateY(-50%);
            transition: opacity 120ms ease;
        }
        #hra-tooltip.is-visible           { opacity: 1; }
    </style>

    <title>@yield('title', 'HR Assist')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Source+Serif+4:opsz,wght@8..60,400;8..60,500;8..60,600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com?plugins=forms,typography"></script>
    <script>
      tailwind.config = {
        darkMode: 'class',
        theme: {
          extend: {
            fontFamily: {
              sans:  ['Inter','ui-sans-serif','system-ui','sans-serif'],
              serif: ['"Source Serif 4"','Charter','Georgia','serif'],
            },
            colors: {
              cream:   { 50:'#faf9f5', 100:'#f4ede2', 200:'#e8e3d6', 300:'#d6cdbb', 400:'#bbb09a' },
              ink:     { 600:'#4a4640', 700:'#36332d', 800:'#26241f', 900:'#1c1a16' },
              clay:    { 50:'#fbf3ee', 100:'#f6e3d6', 200:'#ecc6ad', 500:'#cc7b5a', 600:'#b85730', 700:'#9a4422', 800:'#7a3517' },
              moss:    { 500:'#6b7e4f', 600:'#586a40', 700:'#475430' },
            },
            boxShadow: {
              'soft':   '0 1px 2px 0 rgb(28 26 22 / 0.04), 0 4px 14px -4px rgb(28 26 22 / 0.08)',
              'lifted': '0 1px 2px 0 rgb(28 26 22 / 0.05), 0 12px 28px -8px rgb(28 26 22 / 0.12)',
            },
          },
        },
      };
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>[x-cloak]{display:none!important}</style>
</head>
<body class="h-full bg-cream-50 text-ink-900 antialiased dark:bg-ink-900 dark:text-cream-100">

<aside
    :data-collapsed="collapsed ? '1' : '0'"
    :class="sidebarOpen ? '!translate-x-0 shadow-lifted' : ''"
    class="hra-aside fixed inset-y-0 left-0 z-30 w-64 -translate-x-full md:translate-x-0
           border-r border-cream-200 bg-white/70 backdrop-blur-md flex flex-col
           dark:bg-ink-800/80 dark:border-ink-700">

    {{-- Brand row --}}
    <a href="/" class="group relative px-3 py-4 flex items-center gap-3 border-b border-cream-200 dark:border-ink-700 min-w-0
                       hover:bg-cream-100/60 dark:hover:bg-ink-700/40 transition">
        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-clay-600 text-white font-serif font-semibold">H</span>
        <div class="leading-tight" x-show="!collapsed" x-cloak data-collapsed-hide="1">
            <p class="font-serif text-lg">HR Assist</p>
            <p class="text-[11px] uppercase tracking-widest text-cream-400">verification platform</p>
        </div>
        <span x-show="collapsed" x-cloak data-collapsed-show="1" class="hra-tip">HR Assist</span>
    </a>

    @auth
    <a href="{{ route('profile.edit') }}"
       class="block border-b border-cream-200 dark:border-ink-700 hover:bg-cream-100/60 dark:hover:bg-ink-700/40 transition"
       :class="collapsed ? 'px-2 py-3' : 'px-5 py-4'">
        <div x-show="!collapsed" x-cloak data-collapsed-hide="1">
            <p class="text-[11px] uppercase tracking-widest text-cream-400">Signed in as</p>
            <p class="mt-1 truncate text-sm font-medium">{{ $u->name }}</p>
            <span class="mt-1 inline-flex items-center gap-1 rounded-full bg-clay-50 px-2 py-0.5 text-[11px] font-medium text-clay-700 dark:bg-clay-700/30 dark:text-clay-200">
                {{ $roleLabel }}
            </span>
        </div>

        <div x-show="collapsed" x-cloak data-collapsed-show="1" class="group relative flex justify-center">
            <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-clay-600/15 text-clay-700 dark:text-clay-200 text-xs font-semibold">
                {{ strtoupper(substr($u->first_name, 0, 1) . substr($u->last_name, 0, 1)) }}
            </span>
            <span class="hra-tip">{{ $u->name }} · {{ $roleLabel }}</span>
        </div>
    </a>

    @if ($userCompanies->isNotEmpty())
    <div class="border-b border-cream-200 dark:border-ink-700 hover:bg-cream-100/40 dark:hover:bg-ink-700/30 transition"
         :class="collapsed ? 'px-2 py-3' : 'px-5 py-4'">
        <div x-show="!collapsed" x-cloak data-collapsed-hide="1">
            <p class="text-[11px] uppercase tracking-widest text-cream-400">Active company</p>
            @if ($userCompanies->count() === 1)
                <p class="mt-1 truncate text-sm">{{ $userCompanies->first()->legal_name }}</p>
            @else
                <form method="POST" action="{{ route('hr.switch-company') }}" class="mt-1">
                    @csrf
                    <select name="company_id" onchange="this.form.submit()"
                            class="w-full rounded-md border-cream-200 bg-white text-sm shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700">
                        @foreach ($userCompanies as $c)
                            <option value="{{ $c->id }}" @selected($c->id === $activeCompanyId)>{{ $c->legal_name }}</option>
                        @endforeach
                    </select>
                </form>
                <p class="mt-1 text-[11px] text-cream-400">
                    You're HR at {{ $userCompanies->count() }} companies.
                </p>
            @endif
        </div>

        @php
            $activeCo = $userCompanies->firstWhere('id', $activeCompanyId) ?? $userCompanies->first();
            $activeTip = $activeCo->legal_name . ($userCompanies->count() > 1 ? ' · expand to switch' : '');
        @endphp
        <div x-show="collapsed" x-cloak data-collapsed-show="1" class="group relative flex justify-center">
            <x-icon name="building" class="h-5 w-5 text-clay-600 dark:text-clay-300"/>
            <span class="hra-tip">{{ $activeTip }}</span>
        </div>
    </div>
    @endif
    @endauth

    {{-- Nav. `no-scrollbar` removes the visible track but keeps scroll if needed. --}}
    <nav class="flex-1 py-4 space-y-1 overflow-y-auto no-scrollbar"
         :class="collapsed ? 'px-2' : 'px-3'">
        @foreach ($nav as $item)
            @php
                $base = preg_replace('/\.(index|edit|show|create)$/', '', $item['route']);
                $active = request()->routeIs($item['route'])
                    || request()->routeIs($base . '.*')
                    || request()->routeIs(($item['active_pattern'] ?? '###'));
            @endphp
            <a href="{{ route($item['route']) }}"
               class="group relative flex items-center gap-3 rounded-lg text-sm transition
                      {{ $active
                          ? 'bg-clay-50 text-clay-700 dark:bg-clay-700/20 dark:text-clay-100'
                          : 'text-ink-700 hover:bg-cream-100 dark:text-cream-200 dark:hover:bg-ink-700' }}"
               :class="collapsed ? 'justify-center px-0 py-2.5' : 'px-3 py-2'">
                <x-icon :name="$item['icon']"
                        class="h-4 w-4 shrink-0 {{ $active ? 'text-clay-600 dark:text-clay-300' : 'text-cream-400 group-hover:text-ink-700 dark:group-hover:text-cream-100' }}"/>
                <span x-show="!collapsed" x-cloak data-collapsed-hide="1">{{ $item['label'] }}</span>
                <span x-show="collapsed" x-cloak data-collapsed-show="1" class="hra-tip">{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>

    {{-- Footer cluster: theme + sign-out + collapse-toggle (collapse last so
         it sits at the very bottom and never crowds the brand). --}}
    <div class="border-t border-cream-200 dark:border-ink-700 space-y-1 py-3"
         :class="collapsed ? 'px-2' : 'px-3'">

        <button @click="dark = !dark" type="button"
            :class="collapsed ? 'justify-center px-0 py-2.5' : 'px-3 py-2'"
            class="group relative w-full flex items-center gap-3 rounded-lg text-sm text-ink-700 hover:bg-cream-100 dark:text-cream-200 dark:hover:bg-ink-700">
            <x-icon name="sun" class="h-4 w-4 shrink-0 text-cream-400"/>
            <span x-show="!collapsed" x-cloak data-collapsed-hide="1" x-text="dark ? 'Light mode' : 'Dark mode'"></span>
            <span x-show="collapsed" x-cloak data-collapsed-show="1" class="hra-tip" x-text="dark ? 'Light mode' : 'Dark mode'"></span>
        </button>

        @auth
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button :class="collapsed ? 'justify-center px-0 py-2.5' : 'px-3 py-2'"
                    class="group relative w-full flex items-center gap-3 rounded-lg text-sm text-ink-700 hover:bg-cream-100 dark:text-cream-200 dark:hover:bg-ink-700">
                <x-icon name="logout" class="h-4 w-4 shrink-0 text-cream-400"/>
                <span x-show="!collapsed" x-cloak data-collapsed-hide="1">Sign out</span>
                <span x-show="collapsed" x-cloak data-collapsed-show="1" class="hra-tip">Sign out</span>
            </button>
        </form>
        @endauth

        {{-- Collapse / expand toggle. Lives at the bottom (away from the logo). --}}
        <button type="button" @click="collapsed = !collapsed"
                :class="collapsed ? 'justify-center px-0 py-2.5' : 'px-3 py-2'"
                class="group relative hidden md:flex w-full items-center gap-3 rounded-lg text-sm text-ink-700 hover:bg-cream-100 dark:text-cream-200 dark:hover:bg-ink-700">
            <svg xmlns="http://www.w3.org/2000/svg" class="hra-collapse-arrow h-4 w-4 shrink-0 text-cream-400 transition-transform"
                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/>
            </svg>
            <span x-show="!collapsed" x-cloak data-collapsed-hide="1">Collapse sidebar</span>
            <span x-show="collapsed" x-cloak data-collapsed-show="1" class="hra-tip">Expand sidebar</span>
        </button>
    </div>
</aside>

<div x-show="sidebarOpen" x-cloak @click="sidebarOpen=false"
     class="fixed inset-0 z-20 bg-ink-900/40 md:hidden"></div>

<div class="hra-main flex flex-col min-h-full">
    <header class="sticky top-0 z-10 backdrop-blur-md bg-cream-50/80 border-b border-cream-200 dark:bg-ink-900/80 dark:border-ink-700">
        <div class="px-6 py-4 flex items-center justify-between gap-4">
            <button @click="sidebarOpen=true" class="md:hidden inline-flex items-center justify-center rounded-md p-2 hover:bg-cream-100 dark:hover:bg-ink-700">
                <x-icon name="menu" class="h-5 w-5"/>
            </button>

            <div class="min-w-0">
                @hasSection('breadcrumbs')
                    <p class="text-[11px] uppercase tracking-widest text-cream-400">@yield('breadcrumbs')</p>
                @endif
                <h1 class="font-serif text-2xl tracking-tight">@yield('heading')</h1>
            </div>

            <div class="flex items-center gap-3">
                @yield('actions')
            </div>
        </div>
    </header>

    <main class="flex-1 px-6 py-8 max-w-7xl w-full mx-auto">
        @if (session('status'))
            <div class="mb-5 rounded-lg border border-moss-500/30 bg-moss-500/10 px-4 py-3 text-sm text-moss-700 dark:text-moss-500"
                 x-data="{ show: true }" x-show="show">
                <div class="flex items-start justify-between gap-3">
                    <p>{{ session('status') }}</p>
                    <button @click="show = false" class="text-moss-700 dark:text-moss-500 opacity-60 hover:opacity-100">×</button>
                </div>
            </div>
        @endif

        @if (session('error'))
            <div class="mb-5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:bg-rose-900/20 dark:border-rose-900/40 dark:text-rose-200"
                 x-data="{ show: true }" x-show="show">
                <div class="flex items-start gap-3">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 flex-shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/>
                    </svg>
                    <div class="flex-1">
                        <p class="font-medium">We couldn't complete that action</p>
                        <p class="mt-1 opacity-90">{{ session('error') }}</p>
                    </div>
                    <button @click="show = false" class="text-rose-700 dark:text-rose-300 opacity-60 hover:opacity-100">×</button>
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="px-6 py-5 text-center text-xs text-cream-400 border-t border-cream-200 dark:border-ink-700">
        HR Assist · Centralized employment verification
    </footer>
</div>

{{-- Portaled tooltip: a single floating pill that the script positions next
     to whichever sidebar item the cursor is over. Lives outside any clipping
     ancestor so it always renders. --}}
<div id="hra-tooltip" role="tooltip" aria-hidden="true"></div>
<script>
(function () {
    const tip = document.getElementById('hra-tooltip');
    if (!tip) return;
    let raf = 0, current = null;

    function position(target) {
        const r = target.getBoundingClientRect();
        const left = r.right + 8;
        const top  = r.top + r.height / 2;
        tip.style.left = left + 'px';
        tip.style.top  = top + 'px';
    }

    function show(target) {
        const labelEl = target.querySelector('.hra-tip');
        if (!labelEl) return;
        // Only show in collapsed sidebar — the source span is hidden via CSS,
        // but its text is still readable.
        const sidebarCollapsed = document.documentElement.classList.contains('hra-collapsed')
            || (target.closest('aside') && target.closest('aside').dataset.collapsed === '1');
        if (!sidebarCollapsed) return;

        tip.textContent = labelEl.textContent.trim();
        position(target);
        tip.classList.add('is-visible');
        tip.setAttribute('aria-hidden', 'false');
        current = target;
    }

    function hide() {
        tip.classList.remove('is-visible');
        tip.setAttribute('aria-hidden', 'true');
        current = null;
    }

    // Delegated listeners on the sidebar
    document.addEventListener('mouseover', (e) => {
        const target = e.target.closest('aside .group');
        if (!target || target === current) return;
        show(target);
    });
    document.addEventListener('mouseout', (e) => {
        const target = e.target.closest('aside .group');
        if (!target) return;
        // Hide only when leaving the group itself
        const next = e.relatedTarget;
        if (next && target.contains(next)) return;
        hide();
    });
    // Reposition on scroll/resize while shown
    ['scroll', 'resize'].forEach(ev => window.addEventListener(ev, () => {
        if (current) {
            cancelAnimationFrame(raf);
            raf = requestAnimationFrame(() => position(current));
        }
    }, { passive: true }));
})();
</script>
</body>
</html>
