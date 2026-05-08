@extends('layouts.app')
@section('title', 'Admin · Companies')
@section('breadcrumbs', 'System administration · Companies')
@section('heading', 'Companies')
@section('actions')
    <a href="{{ route('admin.companies.create') }}"
       class="inline-flex items-center gap-2 rounded-lg bg-clay-600 px-3.5 py-2 text-sm font-medium text-white hover:bg-clay-700">
        <x-icon name="plus" class="h-4 w-4"/> New company
    </a>
@endsection

@section('content')
<form method="GET" class="mb-5 flex flex-wrap gap-2">
    <input name="search" value="{{ request('search') }}" placeholder="Search legal name or registration #"
           class="flex-1 min-w-[16rem] rounded-lg border-cream-200 bg-white text-sm shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-800 dark:border-ink-700"/>
    <select name="status"
            class="rounded-lg border-cream-200 bg-white text-sm shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-800 dark:border-ink-700">
        <option value="">All statuses</option>
        @foreach (['active','pending','suspended','deactivated'] as $s)
            <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>
        @endforeach
    </select>
    <button class="rounded-lg bg-ink-800 px-4 text-sm font-medium text-white hover:bg-ink-700 dark:bg-cream-200 dark:text-ink-900 dark:hover:bg-cream-100">Filter</button>
</form>

<div class="rounded-2xl border border-cream-200 bg-white shadow-soft overflow-hidden dark:bg-ink-800 dark:border-ink-700">
    <table class="min-w-full text-sm">
        <thead class="bg-cream-100/60 text-left text-[11px] uppercase tracking-widest text-cream-400 dark:bg-ink-800/50">
            <tr>
                <th class="px-5 py-3">Legal name</th>
                <th class="px-5 py-3">Registration</th>
                <th class="px-5 py-3">Industry</th>
                <th class="px-5 py-3">Status</th>
                <th class="px-5 py-3">Created</th>
                <th class="px-5 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-cream-200 dark:divide-ink-700">
            @forelse ($companies as $c)
                <tr class="hover:bg-cream-50/60 dark:hover:bg-ink-700/40">
                    <td class="px-5 py-3 font-medium">{{ $c->legal_name }}</td>
                    <td class="px-5 py-3 text-cream-400 font-mono text-[12px]">{{ $c->registration_number }}</td>
                    <td class="px-5 py-3 text-cream-400">{{ $c->industry ?? '—' }}</td>
                    <td class="px-5 py-3">
                        <span @class([
                            'rounded-full px-2 py-0.5 text-[11px] font-medium',
                            'bg-moss-500/15 text-moss-700 dark:text-moss-500' => $c->status === 'active',
                            'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-200' => $c->status === 'pending',
                            'bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-200' => in_array($c->status, ['suspended','deactivated']),
                        ])>{{ $c->status }}</span>
                    </td>
                    <td class="px-5 py-3 text-cream-400">{{ $c->created_at?->format('Y-m-d') }}</td>
                    <td class="px-5 py-3 text-right">
                        <a href="{{ route('admin.companies.show', $c) }}" class="text-clay-700 hover:underline dark:text-clay-300">View →</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-5 py-10 text-center text-cream-400">No companies match.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $companies->withQueryString()->links() }}</div>
@endsection
