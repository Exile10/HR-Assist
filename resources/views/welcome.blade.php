<!doctype html>
<html lang="en" class="h-full"
      x-data="{ dark: localStorage.getItem('hra_theme') === 'dark' }">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>HR Assist · Trusted employment verification</title>
    @include('partials.theme-head')
</head>
<body class="font-sans antialiased text-ink-900 dark:text-cream-100 bg-cream-50 dark:bg-ink-900">

{{-- ============================================================ Top bar --}}
<header class="px-6 py-5 max-w-6xl mx-auto flex items-center justify-between">
    <a href="/" class="flex items-center gap-2">
        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-clay-600 text-white font-serif font-semibold">H</span>
        <span class="font-serif text-lg">HR Assist</span>
    </a>
    <nav class="flex items-center gap-2 text-sm">
        @include('partials.theme-toggle')
        <a href="{{ route('login') }}"
           class="rounded-lg px-3 py-1.5 hover:bg-cream-100 dark:hover:bg-ink-800">Sign in</a>
        <a href="{{ route('register') }}"
           class="rounded-lg bg-clay-600 px-3 py-1.5 text-white hover:bg-clay-700">Create account</a>
    </nav>
</header>

{{-- ============================================================ Hero --}}
<section class="px-6 pt-12 pb-20 max-w-3xl mx-auto text-center">
    <p class="text-[11px] uppercase tracking-[0.2em] text-cream-400">Centralized · Tamper-evident · Auditable</p>
    <h1 class="mt-4 font-serif text-4xl sm:text-5xl tracking-tight leading-[1.1]">
        Employment verification you can <em class="text-clay-600 dark:text-clay-500">actually</em> trust.
    </h1>
    <p class="mt-6 text-lg text-ink-700 dark:text-cream-200 leading-relaxed">
        HR Assist is the authoritative record of who worked where. Companies record real
        employment against National IDs. Employees claim their history. Verifiers run a
        single search and get a hash-chained, court-quality answer.
    </p>
    <div class="mt-8 flex flex-wrap justify-center gap-3">
        <a href="{{ route('register') }}"
           class="rounded-lg bg-clay-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-clay-700">
           Create your account
        </a>
        <a href="{{ route('login') }}"
           class="rounded-lg border border-cream-200 bg-white px-5 py-2.5 text-sm font-medium hover:bg-cream-100 dark:border-ink-700 dark:bg-ink-800 dark:hover:bg-ink-700">
           I already have one
        </a>
    </div>
</section>

{{-- ============================================================ Audience cards --}}
<section class="px-6 pb-16 max-w-6xl mx-auto">
    <h2 class="text-center font-serif text-2xl tracking-tight">Built for everyone in the loop</h2>
    <p class="mt-2 text-center text-sm text-cream-400 max-w-xl mx-auto">
        One platform, four perspectives — calibrated to the actual job each side is doing.
    </p>

    <div class="mt-10 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach ([
            ['title' => 'Companies',   'tag' => 'Hire with evidence', 'body' => 'Onboard your HR team, record real employment, file annual compliance reports.'],
            ['title' => 'Head HR',     'tag' => 'Run the desk',       'body' => 'Onboard, suspend, promote, and offboard your standard HR staff. Companies are independent — when someone leaves you, the next employer appoints them fresh.'],
            ['title' => 'Standard HR', 'tag' => 'Fast & frictionless','body' => 'Add experiences, record terminations when staff leave, search any National ID for a verified history.'],
            ['title' => 'Employees',   'tag' => 'Own your record',    'body' => 'Verify your identity once, watch your work history grow as employers add to it.'],
        ] as $card)
            <div class="rounded-2xl border border-cream-200 bg-white p-5 shadow-soft dark:bg-ink-800 dark:border-ink-700">
                <p class="text-[11px] uppercase tracking-widest text-clay-600 dark:text-clay-500">{{ $card['tag'] }}</p>
                <h3 class="mt-2 font-serif text-xl">{{ $card['title'] }}</h3>
                <p class="mt-2 text-sm text-cream-400">{{ $card['body'] }}</p>
            </div>
        @endforeach
    </div>
</section>

{{-- ============================================================ How it works --}}
<section class="px-6 pb-20 max-w-4xl mx-auto">
    <h2 class="text-center font-serif text-2xl tracking-tight">How verification flows</h2>

    <ol class="mt-10 space-y-6">
        @foreach ([
            ['n' => '01', 'h' => 'HR records the employment',     'b' => 'When you join a company, HR enters the employment against your National ID. The record is finalized immediately and gets a cryptographic integrity hash.'],
            ['n' => '02', 'h' => 'You claim your identity',       'b' => 'Register an account, upload a photo of your ID once. An admin reviews and locks your National ID to your account. The photo is permanently shredded after review.'],
            ['n' => '03', 'h' => 'Verifiers search by ID',        'b' => 'Hiring managers and auditors search by National ID and receive your full multi-company history with a verification score. You see every search in your own dashboard.'],
        ] as $step)
            <li class="flex gap-5">
                <span class="font-serif text-3xl text-clay-600 dark:text-clay-500 leading-none">{{ $step['n'] }}</span>
                <div>
                    <h3 class="font-serif text-lg">{{ $step['h'] }}</h3>
                    <p class="mt-1 text-sm text-ink-700 dark:text-cream-200 leading-relaxed">{{ $step['b'] }}</p>
                </div>
            </li>
        @endforeach
    </ol>
</section>

{{-- ============================================================ Trust strip --}}
<section class="px-6 pb-20 max-w-5xl mx-auto">
    <div class="rounded-2xl bg-ink-900 text-cream-100 p-8 sm:p-10 grid grid-cols-1 sm:grid-cols-3 gap-6">
        @foreach ([
            ['k' => 'Hash-chained', 'v' => 'Every change is sha256-linked into a tamper-evident audit log.'],
            ['k' => 'Immutable',    'v' => 'Finalized records cannot be edited — only terminations may be appended.'],
            ['k' => 'Self-block',   'v' => 'HR cannot record their own employment. Enforced at the service layer.'],
        ] as $i)
            <div>
                <p class="text-[11px] uppercase tracking-[0.2em] text-clay-500">{{ $i['k'] }}</p>
                <p class="mt-2 text-sm text-cream-200 leading-relaxed">{{ $i['v'] }}</p>
            </div>
        @endforeach
    </div>
</section>

{{-- ============================================================ Footer CTA --}}
<section class="px-6 pb-24 max-w-3xl mx-auto text-center">
    <h2 class="font-serif text-2xl tracking-tight">Ready to put a stop to CV fraud?</h2>
    <p class="mt-2 text-sm text-cream-400">Get started in under a minute. No company onboarding required to claim your history.</p>
    <div class="mt-6 flex justify-center gap-3">
        <a href="{{ route('register') }}"
           class="rounded-lg bg-clay-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-clay-700">
           Create your account
        </a>
        <a href="{{ route('login') }}"
           class="rounded-lg border border-cream-200 bg-white px-5 py-2.5 text-sm font-medium hover:bg-cream-100 dark:border-ink-700 dark:bg-ink-800 dark:hover:bg-ink-700">
           Sign in
        </a>
    </div>
</section>

<footer class="px-6 py-6 border-t border-cream-200 dark:border-ink-700 text-center text-xs text-cream-400">
    HR Assist · Centralized employment verification ·
    <a href="/healthz" class="hover:underline">Status</a>
</footer>

</body>
</html>
