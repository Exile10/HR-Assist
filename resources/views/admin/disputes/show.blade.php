@extends('layouts.app')
@section('title', 'Dispute · ' . Str::limit($dispute->subject, 30))
@section('breadcrumbs', 'Disputes · ' . Str::limit($dispute->subject, 40))
@section('heading', 'Review dispute')

@php
    $exp        = $dispute->workExperience;
    $isResolved = in_array($dispute->status, ['upheld', 'rejected', 'withdrawn']);
@endphp

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

{{-- ============================================== Left: dispute claim --}}
<section class="lg:col-span-2 rounded-2xl border border-cream-200 bg-white p-6 shadow-soft dark:bg-ink-800 dark:border-ink-700">
    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="text-[11px] uppercase tracking-widest text-cream-400">Subject</p>
            <h2 class="mt-1 font-serif text-xl">{{ $dispute->subject }}</h2>
        </div>
        <span @class([
            'rounded-full px-2.5 py-0.5 text-[11px] font-medium whitespace-nowrap',
            'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-200' => in_array($dispute->status, ['open','under_review']),
            'bg-moss-500/15 text-moss-700 dark:text-moss-500'                       => $dispute->status === 'upheld',
            'bg-cream-200 text-ink-700 dark:bg-ink-700 dark:text-cream-200'         => in_array($dispute->status, ['rejected','withdrawn']),
        ])>{{ str_replace('_', ' ', $dispute->status) }}</span>
    </div>

    <p class="mt-5 text-[11px] uppercase tracking-widest text-cream-400">What the employee says</p>
    <p class="mt-2 text-sm whitespace-pre-line">{{ $dispute->description }}</p>

    <p class="mt-6 text-[11px] uppercase tracking-widest text-cream-400">Raised by</p>
    <p class="mt-1 text-sm">
        {{ $dispute->raisedBy?->name }}
        <span class="text-cream-400">· {{ $dispute->raisedBy?->email }}</span>
        <span class="text-cream-400">· {{ $dispute->created_at->format('Y-m-d H:i') }}</span>
    </p>

    @if ($isResolved)
        <div class="mt-6 rounded-lg border border-cream-200 bg-cream-50 p-4 dark:bg-ink-900 dark:border-ink-700">
            <p class="text-[11px] uppercase tracking-widest text-cream-400">Resolution</p>
            <p class="mt-1 text-sm whitespace-pre-line">{{ $dispute->resolution }}</p>
            <p class="mt-2 text-xs text-cream-400">
                Resolved by {{ $dispute->reviewer?->name ?? 'system' }} ·
                {{ optional($dispute->resolved_at)->format('Y-m-d H:i') }}
            </p>
        </div>
    @endif
</section>

{{-- ============================================== Right: experience snapshot --}}
<aside class="rounded-2xl border border-cream-200 bg-white p-6 shadow-soft dark:bg-ink-800 dark:border-ink-700">
    <p class="text-[11px] uppercase tracking-widest text-cream-400">Disputed record</p>

    @if ($exp)
        <h3 class="mt-1 font-serif text-lg">{{ $exp->job_title }}</h3>
        <p class="text-sm text-cream-400 mt-0.5">
            {{ $exp->company?->legal_name }}
            <span class="text-cream-300">·</span>
            {{ str_replace('_',' ', $exp->employment_type) }}
        </p>
        <p class="mt-2 text-sm">
            {{ optional($exp->start_date)->format('Y-m-d') }} →
            {{ optional($exp->end_date)->format('Y-m-d') ?? 'present' }}
        </p>
        <p class="mt-1 text-xs text-cream-400 font-mono">NID {{ $exp->national_id }}</p>

        @if ($exp->responsibilities)
            <p class="mt-4 text-[11px] uppercase tracking-widest text-cream-400">Responsibilities</p>
            <p class="mt-1 text-sm whitespace-pre-line">{{ $exp->responsibilities }}</p>
        @endif

        @if ($exp->termination)
            <div class="mt-4 rounded-lg bg-cream-100 px-3 py-2 text-xs text-ink-700 dark:bg-ink-700 dark:text-cream-200">
                Terminated {{ $exp->termination->termination_date?->format('Y-m-d') }}
                · {{ str_replace('_',' ', $exp->termination->termination_type) }}
                @if ($exp->termination->reason)
                    <p class="mt-1 italic">{{ $exp->termination->reason }}</p>
                @endif
            </div>
        @endif

        <p class="mt-4 text-[11px] text-cream-400">
            Integrity hash: <code class="font-mono">{{ Str::limit($exp->integrity_hash ?? '—', 20, '') }}…</code>
        </p>
    @else
        <p class="mt-2 text-sm text-cream-400">Linked work experience not found (deleted?).</p>
    @endif
</aside>
</div>

{{-- ============================================== Resolve form --}}
@if (!$isResolved)
<section class="mt-6 rounded-2xl border border-cream-200 bg-white p-6 shadow-soft dark:bg-ink-800 dark:border-ink-700">
    <h2 class="font-serif text-lg">Resolve dispute</h2>
    <p class="text-xs text-cream-400 mt-1">
        Pick an outcome and write a resolution that the employee will see in their dashboard. The
        decision is hash-chained into the audit log and the employee receives an email + in-app
        notification automatically.
    </p>

    <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs text-ink-700 dark:text-cream-200">
        <div class="rounded-lg border border-moss-500/30 bg-moss-500/5 p-3">
            <p class="font-medium">Uphold</p>
            <p class="text-cream-400 mt-1">The employee is right — the record is incorrect / disputed claim is valid. The HR who recorded it is notified out-of-band.</p>
        </div>
        <div class="rounded-lg border border-rose-200 bg-rose-50 p-3 dark:border-rose-900/40 dark:bg-rose-900/10">
            <p class="font-medium text-rose-700 dark:text-rose-300">Reject</p>
            <p class="text-cream-400 mt-1">The record stands as recorded. Explain the basis (e.g. NRB confirmed dates, supporting documents reviewed).</p>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.disputes.resolve', $dispute) }}" class="mt-5 space-y-4">
        @csrf

        @if ($errors->any())
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700">
                <ul class="list-disc list-inside">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <div>
            <p class="block text-[11px] uppercase tracking-widest text-cream-400 mb-1">Outcome</p>
            <div class="flex gap-3 text-sm">
                <label class="inline-flex items-center gap-2"><input type="radio" name="outcome" value="upheld" class="text-moss-500"/> Uphold</label>
                <label class="inline-flex items-center gap-2"><input type="radio" name="outcome" value="rejected" class="text-rose-600"/> Reject</label>
            </div>
        </div>

        <div>
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">Resolution (visible to employee)</label>
            <textarea name="resolution" rows="4" required maxlength="5000"
                      class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"></textarea>
        </div>

        <div class="flex gap-2">
            @if ($dispute->status === 'open')
                <button formaction="{{ route('admin.disputes.review', $dispute) }}" formnovalidate
                        class="rounded-lg border border-cream-200 bg-white px-4 py-2 text-sm hover:bg-cream-100 dark:border-ink-700 dark:bg-ink-800 dark:hover:bg-ink-700">
                    Mark under review
                </button>
            @endif
            <button class="rounded-lg bg-clay-600 px-4 py-2 text-sm font-medium text-white hover:bg-clay-700">
                Submit resolution
            </button>
        </div>
    </form>
</section>
@endif
@endsection
