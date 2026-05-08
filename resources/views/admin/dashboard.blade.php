@extends('layouts.app')
@section('title', 'Admin · Overview')
@section('breadcrumbs', 'System administration')
@section('heading', 'Overview')

@section('content')
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <x-stat-card label="Companies"        :value="number_format($stats['companies'])"      tone="clay"/>
    <x-stat-card label="Active HR users"  :value="number_format($stats['active_hr'])"      tone="moss"/>
    <x-stat-card label="Experiences"      :value="number_format($stats['experiences'])"    tone="clay"/>
    <x-stat-card label="Open fraud flags" :value="number_format($stats['open_fraud'])"     tone="rose"
                 sub="critical: {{ $stats['critical_fraud'] }}"/>
</div>

<section class="mt-8 grid grid-cols-1 lg:grid-cols-5 gap-6">
    <div class="lg:col-span-3 rounded-2xl border border-cream-200 bg-white shadow-soft dark:bg-ink-800 dark:border-ink-700">
        <div class="px-5 py-4 border-b border-cream-200 dark:border-ink-700 flex items-center justify-between">
            <h2 class="font-serif text-lg">Recent activity</h2>
            <a href="{{ route('admin.audit.index') }}" class="text-xs text-clay-700 hover:underline dark:text-clay-300">View audit log →</a>
        </div>
        <ul class="divide-y divide-cream-200 dark:divide-ink-700">
            @forelse ($recentActivity as $row)
                <li class="px-5 py-3 text-sm flex items-center justify-between gap-4">
                    <div class="min-w-0">
                        <p class="font-medium truncate">{{ $row->action }}</p>
                        <p class="text-xs text-cream-400 mt-0.5">
                            {{ optional($row->occurred_at)->diffForHumans() }} · actor #{{ $row->actor_user_id ?? 'system' }}
                        </p>
                    </div>
                    <code class="text-[11px] text-cream-400 hidden sm:inline">{{ Str::limit($row->current_hash ?? '', 12, '') }}…</code>
                </li>
            @empty
                <li class="px-5 py-8 text-sm text-center text-cream-400">No activity recorded yet.</li>
            @endforelse
        </ul>
    </div>

    <div class="lg:col-span-2 rounded-2xl border border-cream-200 bg-white shadow-soft dark:bg-ink-800 dark:border-ink-700">
        <div class="px-5 py-4 border-b border-cream-200 dark:border-ink-700 flex items-center justify-between">
            <h2 class="font-serif text-lg">Open fraud flags</h2>
            <a href="{{ route('admin.fraud.index') }}" class="text-xs text-clay-700 hover:underline dark:text-clay-300">View all →</a>
        </div>
        <ul class="divide-y divide-cream-200 dark:divide-ink-700">
            @forelse ($openFraud as $flag)
                <li class="px-5 py-3 text-sm">
                    <div class="flex justify-between items-start gap-3">
                        <p class="font-medium">{{ $flag->rule_code }}</p>
                        <span @class([
                            'rounded-full px-2 py-0.5 text-[11px] font-medium',
                            'bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-200' => in_array($flag->severity, ['critical','high']),
                            'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-200' => $flag->severity === 'medium',
                            'bg-cream-200 text-ink-700 dark:bg-ink-700 dark:text-cream-200' => $flag->severity === 'low',
                        ])>{{ $flag->severity }}</span>
                    </div>
                    <p class="text-xs text-cream-400 mt-1">{{ Str::limit($flag->description, 110) }}</p>
                </li>
            @empty
                <li class="px-5 py-8 text-sm text-center text-cream-400">No open flags. Nice and quiet.</li>
            @endforelse
        </ul>
    </div>
</section>
@endsection
