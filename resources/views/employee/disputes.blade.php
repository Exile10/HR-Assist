@extends('layouts.app')
@section('title', 'My disputes')
@section('breadcrumbs', 'Employee · Disputes')
@section('heading', 'My disputes')

@section('content')
<div class="rounded-2xl border border-cream-200 bg-white shadow-soft overflow-hidden dark:bg-ink-800 dark:border-ink-700">
    <table class="min-w-full text-sm">
        <thead class="bg-cream-100/60 text-left text-[11px] uppercase tracking-widest text-cream-400 dark:bg-ink-800/50">
            <tr>
                <th class="px-5 py-3">Subject</th>
                <th class="px-5 py-3">Company</th>
                <th class="px-5 py-3">Status</th>
                <th class="px-5 py-3">Raised</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-cream-200 dark:divide-ink-700">
            @forelse ($disputes as $d)
                <tr class="hover:bg-cream-50/60 dark:hover:bg-ink-700/40">
                    <td class="px-5 py-3 font-medium">{{ $d->subject }}</td>
                    <td class="px-5 py-3 text-cream-400">{{ $d->workExperience->company->legal_name ?? '—' }}</td>
                    <td class="px-5 py-3">
                        <span @class([
                            'rounded-full px-2 py-0.5 text-[11px] font-medium',
                            'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-200' => in_array($d->status, ['open','under_review']),
                            'bg-moss-500/15 text-moss-700 dark:text-moss-500' => $d->status === 'upheld',
                            'bg-cream-200 text-ink-700 dark:bg-ink-700 dark:text-cream-200' => in_array($d->status, ['rejected','withdrawn']),
                        ])>{{ str_replace('_', ' ', $d->status) }}</span>
                    </td>
                    <td class="px-5 py-3 text-cream-400">{{ $d->created_at->format('Y-m-d') }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-5 py-10 text-center text-cream-400">No disputes filed.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $disputes->links() }}</div>
@endsection
