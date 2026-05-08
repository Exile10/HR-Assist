@extends('layouts.app')
@section('title', 'HR · Overview')
@section('breadcrumbs', 'HR · ' . $company->legal_name)
@section('heading', 'Overview')
@section('actions')
    <a href="{{ route('hr.experiences.create') }}"
       class="inline-flex items-center gap-2 rounded-lg bg-clay-600 px-3.5 py-2 text-sm font-medium text-white hover:bg-clay-700">
        <x-icon name="plus" class="h-4 w-4"/> Record experience
    </a>
@endsection

@section('content')
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    <x-stat-card label="Experiences (this co.)" :value="number_format($stats['experiences'])"/>
    <x-stat-card label="Active staff today"     :value="number_format($stats['active_staff'])"     tone="moss"/>
    <x-stat-card label="Pending verifications"  :value="number_format($stats['pending_verifications'])" tone="amber"/>
</div>

<section class="mt-8 rounded-2xl border border-cream-200 bg-white shadow-soft dark:bg-ink-800 dark:border-ink-700">
    <div class="px-5 py-4 border-b border-cream-200 dark:border-ink-700">
        <h2 class="font-serif text-lg">Verify a National ID</h2>
        <p class="text-xs text-cream-400 mt-1">Returns the full multi-company history with verification score.</p>
    </div>
    <form method="POST" action="{{ route('hr.search') }}" class="p-5 flex flex-col sm:flex-row gap-2">
        @csrf
        <input name="national_id" required pattern="\d{7,8}" placeholder="e.g. 12345678"
               class="flex-1 rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 font-mono dark:bg-ink-900 dark:border-ink-700"/>
        <button class="rounded-lg bg-ink-800 px-5 text-sm font-medium text-white hover:bg-ink-700 dark:bg-cream-200 dark:text-ink-900 dark:hover:bg-cream-100">
            Search
        </button>
    </form>
</section>

<section class="mt-6 rounded-2xl border border-cream-200 bg-white shadow-soft dark:bg-ink-800 dark:border-ink-700">
    <div class="px-5 py-4 border-b border-cream-200 dark:border-ink-700">
        <h2 class="font-serif text-lg">Recent experiences you recorded</h2>
    </div>
    <ul class="divide-y divide-cream-200 dark:divide-ink-700">
        @forelse ($recentExperiences as $e)
            <li class="px-5 py-3 text-sm flex items-center justify-between gap-4">
                <div class="min-w-0">
                    <p class="font-medium truncate">{{ $e->full_name_snapshot }} — {{ $e->job_title }}</p>
                    <p class="text-xs text-cream-400 mt-0.5">
                        {{ optional($e->start_date)->format('Y-m-d') }} →
                        {{ optional($e->end_date)->format('Y-m-d') ?? 'present' }}
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    @if ($e->status === 'finalized' && !$e->end_date && $e->company_id === $company->id)
                        <a href="{{ route('hr.experiences.terminate-form', $e) }}"
                           class="text-xs text-rose-600 hover:underline">Terminate</a>
                    @endif
                    <span @class([
                        'rounded-full px-2 py-0.5 text-[11px] font-medium',
                        'bg-moss-500/15 text-moss-700 dark:text-moss-500' => $e->status === 'finalized',
                        'bg-cream-200 text-ink-700 dark:bg-ink-700 dark:text-cream-200' => $e->status === 'terminated',
                        'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-200' => $e->status === 'draft',
                    ])>{{ $e->status }}</span>
                </div>
            </li>
        @empty
            <li class="px-5 py-8 text-sm text-center text-cream-400">No records yet — start with “Record experience”.</li>
        @endforelse
    </ul>
</section>
@endsection
