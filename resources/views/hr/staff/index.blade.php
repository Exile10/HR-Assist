@extends('layouts.app')
@section('title', 'HR staff')
@section('breadcrumbs', 'HR · ' . $company->legal_name . ' · Staff')
@section('heading', 'HR staff')
@section('actions')
    @if(auth()->user()->isSystemAdmin() || auth()->user()->hasRole(\App\Enums\RoleSlug::HeadHr, $company->id))
        <a href="{{ route('hr.staff.create') }}"
           class="inline-flex items-center gap-2 rounded-lg bg-clay-600 px-3.5 py-2 text-sm font-medium text-white hover:bg-clay-700">
            <x-icon name="plus" class="h-4 w-4"/> Add HR
        </a>
    @endif
@endsection

@section('content')
<div class="rounded-2xl border border-cream-200 bg-white shadow-soft overflow-hidden dark:bg-ink-800 dark:border-ink-700">
    <table class="min-w-full text-sm">
        <thead class="bg-cream-100/60 text-left text-[11px] uppercase tracking-widest text-cream-400 dark:bg-ink-800/50">
            <tr>
                <th class="px-5 py-3">Name</th>
                <th class="px-5 py-3">Email</th>
                <th class="px-5 py-3">Department</th>
                <th class="px-5 py-3">Status</th>
                <th class="px-5 py-3">Appointed</th>
                <th class="px-5 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-cream-200 dark:divide-ink-700">
            @forelse ($staff as $hr)
                <tr class="hover:bg-cream-50/60 dark:hover:bg-ink-700/40">
                    <td class="px-5 py-3 font-medium">{{ $hr->user?->name ?? '—' }}</td>
                    <td class="px-5 py-3 text-cream-400">{{ $hr->user?->email }}</td>
                    <td class="px-5 py-3 text-cream-400">{{ $hr->department?->name ?? '—' }}</td>
                    <td class="px-5 py-3">
                        <span @class([
                            'rounded-full px-2 py-0.5 text-[11px] font-medium',
                            'bg-moss-500/15 text-moss-700 dark:text-moss-500' => $hr->status === 'active',
                            'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-200' => $hr->status === 'suspended',
                            'bg-cream-200 text-ink-700 dark:bg-ink-700 dark:text-cream-200' => $hr->status === 'revoked',
                        ])>{{ $hr->status }}</span>
                    </td>
                    <td class="px-5 py-3 text-cream-400">{{ optional($hr->appointed_at)->format('Y-m-d') ?? '—' }}</td>
                    <td class="px-5 py-3 text-right space-x-2 whitespace-nowrap">
                        @if ($hr->status === 'active')
                            <form method="POST" action="{{ route('hr.staff.suspend', $hr) }}" class="inline">
                                @csrf
                                <button class="text-xs text-rose-600 hover:underline">Suspend</button>
                            </form>
                            @if(auth()->user()->isSystemAdmin() || auth()->user()->hasRole(\App\Enums\RoleSlug::HeadHr, $company->id))
                                <form method="POST" action="{{ route('hr.staff.promote', $hr) }}" class="inline">
                                    @csrf
                                    <button onclick="return confirm('Promote this person to Head HR? Current Head HR will be revoked.')"
                                            class="text-xs text-clay-700 hover:underline dark:text-clay-300">Promote</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('hr.staff.revoke', $hr) }}" class="inline">
                                @csrf
                                <button onclick="return confirm('Revoke this HR\'s access at this company? Use this when an HR moves to a different company or leaves.')"
                                        class="text-xs text-rose-700 hover:underline">Revoke</button>
                            </form>
                        @elseif ($hr->status === 'suspended')
                            <form method="POST" action="{{ route('hr.staff.reinstate', $hr) }}" class="inline">
                                @csrf
                                <button class="text-xs text-moss-700 hover:underline">Reinstate</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-5 py-10 text-center text-cream-400">No HR staff yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $staff->links() }}</div>
@endsection
