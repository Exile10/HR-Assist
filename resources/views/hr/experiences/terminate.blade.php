@extends('layouts.app')
@section('title', 'Record termination')
@section('breadcrumbs', 'HR · ' . $experience->company->legal_name . ' · Termination')
@section('heading', 'Record termination')

@section('content')
<div class="max-w-2xl space-y-5">
    <div class="rounded-2xl border border-cream-200 bg-white p-5 shadow-soft dark:bg-ink-800 dark:border-ink-700">
        <p class="text-[11px] uppercase tracking-widest text-cream-400">Terminating record</p>
        <p class="mt-1 font-serif text-lg">{{ $experience->full_name_snapshot }} — {{ $experience->job_title }}</p>
        <p class="text-sm text-cream-400">
            {{ $experience->company->legal_name }}
            <span class="text-cream-300">·</span>
            NID <span class="font-mono">{{ $experience->national_id }}</span>
            <span class="text-cream-300">·</span>
            started {{ optional($experience->start_date)->format('Y-m-d') }}
        </p>
    </div>

    <form method="POST" action="{{ route('hr.experiences.terminate', $experience) }}"
          class="rounded-2xl border border-cream-200 bg-white p-6 shadow-soft space-y-4 dark:bg-ink-800 dark:border-ink-700">
        @csrf

        @if ($errors->any())
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700">
                <ul class="list-disc list-inside">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-[11px] uppercase tracking-widest text-cream-400">Termination date</label>
                <input type="date" name="termination_date" required max="{{ now()->toDateString() }}"
                       value="{{ old('termination_date', now()->toDateString()) }}"
                       class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
            </div>
            <div>
                <label class="block text-[11px] uppercase tracking-widest text-cream-400">Type</label>
                <select name="termination_type" required
                        class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700">
                    @foreach (['resignation','dismissal_for_cause','redundancy','retirement','end_of_contract','mutual_agreement','death','other'] as $t)
                        <option value="{{ $t }}" @selected(old('termination_type') === $t)>{{ str_replace('_',' ',$t) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-[11px] uppercase tracking-widest text-cream-400">Reason</label>
                <textarea name="reason" required rows="3" maxlength="5000"
                          class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700">{{ old('reason') }}</textarea>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-[11px] uppercase tracking-widest text-cream-400">Remarks (optional)</label>
                <textarea name="remarks" rows="2" maxlength="5000"
                          class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700">{{ old('remarks') }}</textarea>
            </div>
        </div>

        <p class="text-xs text-cream-400">
            Once recorded, the termination cannot be edited. Only the termination date,
            type, reason and remarks are appended — the original employment record is preserved.
        </p>

        <div class="flex items-center justify-end gap-2">
            <a href="{{ route('hr.dashboard') }}"
               class="rounded-lg border border-cream-200 bg-white px-4 py-2 text-sm hover:bg-cream-100 dark:border-ink-700 dark:bg-ink-800 dark:hover:bg-ink-700">Cancel</a>
            <button class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-medium text-white hover:bg-rose-700">
                Record termination
            </button>
        </div>
    </form>
</div>
@endsection
