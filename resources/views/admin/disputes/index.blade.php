@extends('layouts.app')
@section('title', 'Disputes')
@section('breadcrumbs', 'System administration · Disputes')
@section('heading', 'Employee disputes')

@section('content')
<div class="mb-5 flex flex-wrap gap-2 text-sm">
    @php $tabs = [['', 'All'], ['open','Open'], ['under_review','Under review'], ['upheld','Upheld'], ['rejected','Rejected'], ['withdrawn','Withdrawn']]; @endphp
    @foreach ($tabs as [$key, $label])
        <a href="{{ route('admin.disputes.index', $key === '' ? [] : ['status' => $key]) }}"
           @class([
               'rounded-full px-3 py-1.5 border text-xs flex items-center gap-2',
               'bg-clay-600 border-clay-600 text-white' => $status === $key,
               'border-cream-200 text-ink-700 hover:bg-cream-100 dark:border-ink-700 dark:text-cream-200 dark:hover:bg-ink-700' => $status !== $key,
           ])>
            {{ $label }}
            @if ($key !== '' && isset($counts[$key]))
                <span @class([
                    'rounded-full px-1.5 text-[10px] font-medium',
                    'bg-white/20 text-white' => $status === $key,
                    'bg-cream-100 text-ink-700 dark:bg-ink-800 dark:text-cream-200' => $status !== $key,
                ])>{{ $counts[$key] }}</span>
            @endif
        </a>
    @endforeach
</div>

<div class="rounded-2xl border border-cream-200 bg-white shadow-soft overflow-hidden dark:bg-ink-800 dark:border-ink-700">
    <table class="min-w-full text-sm">
        <thead class="bg-cream-100/60 text-left text-[11px] uppercase tracking-widest text-cream-400 dark:bg-ink-800/50">
            <tr>
                <th class="px-5 py-3">Subject</th>
                <th class="px-5 py-3">Raised by</th>
                <th class="px-5 py-3">Company</th>
                <th class="px-5 py-3">Status</th>
                <th class="px-5 py-3">When</th>
                <th class="px-5 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-cream-200 dark:divide-ink-700">
            @forelse ($disputes as $d)
                <tr class="hover:bg-cream-50/60 dark:hover:bg-ink-700/40">
                    <td class="px-5 py-3 font-medium">
                        {{ Str::limit($d->subject, 60) }}
                    </td>
                    <td class="px-5 py-3 text-cream-400">
                        <span class="text-ink-700 dark:text-cream-100">{{ $d->raisedBy?->name }}</span><br>
                        <span class="text-[11px]">{{ $d->raisedBy?->email }}</span>
                    </td>
                    <td class="px-5 py-3 text-cream-400">
                        {{ $d->workExperience?->company?->legal_name ?? '—' }}
                    </td>
                    <td class="px-5 py-3">
                        <span @class([
                            'rounded-full px-2 py-0.5 text-[11px] font-medium',
                            'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-200' => in_array($d->status, ['open','under_review']),
                            'bg-moss-500/15 text-moss-700 dark:text-moss-500'                       => $d->status === 'upheld',
                            'bg-cream-200 text-ink-700 dark:bg-ink-700 dark:text-cream-200'         => in_array($d->status, ['rejected','withdrawn']),
                        ])>{{ str_replace('_', ' ', $d->status) }}</span>
                    </td>
                    <td class="px-5 py-3 text-cream-400">{{ $d->created_at->diffForHumans() }}</td>
                    <td class="px-5 py-3 text-right">
                        <a href="{{ route('admin.disputes.show', $d) }}"
                           class="text-clay-700 hover:underline dark:text-clay-300">Open →</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-5 py-10 text-center text-cream-400">No disputes match.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $disputes->links() }}</div>
@endsection
