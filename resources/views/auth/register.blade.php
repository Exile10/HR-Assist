<!doctype html>
<html lang="en" class="h-full"
      x-data="{ dark: localStorage.getItem('hra_theme') === 'dark' }">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create account · HR Assist</title>
    @include('partials.theme-head')
</head>
<body class="h-full font-sans antialiased text-ink-900 dark:text-cream-100 bg-cream-50 dark:bg-ink-900 flex flex-col">

<header class="px-6 py-4 max-w-6xl w-full mx-auto flex items-center justify-between">
    <a href="{{ route('welcome') }}" class="flex items-center gap-2">
        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-clay-600 text-white font-serif font-semibold">H</span>
        <span class="font-serif text-lg">HR Assist</span>
    </a>
    @include('partials.theme-toggle')
</header>

<main class="flex-1 flex items-center justify-center px-4 py-8">
    <form method="POST" action="{{ route('register') }}"
          class="w-full max-w-lg rounded-2xl border border-cream-200 bg-white p-8 shadow-lifted space-y-5
                 dark:bg-ink-800 dark:border-ink-700">
        @csrf

        <div class="text-center">
            <h1 class="font-serif text-2xl tracking-tight">Create your account</h1>
            <p class="text-sm text-cream-400 mt-1">Link your work history with your National ID</p>
        </div>

        @if ($errors->any())
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700">
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-[11px] uppercase tracking-widest text-cream-400">First name</label>
                <input name="first_name" required value="{{ old('first_name') }}"
                       class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500
                              dark:bg-ink-900 dark:border-ink-700"/>
            </div>
            <div>
                <label class="block text-[11px] uppercase tracking-widest text-cream-400">Last name</label>
                <input name="last_name" required value="{{ old('last_name') }}"
                       class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500
                              dark:bg-ink-900 dark:border-ink-700"/>
            </div>
        </div>

        <div>
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">National ID <span class="normal-case text-cream-400">(7–8 digits, optional)</span></label>
            <input name="national_id" pattern="\d{7,8}" value="{{ old('national_id') }}"
                   class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm font-mono focus:border-clay-500 focus:ring-clay-500
                          dark:bg-ink-900 dark:border-ink-700"/>
            <p class="mt-1 text-xs text-cream-400">You'll verify this with an ID photo from your profile after sign-in.</p>
        </div>

        <div>
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">Email</label>
            <input name="email" type="email" required value="{{ old('email') }}" autocomplete="email"
                   class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500
                          dark:bg-ink-900 dark:border-ink-700"/>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-[11px] uppercase tracking-widest text-cream-400">Password</label>
                <input name="password" type="password" required autocomplete="new-password"
                       class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500
                              dark:bg-ink-900 dark:border-ink-700"/>
            </div>
            <div>
                <label class="block text-[11px] uppercase tracking-widest text-cream-400">Confirm</label>
                <input name="password_confirmation" type="password" required autocomplete="new-password"
                       class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500
                              dark:bg-ink-900 dark:border-ink-700"/>
            </div>
        </div>
        <p class="text-[11px] text-cream-400 -mt-3">Min 12 chars · upper + lower + digit + symbol.</p>

        <button class="w-full rounded-lg bg-clay-600 py-2.5 text-sm font-medium text-white hover:bg-clay-700">
            Create account
        </button>

        <p class="text-xs text-cream-400 text-center">
            Already have an account?
            <a href="{{ route('login') }}" class="text-clay-600 dark:text-clay-500 hover:underline font-medium">Sign in</a>
        </p>
    </form>
</main>

</body>
</html>
