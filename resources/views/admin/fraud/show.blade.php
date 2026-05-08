@extends('layouts.app')
@section('title', 'Fraud case · ' . $flag->rule_code)
@section('breadcrumbs', 'Fraud · ' . $flag->rule_code)
@section('heading', $flag->rule_code)

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 rounded-2xl border border-cream-200 bg-white p-6 shadow-soft dark:bg-ink-800 dark:border-ink-700">
        <p class="text-[11px] uppercase tracking-widest text-cream-400">Description</p>
        <p class="mt-1 text-sm">{{ $flag->description }}</p>

        <p class="mt-4 text-[11px] uppercase tracking-widest text-cream-400">Evidence</p>
        <pre class="mt-1 rounded-lg bg-cream-100 p-3 text-[11px] overflow-x-auto dark:bg-ink-900">{{ json_encode($flag->evidence, JSON_PRETTY_PRINT) }}</pre>
    </div>

    <div class="rounded-2xl border border-cream-200 bg-white p-6 shadow-soft dark:bg-ink-800 dark:border-ink-700 space-y-3">
        <div>
            <p class="text-[11px] uppercase tracking-widest text-cream-400">Severity</p>
            <p class="mt-1 text-sm capitalize">{{ $flag->severity }}</p>
        </div>
        <div>
            <p class="text-[11px] uppercase tracking-widest text-cream-400">Status</p>
            <p class="mt-1 text-sm">{{ $flag->status }}</p>
        </div>
        <div>
            <p class="text-[11px] uppercase tracking-widest text-cream-400">Subject</p>
            <p class="mt-1 text-sm">{{ class_basename($flag->subject_type) }} #{{ $flag->subject_id }}</p>
        </div>
        <div>
            <p class="text-[11px] uppercase tracking-widest text-cream-400">Raised</p>
            <p class="mt-1 text-sm">{{ $flag->created_at->format('Y-m-d H:i') }}</p>
        </div>
        @if ($flag->assignee)
            <div>
                <p class="text-[11px] uppercase tracking-widest text-cream-400">Assigned to</p>
                <p class="mt-1 text-sm">{{ $flag->assignee->name }}</p>
            </div>
        @endif
        @if ($flag->resolved_at)
            <div>
                <p class="text-[11px] uppercase tracking-widest text-cream-400">Resolved</p>
                <p class="mt-1 text-sm">{{ $flag->resolved_at->format('Y-m-d') }} by {{ $flag->resolver?->name }}</p>
                @if ($flag->resolution_notes)
                    <p class="mt-1 text-xs text-cream-400">{{ $flag->resolution_notes }}</p>
                @endif
            </div>
        @endif
    </div>
</div>

@if (!in_array($flag->status, ['confirmed','dismissed']))
<form method="POST" action="{{ route('admin.fraud.update', $flag) }}"
      class="mt-6 rounded-2xl border border-cream-200 bg-white p-6 shadow-soft dark:bg-ink-800 dark:border-ink-700">
    @csrf @method('PATCH')
    <h2 class="font-serif text-lg">Take action</h2>

    <div class="mt-4">
        <label class="block text-[11px] uppercase tracking-widest text-cream-400">Resolution notes (optional)</label>
        <textarea name="notes" rows="3"
                  class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"></textarea>
    </div>

    <div class="mt-4 flex flex-wrap gap-2">
        @if ($flag->status === 'open')
            <button name="action" value="investigate"
                    class="rounded-lg border border-cream-200 bg-white px-4 py-2 text-sm hover:bg-cream-100 dark:border-ink-700 dark:bg-ink-800 dark:hover:bg-ink-700">
                Start investigating
            </button>
        @endif
        <button name="action" value="confirm"
                class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-medium text-white hover:bg-rose-700">
            Confirm fraud
        </button>
        <button name="action" value="dismiss"
                class="rounded-lg bg-moss-500 px-4 py-2 text-sm font-medium text-white hover:bg-moss-600">
            Dismiss
        </button>
    </div>
</form>
@endif
@endsection
