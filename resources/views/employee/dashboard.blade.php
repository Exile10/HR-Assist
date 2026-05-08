@extends('layouts.app')
@section('title', 'My profile')
@section('breadcrumbs', 'Employee · My history')
@section('heading', 'My employment history')

@section('content')
@if (!$report['identity_verified'])
    <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-900/40 dark:bg-amber-900/20 dark:text-amber-200">
        Your identity is not yet verified against the National Registration Bureau.
        Some records may show as <em>unverified</em> until NRB confirms.
    </div>
@endif

<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
    <x-stat-card label="Verification score"   :value="$report['verification_score'].'/100'" tone="clay"/>
    <x-stat-card label="Recorded experiences" :value="$report['experience_count']"/>
    <x-stat-card label="Identity"
                 :value="$report['identity_verified'] ? 'Verified' : 'Unverified'"
                 :tone="$report['identity_verified'] ? 'moss' : 'amber'"/>
</div>

<section class="space-y-3">
    @forelse ($report['experiences'] as $e)
        <article class="rounded-2xl border border-cream-200 bg-white p-5 shadow-soft dark:bg-ink-800 dark:border-ink-700"
                 x-data="{ open: false }">
            <div class="flex flex-wrap justify-between items-start gap-3">
                <div>
                    <h3 class="font-serif text-lg">{{ $e['job_title'] }}</h3>
                    <p class="text-sm text-cream-400 mt-0.5">
                        {{ $e['company'] }}
                        <span class="text-cream-300">·</span>
                        {{ str_replace('_', ' ', $e['employment_type']) }}
                    </p>
                </div>
                <div class="text-right text-sm">
                    <p>{{ $e['start_date'] }} → {{ $e['end_date'] ?? 'present' }}</p>
                    @if ($e['integrity_ok'])
                        <p class="text-xs text-moss-700 dark:text-moss-500 mt-1 inline-flex items-center gap-1">
                            <x-icon name="check" class="h-3.5 w-3.5"/> Integrity verified
                        </p>
                    @else
                        <p class="text-xs text-amber-700 dark:text-amber-300 mt-1">⚠ Integrity missing</p>
                    @endif
                </div>
            </div>

            @if ($e['termination'])
                <div class="mt-3 inline-flex items-center gap-2 rounded-lg bg-cream-100 px-3 py-1.5 text-xs text-ink-700 dark:bg-ink-700 dark:text-cream-200">
                    <x-icon name="x" class="h-3.5 w-3.5"/>
                    Ended {{ $e['termination']['date'] }} · {{ str_replace('_',' ', $e['termination']['type']) }}
                </div>
            @endif

            {{-- Responsibilities + supervisor (collapsible) --}}
            @if ($e['responsibilities'] || $e['supervisor_name'] || !empty($e['skills']))
                <button @click="open = !open" type="button"
                        class="mt-3 text-xs text-clay-700 hover:underline dark:text-clay-300">
                    <span x-show="!open">Show responsibilities & details</span>
                    <span x-show="open" x-cloak>Hide details</span>
                </button>
                <div x-show="open" x-cloak class="mt-3 space-y-3">
                    @if ($e['responsibilities'])
                        <div>
                            <p class="text-[11px] uppercase tracking-widest text-cream-400">Responsibilities</p>
                            <p class="mt-1 text-sm whitespace-pre-line">{{ $e['responsibilities'] }}</p>
                        </div>
                    @endif
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                        @if ($e['supervisor_name'])
                            <div>
                                <p class="text-[11px] uppercase tracking-widest text-cream-400">Supervisor</p>
                                <p class="mt-1">{{ $e['supervisor_name'] }}</p>
                            </div>
                        @endif
                        @if ($e['location'])
                            <div>
                                <p class="text-[11px] uppercase tracking-widest text-cream-400">Location</p>
                                <p class="mt-1">{{ $e['location'] }}</p>
                            </div>
                        @endif
                    </div>
                    @if (!empty($e['skills']))
                        <div>
                            <p class="text-[11px] uppercase tracking-widest text-cream-400">Skills</p>
                            <div class="mt-1 flex flex-wrap gap-1.5">
                                @foreach ($e['skills'] as $s)
                                    <span class="rounded-full bg-cream-100 px-2 py-0.5 text-[11px] text-ink-700 dark:bg-ink-700 dark:text-cream-200">{{ $s }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @endif

            <div class="mt-4 pt-4 border-t border-cream-200 dark:border-ink-700 flex justify-end">
                <a href="{{ route('me.disputes.create', $e['uuid']) }}"
                   class="inline-flex items-center gap-1 text-xs text-clay-700 hover:underline dark:text-clay-300">
                    <x-icon name="flag" class="h-3.5 w-3.5"/> Raise a dispute
                </a>
            </div>
        </article>
    @empty
        <div class="rounded-2xl border border-cream-200 bg-white p-8 text-center text-sm text-cream-400 shadow-soft dark:bg-ink-800 dark:border-ink-700">
            No work experiences are recorded against your National ID yet.
        </div>
    @endforelse
</section>
@endsection
