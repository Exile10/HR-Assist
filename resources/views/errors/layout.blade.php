@php
    $codeMap = [
        '403' => ['title' => 'Access denied',          'sub' => "You don't have permission to view this page."],
        '404' => ['title' => "We can't find that",     'sub' => 'The page may have moved, or the link is broken.'],
        '419' => ['title' => 'Session expired',        'sub' => 'For your security, your session has timed out. Please sign in again.'],
        '422' => ['title' => 'That didn\'t work',       'sub' => 'The form contained invalid data. Please review and try again.'],
        '429' => ['title' => 'Too many requests',      'sub' => "You've made too many attempts. Wait a moment and try again."],
        '500' => ['title' => 'Something went wrong',   'sub' => 'An unexpected error occurred on our end. The team has been notified.'],
        '501' => ['title' => 'Not implemented',        'sub' => "We haven't built this part of the system yet."],
        '503' => ['title' => 'We\'ll be right back',    'sub' => 'HR Assist is briefly down for maintenance.'],
    ];
    $code = (string) ($code ?? 500);
    $copy = $codeMap[$code] ?? ['title' => 'Unexpected error', 'sub' => $exception?->getMessage() ?? ''];
@endphp
<!doctype html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $copy['title'] }} · HR Assist</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Source+Serif+4:opsz,wght@8..60,400;8..60,500;8..60,600&family=Inter:wght@400;500&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="h-full bg-[#faf9f5] text-[#1c1a16] font-[Inter]">
<main class="h-full flex flex-col items-center justify-center px-6 text-center">
    <span class="text-[11px] uppercase tracking-widest text-[#9a8f7a]">Error {{ $code }}</span>
    <h1 class="mt-3 font-[Source_Serif_4] text-3xl sm:text-4xl tracking-tight">{{ $copy['title'] }}</h1>
    <p class="mt-3 max-w-md text-[#635f55]">{{ $copy['sub'] }}</p>

    @isset($message)
        <p class="mt-2 text-xs text-[#9a8f7a] italic">{{ $message }}</p>
    @endisset

    <div class="mt-8 flex gap-3">
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}"
           class="rounded-lg border border-[#e8e3d6] bg-white px-5 py-2 text-sm font-medium text-[#36332d] hover:bg-[#f4ede2]">
            Go back
        </a>
        <a href="{{ url('/') }}"
           class="rounded-lg bg-[#b85730] px-5 py-2 text-sm font-medium text-white hover:bg-[#9a4422]">
            Home
        </a>
    </div>
</main>
</body>
</html>
