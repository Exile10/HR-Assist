@props(['label', 'value', 'sub' => null, 'tone' => 'clay'])
@php
$accent = match ($tone) {
    'moss'   => 'text-moss-700 dark:text-moss-500',
    'amber'  => 'text-amber-700 dark:text-amber-300',
    'rose'   => 'text-rose-700 dark:text-rose-300',
    default  => 'text-clay-600 dark:text-clay-300',
};
@endphp
<div class="rounded-2xl border border-cream-200 bg-white p-5 shadow-soft dark:bg-ink-800 dark:border-ink-700">
    <p class="text-[11px] uppercase tracking-widest text-cream-400">{{ $label }}</p>
    <p class="mt-2 font-serif text-3xl tracking-tight {{ $accent }}">{{ $value }}</p>
    @if ($sub)<p class="mt-1 text-xs text-cream-400">{{ $sub }}</p>@endif
</div>
