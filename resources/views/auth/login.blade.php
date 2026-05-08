<!doctype html>
<html lang="en" class="h-full"
      x-data="{ dark: localStorage.getItem('hra_theme') === 'dark' }">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in · HR Assist</title>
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
    <form method="POST" action="{{ route('login') }}"
          class="w-full max-w-md rounded-2xl border border-cream-200 bg-white p-8 shadow-lifted space-y-5
                 dark:bg-ink-800 dark:border-ink-700">
        @csrf

        <div class="text-center">
            <h1 class="font-serif text-2xl tracking-tight">Welcome back</h1>
            <p class="text-sm text-cream-400 mt-1">Sign in to your HR Assist account</p>
        </div>

        @if ($errors->any())
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700">{{ $errors->first() }}</div>
        @endif

        <div>
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">Email</label>
            <input name="email" type="email" required value="{{ old('email') }}" autocomplete="email"
                   class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500
                          dark:bg-ink-900 dark:border-ink-700"/>
        </div>
        <div>
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">Password</label>
            <input name="password" type="password" required autocomplete="current-password"
                   class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500
                          dark:bg-ink-900 dark:border-ink-700"/>
        </div>

        <button class="w-full rounded-lg bg-clay-600 py-2.5 text-sm font-medium text-white hover:bg-clay-700">Sign in</button>

        <p class="text-xs text-cream-400 text-center">
            New here?
            <a href="{{ route('register') }}" class="text-clay-600 dark:text-clay-500 hover:underline font-medium">Create an account</a>
        </p>
    </form>
</main>

</body>
</html>
