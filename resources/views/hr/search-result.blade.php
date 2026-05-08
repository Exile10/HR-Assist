@extends('layouts.app')
@section('title', 'Search result')
@section('breadcrumbs', 'HR · Verification')
@section('heading', 'Verification result')
@section('actions')
    <a href="{{ route('hr.experiences.index') }}"
       class="text-sm text-clay-700 hover:underline dark:text-clay-300">← New search</a>
@endsection

@section('content')
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    <div class="sm:col-span-2 rounded-2xl border border-cream-200 bg-white p-6 shadow-soft dark:bg-ink-800 dark:border-ink-700">
        <p class="text-[11px] uppercase tracking-widest text-cream-400">National ID</p>
        <p class="mt-1 font-mono text-lg">{{ $report['subject_national_id'] }}</p>
        <p class="mt-3 text-[11px] uppercase tracking-widest text-cream-400">Identity verification</p>
        <p class="mt-1 text-sm">
            @if ($report['identity_verified'])
                <span class="inline-flex items-center gap-1 rounded-full bg-moss-500/15 px-2 py-0.5 text-xs font-medium text-moss-700 dark:text-moss-500">
                    <x-icon name="check" class="h-3.5 w-3.5"/> Verified against NRB
                </span>
            @else
                <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-700 dark:bg-amber-900/30 dark:text-amber-200">
                    Unverified
                </span>
            @endif
        </p>
    </div>

    <div class="rounded-2xl border border-cream-200 bg-white p-6 shadow-soft text-center dark:bg-ink-800 dark:border-ink-700">
        <p class="text-[11px] uppercase tracking-widest text-cream-400">Verification score</p>
        <p class="mt-2 font-serif text-5xl text-clay-600 dark:text-clay-300">{{ $report['verification_score'] }}<span class="text-lg text-cream-400">/100</span></p>
        <p class="mt-2 text-xs text-cream-400">{{ $report['experience_count'] }} record(s) found</p>
    </div>
</div>

<section class="mt-8 space-y-3">
    @forelse ($report['experiences'] as $e)
        <div class="rounded-2xl border border-cream-200 bg-white p-5 shadow-soft dark:bg-ink-800 dark:border-ink-700"
             x-data="{ open: false }">
            <div class="flex flex-wrap justify-between items-start gap-3">
                <div>
                    <h3 class="font-serif text-lg">{{ $e['job_title'] }}</h3>
                    <p class="text-sm text-cream-400 mt-0.5">
                        {{ $e['company'] }} <span class="text-cream-300">·</span> {{ str_replace('_',' ', $e['employment_type']) }} <span class="text-cream-300">·</span> {{ $e['department'] ?? '—' }}
                    </p>
                </div>
                <div class="text-right text-sm">
                    <p>{{ $e['start_date'] }} → {{ $e['end_date'] ?? 'present' }}</p>
                    <p class="text-xs text-cream-400 mt-1 font-mono">reg: {{ $e['reg_no'] }}</p>
                </div>
            </div>

            @if ($e['termination'])
                <div class="mt-3 inline-flex items-center gap-2 rounded-lg bg-cream-100 px-3 py-1.5 text-xs text-ink-700 dark:bg-ink-700 dark:text-cream-200">
                    <x-icon name="x" class="h-3.5 w-3.5"/>
                    Terminated {{ $e['termination']['date'] }} · {{ str_replace('_',' ', $e['termination']['type']) }}
                    @if ($e['termination']['reason'])
                        — <span class="italic">{{ Str::limit($e['termination']['reason'], 80) }}</span>
                    @endif
                </div>
            @elseif (isset($company) && $e['company_id'] === $company->id && $e['status'] === 'finalized')
                <div class="mt-3">
                    <a href="{{ route('hr.experiences.terminate-form', $e['uuid']) }}"
                       class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-100">
                        <x-icon name="x" class="h-3.5 w-3.5"/> Record termination
                    </a>
                </div>
            @endif

            {{-- Details (responsibilities, supervisor, skills) — collapsed by default --}}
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

            <div class="mt-3 text-xs">
                @if ($e['integrity_ok'])
                    <span class="inline-flex items-center gap-1 text-moss-700 dark:text-moss-500">
                        <x-icon name="check" class="h-3.5 w-3.5"/> Integrity verified
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 text-amber-700 dark:text-amber-300">⚠ Integrity hash missing</span>
                @endif
            </div>
        </div>
    @empty
        <div class="rounded-2xl border border-cream-200 bg-white p-8 text-center text-sm text-cream-400 shadow-soft dark:bg-ink-800 dark:border-ink-700">
            No employment records found for this National ID.
        </div>
    @endforelse
</section>
@endsection
