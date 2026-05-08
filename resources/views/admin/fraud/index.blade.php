@extends('layouts.app')
@section('title', 'Fraud cases')
@section('breadcrumbs', 'System administration · Fraud')
@section('heading', 'Fraud cases')

@section('content')
<form method="GET" class="mb-5 flex flex-wrap gap-2">
    <select name="status"
            class="rounded-lg border-cream-200 bg-white text-sm shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-800 dark:border-ink-700">
        <option value="">All statuses</option>
        @foreach (['open','investigating','confirmed','dismissed'] as $s)
            <option value="{{ $s }}" @selected(request('status') === $s)>{{ $s }}</option>
        @endforeach
    </select>
    <select name="severity"
            class="rounded-lg border-cream-200 bg-white text-sm shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-800 dark:border-ink-700">
        <option value="">All severities</option>
        @foreach (['critical','high','medium','low'] as $s)
            <option value="{{ $s }}" @selected(request('severity') === $s)>{{ $s }}</option>
        @endforeach
    </select>
    <button class="rounded-lg bg-ink-800 px-4 text-sm font-medium text-white hover:bg-ink-700 dark:bg-cream-200 dark:text-ink-900 dark:hover:bg-cream-100">Filter</button>
</form>

<div class="rounded-2xl border border-cream-200 bg-white shadow-soft overflow-hidden dark:bg-ink-800 dark:border-ink-700">
    <table class="min-w-full text-sm">
        <thead class="bg-cream-100/60 text-left text-[11px] uppercase tracking-widest text-cream-400 dark:bg-ink-800/50">
            <tr>
                <th class="px-5 py-3">Rule</th>
                <th class="px-5 py-3">Severity</th>
                <th class="px-5 py-3">Subject</th>
                <th class="px-5 py-3">Status</th>
                <th class="px-5 py-3">Raised</th>
                <th class="px-5 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-cream-200 dark:divide-ink-700">
            @forelse ($flags as $flag)
                <tr class="hover:bg-cream-50/60 dark:hover:bg-ink-700/40">
                    <td class="px-5 py-3 font-medium">{{ $flag->rule_code }}</td>
                    <td class="px-5 py-3">
                        <span @class([
                            'rounded-full px-2 py-0.5 text-[11px] font-medium',
                            'bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-200' => in_array($flag->severity, ['critical','high']),
                            'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-200' => $flag->severity === 'medium',
                            'bg-cream-200 text-ink-700 dark:bg-ink-700 dark:text-cream-200' => $flag->severity === 'low',
                        ])>{{ $flag->severity }}</span>
                    </td>
                    <td class="px-5 py-3 text-cream-400 text-[12px]">{{ class_basename($flag->subject_type).' #'.$flag->subject_id }}</td>
                    <td class="px-5 py-3">
                        <span @class([
                            'rounded-full px-2 py-0.5 text-[11px] font-medium',
                            'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-200' => in_array($flag->status, ['open','investigating']),
                            'bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-200' => $flag->status === 'confirmed',
                            'bg-cream-200 text-ink-700 dark:bg-ink-700 dark:text-cream-200' => $flag->status === 'dismissed',
                        ])>{{ $flag->status }}</span>
                    </td>
                    <td class="px-5 py-3 text-cream-400">{{ $flag->created_at->diffForHumans() }}</td>
                    <td class="px-5 py-3 text-right">
                        <a href="{{ route('admin.fraud.show', $flag) }}" class="text-clay-700 hover:underline dark:text-clay-300">Open →</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-5 py-10 text-center text-cream-400">No fraud cases match.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $flags->links() }}</div>
@endsection
