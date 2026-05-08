@extends('layouts.app')
@section('title', 'Audit log')
@section('breadcrumbs', 'System administration · Audit')
@section('heading', 'Audit log')
@section('actions')
    <form method="POST" action="{{ route('admin.audit.verify') }}">
        @csrf
        <button class="rounded-lg border border-cream-200 bg-white px-3.5 py-2 text-sm hover:bg-cream-100 dark:border-ink-700 dark:bg-ink-800 dark:hover:bg-ink-700">
            Verify chain integrity
        </button>
    </form>
@endsection

@section('content')
<form method="GET" class="mb-5 flex flex-wrap gap-2">
    <input name="action" value="{{ request('action') }}" placeholder="Filter by action (e.g. experience.create)"
           class="flex-1 min-w-[16rem] rounded-lg border-cream-200 bg-white text-sm shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-800 dark:border-ink-700"/>
    <input name="actor" value="{{ request('actor') }}" placeholder="Actor email contains…"
           class="rounded-lg border-cream-200 bg-white text-sm shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-800 dark:border-ink-700"/>
    <button class="rounded-lg bg-ink-800 px-4 text-sm font-medium text-white hover:bg-ink-700 dark:bg-cream-200 dark:text-ink-900 dark:hover:bg-cream-100">Apply</button>
</form>

<div class="rounded-2xl border border-cream-200 bg-white shadow-soft overflow-hidden dark:bg-ink-800 dark:border-ink-700">
    <table class="min-w-full text-sm">
        <thead class="bg-cream-100/60 text-left text-[11px] uppercase tracking-widest text-cream-400 dark:bg-ink-800/50">
            <tr>
                <th class="px-5 py-3">Action</th>
                <th class="px-5 py-3">Actor</th>
                <th class="px-5 py-3">Subject</th>
                <th class="px-5 py-3">When</th>
                <th class="px-5 py-3">Hash</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-cream-200 dark:divide-ink-700">
            @forelse ($logs as $row)
                <tr class="hover:bg-cream-50/60 dark:hover:bg-ink-700/40">
                    <td class="px-5 py-3 font-medium">{{ $row->action }}</td>
                    <td class="px-5 py-3 text-cream-400">
                        @if ($row->actor)
                            <span class="text-ink-700 dark:text-cream-100">{{ $row->actor->name }}</span><br>
                            <span class="text-[11px]">{{ $row->actor->email }}</span>
                        @else
                            <span class="italic">system</span>
                        @endif
                    </td>
                    <td class="px-5 py-3 text-cream-400 text-[12px]">
                        {{ $row->subject_type ? class_basename($row->subject_type).' #'.$row->subject_id : '—' }}
                    </td>
                    <td class="px-5 py-3 text-cream-400">{{ optional($row->occurred_at)->diffForHumans() }}</td>
                    <td class="px-5 py-3 text-[11px] font-mono text-cream-400">{{ Str::limit($row->current_hash, 14, '') }}…</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-5 py-10 text-center text-cream-400">No audit entries match.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $logs->links() }}</div>
@endsection
