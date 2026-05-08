@extends('layouts.app')
@section('title', 'Identity claims')
@section('breadcrumbs', 'System administration · Identity claims')
@section('heading', 'Identity claims')

@section('content')
<div class="mb-5 flex gap-2 text-sm">
    @foreach (['pending','verified','rejected'] as $s)
        <a href="{{ route('admin.identity.index', ['status' => $s]) }}"
           @class([
               'rounded-full px-3 py-1.5 border text-xs',
               'bg-clay-600 border-clay-600 text-white' => $status === $s,
               'border-cream-200 text-ink-700 hover:bg-cream-100 dark:border-ink-700 dark:text-cream-200 dark:hover:bg-ink-700' => $status !== $s,
           ])>{{ ucfirst($s) }}</a>
    @endforeach
</div>

<div class="rounded-2xl border border-cream-200 bg-white shadow-soft overflow-hidden dark:bg-ink-800 dark:border-ink-700">
    <table class="min-w-full text-sm">
        <thead class="bg-cream-100/60 text-left text-[11px] uppercase tracking-widest text-cream-400 dark:bg-ink-800/50">
            <tr>
                <th class="px-5 py-3">User</th>
                <th class="px-5 py-3">Email</th>
                <th class="px-5 py-3">National ID</th>
                <th class="px-5 py-3">Submitted</th>
                <th class="px-5 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-cream-200 dark:divide-ink-700">
            @forelse ($claims as $c)
                <tr class="hover:bg-cream-50/60 dark:hover:bg-ink-700/40">
                    <td class="px-5 py-3 font-medium">{{ $c->user?->name }}</td>
                    <td class="px-5 py-3 text-cream-400">{{ $c->user?->email }}</td>
                    <td class="px-5 py-3 font-mono">{{ $c->employee?->national_id }}</td>
                    <td class="px-5 py-3 text-cream-400">{{ optional($c->claimed_at)->diffForHumans() }}</td>
                    <td class="px-5 py-3 text-right">
                        <a href="{{ route('admin.identity.show', $c) }}"
                           class="text-clay-700 hover:underline dark:text-clay-300">Review →</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-5 py-10 text-center text-cream-400">No {{ $status }} claims.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $claims->links() }}</div>
@endsection
